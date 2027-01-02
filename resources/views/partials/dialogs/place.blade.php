{{-- PIC Azizah. PlaceController menyimpan koordinat hanya untuk pemilik akun. --}}
<dialog id="save-place" class="sheet" aria-labelledby="save-place-title">
  <div class="dialog-heading">
    <h2 id="save-place-title">Simpan tempat</h2>
    <button class="icon-btn" data-close aria-label="Tutup"><i data-lucide="x"></i></button>
  </div>
  <form data-api="/api/places">
    <label>Nama tempat<input name="name" required maxlength="80"></label>
    <input type="hidden" name="venue_id">
    <label>Foto atau video pribadi · maks. 30 MB<input type="file" name="media"
        accept="image/jpeg,image/png,image/webp,video/mp4,video/webm"></label>
    <label>Catatan<input name="note" maxlength="160"></label>
    <button type="button" class="btn-light" id="place-use-location"><i data-lucide="locate-fixed"
        aria-hidden="true"></i>Gunakan lokasi perangkat</button>
    <p id="place-location-feedback" class="muted small-text" role="status">Kamu juga bisa mengisi koordinat secara
      manual.</p>
    <div class="form-columns">
      <label>Latitude<input name="latitude" type="number" step="any" min="-90" max="90"
          required></label>
      <label>Longitude<input name="longitude" type="number" step="any" min="-180" max="180"
          required></label>
    </div>
    <div class="form-error" role="alert" hidden></div>
    <details class="fence-options">
      <summary>Pengingat tiba dan pergi</summary>@include('partials.boundary')
    </details>
    <button class="btn-primary full">Simpan untukku</button>
  </form>
</dialog>
