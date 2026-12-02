@extends('layouts.app')
@section('judul', 'Beranda')
@section('isi')
@php
  $angka = fn ($n) => number_format((int) $n, 0, ',', '.');
  $pendek = fn ($j) => \Illuminate\Support\Str::replaceFirst('Perpustakaan ', '', $j);
@endphp

<section class="hero">
  <span class="kicker">Dinas Perpustakaan dan Kearsipan &middot; Kota Samarinda</span>
  <h1>Pendataan Perpustakaan Binaan</h1>
  <p class="sub">Temukan perpustakaan sekolah, umum, khusus, dan perguruan tinggi di Kota Samarinda: alamat, koleksi, fasilitas, dan lokasinya di peta.</p>

  <form class="cari" method="get" action="{{ route('perpustakaan.index') }}" style="grid-template-columns:1fr auto">
    <div class="kolom"><svg class="ik"><use href="#i-cari"/></svg>
      <input name="q" placeholder="Cari nama perpustakaan atau pengelola" aria-label="Cari"></div>
    <button class="tombol">Cari</button>
  </form>

  <div class="aksi-form" style="margin-top:18px;flex-wrap:wrap">
    <a class="tombol" href="{{ route('perpustakaan.index') }}"><svg class="ik"><use href="#i-buku"/></svg> Lihat data perpustakaan</a>
    <a class="tombol garis" href="{{ route('peta') }}"><svg class="ik"><use href="#i-peta"/></svg> Buka peta persebaran</a>
  </div>
</section>

<div class="statistik">
  <div class="stat sorot"><div class="angka">{{ $angka($total) }}</div><div class="nama">Perpustakaan terdaftar</div></div>
  <div class="stat"><div class="angka">{{ $angka($koleksi) }}</div><div class="nama">Total judul koleksi</div></div>
  <div class="stat"><div class="angka">{{ $angka($terverifikasi) }}</div><div class="nama">Sudah terverifikasi</div></div>
  <div class="stat"><div class="angka">{{ $angka($jumlahKecamatan) }}</div><div class="nama">Kecamatan terjangkau</div></div>
</div>

<div class="baris-judul"><h2>Berdasarkan jenis</h2></div>
<div class="chip-baris">
  @foreach($jenis as $j)
    <a class="chip" href="{{ route('perpustakaan.index', ['jenis' => $j]) }}">{{ $pendek($j) }} <b>{{ $jumlahPerJenis[$j] ?? 0 }}</b></a>
  @endforeach
</div>

@if($terbaru->count())
<div class="baris-judul">
  <h2>Baru diperbarui</h2>
  <a class="tombol garis kecil-t" href="{{ route('perpustakaan.index') }}">Lihat semua <svg class="ik"><use href="#i-panah"/></svg></a>
</div>
<div class="grid-kartu">
  @foreach($terbaru as $p)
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
          <span class="lihat">Lihat <svg class="ik"><use href="#i-panah"/></svg></span>
        </div>
      </div>
    </article>
  @endforeach
</div>
@endif
@endsection
