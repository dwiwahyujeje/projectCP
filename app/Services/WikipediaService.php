<?php

namespace App\Services;

use App\Models\Perpustakaan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Ringkasan Wikipedia Indonesia untuk halaman detail perpustakaan.
 *  - khusus : halaman Wikipedia perpustakaan itu sendiri. Kalau tidak ada, dipakai Perpustakaan Kota Samarinda
 *             (halaman Wikipedia-nya, atau teks cadangan di config/wikipedia.php).
 *  - umum   : informasi umum tentang perpustakaan (sesuai jenis, atau halaman "Perpustakaan").
 * Gagal koneksi tidak pernah membuat halaman error; hasilnya jatuh ke teks cadangan.
 */
class WikipediaService
{
    public function untuk(Perpustakaan $p): array
    {
        $khusus = $this->cari([$p->nama]);
        $cadangan = false;
        if (!$khusus) {
            $cadangan = true;
            $khusus = $this->cari([config('wikipedia.cadangan.judul_wikipedia')]) ?? $this->teksCadangan();
        }

        $judulUmum = array_merge(config('wikipedia.umum_per_jenis')[$p->jenis] ?? [], [config('wikipedia.halaman_umum')]);

        return ['khusus' => $khusus, 'cadangan' => $cadangan, 'umum' => $this->cari($judulUmum)];
    }

    /** Coba judul satu per satu; yang pertama ditemukan dipakai. */
    private function cari(array $daftarJudul): ?array
    {
        foreach ($daftarJudul as $judul) {
            if (!is_string($judul) || trim($judul) === '') continue;
            if ($hasil = $this->ringkasan($judul)) return $hasil;
        }
        return null;
    }

    private function ringkasan(string $judul): ?array
    {
        if (!config('wikipedia.aktif') || app()->runningUnitTests()) return null;

        $kunci = 'wikipedia.' . config('wikipedia.bahasa') . '.' . md5(mb_strtolower($judul));
        $simpan = Cache::get($kunci);
        if ($simpan === null) {
            $simpan = $this->ambil($judul);
            Cache::put($kunci, $simpan, now()->addMinutes($simpan['ttl']));
        }
        return ($simpan['ok'] ?? false) ? $simpan : null;
    }

    private function ambil(string $judul): array
    {
        $lama = (int) config('wikipedia.cache_menit');
        try {
            $res = Http::timeout(4)->connectTimeout(2)->acceptJson()
                ->withHeaders(['User-Agent' => 'pendataan-perpus/1.0 (Dinas Perpustakaan dan Kearsipan Kota Samarinda)'])
                ->get('https://' . config('wikipedia.bahasa') . '.wikipedia.org/api/rest_v1/page/summary/' . rawurlencode(str_replace(' ', '_', $judul)));
        } catch (\Throwable $e) {
            return ['ok' => false, 'ttl' => 10]; // koneksi gagal: coba lagi 10 menit lagi
        }

        if ($res->status() === 404) return ['ok' => false, 'ttl' => 60 * 24]; // halaman memang tidak ada
        if (!$res->successful()) return ['ok' => false, 'ttl' => 10];

        $d = $res->json();
        // Halaman disambiguasi atau kosong tidak dipakai
        if (($d['type'] ?? '') !== 'standard' || blank($d['extract'] ?? null)) return ['ok' => false, 'ttl' => 60 * 24];

        return [
            'ok' => true, 'ttl' => $lama,
            'judul' => $d['title'] ?? $judul,
            'isi' => $d['extract'],
            'url' => $d['content_urls']['desktop']['page'] ?? null,
            'lokal' => false,
        ];
    }

    private function teksCadangan(): array
    {
        return [
            'ok' => true,
            'judul' => config('wikipedia.cadangan.judul'),
            'isi' => config('wikipedia.cadangan.isi'),
            'url' => config('wikipedia.cadangan.url'),
            'lokal' => true,
        ];
    }
}
