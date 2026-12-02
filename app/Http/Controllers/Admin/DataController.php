<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\PerpustakaanController;
use App\Models\Perpustakaan;
use Illuminate\Http\Request;

/** Daftar data perpustakaan di dalam dashboard admin dinas (sidebar tetap tampil). */
class DataController extends Controller
{
    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            abort_unless($request->user()->peran === 'admin_dinas', 403, 'Halaman ini hanya untuk admin dinas.');
            return $next($request);
        });
    }

    public function index(Request $r)
    {
        return view('admin.data_index', [
            'daftar' => Perpustakaan::saring($r->only('q', 'jenis', 'kecamatan', 'status'))->orderBy('nama')->paginate(15)->withQueryString(),
            'total' => Perpustakaan::count(),
            'jenis' => PerpustakaanController::JENIS,
            'daftarKecamatan' => Perpustakaan::distinct()->orderBy('kecamatan')->pluck('kecamatan'),
        ]);
    }
}
