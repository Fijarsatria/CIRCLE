{{-- PIC Azizah. moments.ts mengisi moment_id sesuai kartu yang ditekan. --}}
<dialog id="report-dialog" class="sheet" aria-labelledby="report-title">
  <div class="dialog-heading">
    <h2 id="report-title">Laporkan</h2>
    <button class="icon-btn" data-close aria-label="Tutup"><i data-lucide="x"></i></button>
  </div>
  <form data-api="/api/reports">
    <input name="moment_id" type="hidden">
    <input name="reported_user_id" type="hidden">
    <label>Alasan laporan
      <textarea name="reason" required minlength="5" maxlength="200" placeholder="Jelaskan apa yang terjadi"></textarea>
    </label>
    <p class="muted small-text" id="report-help"></p>
    <div class="form-error" role="alert" hidden></div>
    <button class="btn-primary full">Kirim laporan</button>
  </form>
</dialog>
<dialog id="block-dialog" class="sheet" aria-labelledby="block-title">
  <div class="dialog-heading">
    <h2 id="block-title">Blokir pengguna</h2>
    <button type="button" class="icon-btn" data-close aria-label="Tutup"><i data-lucide="x"
        aria-hidden="true"></i></button>
  </div>
  <p class="muted">Akses momen, chat, dan lokasi akan dibatasi dua arah. Kamu bisa membuka blokir dari halaman Teman.
  </p>
  <form id="block-form">
    <label>Alasan untuk catatanmu <span class="muted">(opsional)</span>
      <textarea name="reason" rows="3" maxlength="200" aria-describedby="block-privacy"></textarea>
    </label>
    <p class="small-text muted" id="block-privacy">Catatan ini hanya terlihat olehmu.</p>
    <div class="form-error" role="alert" hidden></div>
    <button type="submit" class="btn-danger full">Blokir pengguna</button>
  </form>
</dialog>
