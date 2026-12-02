@extends('layouts.admin')
@section('judul', 'Periksa ' . $p->nama)
@section('konten')
@php($persen = $p->persenKelengkapan())
<a class="kembali" href="{{ route('verifikasi.index') }}"><svg class="ik"><use href="#i-kembali"/></svg> Kembali ke dashboard</a>
<div class="judul-halaman"><h1>{{ $p->nama }}</h1>
  <p><span class="status {{ $p->statusKelas() }}">{{ $p->statusLabel() }}</span> &nbsp;{{ $p->jenis }} &middot; {{ $p->kecamatan }}</p></div>

<div class="dua-kolom">
  <div>
    <section class="kartu" style="margin-bottom:20px">
      <h2>Data perpustakaan</h2>
      <table class="tabel-data">
        @foreach(config('verifikasi.fields') as $label => $kolom)
          <tr><th>{{ $label }}</th><td>
            @if($kolom === 'foto')
              @if($p->punya_foto)<img class="foto-kecil" src="{{ $p->foto_url }}" alt="">@else - @endif
            @else {{ collect((array) $kolom)->map(fn ($k) => $p->{$k})->filter()->implode(', ') ?: '-' }} @endif
          </td></tr>
        @endforeach
        @foreach(config('verifikasi.positive') as $label => $kolom)
          <tr><th>{{ $label }}</th><td>{{ number_format((int) $p->{$kolom}, 0, ',', '.') }}</td></tr>
        @endforeach
        <tr><th>Komputer</th><td>{{ $p->komputer_teks ?: '-' }}</td></tr>
        <tr><th>Pengolahan buku</th><td>{{ $p->pengolahan_teks }}</td></tr>
        <tr><th>Pencahayaan ruang baca</th><td>{{ $p->pencahayaan_teks }}</td></tr>
        @if($p->catatan_fasilitas)<tr><th>Catatan fasilitas</th><td>{{ $p->catatan_fasilitas }}</td></tr>@endif
      </table>
      <div class="aksi-form" style="margin-top:16px">
        <a class="tombol garis kecil-t" href="{{ route('perpustakaan.edit', $p) }}"><svg class="ik"><use href="#i-ubah"/></svg> Ubah data</a>
        <a class="tombol garis kecil-t" href="{{ route('perpustakaan.show', $p) }}">Halaman publik</a>
      </div>
    </section>

    <section class="kartu">
      <h2>Riwayat verifikasi</h2>
      @forelse($p->verifikasiLogs as $log)
        <div class="riwayat"><strong>{{ ['ajukan' => 'Diajukan', 'verifikasi' => 'Diverifikasi', 'tolak' => 'Dikembalikan untuk revisi', 'ubah' => 'Data diubah'][$log->aksi] ?? $log->aksi }}</strong>
          oleh {{ $log->user->name ?? '-' }} <small>&middot; {{ $log->created_at->format('d M Y H:i') }}</small>
          @if($log->catatan)<div class="kecil">Catatan: {{ $log->catatan }}</div>@endif</div>
      @empty
        <p class="kecil">Belum ada riwayat.</p>
      @endforelse
    </section>
  </div>

  <aside class="kartu">
    <h2>Kelengkapan data <span style="float:right">{{ $persen }}%</span></h2>
    <div class="progres besar"><span class="{{ $persen === 100 ? 'penuh' : '' }}" style="width:{{ $persen }}%"></span></div>
    <ul class="cek-daftar">
      @foreach($p->checklistKelengkapan() as $label => $ok)
        <li class="{{ $ok ? 'ya' : 'tidak' }}"><span class="tanda">{{ $ok ? '✓' : '✕' }}</span> {{ $label }}</li>
      @endforeach
    </ul>

    <hr style="border:0;border-top:1px solid var(--garis);margin:18px 0">

    @if($p->status_verifikasi === 'terverifikasi')
      <p class="kecil">Diverifikasi {{ optional($p->diverifikasi_at)->format('d M Y') }}{{ $p->verifikator ? ' oleh ' . $p->verifikator->name : '' }}.</p>
    @elseif($p->status_verifikasi === 'diajukan')
      @unless($p->isLengkap())<p class="kecil" style="color:var(--merah)">Data belum lengkap, belum bisa diverifikasi.</p>@endunless
    @else
      <p class="kecil">{{ $p->status_verifikasi === 'perlu_revisi' ? 'Sudah dikembalikan ke perpustakaan, menunggu revisi.' : 'Menunggu perpustakaan menekan "Ajukan Verifikasi" setelah datanya lengkap.' }}</p>
    @endif

    <form method="post" action="{{ route('verifikasi.setujui', $p) }}" onsubmit="return confirm('Verifikasi data perpustakaan ini?')" style="margin-bottom:10px">@csrf
      <button class="tombol" style="width:100%" @disabled(!$p->bisaDiverifikasi())><svg class="ik"><use href="#i-perisai"/></svg> Verifikasi data</button>
    </form>

    @if(in_array($p->status_verifikasi, ['diajukan', 'terverifikasi']))
      <details class="tolak">
        <summary class="tombol bahaya" style="width:100%">Kembalikan untuk revisi</summary>
        <form method="post" action="{{ route('verifikasi.tolak', $p) }}" class="form" style="margin-top:12px">@csrf
          <label>Catatan untuk perpustakaan (wajib)
            <textarea name="catatan" rows="4" required minlength="5" maxlength="1000" placeholder="Contoh: foto belum ada, koordinat belum sesuai">{{ old('catatan') }}</textarea></label>
          @error('catatan')<div class="galat" style="margin:0">{{ $message }}</div>@enderror
          <button class="tombol bahaya">Kirim catatan</button>
        </form>
      </details>
    @endif
  </aside>
</div>
@endsection
