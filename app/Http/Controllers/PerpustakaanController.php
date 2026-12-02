<?php

namespace App\Http\Controllers;

use App\Models\Perpustakaan;
use App\Models\User;
use App\Models\VerifikasiLog;
use App\Services\DriveUploader;
use App\Services\WikipediaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PerpustakaanController extends Controller
{
    const JENIS = ['Perpustakaan Sekolah', 'Perpustakaan Umum', 'Perpustakaan Khusus', 'Perpustakaan Perguruan Tinggi'];

    // Beranda publik: pengantar, angka ringkas, dan pintasan ke Data dan Peta (daftar lengkap ada di /perpustakaan)
    public function beranda()
    {
        return view('beranda', [
            'total' => Perpustakaan::count(),
            'koleksi' => (int) Perpustakaan::sum('jumlah_koleksi'),
            'terverifikasi' => Perpustakaan::where('terverifikasi', true)->count(),
            'jumlahKecamatan' => Perpustakaan::distinct()->count('kecamatan'),
            'jenis' => self::JENIS,
            'jumlahPerJenis' => Perpustakaan::select('jenis', DB::raw('count(*) as n'))->groupBy('jenis')->pluck('n', 'jenis'),
            'terbaru' => Perpustakaan::orderByDesc('updated_at')->limit(6)->get(),
        ]);
    }

    public function index(Request $r)
    {
        $daftar = Perpustakaan::query()
            ->when($r->q, fn ($x, $v) => $x->where(fn ($y) => $y->where('nama', 'like', "%$v%")->orWhere('nama_pengelola', 'like', "%$v%")))
            ->when($r->jenis, fn ($x, $v) => $x->where('jenis', $v))
            ->when($r->kecamatan, fn ($x, $v) => $x->where('kecamatan', $v))
            ->orderBy('nama')->paginate(24)->withQueryString();

        return view('perpustakaan.index', [
            'daftar' => $daftar,
            'total' => Perpustakaan::count(),
            'jenis' => self::JENIS,
            'jumlahPerJenis' => Perpustakaan::select('jenis', DB::raw('count(*) as n'))->groupBy('jenis')->pluck('n', 'jenis'),
            'daftarKecamatan' => Perpustakaan::distinct()->orderBy('kecamatan')->pluck('kecamatan'),
        ]);
    }

    // Halaman detail publik
    public function show(Perpustakaan $perpustakaan, WikipediaService $wiki)
    {
        return view('perpustakaan.show', ['p' => $perpustakaan, 'wiki' => $wiki->untuk($perpustakaan)]);
    }

    public function create()
    {
        $this->hanyaDinas();
        return view('perpustakaan.form', ['p' => new Perpustakaan(['jenis' => self::JENIS[0], 'jumlah_komputer' => 0]), 'jenis' => self::JENIS]);
    }

    public function store(Request $r)
    {
        $this->hanyaDinas();
        return $this->simpan($r, new Perpustakaan());
    }

    // Menambah dan menghapus perpustakaan hanya oleh admin dinas
    private function hanyaDinas(): void
    {
        abort_unless(auth()->user()->peran === 'admin_dinas', 403, 'Hanya admin dinas yang boleh menambah atau menghapus perpustakaan.');
    }

    public function edit(Perpustakaan $perpustakaan)
    {
        $this->izinkan($perpustakaan);
        return view('perpustakaan.form', ['p' => $perpustakaan, 'jenis' => self::JENIS]);
    }

    public function update(Request $r, Perpustakaan $perpustakaan)
    {
        $this->izinkan($perpustakaan);
        return $this->simpan($r, $perpustakaan);
    }

    public function destroy(Perpustakaan $perpustakaan)
    {
        $this->hanyaDinas();
        $this->hapusFile($perpustakaan->foto);
        $perpustakaan->delete();
        return redirect()->route('admin.data')->with('info', 'Data dihapus. Berkas di Google Drive tidak ikut terhapus.');
    }

    private function izinkan(Perpustakaan $p): void
    {
        abort_unless($p->bolehDiubahOleh(auth()->user()), 403, 'Anda tidak boleh mengubah data ini.');
        // Selama diperiksa admin dinas, data milik pengelola dikunci
        abort_if(auth()->user()->peran === 'admin_perpus' && $p->isTerkunci(), 403, 'Data sedang diperiksa admin dinas dan tidak bisa diubah sementara.');
    }

    private function simpan(Request $r, Perpustakaan $p)
    {
        // Akun pengelola hanya bisa dibuat sekaligus oleh admin dinas, saat menambah perpustakaan baru
        $buatAkun = !$p->exists && auth()->user()->peran === 'admin_dinas' && $r->boolean('buat_akun');
        $d = $r->validate([
            'akun_email' => $buatAkun ? 'required|email|max:150|unique:users,email' : 'nullable',
            'nama' => 'required|string|max:150',
            'jenis' => ['required', Rule::in(self::JENIS)],
            'kecamatan' => 'required|string|max:80',
            'alamat' => 'required|string|max:255',
            'latitude' => 'nullable|numeric|between:-90,90|required_with:longitude',
            'longitude' => 'nullable|numeric|between:-180,180|required_with:latitude',
            'jumlah_koleksi' => 'required|integer|min:0',
            'kategori_koleksi' => 'nullable|string|max:255',
            'jumlah_komputer' => 'required|integer|min:0',
            'nama_pengelola' => 'required|string|max:100',
            'kontak_pengelola' => 'nullable|digits_between:8,15',
            'berkas' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'foto' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:3072',
            'komputer_berfungsi' => 'nullable|integer|min:0|lte:jumlah_komputer',
            'pengolahan_buku' => ['nullable', Rule::in(array_keys(Perpustakaan::PENGOLAHAN))],
            'nama_aplikasi' => 'nullable|string|max:100|required_if:pengolahan_buku,aplikasi',
            'pencahayaan' => ['nullable', Rule::in(array_keys(Perpustakaan::PENCAHAYAAN))],
            'catatan_fasilitas' => 'nullable|string|max:300',
        ], [
            'required' => ':attribute wajib diisi.',
            'integer' => ':attribute harus berupa angka, contoh: 1300.',
            'min.numeric' => ':attribute tidak boleh negatif.',
            'numeric' => ':attribute tidak valid.',
            'between' => ':attribute di luar batas yang wajar.',
            'digits_between' => ':attribute hanya boleh angka (8-15 digit).',
            'required_with' => 'Latitude dan longitude harus diisi bersamaan.',
            'mimes' => 'Berkas harus berupa PDF, JPG, atau PNG.',
            'max.file' => 'Berkas maksimal 5 MB.',
            'image' => 'Foto harus berupa gambar JPG, PNG, atau WEBP.',
            'foto.mimes' => 'Foto harus berupa JPG, PNG, atau WEBP.',
            'foto.max' => 'Foto maksimal 3 MB.',
            'in' => ':attribute tidak valid.',
            'akun_email.email' => 'Format email akun tidak benar.',
            'akun_email.unique' => 'Email itu sudah dipakai akun lain.',
            'komputer_berfungsi.lte' => 'Komputer yang berfungsi tidak boleh lebih banyak dari jumlah komputer.',
            'nama_aplikasi.required_if' => 'Nama aplikasi wajib diisi jika pengolahan buku memakai aplikasi.',
        ], [
            'nama' => 'Nama perpustakaan', 'kecamatan' => 'Kecamatan', 'alamat' => 'Alamat',
            'jumlah_koleksi' => 'Jumlah judul koleksi', 'jumlah_komputer' => 'Jumlah komputer',
            'nama_pengelola' => 'Nama pengelola', 'kontak_pengelola' => 'Kontak pengelola',
            'latitude' => 'Latitude', 'longitude' => 'Longitude', 'jenis' => 'Jenis', 'foto' => 'Foto',
            'komputer_berfungsi' => 'Komputer yang berfungsi', 'pengolahan_buku' => 'Cara pengolahan buku', 'nama_aplikasi' => 'Nama aplikasi',
            'pencahayaan' => 'Pencahayaan', 'catatan_fasilitas' => 'Catatan fasilitas', 'akun_email' => 'Email akun pengelola',
        ]);

        // Cegah perpustakaan yang sama terdaftar dua kali
        if (!$p->exists && Perpustakaan::whereRaw('LOWER(nama) = ?', [mb_strtolower($d['nama'])])->whereRaw('LOWER(kecamatan) = ?', [mb_strtolower($d['kecamatan'])])->exists()) {
            throw ValidationException::withMessages(['nama' => 'Perpustakaan dengan nama dan kecamatan ini sudah terdata. Cari datanya di daftar, lalu buatkan akun pengelola lewat menu Akun.']);
        }

        $emailAkun = $d['akun_email'] ?? null;
        unset($d['foto'], $d['berkas'], $d['akun_email']);
        $p->fill($d);
        $p->akses_internet = $r->boolean('akses_internet');
        // Nama aplikasi hanya disimpan jika memang memakai aplikasi
        if (($d['pengolahan_buku'] ?? null) !== 'aplikasi') $p->nama_aplikasi = null;
        // Kolom lama (ya/tidak) tetap dijaga sinkron: dipakai rekap dan halaman publik. Data lama yang belum memilih tidak diubah.
        if (!empty($d['pengolahan_buku'])) $p->aplikasi_pengolahan = $d['pengolahan_buku'] !== 'belum';
        if (!empty($d['pencahayaan'])) $p->pencahayaan_memadai = in_array($d['pencahayaan'], ['cukup', 'baik'], true);
        // Status verifikasi tidak diubah lewat form ini (admin memakai halaman Verifikasi).
        // Data yang sudah terverifikasi lalu diubah pengelola kembali ke draft: harus diajukan ulang.
        $kembaliDraft = $p->exists && auth()->user()->peran === 'admin_perpus' && $p->status_verifikasi === 'terverifikasi';
        if ($kembaliDraft) $p->forceFill(['status_verifikasi' => 'draft', 'terverifikasi' => false, 'diverifikasi_at' => null, 'diverifikasi_oleh' => null]);
        // Foto: unggahan baru mengganti yang lama; centang "hapus foto" mengembalikan ke gambar bawaan
        if ($r->hasFile('foto')) {
            $this->hapusFile($p->foto);
            $nama = 'p' . time() . '-' . bin2hex(random_bytes(4)) . '.' . $r->file('foto')->extension();
            $r->file('foto')->move(public_path(Perpustakaan::FOLDER_FOTO), $nama);
            $p->foto = $nama;
        } elseif ($r->boolean('hapus_foto')) {
            $this->hapusFile($p->foto);
            $p->foto = null;
        }
        $baru = !$p->exists;
        $p->save();
        // Akun pengelola dibuat bersamaan; kata sandi awal acak, tampil sekali, wajib diganti saat pertama masuk
        $sandiAwal = null;
        if ($baru && $buatAkun) {
            $sandiAwal = Str::password(10, symbols: false);
            User::forceCreate(['name' => $p->nama_pengelola, 'email' => $emailAkun, 'password' => Hash::make($sandiAwal),
                'peran' => 'admin_perpus', 'perpustakaan_id' => $p->id, 'aktif' => true, 'wajib_ganti_sandi' => true]);
        }
        if ($kembaliDraft) {
            VerifikasiLog::create(['perpustakaan_id' => $p->id, 'user_id' => auth()->id(), 'aksi' => 'ubah',
                'status_sebelum' => 'terverifikasi', 'status_sesudah' => 'draft', 'catatan' => 'Data diubah pengelola setelah terverifikasi.']);
        }

        $pesan = $kembaliDraft ? 'Data tersimpan. Karena ada perubahan, ajukan verifikasi ulang dari halaman Data Saya.' : 'Data tersimpan.';
        if ($baru) $pesan = 'Perpustakaan berhasil ditambahkan. Langkah berikutnya: buat akun pengelola lewat menu Akun supaya datanya bisa dilengkapi.';
        if ($sandiAwal) {
            return redirect()->route('akun')->with('info', 'Perpustakaan berhasil ditambahkan dan akun pengelola sudah dibuat.')
                ->with('sandi_awal', ['email' => $emailAkun, 'sandi' => $sandiAwal]);
        }
        if ($r->hasFile('berkas')) {
            // Data tetap tersimpan walau upload gagal: berkas boleh menyusul
            $link = DriveUploader::kirim($r->file('berkas'), $p);
            if ($link) $p->update(['link_berkas' => $link]);
            else $pesan = 'Data tersimpan, tetapi berkas belum terunggah. Berkas bisa diunggah lagi nanti lewat tombol Ubah.';
        }
        // Admin tetap di dalam dashboard: kembali ke daftar data (sudah tersaring ke perpustakaan yang baru disimpan)
        $tujuan = auth()->user()->peran === 'admin_dinas' ? route('admin.data', ['q' => $p->nama]) : route('saya');
        return redirect($tujuan)->with('info', $pesan);
    }

    private function hapusFile(?string $nama): void
    {
        if (!$nama) return;
        $jalur = public_path(Perpustakaan::FOLDER_FOTO . '/' . basename($nama));
        if (is_file($jalur)) @unlink($jalur);
    }
}
