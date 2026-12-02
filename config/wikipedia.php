<?php
// Pengaturan bagian "Wikipedia" di halaman detail perpustakaan.
return [
    'aktif' => env('WIKIPEDIA_AKTIF', true),   // isi WIKIPEDIA_AKTIF=false di .env untuk mematikan (mis. tanpa internet)
    'bahasa' => 'id',
    'cache_menit' => 60 * 24 * 7,              // hasil disimpan seminggu supaya halaman tetap cepat

    // Informasi umum: dicoba berurutan sesuai jenis perpustakaan, lalu halaman "Perpustakaan"
    'halaman_umum' => 'Perpustakaan',
    'umum_per_jenis' => [
        'Perpustakaan Sekolah' => ['Perpustakaan sekolah'],
        'Perpustakaan Umum' => ['Perpustakaan umum'],
        'Perpustakaan Khusus' => ['Perpustakaan khusus'],
        'Perpustakaan Perguruan Tinggi' => ['Perpustakaan perguruan tinggi'],
    ],

    // Dipakai jika perpustakaan terkait tidak punya halaman Wikipedia.
    // Dicoba dulu sebagai judul halaman Wikipedia; kalau tidak ada, teks di bawah yang tampil.
    // Ubah teks ini sesuai data resmi dinas.
    'cadangan' => [
        'judul_wikipedia' => 'Perpustakaan Kota Samarinda',
        'judul' => 'Perpustakaan Kota Samarinda',
        'url' => null,
        'isi' => 'Perpustakaan di Kota Samarinda dibina oleh Dinas Perpustakaan dan Kearsipan Kota Samarinda, perangkat daerah yang menangani layanan perpustakaan dan kearsipan di kota ini. Pembinaan mencakup perpustakaan sekolah, umum, khusus, dan perguruan tinggi. Samarinda sendiri adalah ibu kota Provinsi Kalimantan Timur, berada di tepi Sungai Mahakam, dan dikenal sebagai Kota Tepian.',
    ],
];
