<dialog id="story-viewer" class="media-stage" aria-label="Momen di Beranda">
  <div class="story-visual"></div>
  <div class="story-header">
    <div class="story-bars"></div>
    <div class="story-owner">
      <div id="story-avatar"></div>
      <div class="story-who"><strong></strong><small></small></div>
      <button class="stage-button" id="story-sound" aria-label="Nyalakan suara" hidden><i
          data-lucide="volume-x"></i></button>
      <button class="stage-button" id="story-play" aria-label="Jeda"><i data-lucide="pause"></i></button>
      <button class="stage-button" data-close aria-label="Tutup momen" autofocus><i data-lucide="x"></i></button>
    </div>
  </div>
  <button id="story-back" class="story-side" aria-label="Momen sebelumnya"><i data-lucide="chevron-left"></i></button>
  <button id="story-next" class="story-side" aria-label="Momen selanjutnya"><i data-lucide="chevron-right"></i></button>
  <div class="story-bottom">
    <button id="story-point"><i data-lucide="map-pin"></i><span></span></button>
    <p id="story-copy"></p>
    <div class="story-interactions"></div>
  </div>
</dialog>
<dialog id="peer-card" class="sheet" aria-labelledby="peer-name">
  <button class="icon-btn" data-close aria-label="Tutup"><i data-lucide="x"></i></button>
  <div id="peer-avatar"></div>
  <h2 id="peer-name"></h2>
  <p class="muted">Belum ada momen aktif yang bisa kamu lihat.</p>
  <div class="button-row"><a href="/chat" class="btn-primary"><i data-lucide="messages-square"></i>Kirim pesan</a>
    <button type="button" class="btn-light" id="peer-live"><i data-lucide="navigation"></i>Lihat lokasi live</button>
  </div>
</dialog>
