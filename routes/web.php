<?php

use App\Http\Controllers\Admin\DataController;
use App\Http\Controllers\Admin\VerifikasiController;
use App\Http\Controllers\AkunController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\PerpustakaanController;
use App\Http\Controllers\SayaController;
use App\Http\Middleware\PastikanAkunSiap;
use Illuminate\Support\Facades\Route;

// ===== PUBLIK: siapa pun boleh membuka, TIDAK perlu login =====
// "/" hanya beranda. Daftar perpustakaan punya alamat sendiri (/perpustakaan) supaya menu Data
// tidak terasa "kembali ke tampilan awal".
Route::get('/', [PerpustakaanController::class, 'beranda'])->name('beranda');
Route::get('/perpustakaan', [PerpustakaanController::class, 'index'])->name('perpustakaan.index');
Route::get('/peta', [LaporanController::class, 'peta'])->name('peta');

// Tidak ada pendaftaran mandiri: akun pengelola dibuat oleh admin dinas
Route::get('/masuk', [LoginController::class, 'form'])->name('login');
Route::post('/masuk', [LoginController::class, 'masuk'])->middleware('throttle:10,1');
Route::post('/keluar', [LoginController::class, 'keluar'])->name('keluar');

// Setelah masuk. Akun dengan kata sandi awal wajib menggantinya dulu.
Route::middleware(['auth', PastikanAkunSiap::class])->group(function () {
    Route::resource('perpustakaan', PerpustakaanController::class)->only(['create', 'store', 'edit', 'update', 'destroy']);

    // pengelola
    Route::get('/data-saya', [SayaController::class, 'data'])->name('saya');
    Route::post('/data-saya/ajukan', [SayaController::class, 'ajukan'])->name('saya.ajukan');
    Route::get('/ganti-sandi', [SayaController::class, 'sandiForm'])->name('sandi');
    Route::post('/ganti-sandi', [SayaController::class, 'sandi'])->name('sandi.simpan');

    // admin dinas (dicek di controller)
    Route::get('/admin/verifikasi', [VerifikasiController::class, 'index'])->name('verifikasi.index');
    Route::get('/admin/verifikasi/{perpustakaan}', [VerifikasiController::class, 'show'])->whereNumber('perpustakaan')->name('verifikasi.show');
    Route::post('/admin/verifikasi/{perpustakaan}/setujui', [VerifikasiController::class, 'setujui'])->whereNumber('perpustakaan')->name('verifikasi.setujui');
    Route::post('/admin/verifikasi/{perpustakaan}/tolak', [VerifikasiController::class, 'tolak'])->whereNumber('perpustakaan')->name('verifikasi.tolak');

    // Data perpustakaan dan peta versi admin: tetap di dalam dashboard (sidebar tidak hilang)
    Route::get('/admin/data', [DataController::class, 'index'])->name('admin.data');
    Route::get('/admin/peta', [LaporanController::class, 'petaAdmin'])->name('admin.peta');

    Route::get('/admin/rekap', [LaporanController::class, 'rekap'])->name('rekap');
    Route::get('/admin/rekap/unduh', [LaporanController::class, 'unduh'])->name('rekap.unduh');

    Route::get('/akun', [AkunController::class, 'index'])->name('akun');
    Route::post('/akun', [AkunController::class, 'store'])->name('akun.simpan');
    Route::post('/akun/{user}/reset', [AkunController::class, 'reset'])->name('akun.reset');
    Route::post('/akun/{user}/status', [AkunController::class, 'status'])->name('akun.status');
    Route::post('/akun/{user}/hapus', [AkunController::class, 'hapus'])->name('akun.hapus');
});

// Detail publik. Dipasang paling akhir dan hanya menerima angka, supaya tidak bentrok dengan /perpustakaan/create
Route::get('/perpustakaan/{perpustakaan}', [PerpustakaanController::class, 'show'])->whereNumber('perpustakaan')->name('perpustakaan.show');
