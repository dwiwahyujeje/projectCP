<?php

namespace App\Console\Commands;

use App\Models\PolaKoleksi;
use App\Support\ExcelBantu as X;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Perintah untuk pembuat aplikasi (bukan admin dinas):
 *   php artisan impor:pola "D:\lokasi\hasil_clustering.xlsx"
 * Membaca sheet Ringkasan (dan Hasil bila ada) dari hasil clustering tim SM, lalu mengganti isi tabel pola_koleksi.
 */
class ImporPola extends Command
{
    protected $signature = 'impor:pola {file : Lokasi file hasil clustering (.xlsx)}';
    protected $description = 'Impor hasil pengelompokan pola koleksi dari file Excel tim SM';

    public function handle(): int
    {
        $path = $this->argument('file');
        if (!is_file($path)) { $this->error("File tidak ditemukan: $path"); return self::FAILURE; }

        try {
            $buku = X::muat($path);
            $ring = X::lembar($buku, 'Ringkasan');
            $idx = array_flip(array_map(fn ($h) => trim((string) $h), $ring[0] ?? []));
            foreach (['Cluster_Ensemble', 'Jumlah_Perpustakaan', 'Rata2_Anggota', 'Rata2_Judul', 'Median_Judul', 'Jumlah_Outlier'] as $w) {
                if (!isset($idx[$w])) throw new \RuntimeException("Kolom $w tidak ditemukan pada sheet Ringkasan.");
            }

            $persen0 = [];
            if ($buku->getSheetByName('Hasil')) {
                $hasil = X::lembar($buku, 'Hasil');
                $h = array_flip(array_map(fn ($x) => trim((string) $x), $hasil[0] ?? []));
                if (isset($h['Cluster'], $h['Persen 0'])) {
                    foreach (array_slice($hasil, 1) as $b) {
                        if (is_numeric($b[$h['Cluster']] ?? null)) $persen0[(int) $b[$h['Cluster']]] = (float) ($b[$h['Persen 0']] ?? 0);
                    }
                }
            }
        } catch (\Throwable $e) {
            $this->error($e->getMessage());
            return self::FAILURE;
        }

        $data = [];
        foreach (array_slice($ring, 1) as $b) {
            if (!is_numeric($b[$idx['Cluster_Ensemble']] ?? null)) continue;
            $data[] = [
                'cluster' => (int) $b[$idx['Cluster_Ensemble']], 'jumlah' => (int) $b[$idx['Jumlah_Perpustakaan']],
                'anggota' => (float) $b[$idx['Rata2_Anggota']], 'judul' => (float) $b[$idx['Rata2_Judul']],
                'median' => (float) $b[$idx['Median_Judul']], 'outlier' => (int) $b[$idx['Jumlah_Outlier']],
            ];
        }
        if (!$data) { $this->error('Sheet Ringkasan kosong.'); return self::FAILURE; }
        usort($data, fn ($a, $b) => $b['judul'] <=> $a['judul']); // kelompok A = koleksi terbesar
        $fmt = fn ($n) => number_format($n, 0, ',', '.');

        DB::transaction(function () use ($data, $persen0, $fmt) {
            PolaKoleksi::query()->delete();
            foreach ($data as $i => $d) {
                $level = $d['judul'] > 2000 ? 'sangat besar' : ($d['judul'] > 600 ? 'sedang' : 'kecil');
                $angg = $d['anggota'] > 500 ? 'banyak' : 'sedikit';

                // Bahasa biasa untuk admin dinas: tanpa istilah teknis (cluster, outlier, median)
                $catatan = [];
                if ($d['outlier'] > 0) {
                    $catatan[] = "{$d['outlier']} perpustakaan di kelompok ini angkanya jauh berbeda dari yang lain (terlalu besar atau terlalu kecil).";
                }
                if (isset($persen0[$d['cluster']]) && round($persen0[$d['cluster']] * 100) > 0) {
                    $catatan[] = 'Sekitar ' . round($persen0[$d['cluster']] * 100) . '% isian datanya masih 0, mungkin belum diisi.';
                }
                PolaKoleksi::create([
                    'kelompok' => 'Kelompok ' . chr(65 + $i) . ': koleksi ' . $level,
                    'ciri' => "Rata-rata sekitar {$fmt($d['judul'])} judul buku dan {$fmt($d['anggota'])} anggota per perpustakaan (anggota tergolong $angg).",
                    'jumlah_perpustakaan' => $d['jumlah'],
                    'catatan' => $catatan ? implode(' ', $catatan) : null,
                ]);
            }
        });

        X::arsipkan($path);
        $this->info('Pola koleksi diperbarui: ' . count($data) . ' kelompok. Salinan file Excel tersimpan di storage/app/impor.');
        return self::SUCCESS;
    }
}