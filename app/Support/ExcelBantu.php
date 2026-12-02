<?php

namespace App\Support;

use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

class ExcelBantu
{
    public static function muat(string $path): Spreadsheet
    {
        $reader = IOFactory::createReaderForFile($path);
        $reader->setReadDataOnly(true);
        return $reader->load($path);
    }

    public static function lembar(Spreadsheet $buku, string $nama): array
    {
        $s = $buku->getSheetByName($nama);
        if (!$s) throw new \RuntimeException("Sheet \"$nama\" tidak ditemukan. Pastikan file yang dipilih sudah benar.");
        return $s->toArray(null, true, false, false);
    }

    public static function teks($v): ?string
    {
        $t = trim((string) $v);
        return ($t === '' || $t === '-' || $t === '0') ? null : $t;
    }

    // Mengambil angka dari isian campur teks, misalnya "1266 Judul" menjadi 1266
    public static function bilangan($v): int
    {
        if (is_numeric($v)) return (int) round((float) $v);
        return (int) preg_replace('/\D+/', '', (string) $v);
    }

    public static function desimal($v): ?float
    {
        if ($v === null || $v === '') return null;
        if (is_numeric($v)) return round((float) $v, 6);
        $t = str_replace(',', '.', preg_replace('/[^0-9,.\-]/', '', (string) $v));
        return is_numeric($t) ? round((float) $t, 6) : null;
    }

    public static function akreditasi($v): ?string
    {
        $t = strtoupper(trim((string) $v));
        if (in_array($t, ['A', 'B', 'C'], true)) return $t;
        return str_contains($t, 'BELUM') ? 'Belum Terakreditasi' : null;
    }

    // Simpan salinan file Excel asli sebagai arsip
    public static function arsipkan(string $path): void
    {
        $tujuan = storage_path('app/impor');
        if (!is_dir($tujuan)) mkdir($tujuan, 0777, true);
        copy($path, $tujuan . '/' . now()->format('Ymd_His') . '_' . preg_replace('/[^A-Za-z0-9._-]/', '_', basename($path)));
    }
}
