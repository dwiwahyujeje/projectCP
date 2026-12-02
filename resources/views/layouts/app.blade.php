<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>@yield('judul') · Perpustakaan Binaan Kota Samarinda</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('css/dispursip.css') }}?v=4">
</head>
<body>
{{-- Kumpulan ikon (dipakai lewat <svg class="ik"><use href="#i-nama"/></svg>) --}}
<svg width="0" height="0" style="position:absolute" aria-hidden="true">
  <symbol id="i-pin" viewBox="0 0 24 24"><path d="M12 21s-7-6.2-7-11a7 7 0 0 1 14 0c0 4.8-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/></symbol>
  <symbol id="i-panah" viewBox="0 0 24 24"><path d="M5 12h14M13 6l6 6-6 6"/></symbol>
  <symbol id="i-kembali" viewBox="0 0 24 24"><path d="M19 12H5M11 6l-6 6 6 6"/></symbol>
  <symbol id="i-cari" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></symbol>
  <symbol id="i-gedung" viewBox="0 0 24 24"><path d="M4 21V8l8-5 8 5v13M9 21v-6h6v6M9 11h.01M15 11h.01"/></symbol>
  <symbol id="i-buku" viewBox="0 0 24 24"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20V3H6.5A2.5 2.5 0 0 0 4 5.5z"/><path d="M20 17v4H6.5A2.5 2.5 0 0 1 4 18.5"/></symbol>
  <symbol id="i-telp" viewBox="0 0 24 24"><path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2z"/></symbol>
  <symbol id="i-surel" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></symbol>
  <symbol id="i-bendera" viewBox="0 0 24 24"><path d="M5 21V4M5 4h11l-2 4 2 4H5"/></symbol>
  <symbol id="i-perisai" viewBox="0 0 24 24"><path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z"/><path d="m9 12 2 2 4-4"/></symbol>
  <symbol id="i-rute" viewBox="0 0 24 24"><circle cx="6" cy="19" r="2"/><circle cx="18" cy="5" r="2"/><path d="M8 19h7a3 3 0 0 0 0-6H9a3 3 0 0 1 0-6h7"/></symbol>
  <symbol id="i-tambah" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></symbol>
  <symbol id="i-ubah" viewBox="0 0 24 24"><path d="M4 20h4L19 9l-4-4L4 16z"/></symbol>
  <symbol id="i-dokumen" viewBox="0 0 24 24"><path d="M7 3h7l5 5v13H7z"/><path d="M14 3v5h5"/></symbol>
  <symbol id="i-peta" viewBox="0 0 24 24"><path d="M9 4 3 6v14l6-2 6 2 6-2V4l-6 2z"/><path d="M9 4v14M15 6v14"/></symbol>
  <symbol id="i-centang" viewBox="0 0 24 24"><path d="m5 12 5 5 9-10"/></symbol>
  <symbol id="i-kunci" viewBox="0 0 24 24"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></symbol>
  <symbol id="i-keluar" viewBox="0 0 24 24"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/></symbol>
  <symbol id="i-info" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/></symbol>
</svg>

@hasSection('tanpa-bar')@else
<header class="bar"><div class="lebar bar-isi">
  <a class="merek" href="{{ route('beranda') }}">
    <span class="logo"><svg class="ik"><use href="#i-buku"/></svg></span>
    <span><strong>Perpustakaan Binaan</strong><span>Dinas Perpustakaan dan Kearsipan Kota Samarinda</span></span>
  </a>

  <nav class="menu-bar">
    <a href="{{ route('beranda') }}" @class(['aktif' => request()->routeIs('beranda')])>Beranda</a>
    <a href="{{ route('perpustakaan.index') }}" @class(['aktif' => request()->routeIs('perpustakaan.*')])>Data</a>
    <a href="{{ route('peta') }}" @class(['aktif' => request()->routeIs('peta')])>Peta</a>
    @auth
      @if(auth()->user()->peran === 'admin_dinas')
        <a href="{{ route('verifikasi.index') }}" @class(['aktif' => request()->routeIs('verifikasi.*')])>Verifikasi</a>
        <a href="{{ route('rekap') }}" @class(['aktif' => request()->routeIs('rekap')])>Rekap</a>
        <a href="{{ route('akun') }}" @class(['aktif' => request()->routeIs('akun*')])>Akun</a>
      @else
        <a href="{{ route('saya') }}" @class(['aktif' => request()->routeIs('saya')])>Data Saya</a>
      @endif
    @endauth
  </nav>

  <div class="sisi-akun">
    @auth
      <details>
        <summary><span class="avatar">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span> {{ \Illuminate\Support\Str::limit(auth()->user()->name, 18) }}</summary>
        <div class="menu-turun">
          <div class="peran">{{ auth()->user()->peran === 'admin_dinas' ? 'Admin Dinas' : 'Pengelola perpustakaan' }}</div>
          <a href="{{ route('sandi') }}"><svg class="ik"><use href="#i-kunci"/></svg> Ganti kata sandi</a>
          <form method="post" action="{{ route('keluar') }}">@csrf <button><svg class="ik"><use href="#i-keluar"/></svg> Keluar</button></form>
        </div>
      </details>
    @else
      <a class="tombol garis" href="{{ route('login') }}">Masuk</a>
    @endauth
  </div>
</div></header>
@endif

@hasSection('penuh')
  <main class="penuh">@hasSection('isi')
    @yield('isi')
  @else
    @yield('konten')
  @endif</main>
@else
  <main class="lebar">
    @if(session('info'))<div class="info"><svg class="ik"><use href="#i-info"/></svg><span>{{ session('info') }}</span></div>@endif
    @if(session('galat'))<div class="galat">{{ session('galat') }}</div>@endif
    @hasSection('isi')
    @yield('isi')
  @else
    @yield('konten')
  @endif
  </main>

  <footer class="kaki-situs"><div class="lebar">
    <div class="kaki-grid">
      <div>
        <div class="pemkot"><span class="logo"><svg class="ik"><use href="#i-gedung"/></svg></span>
          <div><small>Pemerintah Kota</small><strong>Samarinda</strong></div></div>
        <p>Pendataan perpustakaan binaan Dinas Perpustakaan dan Kearsipan Kota Samarinda: sekolah, umum, khusus, dan perguruan tinggi.</p>
      </div>
      {{-- Ubah alamat, telepon, dan surel di bawah ini sesuai data resmi dinas --}}
      <div>
        <h4>Kontak</h4>
        <div class="kontak">
          <div><svg class="ik"><use href="#i-pin"/></svg> Jl. Kesuma Bangsa No. 84, Samarinda</div>
          <div><svg class="ik"><use href="#i-telp"/></svg> (0541) 112</div>
          <div><svg class="ik"><use href="#i-surel"/></svg> info@samarindakota.go.id</div>
        </div>
      </div>
      <div>
        <h4>Jelajahi</h4>
        <div class="kontak">
          <div><svg class="ik"><use href="#i-buku"/></svg> <a href="{{ route('perpustakaan.index') }}">Data perpustakaan</a></div>
          <div><svg class="ik"><use href="#i-peta"/></svg> <a href="{{ route('peta') }}">Peta persebaran</a></div>
        </div>
      </div>
    </div>
    <div class="hak">&copy; {{ date('Y') }} Dinas Perpustakaan dan Kearsipan Kota Samarinda</div>
  </div></footer>
@endif
</body>
</html>
