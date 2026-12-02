@extends('layouts.admin')
@section('judul', 'Akun Pengelola')
@section('konten')
<div class="judul-halaman"><h1>Akun pengelola</h1>
  <p>Akun dibuat di sini oleh admin dinas. Satu perpustakaan maksimal {{ \App\Models\Perpustakaan::MAKS_AKUN }} akun (kepala perpustakaan dan pustakawan). Akun langsung bisa dipakai masuk.</p></div>

@if(session('sandi_awal'))
  <div class="info" style="display:block"><strong>Berikan ke pengelola, kata sandi ini hanya tampil sekali:</strong><br>
    Email: {{ session('sandi_awal')['email'] }}<br>Kata sandi awal: <code>{{ session('sandi_awal')['sandi'] }}</code><br>
    <small>Pengelola akan diminta menggantinya saat pertama masuk.</small></div>
@endif

<section class="kartu" style="margin-bottom:28px">
  <h2>Buat akun pengelola</h2>
  @if($errors->any())<div class="galat" style="margin-top:14px"><ul>@foreach($errors->all() as $m)<li>{{ $m }}</li>@endforeach</ul></div>@endif
  <form method="post" action="{{ route('akun.simpan') }}" class="form" style="grid-template-columns:1fr 1fr 1fr;align-items:end">
    @csrf
    <label>Nama pengelola <input name="name" value="{{ old('name') }}" required></label>
    <label>Email <input type="email" name="email" value="{{ old('email') }}" required></label>
    <label>Perpustakaan
      <select name="perpustakaan_id" required>
        <option value="">Pilih perpustakaan</option>
        @foreach($perpustakaan as $p)<option value="{{ $p->id }}" @selected(old('perpustakaan_id') == $p->id)>{{ $p->nama }} ({{ $p->kecamatan }})</option>@endforeach
      </select>
    </label>
    <p class="kecil" style="grid-column:1 / -1;margin:0">Perpustakaan belum ada di daftar? <a href="{{ route('perpustakaan.create') }}">Tambahkan dulu datanya</a>, lalu buat akunnya.</p>
    <div><button class="tombol">Buat akun</button></div>
  </form>
</section>

<div class="gulir"><table>
  <thead><tr><th>Nama</th><th>Email</th><th>Perpustakaan</th><th>Status</th><th>Aksi</th></tr></thead>
  <tbody>
  @forelse($akun as $a)
    <tr>
      <td><strong>{{ $a->name }}</strong></td><td>{{ $a->email }}</td>
      <td>{{ $a->perpustakaan?->nama ?? '-' }}</td>
      <td><span class="status {{ $a->aktif ? 'ok' : 'mati' }}">{{ $a->aktif ? 'Aktif' : 'Nonaktif' }}</span></td>
      <td class="aksi">
        <form method="post" action="{{ route('akun.reset', $a) }}" onsubmit="return confirm('Buat kata sandi baru untuk akun ini?')">@csrf <button class="tautan">Atur ulang sandi</button></form>
        <form method="post" action="{{ route('akun.status', $a) }}">@csrf <button class="tautan">{{ $a->aktif ? 'Nonaktifkan' : 'Aktifkan' }}</button></form>
        <form method="post" action="{{ route('akun.hapus', $a) }}" onsubmit="return confirm('Hapus akun ini?')">@csrf <button class="tautan" style="color:var(--merah)">Hapus</button></form>
      </td>
    </tr>
  @empty
    <tr><td colspan="5">Belum ada akun pengelola.</td></tr>
  @endforelse
  </tbody>
</table></div>
@endsection
