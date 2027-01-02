<dialog id="my-areas" class="sheet" aria-labelledby="areas-title">
  <div class="dialog-heading">
    <div class="heading-with-icon"><span class="feature-icon"><i data-lucide="house"></i></span><h2 id="areas-title">Area saya</h2></div>
    <button class="icon-btn" data-close aria-label="Tutup"><i data-lucide="x"></i></button>
  </div>
  <p>Tandai rumah, kampus, atau tempat lain. Orang pilihanmu akan mendapat kabar saat kamu tiba dan pergi.</p>
  <div class="area-options">
    <button class="btn-primary" id="area-gps"><i data-lucide="locate-fixed"></i>Tandai posisi saya</button>
    <button class="btn-light" id="area-manual"><i data-lucide="map-pin"></i>Pilih titik di peta</button>
    <p id="area-feedback" class="small-text muted" role="status"></p>
    <div id="area-list"></div>
    <button class="btn-light" id="area-live"><i data-lucide="navigation"></i>Atur Lokasi live</button>
    <p class="muted small-text">Buka CIRCLE dengan Lokasi live aktif. Tunggu GPS stabil setidaknya 12 detik di setiap sisi batas. Posisi awal tidak memicu notifikasi.</p>
  </div>
</dialog>
<section id="area-preview" hidden aria-label="Pilih batas area">
  <strong>Geser peta untuk mengatur titik tengah</strong>
  @include('partials.radius')
  <div class="button-row">
    <button class="btn-light" id="area-cancel">Batal</button>
    <button class="btn-primary" id="area-next">Pilih penerima</button>
  </div>
</section>
<dialog class="sheet" id="area-create" aria-labelledby="area-title">
  <div class="dialog-heading">
    <h2 id="area-title">Kabar tiba &amp; pergi</h2>
    <button class="icon-btn" data-close aria-label="Tutup"><i data-lucide="x"></i></button>
  </div>
  <form data-api="/api/places">
    <input type="hidden" name="require_alerts" value="1">
    <input type="hidden" name="latitude">
    <input type="hidden" name="longitude">
    <input type="hidden" name="radius">
    <label>Nama area<input name="name" required maxlength="80" placeholder="Misalnya Rumah Idaman"></label>
    <button type="button" id="area-back" class="btn-light"></button>
    <strong>Siapa yang ingin kamu kabari?</strong>
    @include('partials.recipients')
    <p class="muted small-text">Penerima akan melihat nama area. Untuk membagikan perjalananmu juga, pilih mereka di Lokasi live dan biarkan tab CIRCLE terlihat.</p>
    <div class="form-error" role="alert" hidden></div>
    <button type="submit" class="btn-primary full">Simpan area</button>
  </form>
</dialog>
