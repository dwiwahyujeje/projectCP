<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Akun nonaktif dikeluarkan; akun dengan kata sandi awal wajib menggantinya dulu. */
class PastikanAkunSiap
{
    public function handle(Request $request, Closure $next)
    {
        $u = $request->user();
        if ($u && !$u->aktif) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return redirect()->route('login');
        }
        if ($u && $u->wajib_ganti_sandi && !$request->routeIs('sandi', 'sandi.simpan', 'keluar')) {
            return redirect()->route('sandi');
        }
        return $next($request);
    }
}
