<aside id="map-detail" class="detail-drawer" hidden aria-label="Detail peta">
  <button type="button" class="icon-btn close-detail" aria-label="Tutup detail"><i data-lucide="x"></i></button>
  <div id="detail-body"></div>
</aside>
<section id="route-bar" hidden class="glass-map-control">
  <span class="guide-symbol" aria-hidden="true"><i data-lucide="navigation"></i></span>
  <div class="route-copy" role="status">
    <small id="route-context"></small>
    <strong id="route-step"></strong>
    <small id="route-summary"></small>
    <progress id="route-progress" max="1" value="0" hidden aria-label="Kemajuan perjalanan"></progress>
  </div>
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
    <div class="atlas-options">
      <button type="button" data-view-angle="flat">2D datar</button>
      <button type="button" data-view-angle="overhead">3D atas</button>
      <button type="button" data-view-angle="angled">3D miring</button>
    </div>
    <p class="muted small-text">Untuk memiringkan peta, tahan klik kanan lalu geser ke atas, atau usap ke atas dengan dua jari.</p>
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
  <div class="trip-destination"><i data-lucide="map-pinned"></i><div><small>Lokasi saya menuju</small><strong id="route-dest"></strong></div></div>
  <div class="travel-options">
    @foreach (['foot-walking' => ['Jalan kaki', 'footprints'], 'cycling-regular' => ['Sepeda', 'bike'], 'driving-car' => ['Mobil', 'car']] as $profile => [$title, $symbol])
      <button type="button" class="btn-light" data-route-mode="{{ $profile }}" data-label="{{ $title }}" disabled>
        <i data-lucide="{{ $symbol }}"></i><span>{{ $title }}<small>Menunggu GPS</small></span><i data-lucide="chevron-right"></i>
      </button>
    @endforeach
  </div>
  <p class="muted small-text" id="route-status" role="status"></p>
  <button id="route-retry" type="button" class="btn-light" hidden>Hitung ulang</button>
  <small class="muted">Estimasi dari openrouteservice berdasarkan posisi awal dan tujuan, tanpa lalu lintas langsung.</small>
</dialog>
<dialog class="sheet" id="recent-panel">
  <div class="dialog-heading">
    <h2>Terbaru</h2><button class="icon-btn" data-close aria-label="Tutup"><i data-lucide="x"></i></button>
  </div>
  <p class="small-text muted">Tempat CIRCLE di perangkat ini dan hasil peta yang dibuka selama halaman ini aktif.</p>
  <div id="recent-list" class="choices"></div>
  <button id="clear-history" type="button" class="text-link">Hapus riwayat</button>
</dialog>
