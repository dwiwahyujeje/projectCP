@extends(auth()->user()->peran === 'admin_dinas' ? 'layouts.admin' : 'layouts.app')
@section('judul', 'Ganti Kata Sandi')
@section('konten')
@php
  $wajib = (bool) auth()->user()->wajib_ganti_sandi;
  $dashboard = auth()->user()->peran === 'admin_dinas' ? route('verifikasi.index') : route('saya');
@endphp
<section class="kartu sempit">
  <span class="logo"><svg class="ik"><use href="#i-kunci"/></svg></span>
  <h2>Ganti kata sandi</h2>
  <p class="kecil" style="margin:6px 0 20px">
    @if($wajib) Akunmu masih memakai kata sandi awal. Buat kata sandi baru dulu sebelum melanjutkan.
    @else Pakai kata sandi yang sulit ditebak dan tidak dipakai di tempat lain. @endif
  </p>
  <form method="post" action="{{ route('sandi.simpan') }}" class="form">
    @csrf
    <label>Kata sandi lama <input type="password" data-sandi name="sandi_lama" required autocomplete="current-password"></label>
    @error('sandi_lama')<div class="galat" style="margin:0">{{ $message }}</div>@enderror
    <label>Kata sandi baru (minimal 8 karakter) <input type="password" data-sandi name="sandi_baru" minlength="8" required autocomplete="new-password"></label>
    @error('sandi_baru')<div class="galat" style="margin:0">{{ $message }}</div>@enderror
    <label>Ulangi kata sandi baru <input type="password" data-sandi name="sandi_baru_confirmation" required autocomplete="new-password"></label>
    <label class="cek"><input type="checkbox" id="lihat-sandi"> Tampilkan kata sandi</label>
    <div class="aksi-form" style="flex-wrap:wrap">
      <button class="tombol">Simpan kata sandi</button>
      @unless($wajib)<a class="tombol garis" href="{{ $dashboard }}">Kembali ke dashboard</a>@endunless
    </div>
  </form>
</section>
<script>
  document.getElementById('lihat-sandi').addEventListener('change', function () {
    document.querySelectorAll('input[data-sandi]').forEach(i => { i.type = this.checked ? 'text' : 'password'; });
  });
</script>
@endsection
