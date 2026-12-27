<dialog id="moment-camera" class="media-stage" aria-label="Kamera momen">
  <video id="lens" playsinline autoplay muted></video>
  <div id="lens-grid" hidden></div>
  <header class="lens-head">
    <button type="button" class="stage-button" data-close aria-label="Tutup kamera"><i data-lucide="x"></i></button>
    <strong>Momen</strong>
    <button type="button" class="stage-button" id="lens-lines" aria-label="Kisi kamera" aria-pressed="false"><i
        data-lucide="grid-3x3"></i></button>
    <button type="button" class="stage-button" id="lens-timer" aria-label="Pengatur waktu"><i
        data-lucide="timer"></i><span>0 dtk</span></button>
    <button type="button" class="stage-button" id="lens-audio" aria-label="Rekam suara" aria-pressed="false" hidden><i
        data-lucide="mic-off"></i></button>
  </header>
  <div class="lens-status" role="status">
    <p id="lens-hint"></p>
    <button type="button" id="lens-file-open" hidden>Buka galeri</button>
    <button type="button" id="lens-retry" class="btn-light" hidden>Coba lagi</button>
  </div>
  <footer class="lens-bottom">
    <span id="lens-clock" hidden></span>
    <div class="lens-modes">
      <button id="lens-photo" type="button" aria-pressed="true">Foto</button>
      <button id="lens-video" type="button" aria-pressed="false">Video</button>
    </div>
    <div class="lens-controls">
      <button type="button" id="lens-gallery" class="stage-button" aria-label="Pilih dari galeri"><i
          data-lucide="images"></i></button>
      <button type="button" id="shutter" aria-label="Ambil foto" disabled></button>
      <button type="button" id="lens-switch" class="stage-button" aria-label="Balik kamera"><i
          data-lucide="switch-camera"></i></button>
    </div>
    <small id="lens-detail">Pratinjau sebelum dibagikan · Aktif 24 jam</small>
    <input type="file" id="lens-file" accept="image/jpeg,image/png,image/webp,video/mp4,video/webm,.mp4,.webm"
      hidden>
  </footer>
</dialog>
