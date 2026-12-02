@extends('layouts.admin')
@section('judul', 'Rekap Data')
@section('konten')
<div class="judul-halaman"><h1>Rekap data</h1><p>Ringkasan data perpustakaan binaan. Halaman ini hanya terlihat oleh admin dinas.</p></div>

<div class="aksi-form" style="margin:-6px 0 24px;flex-wrap:wrap">
  <a class="tombol" href="{{ route('rekap.unduh') }}"><svg class="ik"><use href="#i-dokumen"/></svg> Unduh rekap (Excel)</a>
  <small class="kecil">File .xlsx berisi data lengkap semua perpustakaan, rekap per jenis, dan rekap per kecamatan. Bisa langsung disimpan pihak perpustakaan.</small>
</div>

<div class="statistik">
  <div class="stat sorot"><div class="angka">{{ number_format($ringkas['total'], 0, ',', '.') }}</div><div class="nama">Perpustakaan terdaftar</div></div>
  <div class="stat"><div class="angka">{{ number_format($ringkas['koleksi'], 0, ',', '.') }}</div><div class="nama">Total judul koleksi</div></div>
  <div class="stat"><div class="angka">{{ $ringkas['terverifikasi'] }}</div><div class="nama">Sudah terverifikasi</div></div>
  <div class="stat"><div class="angka">{{ $ringkas['tanpa_foto'] }}</div><div class="nama">Belum punya foto</div></div>
  <div class="stat"><div class="angka">{{ $ringkas['tanpa_titik'] }}</div><div class="nama">Belum ada koordinat</div></div>
</div>

<h2>Rekap per jenis perpustakaan</h2>
<div class="gulir" style="margin-top:14px"><table>
  <thead><tr><th>Jenis</th><th>Jumlah</th><th>Total judul koleksi</th><th>Rata-rata judul</th><th>1.000 judul atau lebih</th><th>Memakai aplikasi pengolahan</th></tr></thead>
  <tbody>
  @forelse($perJenis as $r)
    <tr><td>{{ $r->jenis }}</td><td>{{ $r->jumlah }}</td><td>{{ number_format($r->total_koleksi, 0, ',', '.') }}</td>
        <td>{{ number_format($r->rata, 0, ',', '.') }}</td><td>{{ $r->memenuhi }}</td><td>{{ $r->pakai_aplikasi }}</td></tr>
  @empty
    <tr><td colspan="6">Belum ada data.</td></tr>
  @endforelse
  </tbody>
</table></div>

<h2 class="sub-judul">Rekap per kecamatan</h2>
<div class="gulir"><table>
  <thead><tr><th>Kecamatan</th><th>Jumlah perpustakaan</th><th>Total judul koleksi</th></tr></thead>
  <tbody>
  @forelse($perKecamatan as $r)
    <tr><td>{{ $r->kecamatan }}</td><td>{{ $r->jumlah }}</td><td>{{ number_format($r->total_koleksi, 0, ',', '.') }}</td></tr>
  @empty
    <tr><td colspan="3">Belum ada data.</td></tr>
  @endforelse
  </tbody>
</table></div>

@endsection
