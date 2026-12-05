{{-- Form dengan data-api dikirim oleh resources/ts/http.ts setelah tombol Simpan ditekan. --}}
{{-- PIC Roby. moments.ts membuka form ini, lalu http.ts mengirim foto dan audiens ke MomentController. --}}
<dialog id="create-moment" class="sheet">
  <div class="dialog-heading">
    <div><span class="eyebrow">BAGIKAN HAL KECIL</span>
      <h2>Momen baru</h2>
    </div>
    <button class="icon-btn" data-close aria-label="Tutup"><i data-lucide="x"></i></button>
  </div>
  <form data-api="/api/moments" enctype="multipart/form-data" data-reload="1">
    <label class="upload-zone"><i data-lucide="image-plus"></i><strong>Pilih foto momenmu</strong><span>JPG, PNG, WebP ·
        maksimal 5
        MB</span>
      <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" required
        id="photo-input"></label><img id="photo-preview" alt="Pratinjau foto pilihan" hidden>
    <label>Ceritakan
      momenmu
      <textarea name="caption" rows="3" maxlength="500" placeholder="Apa yang membuat hari ini berkesan?" required></textarea>
    </label>
    <div>
      <label>Siapa yang boleh melihat?<select name="audience" id="moment-audience">
          <option value="friends">Teman</option>
          <option value="circle">Circle pilihan</option>
          <option value="self">Hanya saya</option>
          @if (auth()->user()?->visibility === 'public')
            <option value="public">Publik</option>
          @endif
        </select>
      </label>
      {{-- moments.ts menampilkan dan mewajibkan kolom ini hanya saat audiens Circle dipilih. --}}
      <label id="moment-circle-field" hidden>Circle<select name="circle_id" data-circle-select disabled>
          <option value="">Pilih untuk audiens circle</option>
          @foreach ($circles->where('state', 'accepted') as $circle)
            <option value="{{ $circle->id }}">{{ $circle->name }}</option>
          @endforeach
        </select>
      </label>
    </div>
    <div class="button-row">
      <button type="button" class="btn-light" id="moment-use-location">
        <i data-lucide="locate-fixed" aria-hidden="true"></i>Gunakan lokasi saya
      </button>
      <button type="button" class="text-link" id="moment-clear-location">Hapus lokasi</button>
    </div>
    <p class="muted small-text" id="moment-location-status" role="status">Lokasi opsional dan hanya disimpan untuk momen ini.</p>
    <details>
      <summary>Tambahkan lokasi posting secara manual</summary>
      <p class="muted small-text">Opsional. Lokasi ini tetap pada momen dan tidak mengikuti perangkatmu.</p>
      <label>Nama tempat<input name="place_name" maxlength="80"></label>
      <div class="form-columns">
        <label>Latitude<input name="latitude" type="number" step="any" min="-90" max="90"></label>
        <label>Longitude<input name="longitude" type="number" step="any" min="-180" max="180"></label>
      </div>
    </details>
    <div class="form-error" role="alert" hidden></div>
    <button class="btn-primary full"><i data-lucide="send"></i>Bagikan momen</button>
  </form>
</dialog>
{{-- PIC Fijar. Form ini memanggil CircleController::createCircle, lalu circles.ts menyegarkan daftar. --}}
<dialog id="create-circle" class="sheet">
  <div class="dialog-heading">
    <h2>Circle baru</h2>
    <button class="icon-btn" data-close aria-label="Tutup"><i data-lucide="x"></i></button>
  </div>
  <p class="muted">Buat ruang untuk orang yang kamu percaya.</p>
  <form data-api="/api/circles" data-circle-create>
    <label>Nama circle<input name="name" maxlength="60" required
        placeholder="Misalnya: Teman sepulang kelas"></label>
    <label>Deskripsi singkat
      <textarea name="description" maxlength="160"></textarea>
    </label>
    <div class="form-error" role="alert" hidden></div>
    <button class="btn-primary full">Buat circle</button>
  </form>
