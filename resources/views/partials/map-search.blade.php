<div class="atlas-head">
  <form class="atlas-search" role="search" id="atlas-search" autocomplete="off">
    <div class="atlas-input">
      <button type="submit" class="atlas-submit" aria-label="Cari tempat lebih luas"><i data-lucide="search"></i></button>
      <input id="atlas-query" type="search" maxlength="90" placeholder="Cari tempat atau jalan"
        aria-label="Cari di peta" aria-controls="atlas-results" enterkeyhint="search" autocomplete="off">
      <button type="button" class="atlas-clear" aria-label="Tutup pencarian" hidden><i data-lucide="x"></i></button>
      <button type="button" class="atlas-filter" data-open="map-filter" aria-label="Filter peta"><i
          data-lucide="sliders-horizontal"></i></button>
    </div>
    <section hidden id="atlas-results" aria-label="Hasil pencarian peta">
      <p role="status" id="atlas-status"></p>
      <small class="atlas-privacy">Mulai 3 karakter, kata kunci dikirim ke HeiGIT tanpa GPS.</small>
      <div id="atlas-items"></div>
      <div class="atlas-results-footer">
        <button type="button" id="atlas-more" hidden>Cari di seluruh dunia</button>
        <a href="/search" id="atlas-social"><i data-lucide="users-round"></i>Orang &amp; momen</a>
      </div>
    </section>
  </form>
  <button type="button" class="atlas-layer" data-open="basemaps" aria-label="Lapisan dan tampilan peta"
    title="Lapisan peta"><i data-lucide="layers"></i></button>
  @auth<button type="button" class="sos-trigger" data-open="sos-sheet" aria-label="Kirim SOS">SOS</button>@endauth
</div>
<dialog class="sheet phone-sheet" id="map-more">
  <div class="dialog-heading">
    <h2>Alat peta</h2><button class="icon-btn" data-close type="button" aria-label="Tutup"><i
        data-lucide="x"></i></button>
  </div>
  <div class="phone-grid">
    <button type="button" data-open="recent-panel"><i data-lucide="history"></i>Terbaru</button>
  @auth<button type="button" data-open="add-venue"><i data-lucide="map-pin-plus"></i>Ajukan tempat</button>@else<a
    href="/map?propose=1"><i data-lucide="map-pin-plus"></i>Ajukan tempat</a>@endauth
  <button type="button" data-action="recenter"><i data-lucide="focus"></i>Semua pin</button>
  <button type="button" data-action="map-zoom-out"><i data-lucide="minus"></i>Perkecil</button>
  <button type="button" data-action="map-zoom-in"><i data-lucide="plus"></i>Perbesar</button>
  <button type="button" data-open="basemaps"><i data-lucide="layers"></i>Lapisan</button>
</div>
</dialog>
