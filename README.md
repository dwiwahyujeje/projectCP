# Pendataan Perpustakaan Binaan
Dinas Perpustakaan dan Kearsipan Kota Samarinda (Laravel 10, PHP 8.1+, MySQL).

## Menjalankan (Laragon)
1. Nyalakan Apache dan MySQL di Laragon, lalu pastikan database `pendataan_perpus` ada (Laragon > Database).
2. Isi `ADMIN_EMAIL` dan `ADMIN_PASSWORD` di `.env`, lalu sekali saja jalankan: `php artisan db:seed`
3. Klik dua kali `jalankan.bat` (migrasi, bersihkan cache, lalu `php artisan serve`), buka http://localhost:8000

## Mengisi data dari Excel
    php artisan impor:perpustakaan "D:\lokasi\Database Pendataan Perpustakaan.xlsx"
    php artisan impor:pola "D:\lokasi\hasil_clustering.xlsx"

## Peran
- admin dinas: tambah/hapus perpustakaan, buat dan kelola akun pengelola, verifikasi data.
- pengelola (maks. 2 per perpustakaan): ubah data perpustakaannya sendiri. Kata sandi awal wajib diganti saat pertama masuk.
