<?php

namespace App\Support;

use App\Models\Perpustakaan;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/** Membuat file Excel rekap: lembar data lengkap, rekap per jenis, rekap per kecamatan, dan keterangan unduhan. */
class RekapExcel
{
    public static function buat(Collection $data, array $filter = []): Spreadsheet
    {
        $buku = new Spreadsheet();
        $buku->getProperties()->setCreator('Dinas Perpustakaan dan Kearsipan Kota Samarinda')->setTitle('Rekap Data Perpustakaan Binaan');
        $int = fn ($v) => $v === null ? null : (int) $v;

        // ---- Lembar 1: data lengkap ----
        $baris = [['No', 'Nama perpustakaan', 'Jenis', 'Kecamatan', 'Kelurahan', 'Alamat', 'Latitude', 'Longitude', 'Akreditasi',
            'Jumlah judul koleksi', 'Jumlah anggota', 'Kategori koleksi', 'Jumlah komputer', 'Komputer berfungsi', 'Akses internet',
            'Pengolahan buku', 'Nama aplikasi', 'Pencahayaan ruang baca', 'Catatan fasilitas', 'Nama pengelola', 'Kontak pengelola',
            'Status verifikasi', 'Kelengkapan data (%)', 'Terakhir diperbarui']];
        foreach ($data->values() as $i => $p) {
            $baris[] = [
                $i + 1, $p->nama, $p->jenis, $p->kecamatan, $p->kelurahan, $p->alamat,
                $p->latitude === null ? null : (float) $p->latitude, $p->longitude === null ? null : (float) $p->longitude, $p->akreditasi,
                (int) $p->jumlah_koleksi, (int) $p->jumlah_anggota, $p->kategori_koleksi, (int) $p->jumlah_komputer, $int($p->komputer_berfungsi),
                $p->akses_internet ? 'Ya' : 'Tidak',
                Perpustakaan::PENGOLAHAN[$p->pengolahan_buku] ?? ($p->aplikasi_pengolahan ? 'Aplikasi atau pelabelan' : 'Belum memakai aplikasi'),
                $p->nama_aplikasi,
                Perpustakaan::PENCAHAYAAN[$p->pencahayaan] ?? ($p->pencahayaan_memadai ? 'Memadai' : 'Belum memadai'),
                $p->catatan_fasilitas, $p->nama_pengelola, $p->kontak_pengelola,
                $p->statusLabel(), $p->persenKelengkapan(), optional($p->updated_at)->format('d-m-Y H:i'),
            ];
        }
        $s = $buku->getActiveSheet();
        $s->setTitle('Data Perpustakaan');
        self::tulis($s, $baris);

        // ---- Lembar 2: per jenis ----
        $perJenis = [['Jenis', 'Jumlah perpustakaan', 'Total judul koleksi', 'Rata-rata judul', '1.000 judul atau lebih', 'Memakai aplikasi atau pelabelan']];
        foreach ($data->groupBy('jenis')->sortKeys() as $jenis => $g) {
            $perJenis[] = [$jenis, $g->count(), (int) $g->sum('jumlah_koleksi'), (int) round($g->avg('jumlah_koleksi')),
                $g->filter(fn ($p) => $p->jumlah_koleksi >= 1000)->count(), $g->filter(fn ($p) => $p->aplikasi_pengolahan)->count()];
        }
        $s2 = $buku->createSheet();
        $s2->setTitle('Rekap per Jenis');
        self::tulis($s2, $perJenis);

        // ---- Lembar 3: per kecamatan ----
        $perKec = [['Kecamatan', 'Jumlah perpustakaan', 'Total judul koleksi']];
        foreach ($data->groupBy('kecamatan')->sortKeys() as $kec => $g) {
            $perKec[] = [$kec, $g->count(), (int) $g->sum('jumlah_koleksi')];
        }
        $s3 = $buku->createSheet();
        $s3->setTitle('Rekap per Kecamatan');
        self::tulis($s3, $perKec);

        // ---- Lembar 4: keterangan ----
        $nama = ['draft' => 'Belum diajukan', 'diajukan' => 'Menunggu verifikasi', 'perlu_revisi' => 'Perlu revisi', 'terverifikasi' => 'Terverifikasi'];
        $ket = [['Keterangan', 'Isi'],
            ['Diunduh pada', now()->format('d-m-Y H:i')],
            ['Jumlah perpustakaan dalam file', $data->count()],
            ['Penyaring: kata kunci', $filter['q'] ?? 'semua'],
            ['Penyaring: jenis', $filter['jenis'] ?? 'semua'],
            ['Penyaring: kecamatan', $filter['kecamatan'] ?? 'semua'],
            ['Penyaring: status verifikasi', isset($filter['status']) ? ($nama[$filter['status']] ?? $filter['status']) : 'semua'],
        ];
        $s4 = $buku->createSheet();
        $s4->setTitle('Keterangan');
        self::tulis($s4, $ket);

        $buku->setActiveSheetIndex(0);
        return $buku;
    }

    /** Menulis baris (baris pertama = judul kolom) dengan tipe sel yang benar: angka tetap angka, nomor telepon tetap teks. */
    private static function tulis(Worksheet $s, array $baris): void
    {
        foreach ($baris as $r => $isi) {
            foreach (array_values($isi) as $c => $v) {
                if ($v === null || $v === '') continue;
                $sel = Coordinate::stringFromColumnIndex($c + 1) . ($r + 1);
                if (is_int($v) || is_float($v)) $s->setCellValueExplicit($sel, $v, DataType::TYPE_NUMERIC);
                else $s->setCellValueExplicit($sel, (string) $v, DataType::TYPE_STRING);
            }
        }

        $jumlahKolom = count($baris[0]);
        $akhir = Coordinate::stringFromColumnIndex($jumlahKolom);
        $kepala = $s->getStyle('A1:' . $akhir . '1');
        $kepala->getFont()->setBold(true);
        $kepala->getFont()->getColor()->setRGB('FFFFFF');
        $kepala->getFill()->setFillType(Fill::FILL_SOLID);
        $kepala->getFill()->getStartColor()->setRGB('4F6B2D');
        $kepala->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
        for ($i = 1; $i <= $jumlahKolom; $i++) $s->getColumnDimensionByColumn($i)->setAutoSize(true);
        $s->freezePane('A2');
        $s->setAutoFilter('A1:' . $akhir . max(1, count($baris)));
    }
}
