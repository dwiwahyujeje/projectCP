<?php

namespace Tests\Feature;

use App\Models\Perpustakaan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Menguji alur navigasi publik/admin, fasilitas rinci, ganti sandi, dan unduh Excel. */
class NavigasiTest extends TestCase
{
    use RefreshDatabase;

    private function perpus(array $ubah = []): Perpustakaan
    {
        return Perpustakaan::create($ubah + [
            'nama' => 'SDN 001 Contoh', 'jenis' => 'Perpustakaan Sekolah', 'kecamatan' => 'Samarinda Ulu', 'alamat' => 'Jl. Contoh No. 1',
            'latitude' => -0.5, 'longitude' => 117.15, 'jumlah_koleksi' => 1200, 'jumlah_komputer' => 5,
            'nama_pengelola' => 'Bu Contoh', 'kontak_pengelola' => '081234567890', 'foto' => 'p1.jpg',
        ]);
    }

    private function akun(string $peran, ?int $perpusId = null): User
    {
        return User::forceCreate(['name' => $peran . rand(1, 9999), 'email' => uniqid() . '@t.test', 'password' => bcrypt('rahasia123'),
            'peran' => $peran, 'perpustakaan_id' => $perpusId, 'aktif' => true, 'wajib_ganti_sandi' => false]);
    }

    public function test_beranda_data_dan_peta_terbuka_tanpa_login_dan_tidak_sama(): void
    {
        $p = $this->perpus();
        $this->get('/')->assertOk()->assertSee('Lihat data perpustakaan');
        $this->get('/perpustakaan')->assertOk()->assertDontSee('Lihat data perpustakaan')->assertSee('SDN 001 Contoh');
        $this->get(route('peta'))->assertOk()->assertSee('panel-peta', false)->assertDontSee("@yield('konten')", false);
        $this->get(route('perpustakaan.show', $p))->assertOk()->assertSee('Wikipedia')->assertSee('Perpustakaan Kota Samarinda');
    }

    public function test_halaman_admin_butuh_login_dan_hanya_untuk_admin_dinas(): void
    {
        $this->get(route('admin.data'))->assertRedirect(route('login'));
        $this->get(route('perpustakaan.create'))->assertRedirect(route('login'));
        $p = $this->perpus();
        $pengelola = $this->akun('admin_perpus', $p->id);
        foreach (['admin.data', 'admin.peta', 'rekap.unduh'] as $nama) {
            $this->actingAs($pengelola)->get(route($nama))->assertStatus(403);
        }
    }

    public function test_halaman_admin_tetap_memakai_sidebar(): void
    {
        $admin = $this->akun('admin_dinas');
        $p = $this->perpus();
        foreach ([route('admin.data'), route('admin.peta'), route('perpustakaan.create'), route('perpustakaan.edit', $p), route('sandi')] as $url) {
            $this->actingAs($admin)->get($url)->assertOk()->assertSee('sisi-admin');
        }
        // halaman publik tetap memakai bilah atas
        $this->get('/peta')->assertOk()->assertDontSee('sisi-admin');
        $this->actingAs($admin)->get(route('admin.peta'))->assertSee('panel-peta', false)->assertDontSee("@yield('konten')", false);
        $this->actingAs($admin)->get(route('sandi'))->assertSee('Ganti kata sandi')->assertDontSee("@yield('konten')", false);
        $this->actingAs($admin)->get(route('perpustakaan.create'))->assertSee('Identitas perpustakaan');
    }

    public function test_tambah_perpustakaan_kembali_ke_area_admin_dan_fasilitas_tervalidasi(): void
    {
        $admin = $this->akun('admin_dinas');
        $isi = ['nama' => 'Perpus Baru', 'jenis' => 'Perpustakaan Umum', 'kecamatan' => 'Sungai Kunjang', 'alamat' => 'Jl. Baru 2',
            'jumlah_koleksi' => 10, 'jumlah_komputer' => 4, 'nama_pengelola' => 'Pak Baru'];

        // memilih aplikasi tanpa nama aplikasi, dan komputer berfungsi lebih banyak dari total
        $this->actingAs($admin)->post(route('perpustakaan.store'), $isi + ['pengolahan_buku' => 'aplikasi', 'komputer_berfungsi' => 9])
            ->assertSessionHasErrors(['nama_aplikasi', 'komputer_berfungsi']);

        $this->actingAs($admin)->post(route('perpustakaan.store'), $isi + [
            'pengolahan_buku' => 'aplikasi', 'nama_aplikasi' => 'SLiMS', 'komputer_berfungsi' => 3, 'akses_internet' => 1, 'pencahayaan' => 'baik',
        ])->assertRedirect(route('admin.data', ['q' => 'Perpus Baru']));

        $p = Perpustakaan::where('nama', 'Perpus Baru')->firstOrFail();
        $this->assertTrue((bool) $p->aplikasi_pengolahan);   // kolom lama ikut sinkron
        $this->assertTrue((bool) $p->pencahayaan_memadai);
        $this->assertSame('SLiMS', $p->nama_aplikasi);
        $this->assertStringContainsString('3 berfungsi', $p->komputer_teks);
    }

    public function test_ganti_sandi_tetap_di_halaman_yang_sama(): void
    {
        $p = $this->perpus();
        $u = $this->akun('admin_perpus', $p->id);
        $this->actingAs($u)->post(route('sandi.simpan'), ['sandi_lama' => 'rahasia123', 'sandi_baru' => 'baru12345', 'sandi_baru_confirmation' => 'baru12345'])
            ->assertRedirect(route('sandi'))->assertSessionHas('info');
        $this->actingAs($u)->get(route('sandi'))->assertOk();
    }

