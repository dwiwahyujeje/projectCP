@extends(auth()->user()->peran === 'admin_dinas' ? 'layouts.admin' : 'layouts.app')
@php
  $ubah = $p->exists;
  // Tombol Kembali/Batal tetap di area kerja masing-masing (admin: daftar data admin, pengelola: Data Saya)
  $dinasForm = auth()->user()->peran === 'admin_dinas';
  $kembali = $dinasForm ? route('admin.data') : route('saya');
@endphp
@section('judul', $ubah ? 'Ubah Perpustakaan' : 'Tambah Perpustakaan')
@section('konten')
<div class="judul-halaman">
  <a class="kembali" href="{{ $kembali }}"><svg class="ik"><use href="#i-kembali"/></svg> Kembali</a>
  <h1>{{ $ubah ? 'Ubah data perpustakaan' : 'Tambah perpustakaan' }}</h1>
  <p>Foto dan data ini akan tampil di halaman publik perpustakaan.</p>
</div>

@if($errors->any())
  <div class="galat"><strong>Data belum bisa disimpan:</strong>
    <ul>@foreach($errors->all() as $m)<li>{{ $m }}</li>@endforeach</ul></div>
@endif

<form method="post" enctype="multipart/form-data" class="form kartu"
      action="{{ $ubah ? route('perpustakaan.update', $p) : route('perpustakaan.store') }}">
  @csrf @if($ubah) @method('PUT') @endif

  <fieldset><legend>Foto perpustakaan (opsional)</legend>
    <div class="lebar-penuh unggah-foto">
      <div class="pratinjau"><img id="pratinjau" src="{{ $p->exists ? $p->foto_url : asset('img/default-sekolah.svg') }}" alt="Pratinjau foto"></div>
      <div class="kontrol">
        <label>Unggah foto gedung atau ruang baca (JPG, PNG, atau WEBP, maksimal 3 MB)
          <input type="file" name="foto" id="foto" accept=".jpg,.jpeg,.png,.webp"></label>
        <p class="kecil" style="margin:0">Kalau tidak ada foto, halaman publik memakai gambar sekolah bawaan.</p>
        @if($p->punya_foto)<label class="cek"><input type="checkbox" name="hapus_foto" value="1"> Hapus foto ini dan kembali ke gambar bawaan</label>@endif
      </div>
    </div>
  </fieldset>

  <fieldset><legend>Identitas perpustakaan</legend>
    <label>Nama perpustakaan <input name="nama" value="{{ old('nama', $p->nama) }}" required></label>
    <label>Jenis <select name="jenis">@foreach($jenis as $j)<option @selected(old('jenis', $p->jenis) === $j)>{{ $j }}</option>@endforeach</select></label>
    <label>Kecamatan <input name="kecamatan" value="{{ old('kecamatan', $p->kecamatan) }}" required></label>
    <label class="lebar-penuh">Alamat <input name="alamat" value="{{ old('alamat', $p->alamat) }}" required></label>
    <div class="lebar-penuh">
      <strong>Lokasi di peta (opsional)</strong>
      <p class="kecil">Klik peta untuk menandai lokasi perpustakaan. Titik bisa digeser, dan peta bisa diperbesar agar lebih tepat.</p>
      <div id="peta-pilih"></div>
      <input type="hidden" name="latitude" id="lat" value="{{ old('latitude', $p->latitude) }}">
      <input type="hidden" name="longitude" id="lng" value="{{ old('longitude', $p->longitude) }}">
      <p class="kecil"><span id="info-titik">Belum ada titik dipilih.</span>
        <button type="button" class="tautan" id="lokasi-saya">Gunakan lokasi saya</button> &middot;
        <button type="button" class="tautan" id="hapus-titik">Hapus titik</button></p>
    </div>
  </fieldset>

  <fieldset><legend>Koleksi buku</legend>
    <label>Jumlah judul koleksi (angka) <input name="jumlah_koleksi" inputmode="numeric" value="{{ old('jumlah_koleksi', $p->jumlah_koleksi) }}" required></label>
    <label class="lebar-penuh">Jenis atau kategori koleksi <input name="kategori_koleksi" value="{{ old('kategori_koleksi', $p->kategori_koleksi) }}" placeholder="Contoh: fiksi anak, pelajaran, agama"></label>
  </fieldset>

  <fieldset><legend>Fasilitas</legend>
    <p class="kecil lebar-penuh" style="margin:0">Isi sesuai kondisi sekarang. Kolom angka cukup diisi angka saja.</p>

    <label>Jumlah komputer (semua unit)
      <input name="jumlah_komputer" inputmode="numeric" value="{{ old('jumlah_komputer', $p->jumlah_komputer) }}">
      <small class="kecil">Hitung semua komputer, termasuk yang sedang rusak. Isi 0 jika tidak ada.</small></label>
    <label>Komputer yang masih berfungsi
      <input name="komputer_berfungsi" inputmode="numeric" value="{{ old('komputer_berfungsi', $p->komputer_berfungsi) }}">
      <small class="kecil">Tidak boleh lebih banyak dari jumlah komputer.</small></label>
    <label class="cek"><input type="checkbox" name="akses_internet" value="1" @checked(old('akses_internet', $p->akses_internet))> Ada akses internet yang bisa dipakai pengunjung</label>

    <label>Cara pengolahan buku
      <select name="pengolahan_buku" id="pengolahan_buku">
        <option value="">Pilih salah satu</option>
        @foreach(\App\Models\Perpustakaan::PENGOLAHAN as $k => $v)
          <option value="{{ $k }}" @selected(old('pengolahan_buku', $p->pengolahan_buku) === $k)>{{ $v }}</option>
        @endforeach
      </select>
      <small class="kecil">Pelabelan: buku diberi nomor klasifikasi dan label di punggung buku, tanpa aplikasi.</small></label>
    <label id="kolom-aplikasi">Nama aplikasi
      <input name="nama_aplikasi" maxlength="100" value="{{ old('nama_aplikasi', $p->nama_aplikasi) }}" placeholder="Contoh: SLiMS, INLISLite"></label>
    @if(!$p->pengolahan_buku && $p->aplikasi_pengolahan)
      <p class="kecil lebar-penuh" style="margin:0">Data lama tercatat memakai aplikasi atau pelabelan. Pilih salah satu di atas agar lebih jelas.</p>
    @endif

    <label>Pencahayaan ruang baca
      <select name="pencahayaan">
        <option value="">Pilih salah satu</option>
        @foreach(\App\Models\Perpustakaan::PENCAHAYAAN as $k => $v)
          <option value="{{ $k }}" @selected(old('pencahayaan', $p->pencahayaan) === $k)>{{ $v }}</option>
        @endforeach
      </select>
      <small class="kecil">Baik: nyaman membaca tanpa lampu tambahan. Kurang: gelap atau perlu lampu tambahan.</small></label>
    <label class="lebar-penuh">Catatan fasilitas (opsional)
      <input name="catatan_fasilitas" maxlength="300" value="{{ old('catatan_fasilitas', $p->catatan_fasilitas) }}" placeholder="Contoh: 2 komputer rusak, lampu di sudut kiri mati"></label>
  </fieldset>

  <fieldset><legend>Pengelola</legend>
    <label>Nama pengelola <input name="nama_pengelola" value="{{ old('nama_pengelola', $p->nama_pengelola) }}" required></label>
    <label>Kontak (angka saja) <input name="kontak_pengelola" inputmode="numeric" value="{{ old('kontak_pengelola', $p->kontak_pengelola) }}"></label>
  </fieldset>

  @if($dinasForm && !$ubah)
  <fieldset><legend>Akun pengelola</legend>
    <label class="cek"><input type="checkbox" name="buat_akun" id="buat-akun" value="1" @checked(old() ? old('buat_akun') : true)> Buatkan akun masuk untuk pengelola ini sekarang</label>
    <label class="lebar-penuh" id="kolom-akun">Email akun pengelola
      <input type="email" name="akun_email" value="{{ old('akun_email') }}" placeholder="email@contoh.com">
      <small class="kecil">Nama akun memakai nama pengelola di atas. Kata sandi awal dibuat otomatis, tampil sekali setelah disimpan, dan diganti pengelola saat pertama masuk.</small></label>
    <p class="kecil lebar-penuh" style="margin:0">Perpustakaan ini sudah ada datanya dan hanya butuh akun? Tambahkan lewat menu <a href="{{ route('akun') }}">Akun pengelola</a>.</p>
  </fieldset>
  @endif

  <fieldset><legend>Berkas pendukung (opsional)</legend>
    <label class="lebar-penuh">Surat atau SK perpustakaan, PDF/JPG/PNG maksimal 5 MB. Boleh dikosongkan dan diunggah nanti.
      <input type="file" name="berkas" accept=".pdf,.jpg,.jpeg,.png"></label>
    @if($p->link_berkas)<p class="kecil">Berkas saat ini: <a href="{{ $p->link_berkas }}" target="_blank" rel="noopener">buka</a>. Memilih berkas baru menambah berkas, bukan mengganti.</p>@endif
  </fieldset>

  <div class="aksi-form"><button class="tombol">Simpan data</button> <a class="tombol garis" href="{{ $kembali }}">Batal</a></div>
