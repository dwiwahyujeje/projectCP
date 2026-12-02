<?php

namespace App\Console\Commands;

use App\Http\Controllers\PerpustakaanController;
use App\Models\Perpustakaan;
use App\Support\ExcelBantu as X;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Perintah untuk pembuat aplikasi (bukan admin dinas):
 *   php artisan impor:perpustakaan "D:\lokasi\Database Pendataan Perpustakaan.xlsx"
 * Data TIDAK ditulis di kode. Excel tetap menjadi sumber, isinya dibaca lalu dimasukkan ke database.
 * Boleh dijalankan ulang: nama + kecamatan yang sama diperbarui, data terverifikasi tidak ditimpa.
 */
class ImporPerpustakaan extends Command
{
    protected $signature = 'impor:perpustakaan {file : Lokasi file Excel (.xlsx)} {--pengelola : Ikutkan nama kepala perpustakaan (data pribadi)}';
    protected $description = 'Impor data perpustakaan dari file Excel (sheet DABASE)';

    // Posisi kolom (mulai dari 0) pada sheet DABASE
    const KOL = ['nama' => 2, 'jenis' => 3, 'kecamatan' => 4, 'kelurahan' => 5, 'alamat' => 6, 'lat' => 8, 'lng' => 9,
                 'kepala' => 11, 'anggota' => 31, 'judul' => 34, 'akreditasi' => 70];
    const BARIS_DATA_PERTAMA = 7; // nomor baris Excel tempat data dimulai
    const LAT = [-1.0, 0.0];      // batas kasar wilayah Samarinda untuk menyaring koordinat salah ketik
    const LNG = [116.8, 117.6];

    public function handle(): int
    {
        $path = $this->argument('file');
        if (!is_file($path)) { $this->error("File tidak ditemukan: $path"); return self::FAILURE; }
        try {
            $baris = X::lembar(X::muat($path), 'DABASE');
        } catch (\Throwable $e) {
            $this->error($e->getMessage());
            return self::FAILURE;
        }

        $k = self::KOL;
        $baru = $ubah = $tanpaKoordinat = $koordinatAneh = $ganda = $dilindungi = 0;
        $sudah = [];

        DB::transaction(function () use ($baris, $k, &$baru, &$ubah, &$tanpaKoordinat, &$koordinatAneh, &$ganda, &$dilindungi, &$sudah) {
            foreach ($baris as $i => $b) {
                if ($i < self::BARIS_DATA_PERTAMA - 1) continue;
                $nama = X::teks($b[$k['nama']] ?? null);
                $jenis = trim((string) ($b[$k['jenis']] ?? ''));
                if (!$nama || !in_array($jenis, PerpustakaanController::JENIS, true)) continue; // lewati baris kosong/judul
                $kec = X::teks($b[$k['kecamatan']] ?? null) ?? '-';

                $kunci = mb_strtolower($nama . '|' . $kec);
                if (isset($sudah[$kunci])) { $ganda++; continue; }
                $sudah[$kunci] = true;

                $lat = X::desimal($b[$k['lat']] ?? null);
                $lng = X::desimal($b[$k['lng']] ?? null);
                if ($lat === null || $lng === null) {
                    $lat = $lng = null; $tanpaKoordinat++;
                } elseif ($lat < self::LAT[0] || $lat > self::LAT[1] || $lng < self::LNG[0] || $lng > self::LNG[1]) {
                    $lat = $lng = null; $koordinatAneh++;
                }

                $p = Perpustakaan::firstOrNew(['nama' => $nama, 'kecamatan' => $kec]);
                if ($p->exists && $p->terverifikasi) { $dilindungi++; continue; }
                $p->exists ? $ubah++ : $baru++;
                $p->forceFill([
                    'jenis' => $jenis,
                    'kelurahan' => X::teks($b[$k['kelurahan']] ?? null),
                    'alamat' => X::teks($b[$k['alamat']] ?? null) ?? '-',
                    'latitude' => $lat, 'longitude' => $lng,
                    'jumlah_koleksi' => X::bilangan($b[$k['judul']] ?? 0),
                    'jumlah_anggota' => X::bilangan($b[$k['anggota']] ?? 0),
                    'akreditasi' => X::akreditasi($b[$k['akreditasi']] ?? null),
                    'nama_pengelola' => $this->option('pengelola') ? (X::teks($b[$k['kepala']] ?? null) ?? '-') : '-',
                ])->save();
            }
        });

        X::arsipkan($path);
        $this->info("Selesai: $baru perpustakaan baru, $ubah diperbarui, $dilindungi terverifikasi dibiarkan.");
        $this->line("$tanpaKoordinat tanpa koordinat, $koordinatAneh koordinat di luar wilayah Samarinda diabaikan, $ganda baris ganda dilewati.");
        $this->line('Salinan file Excel tersimpan di storage/app/impor.');
        return self::SUCCESS;
    }
}
