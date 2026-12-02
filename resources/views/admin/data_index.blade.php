@extends('layouts.admin')
@section('judul', 'Data Perpustakaan')
@section('konten')
<div class="baris-judul">
  <div class="judul-halaman" style="margin:0">
    <h1>Data perpustakaan</h1>
    <p>{{ number_format($total, 0, ',', '.') }} perpustakaan terdaftar. Cari, ubah, periksa, atau unduh datanya sebagai file Excel.</p>
  </div>
  <div class="aksi-form" style="flex-wrap:wrap">
    <a class="tombol garis" href="{{ route('rekap.unduh', request()->only('q', 'jenis', 'kecamatan', 'status')) }}"><svg class="ik"><use href="#i-dokumen"/></svg> Unduh Excel</a>
    <a class="tombol" href="{{ route('perpustakaan.create') }}"><svg class="ik"><use href="#i-tambah"/></svg> Tambah perpustakaan</a>
  </div>
</div>

<form method="get" class="baris-saring saring-banyak">
  <input name="q" value="{{ request('q') }}" placeholder="Cari nama perpustakaan atau pengelola...">
  <select name="jenis" aria-label="Jenis">
    <option value="">Semua jenis</option>
    @foreach($jenis as $j)<option value="{{ $j }}" @selected(request('jenis') === $j)>{{ $j }}</option>@endforeach
  </select>
  <select name="kecamatan" aria-label="Kecamatan">
    <option value="">Semua kecamatan</option>
    @foreach($daftarKecamatan as $k)<option value="{{ $k }}" @selected(request('kecamatan') === $k)>{{ $k }}</option>@endforeach
  </select>
  <select name="status" aria-label="Status">
    <option value="">Semua status</option>
    @foreach(['draft' => 'Belum diajukan', 'diajukan' => 'Menunggu verifikasi', 'perlu_revisi' => 'Perlu revisi', 'terverifikasi' => 'Terverifikasi'] as $k => $v)
      <option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>
    @endforeach
  </select>
  <button class="tombol">Terapkan</button>
  @if(request()->hasAny(['q', 'jenis', 'kecamatan', 'status']))<a class="tombol garis" href="{{ route('admin.data') }}">Atur ulang</a>@endif
</form>

<div class="gulir"><table>
  <thead><tr><th>Perpustakaan</th><th>Kecamatan</th><th>Koleksi</th><th>Komputer</th><th>Status</th><th></th></tr></thead>
  <tbody>
  @forelse($daftar as $p)
    <tr>
      <td><strong>{{ $p->nama }}</strong><br><small>{{ $p->jenis }}</small></td>
      <td>{{ $p->kecamatan }}</td>
      <td>{{ number_format((int) $p->jumlah_koleksi, 0, ',', '.') }}</td>
      <td>{{ $p->komputer_teks ?: '-' }}</td>
      <td><span class="status {{ $p->statusKelas() }}">{{ $p->statusLabel() }}</span></td>
      <td class="aksi" style="white-space:nowrap">
        <a class="tombol garis kecil-t" href="{{ route('verifikasi.show', $p) }}">Periksa</a>
        <a class="tombol garis kecil-t" href="{{ route('perpustakaan.edit', $p) }}">Ubah</a>
        <a class="tombol garis kecil-t" href="{{ route('perpustakaan.show', $p) }}">Lihat</a>
      </td>
    </tr>
  @empty
    <tr><td colspan="6">Tidak ada data yang cocok.</td></tr>
  @endforelse
  </tbody>
</table></div>
<div style="margin-top:16px">{{ $daftar->links() }}</div>
@endsection
