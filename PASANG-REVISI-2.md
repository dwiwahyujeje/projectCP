# Pasang revisi 2: navigasi, fasilitas rinci, Wikipedia, unduh Excel

1. Ekstrak zip ini ke `D:\laragon\www\` (timpa file yang sama).
2. Di Cmder, masuk ke `D:\laragon\www\pendataan-perpus`, lalu:
   - `php artisan migrate`   (menambah 6 kolom fasilitas di tabel `perpustakaan`; data lama tidak berubah)
   - `php artisan optimize:clear`
3. Buka `http://localhost/pendataan-perpus/public` (sesuaikan alamat Laragon-mu).

## Yang berubah
- `/` = Beranda. Daftar perpustakaan pindah ke `/perpustakaan` (menu Data). Peta tetap `/peta`. Semuanya publik, tanpa login.
- Admin dinas: menu Data perpustakaan, Tambah perpustakaan, Peta, Ganti kata sandi sekarang tampil di dalam dashboard (sidebar tidak hilang).
- Ganti kata sandi: tetap di halaman yang sama, ada pesan sukses, tombol "Tampilkan kata sandi" dan "Kembali ke dashboard".
- Tambah/ubah perpustakaan: selesai simpan kembali ke Data perpustakaan (admin), bukan ke halaman publik.
- Fasilitas: komputer berfungsi, akses internet, cara pengolahan buku (+ nama aplikasi), pencahayaan 3 tingkat, catatan.
- Wikipedia di halaman detail: halaman perpustakaan terkait, atau Perpustakaan Kota Samarinda jika tidak ada, plus informasi umum. Teks cadangan ada di `config/wikipedia.php`.
- Rekap dan Data perpustakaan (admin): tombol Unduh Excel (.xlsx, 4 lembar).

## Catatan
- Wikipedia butuh internet di komputer server. Matikan dengan `WIKIPEDIA_AKTIF=false` di `.env`.
- Tes baru: `php artisan test --filter=NavigasiTest`
