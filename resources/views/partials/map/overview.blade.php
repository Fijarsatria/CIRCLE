{{-- Ikon Momen dan status berbagi memakai data orang terdekat dari halaman peta. --}}
<div class="map-top-controls">
  <div class="floating-stories" data-story-strip>
    <button type="button" class="icon-btn story-arrow" data-scroll="-1" aria-label="Geser momen ke kiri" hidden><i
        data-lucide="chevron-left" aria-hidden="true"></i></button>
    <div class="map-story-rail" data-scroll-track id="map-moment-list" role="group" aria-label="Pilih momen di peta">
      <button type="button" class="map-story add-story" data-action="open-create" aria-label="Buat momen"
        title="Buat momen · aktif 24 jam">
        <span class="map-story-thumb"><i data-lucide="plus"></i></span>
        <span class="map-story-name">Buat</span>
      </button>
      @foreach ($stories as $moment)
        <button type="button" class="map-story" data-action="focus-moment" data-id="{{ $moment->id }}"
          data-audience="{{ $moment->audience }}" aria-pressed="false" aria-haspopup="dialog"
          title="{{ $moment->is_mine ? 'Anda' : $moment->audience_label }} · {{ $moment->name }}{{ $moment->place_name ? ' · ' . $moment->place_name : '' }}"
          aria-label="Momen {{ $moment->is_mine ? 'Anda' : $moment->audience_label }} · {{ $moment->name }}{{ $moment->place_name ? ' di ' . $moment->place_name : '' }}">
          <span class="map-story-thumb">
            <span class="audience-dot"><i
                data-lucide="{{ $moment->is_mine ? 'user-round' : $moment->audience_icon }}"></i></span>
            @if ($moment->has_avatar)
              <img data-avatar-image src="/avatar/{{ $moment->user_id }}" alt="">
            @elseif ($moment->media_type === 'video')
              <i data-lucide="play" aria-hidden="true"></i>
            @else
              <img src="{{ $moment->media_url }}" width="64" height="64"
                loading="{{ $loop->index < 8 ? 'eager' : 'lazy' }}" alt="">
            @endif
          </span>
          <span class="map-story-name">{{ Str::before($moment->name, ' ') }}</span>
          <span class="story-scope"
            title="Audiens · {{ $moment->audience_label }}">{{ $moment->is_mine ? 'Anda' : $moment->audience_label }}</span>
        </button>
      @endforeach
    </div>
    <button type="button" class="icon-btn story-arrow" data-scroll="1" aria-label="Geser momen ke kanan" hidden><i
        data-lucide="chevron-right" aria-hidden="true"></i></button>
  </div>
  <div class="map-hud">

    @auth
      <div class="map-share glass-map-control" id="share-badge" data-state="private">
        <button type="button" id="share-button" data-action="share" aria-pressed="false" aria-label="Bagikan lokasi">
          <i data-lucide="navigation" aria-hidden="true"></i>
          <span class="live-label"><strong>Lokasi live</strong><small id="share-context" hidden></small></span>
          <i data-lucide="chevron-down"></i>
        </button>
        <span id="share-state" class="sr-only" role="status">Lokasimu privat</span>

      </div>
    @else
      <a class="glass-map-control map-guest-link" href="/moments"><i data-lucide="images" aria-hidden="true"></i>Momen
        publik</a>
    @endauth
    @auth
      <details class="map-member-menu glass-map-control" id="live-members">
        <summary><span class="map-live-dot" aria-hidden="true"></span><span class="member-caption">Anggota</span><span id="map-live-count" role="status">Memuat
            live…</span><i data-lucide="chevron-down" aria-hidden="true"></i></summary>
        <div class="map-member-panel">
          <div class="live-owner">
            <x-avatar :user-id="auth()->id()" :name="auth()->user()->name" :photo="(bool) auth()->user()->avatar_path" />
            <div><strong>Anda</strong><small id="owner-status">Lokasimu privat</small></div>
            <button type="button" class="btn-light" data-open="my-areas">Area saya</button>
          </div>
          <header class="live-list-title"><strong>Orang terdekat</strong><button type="button" aria-label="Tutup daftar"
              class="icon-btn" id="hide-members"><i data-lucide="x"></i></button></header>
          <p id="map-live-empty" class="muted">Memeriksa lokasi yang dibagikan…</p>
          <div id="map-live-people"></div>
          <a href="/circles" class="live-directory">Kelola Circle <i data-lucide="arrow-up-right"></i></a>
        </div>
      </details>

    @endauth
  </div>
</div>
