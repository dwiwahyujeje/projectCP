@extends('layouts.app')
@section('judul', 'Data Perpustakaan Binaan')
@section('isi')
@php
  $dinas = auth()->check() && auth()->user()->peran === 'admin_dinas';
  $pendek = fn ($j) => \Illuminate\Support\Str::replaceFirst('Perpustakaan ', '', $j);
  $bawa = fn ($tambah) => array_filter(array_merge(['q' => request('q'), 'kecamatan' => request('kecamatan')], $tambah));
@endphp

<section class="hero">
  <span class="kicker">Dinas Perpustakaan dan Kearsipan &middot; Kota Samarinda</span>
  <h1>Perpustakaan Binaan</h1>
  <p class="sub">Jelajahi {{ number_format($total, 0, ',', '.') }} perpustakaan sekolah, umum, khusus, dan perguruan tinggi di Kota Samarinda, lengkap dengan alamat, koleksi, dan lokasinya di peta.</p>

  <form class="cari" method="get" action="{{ route('perpustakaan.index') }}">
    <div class="kolom"><svg class="ik"><use href="#i-cari"/></svg>
      <input name="q" value="{{ request('q') }}" placeholder="Cari nama perpustakaan atau pengelola" aria-label="Cari"></div>
    <div class="kolom"><select name="jenis" aria-label="Jenis"><option value="">Semua jenis</option>
      @foreach($jenis as $j)<option value="{{ $j }}" @selected(request('jenis') === $j)>{{ $j }}</option>@endforeach</select></div>
    <div class="kolom"><select name="kecamatan" aria-label="Kecamatan"><option value="">Semua kecamatan</option>
      @foreach($daftarKecamatan as $k)<option value="{{ $k }}" @selected(request('kecamatan') === $k)>{{ $k }}</option>@endforeach</select></div>
    <button class="tombol">Cari</button>
  </form>
</section>

<div class="chip-baris">
  <a class="chip @if(!request('jenis')) aktif @endif" href="{{ route('perpustakaan.index', $bawa([])) }}">Semua <b>{{ $total }}</b></a>
  @foreach($jenis as $j)
    <a class="chip @if(request('jenis') === $j) aktif @endif" href="{{ route('perpustakaan.index', $bawa(['jenis' => $j])) }}">{{ $pendek($j) }} <b>{{ $jumlahPerJenis[$j] ?? 0 }}</b></a>
  @endforeach
</div>

<div class="baris-judul">
  <h2>{{ number_format($daftar->total(), 0, ',', '.') }} perpustakaan terdaftar @if(request()->hasAny(['q','jenis','kecamatan'])) <span class="jumlah">(hasil pencarian)</span> @endif</h2>
  @if($dinas)<a class="tombol" href="{{ route('perpustakaan.create') }}"><svg class="ik"><use href="#i-tambah"/></svg> Tambah perpustakaan</a>@endif
</div>

@if($daftar->count())
<div class="grid-kartu">
  @foreach($daftar as $p)
    <article class="kartu-perpus">
      <div class="foto">
        <img src="{{ $p->foto_url }}" alt="{{ $p->nama }}" loading="lazy">
        <span class="lencana">{{ $pendek($p->jenis) }}</span>
        @if($p->terverifikasi)<span class="lencana ok"><svg class="ik"><use href="#i-centang"/></svg> Terverifikasi</span>@endif
      </div>
      <div class="isi">
        <h3><a class="regang" href="{{ route('perpustakaan.show', $p) }}" style="color:inherit">{{ $p->nama }}</a></h3>
        <p class="alamat"><svg class="ik"><use href="#i-pin"/></svg><span>{{ $p->alamat }}</span></p>
        <div class="kaki">
          <span><svg class="ik"><use href="#i-gedung"/></svg> {{ $p->kecamatan }}</span>
          <span>
            @auth @if($p->bolehDiubahOleh(auth()->user()))<a class="ubah" href="{{ route('perpustakaan.edit', $p) }}">Ubah</a>@endif @endauth
            <span class="lihat">Lihat <svg class="ik"><use href="#i-panah"/></svg></span>
          </span>
        </div>
      </div>
    </article>
  @endforeach
</div>

@if($daftar->hasPages())
<nav class="halaman" aria-label="Halaman">
  @if($daftar->onFirstPage())<span class="tombol garis kecil-t" style="opacity:.4">&larr; Sebelumnya</span>
  @else<a class="tombol garis kecil-t" href="{{ $daftar->previousPageUrl() }}">&larr; Sebelumnya</a>@endif
  <span class="info-h">Halaman {{ $daftar->currentPage() }} dari {{ $daftar->lastPage() }}</span>
  @if($daftar->hasMorePages())<a class="tombol garis kecil-t" href="{{ $daftar->nextPageUrl() }}">Berikutnya &rarr;</a>
  @else<span class="tombol garis kecil-t" style="opacity:.4">Berikutnya &rarr;</span>@endif
</nav>
@endif
@else
  <div class="kosong"><h3>Tidak ada perpustakaan yang cocok</h3><p>Coba kata kunci lain atau hapus pilihan jenis dan kecamatan.</p>
    <a class="tombol garis" href="{{ route('perpustakaan.index') }}">Tampilkan semua</a></div>
@endif
@endsection
