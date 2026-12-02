<?php

namespace App\Models;

use App\Models\Concerns\HasVerifikasi;
use Illuminate\Database\Eloquent\Model;

class Perpustakaan extends Model
{
    use HasVerifikasi;

    const MAKS_AKUN = 2; // kepala perpustakaan dan pustakawan
    const FOLDER_FOTO = 'foto-perpus'; // di dalam folder public

    // Pilihan fasilitas (dipakai form, halaman detail, dan Excel)
    const PENGOLAHAN = [
        'belum' => 'Belum diolah (belum ada pelabelan atau aplikasi)',
        'pelabelan' => 'Pelabelan (nomor klasifikasi dan label buku)',
        'aplikasi' => 'Memakai aplikasi perpustakaan',
    ];
    const PENCAHAYAAN = [
        'kurang' => 'Kurang (perlu lampu tambahan untuk membaca)',
        'cukup' => 'Cukup',
        'baik' => 'Baik (terang dan nyaman)',
    ];

    protected $table = 'perpustakaan';

    protected $fillable = ['nama', 'jenis', 'kecamatan', 'kelurahan', 'alamat', 'latitude', 'longitude', 'jumlah_koleksi', 'jumlah_anggota', 'akreditasi',
        'kategori_koleksi', 'jumlah_komputer', 'nama_pengelola', 'kontak_pengelola', 'link_berkas', 'foto',
        'komputer_berfungsi', 'akses_internet', 'pengolahan_buku', 'nama_aplikasi', 'pencahayaan', 'catatan_fasilitas'];

    protected $casts = ['akses_internet' => 'boolean'];

    public function pengelola()
    {
        return $this->hasMany(User::class, 'perpustakaan_id');
    }

    // Penyaring bersama: dipakai daftar data admin dan unduhan Excel supaya hasilnya selalu sama
    public function scopeSaring($q, array $f)
    {
        return $q
            ->when(!empty($f['q']), fn ($x) => $x->where(fn ($y) => $y->where('nama', 'like', '%' . $f['q'] . '%')->orWhere('nama_pengelola', 'like', '%' . $f['q'] . '%')))
            ->when(!empty($f['jenis']), fn ($x) => $x->where('jenis', $f['jenis']))
            ->when(!empty($f['kecamatan']), fn ($x) => $x->where('kecamatan', $f['kecamatan']))
            ->when(!empty($f['status']), fn ($x) => $x->where('status_verifikasi', $f['status']));
    }

    // Alamat foto untuk ditampilkan. Selalu terisi: foto unggahan, atau gambar sekolah bawaan.
    public function getFotoUrlAttribute(): string
    {
        if ($this->foto && is_file(public_path(self::FOLDER_FOTO . '/' . $this->foto))) {
            return asset(self::FOLDER_FOTO . '/' . $this->foto);
        }
        return asset('img/default-sekolah.svg');
    }

    public function getPunyaFotoAttribute(): bool
    {
        return (bool) ($this->foto && is_file(public_path(self::FOLDER_FOTO . '/' . $this->foto)));
    }

    // Teks fasilitas yang mudah dibaca. Data lama (sebelum ada rincian) tetap tampil wajar.
    public function getKomputerTeksAttribute(): ?string
    {
        if (!$this->jumlah_komputer) return null;
        $t = $this->jumlah_komputer . ' unit';
        if ($this->komputer_berfungsi !== null) $t .= ', ' . $this->komputer_berfungsi . ' berfungsi';
        if ($this->akses_internet) $t .= ', ada internet';
        return $t;
    }

    public function getPengolahanTeksAttribute(): string
    {
        if ($this->pengolahan_buku && isset(self::PENGOLAHAN[$this->pengolahan_buku])) {
            $t = self::PENGOLAHAN[$this->pengolahan_buku];
            return ($this->pengolahan_buku === 'aplikasi' && $this->nama_aplikasi) ? $t . ': ' . $this->nama_aplikasi : $t;
        }
        return $this->aplikasi_pengolahan ? 'Memakai aplikasi atau pelabelan' : 'Belum memakai aplikasi';
    }

    public function getPencahayaanTeksAttribute(): string
    {
        if ($this->pencahayaan && isset(self::PENCAHAYAAN[$this->pencahayaan])) return self::PENCAHAYAAN[$this->pencahayaan];
        return $this->pencahayaan_memadai ? 'Memadai' : 'Belum memadai';
    }

    // Admin dinas boleh mengubah semua data; pengelola hanya data perpustakaannya sendiri
    public function bolehDiubahOleh($u): bool
    {
        return $u && ($u->peran === 'admin_dinas' || ($u->peran === 'admin_perpus' && (int) $u->perpustakaan_id === (int) $this->id));
    }
}
