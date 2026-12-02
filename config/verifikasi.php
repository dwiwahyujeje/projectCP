<?php
// Syarat kelengkapan data sebelum perpustakaan boleh diajukan dan diverifikasi.
// Tambah/hapus baris sesuai kesepakatan dengan Dinas. Nama kolom = kolom tabel `perpustakaan`.
return [
    // label checklist => kolom (array = semua kolom harus terisi)
    'fields' => [
        'Nama perpustakaan'    => 'nama',
        'Jenis perpustakaan'   => 'jenis',
        'Kecamatan'            => 'kecamatan',
        'Alamat'               => 'alamat',
        'Titik koordinat peta' => ['latitude', 'longitude'],
        'Foto perpustakaan'    => 'foto',
        'Nama pengelola'       => 'nama_pengelola',
        'Kontak pengelola'     => 'kontak_pengelola',
    ],
    // label => kolom angka yang harus lebih dari 0
    'positive' => [
        'Jumlah koleksi terisi' => 'jumlah_koleksi',
    ],
];
