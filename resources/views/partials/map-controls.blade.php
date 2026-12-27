<aside id="map-detail" class="detail-drawer" hidden aria-label="Detail peta">
  <button type="button" class="icon-btn close-detail" aria-label="Tutup detail"><i data-lucide="x"></i></button>
  <div id="detail-body"></div>
</aside>
<section id="route-bar" hidden class="glass-map-control">
  <span class="guide-symbol"><i data-lucide="navigation"></i></span><div><strong id="route-step"></strong><small id="route-summary"></small></div>
  <button type="button" class="btn-light" id="route-recalculate" hidden>Rute baru</button>
  <button type="button" id="route-start" class="btn-primary">Mulai</button>
  <button class="icon-btn" id="route-follow" type="button" hidden aria-label="Pusatkan kembali" title="Pusatkan kembali"><i data-lucide="locate-fixed"></i></button>
  <button type="button" class="icon-btn" id="route-end" aria-label="Tutup rute"><i data-lucide="x"></i></button>
</section>
<dialog id="basemaps" class="sheet">
  <div class="dialog-heading">
    <h2>Tampilan MAPID</h2><button class="icon-btn" data-close aria-label="Tutup"><i data-lucide="x"></i></button>
  </div>
  <div class="basemap-grid">
    @foreach (['light' => ['Terang', 'sun'], 'basic' => ['Jalan', 'map'], 'dark' => ['Gelap', 'moon'], 'satellite' => ['Satelit', 'layers']] as $style => [$title, $symbol])
      <button type="button" data-style="{{ $style }}"><i
          data-lucide="{{ $symbol }}"></i>{{ $title }}</button>
    @endforeach
  </div>
  <p class="muted small-text">Tema aplikasi mengikuti lapisan peta. Satelit dan Gelap memakai tema gelap.</p>
  <div class="layer-controls">
    <h3>Sudut pandang</h3>
    <div class="atlas-options"><button type="button" data-dimension="2">2D · Datar</button><button type="button"
        data-dimension="3">3D · Miring</button></div>
    <h3>Nama dan ikon tempat</h3>
    <div class="atlas-options">
      @foreach (['off' => 'Mati', 'sparse' => 'Jarang', 'normal' => 'Normal', 'dense' => 'Rapat'] as $key => $label)
        <button type="button" data-density="{{ $key }}">{{ $label }}</button>
      @endforeach
    </div>
    <h3>Ukuran penanda</h3>
    <div class="atlas-options">
      @foreach (['small' => 'Kecil', 'medium' => 'Sedang', 'large' => 'Besar'] as $key => $label)
        <button type="button" data-pin-size="{{ $key }}">{{ $label }}</button>
      @endforeach
    </div>
  </div>
  <button type="button" class="btn-primary full" data-close>Selesai</button>
</dialog>
<dialog class="sheet" id="route-options">
  <div class="dialog-heading">
    <h2>Rute perjalanan</h2><button class="icon-btn" data-close aria-label="Tutup"><i data-lucide="x"></i></button>
  </div>
  <strong id="route-dest"></strong>
  <div class="travel-options">
    @foreach (['foot-walking' => ['Jalan kaki', 'footprints'], 'cycling-regular' => ['Sepeda', 'bike'], 'driving-car' => ['Mobil', 'car']] as $profile => [$title, $symbol])
      <button type="button" class="btn-light" data-route-mode="{{ $profile }}"><i
          data-lucide="{{ $symbol }}"></i>{{ $title }}</button>
    @endforeach
  </div>
  <p class="muted small-text" id="route-status" role="status">Pilih moda untuk menghitung rute. Titik awal dari GPS dan tujuan akan
    dikirim ke openrouteservice.</p>
</dialog>
<dialog class="sheet" id="recent-panel">
  <div class="dialog-heading">
    <h2>Terbaru</h2><button class="icon-btn" data-close aria-label="Tutup"><i data-lucide="x"></i></button>
  </div>
  <p class="small-text muted">Tempat CIRCLE di perangkat ini dan hasil peta yang dibuka selama halaman ini aktif.</p>
  <div id="recent-list" class="choices"></div>
  <button id="clear-history" type="button" class="text-link">Hapus riwayat</button>
</dialog>
