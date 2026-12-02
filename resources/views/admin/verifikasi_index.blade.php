@extends('layouts.admin')
@section('judul', 'Dashboard Verifikasi')
@section('konten')
<div class="judul-halaman"><h1>Dashboard verifikasi</h1><p>Pantau kelengkapan data dan status verifikasi perpustakaan binaan. Data hanya bisa diverifikasi setelah lengkap dan diajukan oleh perpustakaan.</p></div>

<div class="statistik">
  @foreach([
    [null, 'Perpustakaan terdaftar', $ringkas['total'], 'sorot'],
    ['draft', 'Belum diajukan', $ringkas['draft'], ''],
    ['diajukan', 'Menunggu verifikasi', $ringkas['diajukan'], ''],
    ['perlu_revisi', 'Perlu revisi', $ringkas['perlu_revisi'], ''],
    ['terverifikasi', 'Terverifikasi', $ringkas['terverifikasi'], ''],
  ] as [$st, $nama, $angka, $kls])
    <a class="stat {{ $kls }} {{ request('status') === $st && $st ? 'dipilih' : '' }}" href="{{ route('verifikasi.index', $st ? ['status' => $st] : []) }}">
      <div class="angka">{{ $angka }}</div><div class="nama">{{ $nama }}</div></a>
  @endforeach
</div>

<form method="get" class="baris-saring">
  <input name="q" value="{{ request('q') }}" placeholder="Cari nama perpustakaan...">
  <select name="status">
    <option value="">Semua status</option>
    @foreach(['draft' => 'Belum diajukan', 'diajukan' => 'Menunggu verifikasi', 'perlu_revisi' => 'Perlu revisi', 'terverifikasi' => 'Terverifikasi'] as $k => $v)
      <option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>
    @endforeach
  </select>
  <button class="tombol">Terapkan</button>
</form>

<div class="gulir"><table>
  <thead><tr><th>Perpustakaan</th><th>Kecamatan</th><th>Kelengkapan data</th><th>Status</th><th></th></tr></thead>
  <tbody>
  @forelse($daftar as $p)
    @php($persen = $p->persenKelengkapan())
    <tr>
      <td><strong>{{ $p->nama }}</strong><br><small>{{ $p->jenis }}</small></td>
      <td>{{ $p->kecamatan }}</td>
      <td style="min-width:170px"><div class="progres"><span class="{{ $persen === 100 ? 'penuh' : '' }}" style="width:{{ $persen }}%"></span></div><small>{{ $persen }}%{{ $persen === 100 ? ' · lengkap' : '' }}</small></td>
      <td><span class="status {{ $p->statusKelas() }}">{{ $p->statusLabel() }}</span></td>
      <td class="aksi"><a class="tombol garis kecil-t" href="{{ route('verifikasi.show', $p) }}">Periksa</a></td>
    </tr>
  @empty
    <tr><td colspan="5">Tidak ada data yang cocok.</td></tr>
  @endforelse
  </tbody>
</table></div>
<div style="margin-top:16px">{{ $daftar->links() }}</div>
@endsection
