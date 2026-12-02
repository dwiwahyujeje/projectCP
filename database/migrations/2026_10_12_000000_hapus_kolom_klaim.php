<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Penautan perpustakaan kini langsung (tanpa persetujuan), jadi kolom permintaan tidak dipakai lagi.
    public function up(): void
    {
        if (Schema::hasColumn('perpustakaan', 'klaim_oleh')) {
            Schema::table('perpustakaan', fn (Blueprint $t) => $t->dropConstrainedForeignId('klaim_oleh'));
        }
    }

    public function down(): void {}
};
