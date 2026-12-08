{{-- Form dengan data-api dikirim oleh resources/ts/http.ts setelah tombol Simpan ditekan. --}}
{{-- PIC Roby. moments.ts membuka form ini, lalu http.ts mengirim foto dan audiens ke MomentController. --}}
<dialog id="create-moment" class="sheet" aria-labelledby="new-moment-heading">
  <div class="dialog-heading">
    <h2 id="new-moment-heading">Momen baru</h2>
    <button class="icon-btn" data-close aria-label="Tutup"><i data-lucide="x"></i></button>
  </div>
  <form data-api="/api/moments" enctype="multipart/form-data" data-moment-create>
    <label class="upload-zone"><i data-lucide="image-plus" aria-hidden="true"></i><strong>Pilih foto atau video</strong>
      <span>Foto JPG, PNG, WebP hingga 5 MB. Video MP4 atau WebM hingga 30 MB.</span>
      <input type="file" name="media" accept="image/jpeg,image/png,image/webp,video/mp4,video/webm,.mp4,.webm" required id="moment-media-input"
        data-photo-limit="{{ config('circle.photo_limit_kb') * 1024 }}" data-video-limit="{{ config('circle.video_limit_kb') * 1024 }}">
    </label>
    <img id="photo-preview" alt="Pratinjau foto pilihan" hidden>
    <video id="video-preview" controls playsinline preload="metadata" aria-label="Pratinjau video pilihan" hidden></video>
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
    <button type="button" class="icon-btn" data-close aria-label="Tutup"><i data-lucide="x" aria-hidden="true"></i></button>
  </div>
  <form id="circle-badge-form">
    @include('partials.circle-color-select', ['currentColor' => null])
    <div class="form-error" role="alert" hidden></div>
    <button type="submit" class="btn-primary full">Simpan penanda</button>
  </form>
</dialog>
{{-- PIC Fijar. location.ts meminta izin GPS setelah form persetujuan dikirim. --}}
<dialog id="share-location" class="sheet" aria-labelledby="share-location-heading">
  <div class="dialog-heading">
    <div class="heading-with-icon"><span class="feature-icon"><i data-lucide="shield-check" aria-hidden="true"></i></span>
      <h2 id="share-location-heading">Bagikan lokasi</h2>
    </div>
    <button class="icon-btn" data-close aria-label="Tutup"><i data-lucide="x"></i></button>
  </div>
  {{-- PIC Fijar (FR06): pilihan circle dan persetujuan sebelum meminta lokasi browser. --}}
  <p class="muted">Hanya anggota circle pilihanmu yang bisa melihat posisi terbaru. Kamu bisa berhenti dari peta atau menu akun.</p>
  <form id="share-form" @if ($circles->where('state', 'accepted')->isEmpty()) hidden @endif>
    <label>Bagikan ke circle
      <select name="circle_id" data-circle-select required>
        <option value="">Pilih circle</option>
        @foreach ($circles->where('state', 'accepted') as $circle)
          <option value="{{ $circle->id }}">{{ $circle->name }}</option>
        @endforeach
      </select>
    </label>
    <div class="inline-note"><i data-lucide="info" aria-hidden="true"></i>Posisi diperbarui selama tab CIRCLE terlihat. Jika pembaruan terhenti, posisi terakhir akan hilang dalam satu menit.</div>
    <label class="auto-share-option"><input type="checkbox" name="auto_share" checked><span>Mulai otomatis saat membuka CIRCLE lagi<small class="muted">Berlaku di perangkat ini, untuk circle yang dipilih.</small></span></label>
    <p class="muted small-text" id="share-progress" role="status" hidden></p>
    <div class="form-error" role="alert" hidden></div>
    <button class="btn-primary full">Izinkan dan mulai berbagi</button>
  </form>
  <div id="share-no-circle" @if ($circles->where('state', 'accepted')->isNotEmpty()) hidden @endif>
    <p class="inline-note"><i data-lucide="users-round" aria-hidden="true"></i>Buat circle atau terima undangan terlebih dahulu.</p>
    <a class="btn-primary full" href="/circles">Buka Circle <i data-lucide="arrow-right" aria-hidden="true"></i></a>
  </div>
</dialog>
{{-- PIC Fijar. circles.ts menyertakan ID Circle dari tombol Undang saat mengirim email. --}}
<dialog id="invite-dialog" class="sheet" aria-labelledby="invite-heading">
  <div class="dialog-heading">
    <h2 id="invite-heading">Undang ke circle</h2>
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
<dialog id="members-dialog" class="sheet" aria-labelledby="members-title">
  <div class="dialog-heading">
    <h2 id="members-title">Anggota circle</h2>
    <button class="icon-btn" data-close aria-label="Tutup"><i data-lucide="x"></i></button>
  </div>
  <div id="members-list"></div>
</dialog>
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
    <button type="button" class="icon-btn" data-close aria-label="Tutup"><i data-lucide="x" aria-hidden="true"></i></button>
  </div>
  <p class="muted">Akses momen, chat, dan lokasi akan dibatasi dua arah. Kamu bisa membuka blokir dari halaman Teman.</p>
  <form id="block-form">
    <label>Alasan untuk catatanmu <span class="muted">(opsional)</span>
      <textarea name="reason" rows="3" maxlength="200" aria-describedby="block-privacy"></textarea>
    </label>
    <p class="small-text muted" id="block-privacy">Catatan ini hanya terlihat olehmu.</p>
    <div class="form-error" role="alert" hidden></div>
    <button type="submit" class="btn-danger full">Blokir pengguna</button>
  </form>
</dialog>
{{-- PIC Azizah. PlaceController menyimpan koordinat hanya untuk pemilik akun. --}}
<dialog id="save-place" class="sheet" aria-labelledby="save-place-title">
  <div class="dialog-heading">
    <h2 id="save-place-title">Simpan tempat</h2>
    <button class="icon-btn" data-close aria-label="Tutup"><i data-lucide="x"></i></button>
  </div>
  <form data-api="/api/places">
    <label>Nama tempat<input name="name" required maxlength="80"></label>
    <label>Catatan<input name="note" maxlength="160"></label>
    <button type="button" class="btn-light" id="place-use-location"><i data-lucide="locate-fixed" aria-hidden="true"></i>Gunakan lokasi perangkat</button>
    <p id="place-location-feedback" class="muted small-text" role="status">Kamu juga bisa mengisi koordinat secara manual.</p>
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
