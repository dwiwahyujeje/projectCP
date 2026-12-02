<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Menampung hasil pengelompokan pola koleksi dari analisis Scientific Method (tim SM)
    public function up(): void
    {
        Schema::create('pola_koleksi', function (Blueprint $t) {
            $t->id();
            $t->string('kelompok', 100);
            $t->text('ciri')->nullable();
            $t->unsignedInteger('jumlah_perpustakaan')->default(0);
            $t->string('catatan', 255)->nullable();
            $t->timestamps();
        });
    }

    public function down(): void { Schema::dropIfExists('pola_koleksi'); }
};
