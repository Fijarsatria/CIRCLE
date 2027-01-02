<dialog id="share-location" class="sheet" aria-labelledby="share-location-heading">
  <div class="dialog-heading">
    <div class="heading-with-icon"><span class="feature-icon"><i data-lucide="navigation"></i></span>
      <h2 id="share-location-heading">Bagikan lokasi live</h2>
    </div>
    <button class="icon-btn" data-close aria-label="Tutup"><i data-lucide="x"></i></button>
  </div>
  <p class="muted small-text">Hanya teman atau anggota Circle yang kamu pilih bisa melihat posisi, kecepatan, dan jejak 30 menit terakhir.</p>
  @if(request()->is('map') || request()->is('/'))
    <button type="button" class="btn-light full" id="manage-areas"><i data-lucide="house"></i>Area saya · Kabar tiba &amp; pergi</button>
  @else
    <a class="btn-light full" href="/map?areas=1">Kelola area di peta</a>
  @endif
  <form id="share-form">
    <select hidden name="circle_id" data-circle-select multiple aria-label="Daftar Circle">
      <option value="">Pilih Circle</option>
      @foreach ($circles->where('state', 'accepted') as $circle)
        <option value="{{ $circle->id }}">{{ $circle->name }}</option>
      @endforeach
    </select>
    <select hidden id="live-friends" multiple aria-label="Daftar teman">
      @foreach($trusted as $friend)
        <option value="-{{ $friend->id }}">{{ $friend->name }}</option>
      @endforeach
    </select>
    <div class="live-subtitle"><strong>Penerima</strong><small id="live-total" role="status"></small></div>
    <input type="search" id="live-search" hidden placeholder="Cari teman atau Circle" aria-label="Cari penerima" autocomplete="off">
    <div id="live-options" role="group" aria-label="Pilih penerima"></div>
    <div class="live-preferences">
      <label class="live-pref"><span>Beri tahu saat berhenti<small>Setelah diam 3 menit usai menempuh 1 km.</small></span><input type="checkbox" role="switch" name="notify_stop"></label>
      <label class="live-pref"><span>Mulai otomatis di perangkat ini<small>Saat CIRCLE dibuka lagi, ke penerima yang sama.</small></span><input type="checkbox" role="switch" name="auto_share"></label>
    </div>
    <p class="muted small-text">Posisi diperbarui saat tab terlihat dan hilang satu menit setelah pembaruan terhenti.</p>
    <p class="muted small-text" id="share-progress" role="status" hidden></p>
    <div class="form-error" role="alert" hidden></div>
    <button class="btn-primary full">Mulai berbagi</button>
  </form>
  <button type="button" id="stop-live" class="btn-danger full" hidden data-action="stop-share">Berhenti berbagi</button>
  <div id="share-no-circle" hidden>
    <p class="inline-note">Tambahkan teman atau bergabung dengan Circle untuk mulai berbagi.</p>
    <div class="button-row"><a class="btn-primary" href="/friends">Cari teman</a><a class="btn-light" href="/circles">Buka Circle</a></div>
  </div>
</dialog>
