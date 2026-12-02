<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Fasilitas dibuat lebih rinci. Kolom lama (jumlah_komputer, aplikasi_pengolahan, pencahayaan_memadai)
    // tetap dipakai dan dijaga sinkron oleh PerpustakaanController, jadi rekap dan halaman publik tidak rusak.
    public function up(): void
    {
        if (Schema::hasColumn('perpustakaan', 'pengolahan_buku')) return;

        Schema::table('perpustakaan', function (Blueprint $t) {
            $t->unsignedInteger('komputer_berfungsi')->nullable()->after('jumlah_komputer');
            $t->boolean('akses_internet')->default(false)->after('komputer_berfungsi');
            $t->string('pengolahan_buku', 20)->nullable()->after('aplikasi_pengolahan');   // belum | pelabelan | aplikasi
            $t->string('nama_aplikasi', 100)->nullable()->after('pengolahan_buku');
            $t->string('pencahayaan', 10)->nullable()->after('pencahayaan_memadai');       // kurang | cukup | baik
            $t->string('catatan_fasilitas', 300)->nullable()->after('pencahayaan');
        });
    }

    public function down(): void
    {
        Schema::table('perpustakaan', function (Blueprint $t) {
            $t->dropColumn(['komputer_berfungsi', 'akses_internet', 'pengolahan_buku', 'nama_aplikasi', 'pencahayaan', 'catatan_fasilitas']);
        });
    }
};
