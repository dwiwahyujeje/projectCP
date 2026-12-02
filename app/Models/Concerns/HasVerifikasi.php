<?php

namespace App\Models\Concerns;

use App\Models\User;
use App\Models\VerifikasiLog;
use DomainException;
use Illuminate\Support\Facades\DB;

/** Alur verifikasi perpustakaan: kelengkapan dihitung otomatis, status diputuskan lewat aksi di bawah. */
trait HasVerifikasi
{
    public function verifikasiLogs() { return $this->hasMany(VerifikasiLog::class, 'perpustakaan_id')->latest(); }
    public function verifikator() { return $this->belongsTo(User::class, 'diverifikasi_oleh'); }

    /** [label => true/false] dihitung langsung dari data (tidak disimpan, jadi tidak pernah basi). */
    public function checklistKelengkapan(): array
    {
        $h = [];
        foreach (config('verifikasi.fields', []) as $label => $kolom) {
            $h[$label] = collect((array) $kolom)->every(fn ($k) => filled($this->getAttribute($k)));
        }
        foreach (config('verifikasi.positive', []) as $label => $kolom) {
            $h[$label] = (float) $this->getAttribute($kolom) > 0;
        }
        return $h;
    }

    public function persenKelengkapan(): int
    {
        $c = $this->checklistKelengkapan();
        return $c ? (int) round(count(array_filter($c)) / count($c) * 100) : 0;
    }

    public function isLengkap(): bool { return $this->persenKelengkapan() === 100; }
    public function bisaDiajukan(): bool { return in_array($this->status_verifikasi, ['draft', 'perlu_revisi']) && $this->isLengkap(); }
    public function bisaDiverifikasi(): bool { return $this->status_verifikasi === 'diajukan' && $this->isLengkap(); }
    /** Data dikunci untuk pengelola selama diperiksa admin dinas. */
    public function isTerkunci(): bool { return $this->status_verifikasi === 'diajukan'; }

    public function statusLabel(): string
    {
        return ['draft' => 'Belum diajukan', 'diajukan' => 'Menunggu verifikasi', 'perlu_revisi' => 'Perlu revisi', 'terverifikasi' => 'Terverifikasi'][$this->status_verifikasi] ?? '-';
    }

    /** Kelas CSS tambahan untuk <span class="status ...">. */
    public function statusKelas(): string
    {
        return ['diajukan' => 'tunggu', 'perlu_revisi' => 'mati', 'terverifikasi' => 'ok'][$this->status_verifikasi] ?? '';
    }

    public function ajukan(User $user): void
    {
        $this->transisi($user, 'ajukan', 'diajukan', fn () => $this->bisaDiajukan(),
            'Data belum lengkap atau statusnya tidak memungkinkan untuk diajukan.',
            ['diajukan_at' => now(), 'catatan_verifikasi' => null]);
    }

    public function setujui(User $user): void
    {
        $this->transisi($user, 'verifikasi', 'terverifikasi', fn () => $this->bisaDiverifikasi(),
            'Tidak bisa diverifikasi: data belum lengkap atau belum diajukan oleh perpustakaan.',
            ['diverifikasi_at' => now(), 'diverifikasi_oleh' => $user->id, 'catatan_verifikasi' => null]);
    }

    /** Mengembalikan pengajuan (atau membatalkan verifikasi) ke perpustakaan, wajib dengan catatan. */
    public function tolak(User $user, string $catatan): void
    {
        if (trim($catatan) === '') throw new DomainException('Catatan wajib diisi.');
        $this->transisi($user, 'tolak', 'perlu_revisi', fn () => in_array($this->status_verifikasi, ['diajukan', 'terverifikasi']),
            'Hanya data yang sedang diajukan atau sudah terverifikasi yang bisa dikembalikan.',
            ['catatan_verifikasi' => $catatan, 'diverifikasi_at' => null, 'diverifikasi_oleh' => null], $catatan);
    }

    private function transisi(User $user, string $aksi, string $baru, callable $syarat, string $pesan, array $extra, ?string $catatan = null): void
    {
        DB::transaction(function () use ($user, $aksi, $baru, $syarat, $pesan, $extra, $catatan) {
            $this->refresh(); // cegah klik ganda / data basi
            if (!$syarat()) throw new DomainException($pesan);
            $lama = $this->status_verifikasi;
            $this->forceFill(['status_verifikasi' => $baru, 'terverifikasi' => $baru === 'terverifikasi'] + $extra)->save();
            VerifikasiLog::create([
                'perpustakaan_id' => $this->getKey(), 'user_id' => $user->id, 'aksi' => $aksi,
                'status_sebelum' => $lama, 'status_sesudah' => $baru, 'catatan' => $catatan,
            ]);
        });
    }
}
