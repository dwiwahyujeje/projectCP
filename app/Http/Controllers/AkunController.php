<?php

namespace App\Http\Controllers;

use App\Models\Perpustakaan;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Admin dinas: membuat dan mengelola akun pengelola (maks. 2 akun per perpustakaan). */
class AkunController extends Controller
{
    public function index()
    {
        $this->izinkan();
        $akun = User::where('peran', 'admin_perpus')->with('perpustakaan')->orderBy('name')->get();
        $jumlah = $akun->groupBy('perpustakaan_id')->map->count();
        return view('akun', [
            'akun' => $akun,
            'perpustakaan' => Perpustakaan::orderBy('nama')->get(['id', 'nama', 'kecamatan'])
                ->filter(fn ($p) => ($jumlah[$p->id] ?? 0) < Perpustakaan::MAKS_AKUN)->values(),
        ]);
    }

    public function store(Request $r)
    {
        $this->izinkan();
        $d = $r->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|max:150|unique:users,email',
            'perpustakaan_id' => 'required|exists:perpustakaan,id',
        ], [
            'required' => ':attribute wajib diisi.', 'email' => 'Format email tidak benar.',
            'unique' => 'Email itu sudah dipakai akun lain.', 'exists' => 'Perpustakaan tidak ditemukan.',
        ], ['name' => 'Nama pengelola', 'email' => 'Email', 'perpustakaan_id' => 'Perpustakaan']);

        if (User::where('perpustakaan_id', $d['perpustakaan_id'])->count() >= Perpustakaan::MAKS_AKUN) {
            throw ValidationException::withMessages(['perpustakaan_id' => 'Perpustakaan itu sudah punya ' . Perpustakaan::MAKS_AKUN . ' akun (kepala perpustakaan dan pustakawan).']);
        }

        $sandi = Str::password(10, symbols: false);
        User::forceCreate(['name' => $d['name'], 'email' => $d['email'], 'password' => Hash::make($sandi),
            'peran' => 'admin_perpus', 'perpustakaan_id' => $d['perpustakaan_id'], 'aktif' => true, 'wajib_ganti_sandi' => true]);

        return redirect()->route('akun')->with('sandi_awal', ['email' => $d['email'], 'sandi' => $sandi]);
    }

    public function reset(User $user)
    {
        $this->izinkan();
        $this->pastikanPengelola($user);
        $sandi = Str::password(10, symbols: false);
        $user->forceFill(['password' => Hash::make($sandi), 'wajib_ganti_sandi' => true])->save();
        return redirect()->route('akun')->with('sandi_awal', ['email' => $user->email, 'sandi' => $sandi]);
    }

    public function status(User $user)
    {
        $this->izinkan();
        $this->pastikanPengelola($user);
        $user->aktif = !$user->aktif;
        $user->save();
        return back()->with('info', $user->aktif ? 'Akun diaktifkan.' : 'Akun dinonaktifkan.');
    }

    public function hapus(User $user)
    {
        $this->izinkan();
        $this->pastikanPengelola($user);
        $user->delete();
        return back()->with('info', 'Akun dihapus.');
    }

    private function pastikanPengelola(User $u): void
    {
        abort_unless($u->peran === 'admin_perpus', 403);
    }

    private function izinkan(): void
    {
        abort_unless(auth()->user()->peran === 'admin_dinas', 403, 'Hanya admin dinas yang boleh mengelola akun.');
    }
}
