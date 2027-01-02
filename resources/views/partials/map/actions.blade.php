{{-- Tombol data-open menunjuk dialog. Tombol data-action ditangani melalui onActions. --}}
<div class="map-actions" aria-label="Kontrol peta">
  @auth
    <button type="button" class="sos-trigger icon-btn" data-open="sos-sheet" aria-label="Kirim SOS">SOS</button>
  @endauth
  <button type="button" class="atlas-layer icon-btn glass-map-control" data-open="basemaps"
    aria-label="Lapisan dan tampilan peta" title="Lapisan peta"><i data-lucide="layers"></i></button>
  @auth
    <button type="button" class="icon-btn glass-map-control" data-open="my-areas" title="Area saya" aria-label="Area saya"><i data-lucide="house"></i></button>
    <button type="button" class="icon-btn glass-map-control" data-open="add-venue"  aria-label="Ajukan tempat atau UMKM"
      title="Ajukan tempat atau UMKM"><i data-lucide="map-pin-plus"></i></button>
  @else
    <a class="icon-btn glass-map-control" href="/map?propose=1" aria-label="Masuk untuk mengajukan tempat"
      title="Ajukan tempat atau UMKM"><i data-lucide="map-pin-plus"></i></a>
  @endauth
  <button type="button" class="icon-btn glass-map-control" data-open="recent-panel" title="Terbaru"
    aria-label="Tempat terbaru"><i data-lucide="history"></i></button>
  <button type="button" class="icon-btn glass-map-control" id="tilt-map" aria-pressed="false"
    title="Mode 3D">3D</button>
  <button type="button" class="icon-btn glass-map-control" data-open="map-more" aria-label="Alat peta"><i
      data-lucide="ellipsis"></i></button>
  <button type="button" class="icon-btn glass-map-control" data-action="locate-me" aria-label="Posisi saya"
    title="Posisi saya"><i data-lucide="locate-fixed" aria-hidden="true"></i></button>
  <button type="button" class="icon-btn glass-map-control" data-action="recenter" aria-label="Tampilkan semua pin"
    title="Tampilkan semua pin"><i data-lucide="focus" aria-hidden="true"></i></button>
  <div class="map-zoom">
    <button type="button" class="icon-btn" data-action="map-zoom-in" aria-label="Perbesar peta"><i data-lucide="plus"
        aria-hidden="true"></i></button>
    <button type="button" class="icon-btn" data-action="map-zoom-out" aria-label="Perkecil peta"><i data-lucide="minus"
        aria-hidden="true"></i></button>
  </div>
</div>
