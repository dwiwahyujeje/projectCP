@extends(($dalamAdmin ?? false) ? 'layouts.admin' : 'layouts.app')
@section('judul', 'Peta Persebaran')
@section('penuh', '1')
@section('konten')
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.css">

<div class="peta-wrap">
  <div id="peta"></div>

  <aside class="panel-peta">
    <div class="panel-kepala">
      <h1>Peta Perpustakaan</h1>
      <p>Temukan perpustakaan binaan di sekitarmu.</p>
      <div class="kolom-cari"><svg class="ik"><use href="#i-cari"/></svg><input id="cari" placeholder="Cari nama perpustakaan" autocomplete="off"></div>
      <div class="chip-peta" id="chip-jenis"></div>
      <select id="kec" aria-label="Kecamatan"><option value="">Semua kecamatan</option>
        @foreach($daftarKecamatan as $k)<option value="{{ $k }}">{{ $k }}</option>@endforeach</select>
    </div>
    <div class="hitung"><span id="hitung">&nbsp;</span>
      @if(count($titik) < $total)<span title="Perpustakaan tanpa koordinat tidak bisa ditampilkan di peta">{{ $total - count($titik) }} belum ada koordinat</span>@endif</div>
    <div class="daftar-peta" id="daftar"></div>
  </aside>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.js"></script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet.markercluster/1.5.3/MarkerCluster.min.css">
<script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet.markercluster/1.5.3/leaflet.markercluster.js"></script>
<script>
  const titik = @json($titik);
  const WARNA = { 'Perpustakaan Sekolah': '#4f6b2d', 'Perpustakaan Umum': '#2f6fdf', 'Perpustakaan Khusus': '#e08a1e', 'Perpustakaan Perguruan Tinggi': '#8b5cf6' };
  const DEFAULT_FOTO = @json(asset('img/default-sekolah.svg'));
  const JENIS = @json($jenis);
  const aktif = new Set(JENIS);

  const peta = L.map('peta', { zoomControl: false }).setView([-0.5022, 117.1537], 12); // pusat Kota Samarinda
  L.control.zoom({ position: 'bottomright' }).addTo(peta);
  L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
    maxZoom: 19, attribution: '&copy; OpenStreetMap'
  }).addTo(peta);

  const klaster = L.markerClusterGroup({
    showCoverageOnHover: false, maxClusterRadius: 50,
    iconCreateFunction: c => L.divIcon({ html: '<div><span>' + c.getChildCount() + '</span></div>', className: 'klaster', iconSize: [40, 40] })
  });
  peta.addLayer(klaster);

  const el = (tag, kelas, teks) => { const e = document.createElement(tag); if (kelas) e.className = kelas; if (teks !== undefined) e.textContent = teks; return e; };
  const pendek = j => j.replace('Perpustakaan ', '');

  function isiPopup(t) {
    const w = el('div');
    const foto = el('div', 'p-foto'); const img = el('img'); img.src = t.foto; img.alt = t.nama;
    img.onerror = () => { img.onerror = null; img.src = DEFAULT_FOTO; }; foto.appendChild(img); w.appendChild(foto);
    const isi = el('div', 'p-isi');
    isi.appendChild(el('span', 'p-jenis', pendek(t.jenis)));
    isi.appendChild(el('strong', '', t.nama));
    isi.appendChild(el('div', '', t.alamat));
    isi.appendChild(el('div', '', t.kecamatan + ' · ' + t.koleksi.toLocaleString('id-ID') + ' judul koleksi'));
    const a = el('a', '', 'Lihat detail →'); a.href = t.url; isi.appendChild(a);
    w.appendChild(isi);
    return w;
  }

  titik.forEach(t => {
    const warna = WARNA[t.jenis] || '#4f6b2d';
    t._warna = warna;
    t._m = L.marker([t.lat, t.lng], { icon: L.divIcon({ className: '', html: '<div class="pin" style="--w:' + warna + '"></div>', iconSize: [34, 34], iconAnchor: [17, 41], popupAnchor: [0, -42] }) });
    t._m.bindPopup(isiPopup(t), { className: 'popup-perpus', maxWidth: 260, minWidth: 260, closeButton: false });
  });

  // chip jenis (bisa dinyalakan atau dimatikan)
  const chip = document.getElementById('chip-jenis');
  JENIS.forEach(j => {
    const n = titik.filter(t => t.jenis === j).length;
    const b = el('button'); b.type = 'button';
    const dot = el('span', 't'); dot.style.setProperty('--w', WARNA[j] || '#4f6b2d');
    b.appendChild(dot); b.appendChild(document.createTextNode(pendek(j) + ' (' + n + ')'));
    b.onclick = () => { aktif.has(j) ? aktif.delete(j) : aktif.add(j); b.classList.toggle('mati', !aktif.has(j)); terapkan(true); };
    chip.appendChild(b);
  });

  const kolomCari = document.getElementById('cari'), kolomKec = document.getElementById('kec');
  const daftar = document.getElementById('daftar'), hitung = document.getElementById('hitung');

  function terapkan(sesuaikan) {
    const q = kolomCari.value.trim().toLowerCase(), kec = kolomKec.value;
    const tampil = titik.filter(t => aktif.has(t.jenis) && (!kec || t.kecamatan === kec) && (!q || t.nama.toLowerCase().includes(q)));
    klaster.clearLayers();
    tampil.forEach(t => klaster.addLayer(t._m));
    hitung.textContent = tampil.length + ' dari ' + titik.length + ' perpustakaan di peta';

    daftar.replaceChildren();
    if (!tampil.length) daftar.appendChild(el('p', 'kecil', 'Tidak ada perpustakaan yang cocok.')).style.padding = '18px';
    tampil.forEach(t => {
      const b = el('div', 'butir'); b.style.setProperty('--w', t._warna);
      const img = el('img'); img.src = t.foto; img.alt = ''; img.loading = 'lazy';
      img.onerror = () => { img.onerror = null; img.src = DEFAULT_FOTO; };
      const isi = el('div'); isi.appendChild(el('strong', '', t.nama));
      const s = el('span'); s.appendChild(el('i')); s.appendChild(document.createTextNode(pendek(t.jenis) + ' · ' + t.kecamatan)); isi.appendChild(s);
      b.appendChild(img); b.appendChild(isi);
      b.onclick = () => klaster.zoomToShowLayer(t._m, () => { peta.flyTo([t.lat, t.lng], Math.max(peta.getZoom(), 16), { duration: .6 }); t._m.openPopup(); });
      daftar.appendChild(b);
    });
    if (sesuaikan && tampil.length) peta.fitBounds(L.latLngBounds(tampil.map(t => [t.lat, t.lng])).pad(0.2), { maxZoom: 16 });
  }

  kolomCari.addEventListener('input', () => terapkan(false));
  kolomKec.addEventListener('change', () => terapkan(true));
  terapkan(true);
</script>
@endsection
