<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Foto perpustakaan (opsional). Kalau kosong, halaman publik memakai gambar sekolah bawaan.
    public function up(): void
    {
        if (!Schema::hasColumn('perpustakaan', 'foto')) {
            Schema::table('perpustakaan', function (Blueprint $t) {
                $t->string('foto', 255)->nullable()->after('link_berkas');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('perpustakaan', 'foto')) {
            Schema::table('perpustakaan', fn (Blueprint $t) => $t->dropColumn('foto'));
        }
    }
};
