<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Menyesuaikan tabel dengan data dari mitra (jenis perpustakaan mengikuti istilah mitra,
    // ditambah kelurahan, jumlah anggota, dan akreditasi).
    public function up(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE perpustakaan MODIFY jenis VARCHAR(60) NOT NULL');
        }
        Schema::table('perpustakaan', function (Blueprint $t) {
            $t->string('kelurahan', 80)->nullable()->after('kecamatan');
            $t->unsignedInteger('jumlah_anggota')->default(0)->after('jumlah_koleksi');
            $t->string('akreditasi', 30)->nullable()->after('jumlah_anggota');
        });
    }

    public function down(): void
    {
        Schema::table('perpustakaan', fn (Blueprint $t) => $t->dropColumn(['kelurahan', 'jumlah_anggota', 'akreditasi']));
    }
};