</dialog>
{{-- PIC Fijar. location.ts meminta izin GPS setelah form persetujuan dikirim. --}}
<dialog id="share-location" class="sheet">
  <div class="dialog-heading">
    <div><i data-lucide="shield-check" class="feature-icon"></i>
      <h2>Bagikan dengan sadar.</h2>
    </div>
    <button class="icon-btn" data-close aria-label="Tutup"><i data-lucide="x"></i></button>
  </div>
  {{-- PIC Fijar (FR06): pilihan circle dan persetujuan sebelum meminta lokasi browser. --}}
  <p class="muted">Anggota circle yang kamu pilih bisa melihat lokasi terbaru saat tab CIRCLE aktif. Berhenti kapan
    saja dari panel peta.</p>
  <form id="share-form">
    <label>Bagikan ke circle
      <select name="circle_id" data-circle-select required>
        <option value="">Pilih circle</option>
        @foreach ($circles->where('state', 'accepted') as $circle)
          <option value="{{ $circle->id }}">{{ $circle->name }}</option>
        @endforeach
      </select>
    </label>
    <div class="inline-note"><i data-lucide="info" aria-hidden="true"></i>Berbagi tanpa batas durasi selama tab aktif.
      Jika pembaruan terhenti, posisi akan disembunyikan dalam satu menit.</div>
    <div class="form-error" role="alert" hidden></div>
    <button class="btn-primary full">Izinkan dan mulai
      berbagi</button>
  </form>
</dialog>
{{-- PIC Fijar. circles.ts menyertakan ID Circle dari tombol Undang saat mengirim email. --}}
<dialog id="invite-dialog" class="sheet">
  <div class="dialog-heading">
    <h2>Undang ke circle</h2>
    <button class="icon-btn" data-close aria-label="Tutup"><i data-lucide="x"></i></button>
  </div>
  <form id="invite-form">
    <label>Email pengguna<input name="email" type="email" required placeholder="teman@circle.test"></label>
    <p class="muted small-text">Penerima harus memiliki akun dan menerima undangan.</p>
    <div class="form-error" role="alert" hidden></div>
    <button class="btn-primary full">Kirim undangan</button>
  </form>
</dialog>
{{-- PIC Fijar. circles.ts mengisi #members-list dari respons GET /api/circles/{circle}. --}}
<dialog id="members-dialog" class="sheet">
  <div class="dialog-heading">
    <h2 id="members-title">Anggota circle</h2>
    <button class="icon-btn" data-close aria-label="Tutup"><i data-lucide="x"></i></button>
  </div>
  <div id="members-list"></div>
</dialog>
{{-- PIC Azizah. moments.ts mengisi moment_id sesuai kartu yang ditekan. --}}
<dialog id="report-dialog" class="sheet">
  <div class="dialog-heading">
    <h2>Laporkan momen</h2>
    <button class="icon-btn" data-close aria-label="Tutup"><i data-lucide="x"></i></button>
  </div>
  <form data-api="/api/reports">
    <input name="moment_id" type="hidden">
    <label>Alasan laporan
      <textarea name="reason" required minlength="5" maxlength="200" placeholder="Jelaskan masalah pada momen ini"></textarea>
    </label>
    <p class="muted small-text">Admin dapat meninjau teks momen yang kamu laporkan untuk memutuskan tindakan.</p>
    <div class="form-error" role="alert" hidden></div>
    <button class="btn-primary full">Kirim laporan</button>
  </form>
</dialog>
{{-- PIC Azizah. PlaceController menyimpan koordinat hanya untuk pemilik akun. --}}
<dialog id="save-place" class="sheet">
  <div class="dialog-heading">
    <h2>Simpan tempat</h2>
    <button class="icon-btn" data-close aria-label="Tutup"><i data-lucide="x"></i></button>
  </div>
  <form data-api="/api/places" data-reload="1">
    <label>Nama tempat<input name="name" required maxlength="80"></label>
    <label>Catatan<input name="note" maxlength="160"></label>
    <div class="form-columns">
      <label>Latitude<input name="latitude" type="number" step="any" min="-90" max="90"
          required></label>
      <label>Longitude<input name="longitude" type="number" step="any" min="-180" max="180"
          required></label>
    </div>
    <div class="form-error" role="alert" hidden></div>
    <button class="btn-primary full">Simpan untukku</button>
  </form>
</dialog>
{{-- ui.ts memakai dialog ini untuk konfirmasi keluar Circle, blokir, dan hapus tempat. --}}
<dialog id="confirm-dialog" class="sheet">
  <div class="dialog-heading">
    <h2 id="confirm-title">Konfirmasi tindakan</h2>
    <button class="icon-btn" data-close aria-label="Tutup"><i data-lucide="x"></i></button>
  </div>
  <p id="confirm-copy"></p>
  <div class="button-row">
    <button class="btn-light" data-close>Batal</button>
    <button class="btn-danger" id="confirm-yes">Lanjutkan</button>
  </div>
</dialog>
