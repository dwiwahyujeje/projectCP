<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->string('peran', 20)->default('admin_perpus'); // admin_perpus | admin_dinas
        });

        Schema::create('perpustakaan', function (Blueprint $t) {
            $t->id();
            $t->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
            // identitas
            $t->string('nama', 150);
            $t->enum('jenis', ['SD', 'SMP', 'Kelurahan', 'Kecamatan', 'TBM']);
            $t->string('kecamatan', 80);
            $t->string('alamat', 255);
            $t->decimal('latitude', 9, 6)->nullable();
            $t->decimal('longitude', 9, 6)->nullable();
            // koleksi
            $t->unsignedInteger('jumlah_koleksi')->default(0);
            $t->string('kategori_koleksi', 255)->nullable();
            // fasilitas
            $t->unsignedInteger('jumlah_komputer')->default(0);
            $t->boolean('aplikasi_pengolahan')->default(false);
            $t->boolean('pencahayaan_memadai')->default(false);
            // pengelola
            $t->string('nama_pengelola', 100);
            $t->string('kontak_pengelola', 20)->nullable();
            // berkas pendukung (opsional) di Google Drive
            $t->string('link_berkas', 500)->nullable();
            $t->boolean('terverifikasi')->default(false);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('perpustakaan');
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('peran'));
    }
};
