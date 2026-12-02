<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Hanya akun admin dinas. Isi ADMIN_EMAIL dan ADMIN_PASSWORD di .env sebelum menjalankan seeder ini.
        // Aman dijalankan ulang: akun dengan email yang sama diperbarui, bukan dibuat dobel.
        $email = env('ADMIN_EMAIL');
        $sandi = env('ADMIN_PASSWORD');
        if (!$email || !$sandi) { $this->command?->error('Isi ADMIN_EMAIL dan ADMIN_PASSWORD di .env dulu.'); return; }

        $admin = User::firstOrNew(['email' => $email]);
        $admin->forceFill(['name' => 'Admin Dinas', 'password' => Hash::make($sandi),
            'peran' => 'admin_dinas', 'aktif' => true, 'wajib_ganti_sandi' => false])->save();
        $this->command?->info("Admin dinas siap: $email");
    }
}
