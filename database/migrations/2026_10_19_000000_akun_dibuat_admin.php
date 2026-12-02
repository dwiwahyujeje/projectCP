<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Akun pengelola kini dibuat admin dinas: satu akun terkait ke satu perpustakaan (maks. 2 akun per perpustakaan).
    public function up(): void
    {
        if (!Schema::hasColumn('users', 'perpustakaan_id')) {
            Schema::table('users', function (Blueprint $t) {
                $t->foreignId('perpustakaan_id')->nullable()->constrained('perpustakaan')->nullOnDelete();
            });
        }
        if (!Schema::hasColumn('users', 'aktif')) {
            Schema::table('users', fn (Blueprint $t) => $t->boolean('aktif')->default(true));
        }
        if (!Schema::hasColumn('users', 'wajib_ganti_sandi')) {
            Schema::table('users', fn (Blueprint $t) => $t->boolean('wajib_ganti_sandi')->default(false));
        }

        // Bawa tautan lama (owner_id) ke kolom baru, maksimal 2 akun per perpustakaan
        $dipakai = [];
        foreach (DB::table('perpustakaan')->whereNotNull('owner_id')->get(['id', 'owner_id']) as $p) {
            $u = DB::table('users')->where('id', $p->owner_id)->first();
            if ($u && $u->perpustakaan_id === null && ($dipakai[$p->id] ?? 0) < 2) {
                DB::table('users')->where('id', $u->id)->update(['perpustakaan_id' => $p->id]);
                $dipakai[$p->id] = ($dipakai[$p->id] ?? 0) + 1;
            }
        }
        if (Schema::hasColumn('perpustakaan', 'owner_id')) {
            Schema::table('perpustakaan', fn (Blueprint $t) => $t->dropConstrainedForeignId('owner_id'));
        }

        // Hapus data contoh (dummy) bila masih ada
        DB::table('users')->where('email', 'perpus1@dispursip.test')->delete();
        DB::table('perpustakaan')->where('nama', 'like', '%(data contoh)%')
            ->orWhereNotIn('jenis', ['Perpustakaan Sekolah', 'Perpustakaan Umum', 'Perpustakaan Khusus', 'Perpustakaan Perguruan Tinggi'])->delete();
    }

    public function down(): void {}
};
