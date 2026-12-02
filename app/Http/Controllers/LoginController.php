<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LoginController extends Controller
{
    public function form() { return view('login'); }

    public function masuk(Request $r)
    {
        $kredensial = $r->validate(['email' => 'required|email', 'password' => 'required']);
        // Hanya akun yang dibuat admin dinas dan masih aktif yang bisa masuk
        if (Auth::attempt($kredensial + ['aktif' => true])) {
            $r->session()->regenerate();
            if (Auth::user()->wajib_ganti_sandi) return redirect()->route('sandi')->with('info', 'Demi keamanan, ganti kata sandi awalmu dulu.');
            if (Auth::user()->peran === 'admin_perpus') return redirect()->route('saya');
            return redirect()->route('verifikasi.index');
        }
        return back()->withErrors(['email' => 'Email atau kata sandi salah, atau akun tidak aktif.'])->onlyInput('email');
    }

    public function keluar(Request $r)
    {
        Auth::logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();
        return redirect()->route('beranda');
    }
}
