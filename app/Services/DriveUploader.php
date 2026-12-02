<?php

namespace App\Services;

use App\Models\Perpustakaan;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;

/**
 * Mengirim berkas ke Google Drive lewat Apps Script (Code.gs).
 * Atur APPS_SCRIPT_URL di .env. Mengembalikan link berkas, atau null bila gagal.
 */
class DriveUploader
{
    public static function kirim(UploadedFile $file, Perpustakaan $p): ?string
    {
        $url = env('APPS_SCRIPT_URL');
        if (!$url) return null;

        $paket = json_encode([
            'nama' => $p->nama, 'alamat' => $p->alamat, 'kecamatan' => $p->kecamatan,
            'pengelola' => $p->nama_pengelola, 'jumlahKoleksi' => $p->jumlah_koleksi,
            'fileName' => $file->getClientOriginalName(), 'fileType' => $file->getMimeType(),
            'fileData' => base64_encode(file_get_contents($file->getRealPath())),
        ]);

        try {
            $res = Http::timeout(60)
                ->when(app()->isLocal(), fn ($h) => $h->withoutVerifying()) // hanya untuk laptop (XAMPP)
                ->withBody($paket, 'text/plain;charset=utf-8')
                ->post($url);
            return $res->json('status') === 'ok' ? $res->json('link') : null;
        } catch (\Throwable $e) {
            report($e);
            return null;
        }
    }
}