</form>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.css">
<script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.js"></script>
<script>
  const lat = document.getElementById('lat'), lng = document.getElementById('lng'), info = document.getElementById('info-titik');
  const awal = (lat.value && lng.value) ? [parseFloat(lat.value), parseFloat(lng.value)] : null;
  const peta = L.map('peta-pilih').setView(awal || [-0.5022, 117.1537], awal ? 16 : 12); // pusat Kota Samarinda
  L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '&copy; OpenStreetMap' }).addTo(peta);
  let marker = null;

  function taruh(a, b) {
    if (marker) {
      marker.setLatLng([a, b]);
    } else {
      marker = L.marker([a, b], { draggable: true }).addTo(peta);
      marker.on('dragend', () => { const p = marker.getLatLng(); taruh(p.lat, p.lng); });
    }
    lat.value = a.toFixed(6);
    lng.value = b.toFixed(6);
    info.textContent = 'Titik dipilih: ' + lat.value + ', ' + lng.value;
  }

  if (awal) taruh(awal[0], awal[1]);
  peta.on('click', e => taruh(e.latlng.lat, e.latlng.lng));
  setTimeout(() => peta.invalidateSize(), 200);

  document.getElementById('hapus-titik').onclick = () => {
    if (marker) { peta.removeLayer(marker); marker = null; }
    lat.value = ''; lng.value = '';
    info.textContent = 'Belum ada titik dipilih.';
  };
  document.getElementById('lokasi-saya').onclick = () => {
    if (!navigator.geolocation) return alert('Peramban ini tidak mendukung lokasi.');
    navigator.geolocation.getCurrentPosition(
      p => { taruh(p.coords.latitude, p.coords.longitude); peta.setView([p.coords.latitude, p.coords.longitude], 17); },
      () => alert('Lokasi tidak bisa diambil. Klik peta untuk menandai secara manual.')
    );
  };

  // pratinjau foto sebelum disimpan
  document.getElementById('foto').addEventListener('change', e => {
    const f = e.target.files[0];
    if (f) document.getElementById('pratinjau').src = URL.createObjectURL(f);
  });

  // kolom nama aplikasi hanya muncul jika pengolahan buku memakai aplikasi
  const pilihPengolahan = document.getElementById('pengolahan_buku'), kolomAplikasi = document.getElementById('kolom-aplikasi');
  const aturAplikasi = () => { kolomAplikasi.style.display = pilihPengolahan.value === 'aplikasi' ? '' : 'none'; };
  pilihPengolahan.addEventListener('change', aturAplikasi); aturAplikasi();

  // kolom email akun hanya tampil jika akun mau dibuat sekarang
  const cekAkun = document.getElementById('buat-akun'), kolomAkun = document.getElementById('kolom-akun');
  if (cekAkun) { const aturAkun = () => { kolomAkun.style.display = cekAkun.checked ? '' : 'none'; }; cekAkun.addEventListener('change', aturAkun); aturAkun(); }
</script>
@endsection
