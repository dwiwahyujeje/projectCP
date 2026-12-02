<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Pengelola mengajukan penautan ke perpustakaan yang sudah ada di daftar; dinas menyetujui.
    public function up(): void
    {
        Schema::table('perpustakaan', function (Blueprint $t) {
            $t->foreignId('klaim_oleh')->nullable()->after('owner_id')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('perpustakaan', fn (Blueprint $t) => $t->dropConstrainedForeignId('klaim_oleh'));
    }
};
