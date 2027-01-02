{{-- ui.ts memakai dialog ini untuk konfirmasi keluar Circle, blokir, dan hapus tempat. --}}
<dialog id="confirm-dialog" class="sheet" aria-labelledby="confirm-title" aria-describedby="confirm-copy">
  <div class="dialog-heading">
    <h2 id="confirm-title">Konfirmasi tindakan</h2>
    <button class="icon-btn" data-close aria-label="Tutup"><i data-lucide="x"></i></button>
  </div>
  <p id="confirm-copy"></p>
  <p id="confirm-error" class="form-error" role="alert" tabindex="-1" hidden></p>
  <div class="button-row">
    <button class="btn-light" data-close>Batal</button>
    <button class="btn-danger" id="confirm-yes">Lanjutkan</button>
  </div>
</dialog>
