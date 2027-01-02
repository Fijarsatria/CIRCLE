{{-- circle-invites.ts memuat daftar teman dan status mereka di Circle ini. --}}
<dialog id="invite-dialog" class="sheet" aria-labelledby="invite-heading">
  <div class="dialog-heading">
    <h2 id="invite-heading">Undang teman</h2>
    <button type="button" class="icon-btn" data-close aria-label="Tutup"><i data-lucide="x"></i></button>
  </div>
  <form id="invite-form">
    <label for="invite-search">Cari teman</label>
    <input id="invite-search" type="search" placeholder="Ketik nama teman" autocomplete="off" aria-controls="invite-friends">
    <p id="invite-status" class="muted small-text" role="status"></p>
    <fieldset id="invite-friends" class="invite-friends" aria-label="Pilih teman" hidden></fieldset>
    <p id="invite-count" class="muted small-text" aria-live="polite" hidden></p>
    <p class="muted small-text">Teman akan menerima undangan di Notifikasi. Setelah menerima, mereka bisa ikut melihat lokasi yang kamu bagikan ke Circle.</p>
    <div class="form-error" role="alert" hidden></div>
    <button type="submit" class="btn-primary full" disabled>Kirim undangan</button>
  </form>
  <details class="fence-options">
    <summary>Undang dengan email</summary>
    <form id="invite-email-form">
      <label>Email akun CIRCLE<input name="email" type="email" required autocomplete="off"></label>
      <div class="form-error" role="alert" hidden></div>
      <button type="submit" class="btn-light full">Kirim undangan</button>
    </form>
  </details>
</dialog>
