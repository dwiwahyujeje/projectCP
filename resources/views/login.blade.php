@extends('layouts.app')
@section('judul', 'Masuk')
@section('isi')
<section class="kartu sempit">
  <span class="logo"><svg class="ik"><use href="#i-kunci"/></svg></span>
  <h2>Masuk</h2>
  <p class="kecil" style="margin:6px 0 20px">Untuk admin dinas dan pengelola perpustakaan.</p>
  <form method="post" action="{{ route('login') }}" class="form">
    @csrf
    @error('email')<div class="galat" style="margin:0">{{ $message }}</div>@enderror
    <label>Email <input type="email" name="email" value="{{ old('email') }}" required autofocus></label>
    <label>Kata sandi <input type="password" name="password" required></label>
    <button class="tombol">Masuk</button>
  </form>
  <p class="kecil" style="margin:18px 0 0">Akun pengelola dibuat oleh admin Dinas Perpustakaan dan Kearsipan. Belum punya akun? Hubungi admin dinas.</p>
</section>
@endsection
