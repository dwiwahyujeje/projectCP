<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Perpustakaan;
use DomainException;
use Illuminate\Http\Request;

/** Dashboard admin dinas: memantau status verifikasi dan memeriksa pengajuan perpustakaan. */
class VerifikasiController extends Controller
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
        $n = Perpustakaan::selectRaw('status_verifikasi, count(*) as jml')->groupBy('status_verifikasi')->pluck('jml', 'status_verifikasi');
        $ringkas = [
            'total' => (int) $n->sum(), 'draft' => (int) ($n['draft'] ?? 0), 'diajukan' => (int) ($n['diajukan'] ?? 0),
            'perlu_revisi' => (int) ($n['perlu_revisi'] ?? 0), 'terverifikasi' => (int) ($n['terverifikasi'] ?? 0),
        ];
        $daftar = Perpustakaan::query()
            ->when($r->filled('status'), fn ($q) => $q->where('status_verifikasi', $r->status))
            ->when($r->filled('q'), fn ($q) => $q->where('nama', 'like', '%' . $r->q . '%'))
            ->orderByRaw("case status_verifikasi when 'diajukan' then 0 when 'perlu_revisi' then 1 when 'draft' then 2 else 3 end")
            ->orderBy('nama')->paginate(15)->withQueryString();

        return view('admin.verifikasi_index', compact('ringkas', 'daftar'));
    }

    public function show(Perpustakaan $perpustakaan)
    {
        $perpustakaan->load('verifikasiLogs.user');
        return view('admin.verifikasi_show', ['p' => $perpustakaan]);
    }

    public function setujui(Request $r, Perpustakaan $perpustakaan)
    {
        try { $perpustakaan->setujui($r->user()); }
        catch (DomainException $e) { return back()->with('galat', $e->getMessage()); }
        return redirect()->route('verifikasi.index')->with('info', $perpustakaan->nama . ' berhasil diverifikasi.');
    }

    public function tolak(Request $r, Perpustakaan $perpustakaan)
    {
        $r->validate(['catatan' => 'required|string|min:5|max:1000'], ['catatan.required' => 'Catatan wajib diisi.', 'catatan.min' => 'Catatan minimal 5 karakter.']);
        try { $perpustakaan->tolak($r->user(), $r->catatan); }
        catch (DomainException $e) { return back()->with('galat', $e->getMessage()); }
        return redirect()->route('verifikasi.index')->with('info', 'Data dikembalikan ke perpustakaan untuk direvisi.');
    }
}
