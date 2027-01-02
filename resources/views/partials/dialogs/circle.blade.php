{{-- PIC Fijar. Form ini memanggil CircleController::createCircle, lalu circles.ts menyegarkan daftar. --}}
<dialog id="create-circle" class="sheet" aria-labelledby="new-circle-heading">
  <div class="dialog-heading">
    <h2 id="new-circle-heading">Circle baru</h2>
    <button class="icon-btn" data-close aria-label="Tutup"><i data-lucide="x"></i></button>
  </div>
  <p class="muted">Buat ruang untuk orang yang kamu percaya.</p>
  <form data-api="/api/circles" data-circle-create>
    <label>Nama circle<input name="name" maxlength="60" required
        placeholder="Misalnya: Teman sepulang kelas"></label>
    <label>Deskripsi singkat
      <textarea name="description" maxlength="160"></textarea>
    </label>
    @include('partials.circle-color-select', ['currentColor' => null])
    <div class="form-error" role="alert" hidden></div>
    <button class="btn-primary full">Buat circle</button>
  </form>
</dialog>
<dialog id="circle-badge-dialog" class="sheet" aria-labelledby="circle-badge-title">
  <div class="dialog-heading">
    <h2 id="circle-badge-title">Penanda circle</h2>
    <button type="button" class="icon-btn" data-close aria-label="Tutup"><i data-lucide="x"
        aria-hidden="true"></i></button>
  </div>
  <form id="circle-badge-form">
    @include('partials.circle-color-select', ['currentColor' => null])
    <div class="form-error" role="alert" hidden></div>
    <button type="submit" class="btn-primary full">Simpan penanda</button>
  </form>
</dialog>
