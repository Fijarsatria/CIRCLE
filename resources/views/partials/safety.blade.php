<dialog id="sos-sheet" class="sheet" aria-labelledby="sos-heading">
 <div class="dialog-heading"><h2 id="sos-heading">Kirim SOS</h2><button type="button" class="icon-btn" data-close aria-label="Tutup"><i data-lucide="x"></i></button></div>
 <form id="sos-form">
  <p>Siapa yang perlu segera menghubungimu?</p>
  @include('partials.recipients')
  <label class="venue-check"><input type="checkbox" name="position" checked>Sertakan posisi saat ini jika tersedia</label>
  <p class="small-text muted">Dikirim ke notifikasi CIRCLE. Penerima mungkin belum online. Lokasi bisa dibuka selama 30 menit. Hubungi layanan darurat setempat jika kamu dalam bahaya.</p>
  <button type="button" class="btn-light" id="remember-sos">Ingat pilihan penerima di perangkat ini</button>
  <p role="status" class="small-text" id="sos-status"></p>
  <button class="btn-danger full" type="submit">Kirim SOS sekarang</button>
 </form>
</dialog>
<dialog id="check-in" class="sheet">
 <div class="dialog-heading"><h2>Kamu aman?</h2></div>
 <p>Kecepatanmu turun mendadak. Bisa jadi kamu hanya mengerem. Belum ada SOS yang dikirim.</p>
 <div class="button-row"><button class="btn-light" data-close>Saya aman</button><button type="button" class="btn-danger" id="need-help">Buka SOS</button></div>
</dialog>
<dialog class="sheet" id="alert-settings">
 <div class="dialog-heading"><h2>Pengingat area</h2><button class="icon-btn" data-close aria-label="Tutup"><i data-lucide="x"></i></button></div>
 <form id="edit-alerts">
  @include('partials.boundary')
  <p class="muted small-text">Kosongkan penerima untuk menonaktifkan pengingat.</p>
  <div class="form-error" hidden role="alert"></div>
  <button type="submit" class="btn-primary">Simpan pengingat</button>
 </form>
</dialog>
