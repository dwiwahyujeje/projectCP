@echo off
REM Jalankan dari dalam folder pendataan-perpus. Menghapus file dari paket verifikasi versi pertama yang sudah tidak dipakai.
del /q routes\verifikasi.php 2>nul
del /q app\Http\Middleware\EnsureRole.php 2>nul
del /q database\migrations\2026_11_09_000001_add_verifikasi_to_perpustakaans_table.php 2>nul
del /q database\migrations\2026_11_09_000002_create_verifikasi_logs_table.php 2>nul
del /q database\migrations\2026_11_09_000003_add_role_to_users_table.php 2>nul
rmdir /s /q app\Http\Controllers\Perpus 2>nul
rmdir /s /q resources\views\verifikasi 2>nul
echo Selesai.