    public function test_sandi_awal_setelah_diganti_masuk_ke_dashboard(): void
    {
        $admin = $this->akun('admin_dinas');
        $admin->forceFill(['wajib_ganti_sandi' => true])->save();
        $this->actingAs($admin)->post(route('sandi.simpan'), ['sandi_lama' => 'rahasia123', 'sandi_baru' => 'baru12345', 'sandi_baru_confirmation' => 'baru12345'])
            ->assertRedirect(route('verifikasi.index'));
    }

    public function test_unduh_excel_berisi_file_xlsx_dan_mengikuti_penyaring(): void
    {
        $admin = $this->akun('admin_dinas');
        $this->perpus();
        $this->perpus(['nama' => 'SMP Lain', 'jenis' => 'Perpustakaan Umum']);

        $r = $this->actingAs($admin)->get(route('rekap.unduh', ['jenis' => 'Perpustakaan Umum']));
        $r->assertOk();
        $this->assertStringContainsString('spreadsheetml', $r->headers->get('Content-Type'));
        $isi = $r->streamedContent();
        $this->assertStringStartsWith('PK', $isi); // berkas xlsx = zip

        $file = tempnam(sys_get_temp_dir(), 'rekap') . '.xlsx';
        file_put_contents($file, $isi);
        $buku = \PhpOffice\PhpSpreadsheet\IOFactory::load($file);
        $this->assertSame(['Data Perpustakaan', 'Rekap per Jenis', 'Rekap per Kecamatan', 'Keterangan'], $buku->getSheetNames());
        $data = $buku->getSheet(0)->toArray();
        $this->assertCount(2, $data);                 // judul + 1 baris (sudah tersaring)
        $this->assertSame('SMP Lain', $data[1][1]);
        $this->assertSame('081234567890', (string) $data[1][20]); // nomor telepon tetap utuh
        unlink($file);
    }

    public function test_tambah_perpustakaan_sekaligus_membuat_akun_pengelola(): void
    {
        $admin = $this->akun('admin_dinas');
        $isi = ['nama' => 'Perpus Akun', 'jenis' => 'Perpustakaan Umum', 'kecamatan' => 'Palaran', 'alamat' => 'Jl. Akun 1',
            'jumlah_koleksi' => 10, 'jumlah_komputer' => 1, 'nama_pengelola' => 'Bu Akun'];

        // email wajib jika kotak akun dicentang, dan tidak boleh kembar
        $this->actingAs($admin)->post(route('perpustakaan.store'), $isi + ['buat_akun' => 1])->assertSessionHasErrors('akun_email');
        $ada = $this->akun('admin_perpus');
        $this->actingAs($admin)->post(route('perpustakaan.store'), $isi + ['buat_akun' => 1, 'akun_email' => $ada->email])->assertSessionHasErrors('akun_email');
        $this->assertSame(0, Perpustakaan::where('nama', 'Perpus Akun')->count()); // gagal validasi: tidak ada yang tersimpan

        $this->actingAs($admin)->post(route('perpustakaan.store'), $isi + ['buat_akun' => 1, 'akun_email' => 'akun@baru.test'])
            ->assertRedirect(route('akun'))->assertSessionHas('sandi_awal');
        $u = User::where('email', 'akun@baru.test')->firstOrFail();
        $p = Perpustakaan::where('nama', 'Perpus Akun')->firstOrFail();
        $this->assertSame('admin_perpus', $u->peran);
        $this->assertSame($p->id, (int) $u->perpustakaan_id);
        $this->assertTrue((bool) $u->wajib_ganti_sandi);
        $this->assertSame('Bu Akun', $u->name);

        // tanpa centang: hanya perpustakaan yang dibuat
        $this->actingAs($admin)->post(route('perpustakaan.store'), ['nama' => 'Tanpa Akun'] + $isi)->assertRedirect(route('admin.data', ['q' => 'Tanpa Akun']));
        $this->assertSame(1, User::where('peran', 'admin_perpus')->count() - 1); // hanya akun $ada dan akun baru
    }

    public function test_bagian_akun_hanya_tampil_untuk_admin_dinas_saat_tambah_baru(): void
    {
        $p = $this->perpus();
        $admin = $this->akun('admin_dinas');
        $pengelola = $this->akun('admin_perpus', $p->id);
        $this->actingAs($admin)->get(route('perpustakaan.create'))->assertSee('Email akun pengelola');
        $this->actingAs($admin)->get(route('perpustakaan.edit', $p))->assertDontSee('Email akun pengelola');
        $this->actingAs($pengelola)->get(route('perpustakaan.edit', $p))->assertOk()->assertDontSee('Email akun pengelola');
        $this->actingAs($pengelola)->post(route('perpustakaan.store'), ['nama' => 'X'])->assertStatus(403);
    }

    public function test_sidebar_tanpa_situs_dan_ganti_sandi_ada_di_menu_akun(): void
    {
        $admin = $this->akun('admin_dinas');
        $r = $this->actingAs($admin)->get(route('admin.data'))->assertOk();
        $r->assertDontSee('Lihat situs publik')->assertSee('menu-akun', false)->assertSee('Ganti kata sandi');
    }

    public function test_nomor_halaman_memakai_tampilan_sendiri(): void
    {
        $admin = $this->akun('admin_dinas');
        for ($i = 1; $i <= 16; $i++) $this->perpus(['nama' => 'Perpus ' . $i]);
        $this->actingAs($admin)->get(route('admin.data'))->assertOk()->assertSee('Halaman 1 dari 2')->assertDontSee('Showing');
    }
}
