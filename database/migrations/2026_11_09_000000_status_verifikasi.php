<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Alur verifikasi: draft -> diajukan -> perlu_revisi | terverifikasi.
    // Kolom lama `terverifikasi` (boolean) tetap dipakai halaman publik dan dijaga sinkron.
    public function up(): void
    {
        if (!Schema::hasColumn('perpustakaan', 'status_verifikasi')) {
            Schema::table('perpustakaan', function (Blueprint $t) {
                $t->string('status_verifikasi', 20)->default('draft')->index();
                $t->timestamp('diajukan_at')->nullable();
                $t->timestamp('diverifikasi_at')->nullable();
                $t->unsignedBigInteger('diverifikasi_oleh')->nullable();
                $t->text('catatan_verifikasi')->nullable();
            });
            DB::table('perpustakaan')->where('terverifikasi', true)
                ->update(['status_verifikasi' => 'terverifikasi', 'diverifikasi_at' => now()]);
        }

        if (!Schema::hasTable('verifikasi_logs')) {
            Schema::create('verifikasi_logs', function (Blueprint $t) {
                $t->id();
                $t->foreignId('perpustakaan_id')->constrained('perpustakaan')->cascadeOnDelete();
                $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $t->string('aksi', 20);              // ajukan | verifikasi | tolak | ubah
                $t->string('status_sebelum', 20);
                $t->string('status_sesudah', 20);
                $t->text('catatan')->nullable();
                $t->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('verifikasi_logs');
        if (Schema::hasColumn('perpustakaan', 'status_verifikasi')) {
            Schema::table('perpustakaan', fn (Blueprint $t) => $t->dropColumn(['status_verifikasi', 'diajukan_at', 'diverifikasi_at', 'diverifikasi_oleh', 'catatan_verifikasi']));
        }
    }
};
