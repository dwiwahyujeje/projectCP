{{-- Kerangka halaman admin dinas: sidebar + isi. Halaman anak memakai @section('judul') dan @section('konten'). --}}
@extends('layouts.app')
@section('penuh', '1')
@section('tanpa-bar', '1')
@section('isi')
<div class="admin-wrap">
  <aside class="sisi-admin">
    <a class="sisi-merek" href="{{ route('verifikasi.index') }}">
      <span class="logo"><svg class="ik"><use href="#i-buku"/></svg></span>
      <span><strong>Perpustakaan Binaan</strong><small>Admin Dinas</small></span>
    </a>
    <div class="sisi-judul">Menu</div>
    <a href="{{ route('verifikasi.index') }}" @class(['aktif' => request()->routeIs('verifikasi.index') && !request('status')])><svg class="ik"><use href="#i-perisai"/></svg> Dashboard verifikasi</a>
    <a href="{{ route('verifikasi.index', ['status' => 'diajukan']) }}" @class(['aktif' => request()->routeIs('verifikasi.index') && request('status') === 'diajukan'])><svg class="ik"><use href="#i-dokumen"/></svg> Antrean verifikasi
      @php($antre = \App\Models\Perpustakaan::where('status_verifikasi', 'diajukan')->count())
      @if($antre)<span class="angka-kecil">{{ $antre }}</span>@endif</a>
    <a href="{{ route('rekap') }}" @class(['aktif' => request()->routeIs('rekap')])><svg class="ik"><use href="#i-buku"/></svg> Rekap data</a>
    <a href="{{ route('akun') }}" @class(['aktif' => request()->routeIs('akun*')])><svg class="ik"><use href="#i-kunci"/></svg> Akun pengelola</a>
    <div class="sisi-judul">Data</div>
    <a href="{{ route('admin.data') }}" @class(['aktif' => request()->routeIs('admin.data', 'perpustakaan.edit')])><svg class="ik"><use href="#i-gedung"/></svg> Data perpustakaan</a>
    <a href="{{ route('perpustakaan.create') }}" @class(['aktif' => request()->routeIs('perpustakaan.create')])><svg class="ik"><use href="#i-tambah"/></svg> Tambah perpustakaan</a>
    <a href="{{ route('admin.peta') }}" @class(['aktif' => request()->routeIs('admin.peta')])><svg class="ik"><use href="#i-peta"/></svg> Peta</a>
    <div class="sisi-akun-bawah">
      <details class="menu-akun" @if(request()->routeIs('sandi')) open @endif>
        <summary class="akun-info"><span class="avatar">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
          <span>{{ \Illuminate\Support\Str::limit(auth()->user()->name, 20) }}<small>Admin Dinas</small></span><span class="panah">&#9662;</span></summary>
        <a href="{{ route('sandi') }}" @class(['aktif' => request()->routeIs('sandi')])><svg class="ik"><use href="#i-kunci"/></svg> Ganti kata sandi</a>
        <form method="post" action="{{ route('keluar') }}">@csrf <button><svg class="ik"><use href="#i-keluar"/></svg> Keluar</button></form>
      </details>
    </div>
  </aside>
  <section class="isi-admin">
    @if(session('info'))<div class="info"><svg class="ik"><use href="#i-info"/></svg><span>{{ session('info') }}</span></div>@endif
    @if(session('galat'))<div class="galat">{{ session('galat') }}</div>@endif
    @yield('konten')
  </section>
</div>
@endsection
