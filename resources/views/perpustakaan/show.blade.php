@extends('layouts.app')
@section('judul', $p->nama)
@section('isi')
@php
  $warna = ['Perpustakaan Sekolah' => '#4f6b2d', 'Perpustakaan Umum' => '#2f6fdf', 'Perpustakaan Khusus' => '#e08a1e', 'Perpustakaan Perguruan Tinggi' => '#8b5cf6'];
  $bisaUbah = auth()->check() && $p->bolehDiubahOleh(auth()->user());
  $dinas = auth()->check() && auth()->user()->peran === 'admin_dinas';
  $angka = fn ($n) => number_format((int) $n, 0, ',', '.');
  $adaTitik = $p->latitude !== null && $p->longitude !== null;
  $linkRute = $adaTitik ? 'https://www.google.com/maps/dir/?api=1&destination=' . $p->latitude . ',' . $p->longitude
                        : 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($p->nama . ' ' . $p->alamat . ' Samarinda');
  $rincian = [
          'Jenis perpustakaan' => $p->jenis,
          'Akreditasi' => $p->akreditasi,
          'Jumlah koleksi' => $p->jumlah_koleksi ? $angka($p->jumlah_koleksi) . ' judul' : null,
          'Jumlah anggota' => $p->jumlah_anggota ? $angka($p->jumlah_anggota) . ' anggota' : null,
          'Kategori koleksi' => $p->kategori_koleksi,
          'Komputer' => $p->komputer_teks,
          'Pengolahan buku' => $p->pengolahan_teks,
          'Pencahayaan ruang baca' => $p->pencahayaan_teks,
          'Catatan fasilitas' => $p->catatan_fasilitas,
          'Pengelola' => $p->nama_pengelola,
  ];
  $wilayah = collect([$p->kelurahan, $p->kecamatan, 'Samarinda'])->filter()->implode(', ');
@endphp

<a class="kembali" href="{{ $dinas ? route('admin.data') : route('perpustakaan.index') }}"><svg class="ik"><use href="#i-kembali"/></svg> Kembali</a>

@if($bisaUbah)
<div class="alat-admin">
  <span class="judul-a">Kelola data</span>
  <a class="tombol kecil-t" href="{{ route('perpustakaan.edit', $p) }}"><svg class="ik"><use href="#i-ubah"/></svg> Ubah data dan foto</a>
  @if($dinas)
    <a class="tombol garis kecil-t" href="{{ route('verifikasi.show', $p) }}">Periksa &amp; verifikasi</a>
    <form method="post" action="{{ route('perpustakaan.destroy', $p) }}" onsubmit="return confirm('Hapus data ini?')">@csrf @method('DELETE')
      <button class="tombol bahaya kecil-t">Hapus</button></form>
  @endif
</div>
@endif

