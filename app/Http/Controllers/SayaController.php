<?php

namespace App\Http\Controllers;

use App\Models\Perpustakaan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/** Halaman pengelola: melihat perpustakaannya, mengubah data, dan mengganti kata sandi. */
class SayaController extends Controller
{
    public function data()
    {
        $u = auth()->user();
        if ($u->peran === 'admin_dinas') return redirect()->route('verifikasi.index');
        return view('saya', ['p' => $u->perpustakaan_id ? Perpustakaan::find($u->perpustakaan_id) : null]);
    }

    // Pengelola mengajukan data perpustakaannya untuk diverifikasi admin dinas
    public function ajukan()
    {
        $u = auth()->user();
        abort_unless($u->peran === 'admin_perpus' && $u->perpustakaan_id, 403);
        $p = Perpustakaan::findOrFail($u->perpustakaan_id); // hanya perpustakaan miliknya
        try { $p->ajukan($u); }
        catch (\DomainException $e) { return back()->with('galat', $e->getMessage()); }
        return back()->with('info', 'Pengajuan terkirim. Admin dinas akan memeriksa data perpustakaanmu.');
    }

    public function sandiForm() { return view('sandi'); }

    public function sandi(Request $r)
    {
        $r->validate(['sandi_lama' => 'required', 'sandi_baru' => 'required|string|min:8|max:100|confirmed'], [
            'required' => 'Kolom ini wajib diisi.', 'min' => 'Kata sandi baru minimal 8 karakter.',
            'confirmed' => 'Konfirmasi kata sandi tidak sama.',
        ]);
        if (!Hash::check($r->sandi_lama, auth()->user()->password)) {
            throw ValidationException::withMessages(['sandi_lama' => 'Kata sandi lama salah.']);
        }
        $wajib = (bool) auth()->user()->wajib_ganti_sandi;
        auth()->user()->forceFill(['password' => Hash::make($r->sandi_baru), 'wajib_ganti_sandi' => false])->save();
        // Pertama kali masuk (sandi awal): lanjut ke dashboard. Ganti sandi biasa: tetap di halaman ini dengan pesan sukses.
        if ($wajib) return redirect($this->dashboard())->with('info', 'Kata sandi berhasil diganti. Selamat datang!');
        return redirect()->route('sandi')->with('info', 'Kata sandi berhasil diganti.');
    }

    private function dashboard(): string
    {
        return auth()->user()->peran === 'admin_dinas' ? route('verifikasi.index') : route('saya');
    }
}
