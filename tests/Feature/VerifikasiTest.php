<?php

namespace Tests\Feature;

use App\Models\Perpustakaan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Menguji alur verifikasi: draft -> diajukan -> terverifikasi / perlu_revisi, plus hak akses. */
class VerifikasiTest extends TestCase
{
    use RefreshDatabase;

    private function perpus(array $ubah = []): Perpustakaan
    {
        return Perpustakaan::create($ubah + [
            'nama' => 'SDN 001 Contoh', 'jenis' => 'Perpustakaan Sekolah', 'kecamatan' => 'Samarinda Ulu', 'alamat' => 'Jl. Contoh No. 1',
            'latitude' => -0.5, 'longitude' => 117.15, 'jumlah_koleksi' => 1200, 'jumlah_komputer' => 0,
            'nama_pengelola' => 'Bu Contoh', 'kontak_pengelola' => '081234567890', 'foto' => 'p1.jpg',
        ]);
    }

    private function akun(string $peran, ?int $perpusId = null): User
    {
        return User::forceCreate(['name' => $peran . rand(1, 9999), 'email' => uniqid() . '@t.test', 'password' => bcrypt('rahasia123'),
            'peran' => $peran, 'perpustakaan_id' => $perpusId, 'aktif' => true, 'wajib_ganti_sandi' => false]);
    }

    public function test_admin_tidak_bisa_verifikasi_data_yang_belum_diajukan_atau_belum_lengkap(): void
    {
        $admin = $this->akun('admin_dinas');
        $kosong = $this->perpus(['nama' => 'Kosong', 'foto' => null, 'latitude' => null, 'longitude' => null, 'kontak_pengelola' => null, 'jumlah_koleksi' => 0]);
        $kosong->forceFill(['status_verifikasi' => 'diajukan'])->save(); // dipaksa diajukan, tetap harus ditolak karena tidak lengkap
        $this->actingAs($admin)->post(route('verifikasi.setujui', $kosong))->assertSessionHas('galat');
        $this->assertSame('diajukan', $kosong->fresh()->status_verifikasi);

        $draft = $this->perpus(['nama' => 'Draft Lengkap']);
        $this->actingAs($admin)->post(route('verifikasi.setujui', $draft))->assertSessionHas('galat');
        $this->assertSame('draft', $draft->fresh()->status_verifikasi);
    }

    public function test_pengelola_ajukan_lalu_admin_verifikasi_dan_data_terkunci_saat_diajukan(): void
    {
        $p = $this->perpus();
        $admin = $this->akun('admin_dinas');
        $pengelola = $this->akun('admin_perpus', $p->id);

        $this->actingAs($pengelola)->post(route('saya.ajukan'))->assertSessionHas('info');
        $this->assertSame('diajukan', $p->fresh()->status_verifikasi);
        $this->actingAs($pengelola)->get(route('perpustakaan.edit', $p))->assertStatus(403); // dikunci

        $this->actingAs($admin)->post(route('verifikasi.setujui', $p))->assertRedirect(route('verifikasi.index'));
        $p->refresh();
        $this->assertSame('terverifikasi', $p->status_verifikasi);
        $this->assertTrue((bool) $p->terverifikasi); // kolom lama untuk halaman publik tetap sinkron
        $this->assertSame(['ajukan', 'verifikasi'], $p->verifikasiLogs()->orderBy('id')->pluck('aksi')->all());
    }

    public function test_pengelola_tidak_bisa_ajukan_jika_belum_lengkap(): void
    {
        $p = $this->perpus(['foto' => null]);
        $this->actingAs($this->akun('admin_perpus', $p->id))->post(route('saya.ajukan'))->assertSessionHas('galat');
        $this->assertSame('draft', $p->fresh()->status_verifikasi);
    }

    public function test_tolak_wajib_catatan_dan_pengelola_bisa_mengajukan_ulang(): void
    {
        $p = $this->perpus();
        $admin = $this->akun('admin_dinas');
        $pengelola = $this->akun('admin_perpus', $p->id);
        $this->actingAs($pengelola)->post(route('saya.ajukan'));

        $this->actingAs($admin)->post(route('verifikasi.tolak', $p), ['catatan' => ''])->assertSessionHasErrors('catatan');
        $this->assertSame('diajukan', $p->fresh()->status_verifikasi);

        $this->actingAs($admin)->post(route('verifikasi.tolak', $p), ['catatan' => 'Foto kurang jelas']);
        $this->assertSame('perlu_revisi', $p->fresh()->status_verifikasi);
        $this->actingAs($pengelola)->get(route('saya'))->assertOk()->assertSee('Foto kurang jelas');

        $this->actingAs($pengelola)->post(route('saya.ajukan'));
        $this->assertSame('diajukan', $p->fresh()->status_verifikasi);
    }

    public function test_pengelola_mengubah_data_terverifikasi_kembali_ke_draft(): void
    {
        $p = $this->perpus();
        $pengelola = $this->akun('admin_perpus', $p->id);
        $p->forceFill(['status_verifikasi' => 'terverifikasi', 'terverifikasi' => true])->save();

        $this->actingAs($pengelola)->put(route('perpustakaan.update', $p), [
            'nama' => $p->nama, 'jenis' => $p->jenis, 'kecamatan' => $p->kecamatan, 'alamat' => 'Jl. Baru No. 2',
            'jumlah_koleksi' => 1200, 'jumlah_komputer' => 0, 'nama_pengelola' => 'Bu Contoh', 'kontak_pengelola' => '081234567890',
        ])->assertRedirect();
        $p->refresh();
        $this->assertSame('draft', $p->status_verifikasi);
        $this->assertFalse((bool) $p->terverifikasi);
    }

    public function test_hak_akses_dan_halaman_tampil(): void
    {
        $a = $this->perpus();
        $b = $this->perpus(['nama' => 'Perpus B']);
        $admin = $this->akun('admin_dinas');
        $pengelolaA = $this->akun('admin_perpus', $a->id);

        $this->actingAs($pengelolaA)->get(route('verifikasi.index'))->assertStatus(403);
        $this->actingAs($pengelolaA)->post(route('verifikasi.setujui', $a))->assertStatus(403);
        $this->actingAs($pengelolaA)->get(route('perpustakaan.edit', $b))->assertStatus(403); // bukan perpustakaannya

        foreach ([route('verifikasi.index'), route('verifikasi.index', ['status' => 'draft', 'q' => 'Perpus']), route('verifikasi.show', $a), route('rekap'), route('akun'), route('perpustakaan.show', $a)] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
        $this->actingAs($pengelolaA)->get(route('saya'))->assertOk()->assertSee('Ajukan verifikasi');
    }
}
