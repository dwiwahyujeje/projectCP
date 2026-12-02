<?php

namespace App\Http\Controllers;

use App\Models\Perpustakaan;
use App\Models\PolaKoleksi;
use App\Support\RekapExcel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class LaporanController extends Controller
{
    // Peta publik: semua titik dikirim sekali, penyaringan dilakukan di peramban supaya terasa cepat
    public function peta()
    {
        $semua = Perpustakaan::orderBy('nama')->get();

        $titik = $semua->filter(fn ($p) => $p->latitude !== null && $p->longitude !== null)->values()
            ->map(fn ($p) => [
                'id' => $p->id, 'nama' => $p->nama, 'jenis' => $p->jenis, 'kecamatan' => $p->kecamatan, 'alamat' => $p->alamat,
                'koleksi' => (int) $p->jumlah_koleksi, 'foto' => $p->foto_url,
                'url' => route('perpustakaan.show', $p),
                'lat' => (float) $p->latitude, 'lng' => (float) $p->longitude,
            ]);

        return view('laporan.peta', [
            'titik' => $titik, 'total' => $semua->count(),
            'jenis' => PerpustakaanController::JENIS,
            'daftarKecamatan' => Perpustakaan::distinct()->orderBy('kecamatan')->pluck('kecamatan'),
        ]);
    }

    // Peta yang sama, tetapi tampil di dalam dashboard admin dinas (sidebar tidak hilang)
    public function petaAdmin()
    {
        abort_unless(auth()->user()->peran === 'admin_dinas', 403, 'Halaman ini hanya untuk admin dinas.');
        return $this->peta()->with('dalamAdmin', true);
    }

    // Rekap hanya untuk admin dinas (tidak lagi tampil di halaman publik)
    public function rekap()
    {
        abort_unless(auth()->user()->peran === 'admin_dinas', 403, 'Rekap hanya untuk admin dinas.');

        $perJenis = Perpustakaan::select('jenis', DB::raw('count(*) as jumlah'), DB::raw('sum(jumlah_koleksi) as total_koleksi'),
                DB::raw('avg(jumlah_koleksi) as rata'), DB::raw('sum(jumlah_koleksi >= 1000) as memenuhi'),
                DB::raw('sum(aplikasi_pengolahan) as pakai_aplikasi'))
            ->groupBy('jenis')->get();

        $perKecamatan = Perpustakaan::select('kecamatan', DB::raw('count(*) as jumlah'), DB::raw('sum(jumlah_koleksi) as total_koleksi'))
            ->groupBy('kecamatan')->orderBy('kecamatan')->get();

        return view('laporan.rekap', [
            'ringkas' => [
                'total' => Perpustakaan::count(),
                'koleksi' => (int) Perpustakaan::sum('jumlah_koleksi'),
                'terverifikasi' => Perpustakaan::where('terverifikasi', true)->count(),
                'tanpa_foto' => Perpustakaan::whereNull('foto')->count(),
                'tanpa_titik' => Perpustakaan::whereNull('latitude')->orWhereNull('longitude')->count(),
            ],
            'perJenis' => $perJenis, 'perKecamatan' => $perKecamatan,
            'pola' => PolaKoleksi::orderBy('kelompok')->get(),
        ]);
    }

    // Unduh rekap sebagai file Excel (.xlsx). Penyaring (q, jenis, kecamatan, status) ikut terbawa dari halaman data.
    public function unduh(Request $r)
    {
        abort_unless(auth()->user()->peran === 'admin_dinas', 403, 'Unduhan hanya untuk admin dinas.');

        $filter = array_filter($r->only('q', 'jenis', 'kecamatan', 'status'), fn ($v) => filled($v));
        $buku = RekapExcel::buat(Perpustakaan::saring($filter)->orderBy('nama')->get(), $filter);
        $nama = 'rekap-perpustakaan-' . now()->format('Ymd-His') . '.xlsx';

        return response()->streamDownload(function () use ($buku) {
            (new Xlsx($buku))->save('php://output');
        }, $nama, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }
}
