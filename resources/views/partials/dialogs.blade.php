@include('partials.camera')
{{-- Form dengan data-api dikirim oleh resources/ts/http.ts setelah tombol Simpan ditekan. --}}
{{-- PIC Roby. moments.ts membuka form ini, lalu http.ts mengirim foto dan audiens ke MomentController. --}}
<dialog id="create-moment" class="sheet" aria-labelledby="new-moment-heading">
  <div class="dialog-heading">
    <h2 id="new-moment-heading">Momen baru</h2>
    <button class="icon-btn" data-close aria-label="Tutup"><i data-lucide="x"></i></button>
  </div>
  <form data-api="/api/moments" enctype="multipart/form-data" data-moment-create data-geo>
    <div class="moment-media-tools">
      <label class="upload-zone"><i data-lucide="image-plus" aria-hidden="true"></i><strong>Ganti media</strong>
        <span>Foto 5 MB · Video MP4 atau WebM 30 MB</span>
        <input type="file" name="media" accept="image/jpeg,image/png,image/webp,video/mp4,video/webm,.mp4,.webm" required class="sr-only" id="moment-media-input"
          data-photo-limit="{{ config('circle.photo_limit_kb') * 1024 }}" data-video-limit="{{ config('circle.video_limit_kb') * 1024 }}">
      </label>
      <button type="button" id="retake-moment" class="btn-light"><i data-lucide="camera"></i> Ambil ulang</button>
    </div>
    <img id="photo-preview" alt="Pratinjau foto pilihan" hidden>
    <video id="video-preview" controls playsinline preload="metadata" aria-label="Pratinjau video pilihan" hidden></video>
    <label>Ceritakan
      momenmu
      <textarea name="caption" rows="2" maxlength="500" placeholder="Apa yang membuat hari ini berkesan?" required></textarea>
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
    <div class="geo-row"><label>Tandai lokasi<select name="venue_id" id="moment-venue" data-distance="{{ \App\Services\Venues::RANGE }}">
        <option value="">Posisi saya saat ini</option>
        @foreach(($tagOptions ?? collect())->sortBy('name') as $venue)
          <option value="{{ $venue->id }}" data-lat="{{ $venue->latitude }}" data-lng="{{ $venue->longitude }}">{{ $venue->name }}</option>
        @endforeach
      </select>
    </label>
    <button type="button" class="icon-btn" id="current-spot" title="Gunakan lokasi saat ini" aria-label="Gunakan lokasi saat ini"><i data-lucide="locate-fixed"></i></button></div>
    <button type="button" class="text-link" id="nearby-options"><i data-lucide="map-pin"></i>Cari tempat sekitar</button>
    <p role="status" class="muted small-text" id="nearby-status" hidden></p>
    <p class="geo-help">Pilih tempat dalam radius {{ \App\Services\Venues::RANGE }} m. Lokasi GPS wajib dan terlihat oleh audiens pilihanmu selama 24 jam.</p>
    <div class="form-error" role="alert" hidden></div>
    <button class="btn-primary full"><i data-lucide="send"></i>Bagikan momen</button>
    <button class="btn-light full" type="button" id="draft-save"><i data-lucide="bookmark"></i>Simpan draf di perangkat ini</button>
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
@include('partials.share-location')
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
  <p class="muted small-text">Jarak dan kecepatan berasal dari sesi live yang dibagikan ke Circle ini. Nama tempat menunjukkan perkiraan lokasi terdekat.</p>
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
    <input type="hidden" name="venue_id">
    <label>Foto atau video pribadi · maks. 30 MB<input type="file" name="media" accept="image/jpeg,image/png,image/webp,video/mp4,video/webm"></label>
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
    <details class="fence-options"><summary>Pengingat tiba dan pergi</summary>@include('partials.boundary')</details>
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
@include('partials.safety')
