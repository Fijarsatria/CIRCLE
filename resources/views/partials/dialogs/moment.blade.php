{{-- PIC Roby. moments.ts membuka form ini, lalu http.ts mengirim foto dan audiens ke MomentController. --}}
<dialog id="create-moment" class="sheet" aria-labelledby="new-moment-heading">
  <div class="dialog-heading">
    <div><h2 id="new-moment-heading">Momen baru</h2><small class="muted">Tampil selama 24 jam</small></div>
    <button class="icon-btn" data-close aria-label="Tutup"><i data-lucide="x"></i></button>
  </div>
  <form data-api="/api/moments" enctype="multipart/form-data" data-moment-create data-geo>
    <div class="composer-preview">
      <div class="moment-media-tools">
        <label class="upload-zone"><i data-lucide="image-plus" aria-hidden="true"></i><strong>Ganti media</strong>
          <span>Foto 5 MB · Video MP4 atau WebM 30 MB</span>
          <input type="file" name="media" accept="image/jpeg,image/png,image/webp,video/mp4,video/webm,.mp4,.webm"
            required class="sr-only" id="moment-media-input"
            data-photo-limit="{{ config('circle.photo_limit_kb') * 1024 }}"
            data-video-limit="{{ config('circle.video_limit_kb') * 1024 }}">
        </label>
        <button type="button" id="retake-moment" class="btn-light"><i data-lucide="camera"></i> Ambil ulang</button>
      </div>
      <img id="photo-preview" alt="Pratinjau foto pilihan" hidden>
      <video id="video-preview" controls playsinline preload="metadata" aria-label="Pratinjau video pilihan"
        hidden></video>
    </div>
    <div class="composer-fields">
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
      <div class="geo-row"><label>Tandai lokasi<select name="venue_id" id="moment-venue"
            data-distance="{{ \App\Services\Venues::RANGE }}">
            <option value="">Posisi saya saat ini</option>
            @foreach (($tagOptions ?? collect())->sortBy('name') as $venue)
              <option value="{{ $venue->id }}" data-lat="{{ $venue->latitude }}" data-lng="{{ $venue->longitude }}">
                {{ $venue->name }}</option>
            @endforeach
          </select>
        </label>
        <button type="button" class="icon-btn" id="current-spot" title="Gunakan lokasi saat ini"
          aria-label="Gunakan lokasi saat ini"><i data-lucide="locate-fixed"></i></button>
      </div>
      <button type="button" class="text-link" id="nearby-options"><i data-lucide="map-pin"></i>Cari tempat
        sekitar</button>
      <p role="status" class="muted small-text" id="nearby-status" hidden></p>
      <p class="geo-help">Pilih tempat dalam radius {{ \App\Services\Venues::RANGE }} m. Lokasi GPS wajib dan terlihat
        oleh audiens pilihanmu selama 24 jam.</p>
      <div class="form-error" role="alert" hidden></div>
      <button class="btn-primary full"><i data-lucide="send"></i>Bagikan momen</button>
      <button class="btn-light full" type="button" id="draft-save"><i data-lucide="bookmark"></i>Simpan draf di perangkat
        ini</button>
    </div>
  </form>
</dialog>
