# Pasang revisi verifikasi (sudah disesuaikan dengan kode www-perbaikan)

1. Ekstrak zip ini ke `D:\laragon\www\` (timpa file yang sama).
2. Di Cmder, masuk ke `D:\laragon\www\pendataan-perpus`, lalu jalankan `HAPUS-FILE-LAMA.bat`
   (membuang file paket pertama yang tidak cocok dengan proyekmu).
3. `php artisan migrate`
   - menambah kolom status_verifikasi dkk. di tabel `perpustakaan` dan tabel `verifikasi_logs`
   - perpustakaan yang sebelumnya sudah dicentang terverifikasi otomatis jadi status "terverifikasi"
4. `php artisan optimize:clear`
5. (opsional) `php artisan test --filter=VerifikasiTest` untuk mengecek alurnya.

## Yang berubah
- Admin dinas setelah login masuk ke **/admin/verifikasi** (dashboard + sidebar). Rekap dan Akun juga memakai sidebar.
- Tombol "Verifikasi" hanya aktif jika data **lengkap** dan sudah **diajukan** perpustakaan (dicek juga di server).
- Pengelola: halaman **Data Saya** punya progress kelengkapan, checklist, dan tombol **Ajukan verifikasi**.
- Saat status "Menunggu verifikasi", data pengelola dikunci. Jika data yang sudah terverifikasi diubah pengelola, status kembali ke "Belum diajukan".
- Centang "Data sudah diverifikasi dinas" di form dan tombol toggle lama dihapus.
- Kolom lama `terverifikasi` tetap dipakai halaman publik dan dijaga sinkron otomatis.

## Yang bisa kamu sesuaikan: `config/verifikasi.php`
Daftar syarat kelengkapan (nama, jenis, kecamatan, alamat, koordinat, foto, nama & kontak pengelola, jumlah koleksi > 0).
Tambah/hapus baris sesuai kesepakatan dengan Dinas.