<div class="detail">
  <div class="kolom-utama">
    <div class="hero-foto">
      <img src="{{ $p->foto_url }}" alt="{{ $p->nama }}">
      <div class="hero-teks">
        <div class="badge-baris">
          <span class="badge">{{ \Illuminate\Support\Str::replaceFirst('Perpustakaan ', '', $p->jenis) }}</span>
          @if($p->terverifikasi)<span class="badge ok"><span class="titik"></span> Terdata resmi</span>
          @else<span class="badge tunggu"><span class="titik"></span> Menunggu verifikasi</span>@endif
        </div>
        <h1>{{ $p->nama }}</h1>
      </div>
    </div>

    <section class="kartu">
      <div class="judul-kartu"><span class="ikon"><svg class="ik"><use href="#i-dokumen"/></svg></span>
        <div><h2>Informasi Umum</h2><small>Atribut dan metadata</small></div></div>
      <div class="grid-info">
        @foreach($rincian as $label => $nilai)
          <div class="item-info"><span class="label">{{ $label }}</span>
            <span class="nilai @if(!$nilai) kosong-n @endif">{{ $nilai ?: 'Belum diisi' }}</span></div>
        @endforeach
        @auth
          <div class="item-info"><span class="label">Kontak pengelola</span>
            <span class="nilai @if(!$p->kontak_pengelola) kosong-n @endif">{{ $p->kontak_pengelola ?: 'Belum diisi' }}</span></div>
        @endauth
        @if($p->link_berkas)
          <div class="item-info"><span class="label">Berkas pendukung</span>
            <span class="nilai"><a href="{{ $p->link_berkas }}" target="_blank" rel="noopener">Buka berkas &rarr;</a></span></div>
        @endif
      </div>
    </section>

    <section class="kartu">
      <div class="judul-kartu"><span class="ikon"><svg class="ik"><use href="#i-pin"/></svg></span>
        <div><h2>Lokasi Spasial</h2><small>Peta koordinat</small></div></div>
      @if($adaTitik)
        <div id="peta-detail"></div>
      @else
        <div class="kosong" style="padding:40px 20px">Koordinat perpustakaan ini belum diisi oleh pengelola.</div>
      @endif
    </section>
  </div>

  <aside class="kolom-sisi">
    <section class="kartu">
      <span class="label-kecil">Alamat lengkap</span>
      <p class="alamat-besar">{{ $p->alamat }}</p>
      <div class="item-info" style="border-bottom:0;padding-bottom:0">
        <span class="label">Wilayah administrasi</span>
        <span class="nilai"><svg class="ik"><use href="#i-gedung"/></svg> {{ $wilayah }}</span>
      </div>
      <div class="rute">
        @if($adaTitik)<div id="kode-qr" title="Pindai untuk membuka rute"></div>@endif
        <div>
          <p>{{ $adaTitik ? 'Pindai kode atau buka rute langsung di Google Maps.' : 'Cari lokasi ini di Google Maps.' }}</p>
          <a class="tombol garis kecil-t" href="{{ $linkRute }}" target="_blank" rel="noopener"><svg class="ik"><use href="#i-rute"/></svg> Rute lokasi</a>
        </div>
      </div>
    </section>

    <section class="kartu tentang">
      <div class="judul-kartu" style="margin-bottom:12px"><span class="ikon" style="font-weight:700;font-family:serif">W</span>
        <div><h2>Wikipedia</h2><small>Perpustakaan terkait dan informasi umum</small></div></div>

      @php($k = $wiki['khusus'])
      <h3 style="font-size:1rem;margin:0 0 6px">{{ $k['judul'] }}</h3>
      @if($wiki['cadangan'])
        <p class="kecil" style="margin:0 0 8px">Halaman Wikipedia khusus perpustakaan ini belum ditemukan, jadi ditampilkan informasi {{ config('wikipedia.cadangan.judul') }}.</p>
      @endif
      <p>{{ \Illuminate\Support\Str::limit($k['isi'], 420) }}</p>
      @if(!empty($k['url']))<a href="{{ $k['url'] }}" target="_blank" rel="noopener" style="font-weight:700">Baca selengkapnya di Wikipedia &rarr;</a>@endif

      @if($wiki['umum'])
        <hr style="border:0;border-top:1px solid var(--garis);margin:18px 0">
        <h3 style="font-size:1rem;margin:0 0 6px">Informasi umum: {{ $wiki['umum']['judul'] }}</h3>
        <p>{{ \Illuminate\Support\Str::limit($wiki['umum']['isi'], 360) }}</p>
        @if(!empty($wiki['umum']['url']))<a href="{{ $wiki['umum']['url'] }}" target="_blank" rel="noopener" style="font-weight:700">Baca selengkapnya di Wikipedia &rarr;</a>@endif
      @endif

      @if(empty($k['lokal']) || $wiki['umum'])
        <p class="kecil" style="margin:14px 0 0;font-size:.8rem">Sumber: Wikipedia Indonesia (lisensi CC BY-SA 4.0).</p>
      @endif
    </section>

    <section class="kartu">
      <div class="judul-kartu" style="margin-bottom:12px"><span class="ikon"><svg class="ik"><use href="#i-perisai"/></svg></span><h2>Sumber Data</h2></div>
      <p class="kecil" style="font-size:.93rem">Data ini dikelola langsung oleh <strong style="color:var(--ink)">Dinas Perpustakaan dan Kearsipan Kota Samarinda</strong> bersama pengelola perpustakaan.</p>
      @if($p->terverifikasi)<span class="sumber ok"><svg class="ik"><use href="#i-centang"/></svg> Terverifikasi</span>
      @else<span class="sumber tunggu">Belum diverifikasi</span>@endif
      <p class="kecil" style="margin:12px 0 0">Terakhir diperbarui {{ $p->updated_at?->locale('id')->translatedFormat('j F Y') ?? '-' }}</p>
    </section>

    <a class="lapor" href="mailto:info@samarindakota.go.id?subject={{ rawurlencode('Laporan data perpustakaan: ' . $p->nama . ' (ID ' . $p->id . ')') }}">
      <svg class="ik"><use href="#i-bendera"/></svg> Laporkan masalah pada halaman ini</a>
  </aside>
</div>

@if($adaTitik)
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.css">
<script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
  const pos = [{{ (float) $p->latitude }}, {{ (float) $p->longitude }}];
  const peta = L.map('peta-detail', { scrollWheelZoom: false }).setView(pos, 16);
  L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
    maxZoom: 19, attribution: '&copy; OpenStreetMap'
  }).addTo(peta);
  L.marker(pos, { icon: L.divIcon({ className: '', html: '<div class="pin" style="--w:{{ $warna[$p->jenis] ?? '#4f6b2d' }}"></div>', iconSize: [34, 34], iconAnchor: [17, 41] }) }).addTo(peta);
  peta.once('focus', () => peta.scrollWheelZoom.enable());
  try { new QRCode(document.getElementById('kode-qr'), { text: @json($linkRute), width: 120, height: 120, correctLevel: QRCode.CorrectLevel.M }); } catch (e) {}
</script>
@endif
@endsection
