@extends('layouts.app')
@section('judul', 'Perpustakaan Saya')
@section('isi')
<div class="judul-halaman"><h1>Perpustakaan saya</h1><p>Lengkapi data dan foto perpustakaan yang kamu kelola, lalu ajukan verifikasi ke Dinas.</p></div>

@if($p)
  @php($persen = $p->persenKelengkapan())
  @php($cek = $p->checklistKelengkapan())
  @php($kurang = count($cek) - count(array_filter($cek)))

  @switch($p->status_verifikasi)
    @case('terverifikasi')<div class="info"><svg class="ik"><use href="#i-perisai"/></svg><span>Data perpustakaanmu sudah <strong>terverifikasi</strong> oleh Dinas.</span></div>@break
    @case('diajukan')<div class="info"><svg class="ik"><use href="#i-info"/></svg><span>Pengajuanmu sedang diperiksa admin dinas. Data dikunci sementara dan tidak bisa diubah.</span></div>@break
    @case('perlu_revisi')<div class="galat"><strong>Perlu revisi.</strong> Catatan dari admin dinas: {{ $p->catatan_verifikasi }}</div>@break
  @endswitch

  <div class="profil-saya">
    <div class="foto-p"><img src="{{ $p->foto_url }}" alt="{{ $p->nama }}"></div>
    <div style="display:grid;gap:20px">
      <section class="kartu">
        <div class="badge-baris" style="margin-bottom:12px">
          <span class="status">{{ $p->jenis }}</span>
          <span class="status {{ $p->statusKelas() }}">{{ $p->statusLabel() }}</span>
        </div>
        <h2 style="font-size:1.5rem">{{ $p->nama }}</h2>
        <p class="alamat" style="margin:10px 0 18px"><svg class="ik"><use href="#i-pin"/></svg><span>{{ $p->alamat }} &middot; {{ $p->kecamatan }}</span></p>
        <div class="aksi-form">
          @unless($p->isTerkunci())
            <a class="tombol" href="{{ route('perpustakaan.edit', $p) }}"><svg class="ik"><use href="#i-ubah"/></svg> Ubah data dan foto</a>
          @endunless
          <a class="tombol garis" href="{{ route('perpustakaan.show', $p) }}">Lihat halaman publik</a>
        </div>
      </section>

      <section class="kartu">
        <h2>Kelengkapan data <span style="float:right">{{ $persen }}%</span></h2>
        <div class="progres besar"><span class="{{ $persen === 100 ? 'penuh' : '' }}" style="width:{{ $persen }}%"></span></div>
        <ul class="cek-daftar">
          @foreach($cek as $label => $ok)
            <li class="{{ $ok ? 'ya' : 'tidak' }}"><span class="tanda">{{ $ok ? '✓' : '○' }}</span> {{ $label }}</li>
          @endforeach
        </ul>
        <form method="post" action="{{ route('saya.ajukan') }}" onsubmit="return confirm('Ajukan verifikasi sekarang? Data akan dikunci selama diperiksa.')" class="aksi-form" style="margin-top:18px">@csrf
          <button class="tombol" @disabled(!$p->bisaDiajukan())><svg class="ik"><use href="#i-panah"/></svg> Ajukan verifikasi</button>
          @if(in_array($p->status_verifikasi, ['draft', 'perlu_revisi']) && $kurang > 0)<small>Lengkapi {{ $kurang }} item lagi untuk bisa mengajukan.</small>@endif
        </form>
        @if($p->status_verifikasi === 'terverifikasi')<p class="kecil" style="margin:14px 0 0">Jika kamu mengubah data, statusnya kembali ke belum diajukan dan perlu diajukan ulang.</p>@endif
      </section>
    </div>
  </div>
@else
  <div class="info"><svg class="ik"><use href="#i-info"/></svg><span>Akunmu belum dikaitkan ke perpustakaan mana pun. Hubungi admin Dinas Perpustakaan dan Kearsipan.</span></div>
@endif
@endsection
