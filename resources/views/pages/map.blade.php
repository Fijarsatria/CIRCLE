@extends('layouts.app')

@section('content')
  @php
    $pinned = $moments->whereNotNull('latitude')->whereNotNull('longitude')->values();
    $people = $trusted->merge($contacts)->unique('id');
    $network = $people->pluck('id')->push(auth()->id());
    $stories = $pinned->whereIn('user_id', $network)->unique('user_id')->take(12);
    $nearby = $people->whereNotIn('id', $pinned->pluck('user_id'))->take(12 - $stories->count());
  @endphp
  <h1 class="sr-only">Peta</h1>
  <section class="map-canvas" aria-label="Peta CIRCLE">
    <div id="social-map" data-map-key="{{ config('circle.basemap_key') }}" aria-label="Peta interaktif CIRCLE"></div>

    @include('partials.map-controls')
    @include('partials.map-search')
    <div class="map-top-controls">
      <div class="floating-stories" data-story-strip>
        <button type="button" class="icon-btn story-arrow" data-scroll="-1" aria-label="Geser momen ke kiri" hidden><i data-lucide="chevron-left" aria-hidden="true"></i></button>
        <div class="map-story-rail" data-scroll-track id="map-moment-list" role="group" aria-label="Pilih momen di peta">
          <button type="button" class="map-story add-story" data-action="open-create" aria-label="Buat momen" title="Buat momen · aktif 24 jam">
            <span class="map-story-thumb"><i data-lucide="plus"></i></span>
            <span class="map-story-name">Buat</span>
          </button>
          @foreach ($stories as $moment)
            <button type="button" class="map-story" data-action="focus-moment" data-id="{{ $moment->id }}" data-story-user="{{ $moment->user_id }}"
              data-audience="{{ $moment->audience }}" aria-pressed="false"
              aria-haspopup="dialog" title="{{ $moment->is_mine ? 'Anda' : $moment->audience_label }} · {{ $moment->name }}{{ $moment->place_name ? ' · ' . $moment->place_name : '' }}" aria-label="Momen {{ $moment->is_mine ? 'Anda' : $moment->audience_label }} · {{ $moment->name }}{{ $moment->place_name ? ' di ' . $moment->place_name : '' }}">
              <span class="map-story-thumb">
                <span class="audience-dot"><i data-lucide="{{ $moment->is_mine ? 'user-round' : $moment->audience_icon }}"></i></span>
                @if ($moment->has_avatar)
                  <img data-avatar-image src="/avatar/{{ $moment->user_id }}" alt="">
                @elseif ($moment->media_type === 'video')
                  <i data-lucide="play" aria-hidden="true"></i>
                @else
                  <img src="{{ $moment->media_url }}" width="64" height="64" loading="{{ $loop->index < 8 ? 'eager' : 'lazy' }}" alt="">
                @endif
              </span>
              <span class="map-story-name">{{ Str::before($moment->name, ' ') }}</span>
              <span class="story-scope" title="Audiens · {{ $moment->audience_label }}">{{ $moment->is_mine ? 'Anda' : $moment->audience_label }}</span>
            </button>
          @endforeach
          @foreach($nearby as $person)
            <button type="button" class="map-story quiet-person" data-peer="{{ $person->id }}" data-person="{{ $person->name }}" data-friend="{{ (int)$trusted->contains('id',$person->id) }}" title="{{ $person->name }} · Belum ada momen aktif">
             <span class="map-story-thumb"><x-avatar :user-id="$person->id" :name="$person->name" :photo="(bool)$person->avatar_path"/></span>
             <span class="map-story-name">{{ Str::before($person->name,' ') }}</span>
             @auth
              <span class="story-scope">{{ $contacts->contains('id',$person->id) ? 'Circle' : 'Teman' }}</span>
             @endauth
            </button>
          @endforeach
        </div>
        <button type="button" class="icon-btn story-arrow" data-scroll="1" aria-label="Geser momen ke kanan" hidden><i data-lucide="chevron-right" aria-hidden="true"></i></button>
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
          <a class="glass-map-control map-guest-link" href="/moments"><i data-lucide="images" aria-hidden="true"></i>Momen publik</a>
        @endauth
      @auth
        <details class="map-member-menu glass-map-control" id="live-members">
          <summary><span class="map-live-dot" aria-hidden="true"></span><span class="member-caption">Anggota</span><span id="map-live-count" role="status">Memuat live…</span><i data-lucide="chevron-down" aria-hidden="true"></i></summary>
          <div class="map-member-panel">
            <div class="live-owner">
              <x-avatar :user-id="auth()->id()" :name="auth()->user()->name" :photo="(bool) auth()->user()->avatar_path" />
              <div><strong>Anda</strong><small id="owner-status">Lokasimu privat</small></div>
              <button type="button" class="btn-light" data-open="my-areas">Area saya</button>
            </div>
            <header class="live-list-title"><strong>Lokasi langsung</strong><button type="button" aria-label="Tutup daftar" class="icon-btn" id="hide-members"><i data-lucide="x"></i></button></header>
            <p id="map-live-empty" class="muted">Memeriksa lokasi yang dibagikan…</p>
            <div id="map-live-people"></div>
          </div>
        </details>

      @endauth
      </div>
    </div>

    @auth
      @include('partials.area-map')
    @endauth
    <div class="map-actions" aria-label="Kontrol peta">
      @auth<button type="button" class="sos-trigger icon-btn" data-open="sos-sheet" aria-label="Kirim SOS">SOS</button>@endauth
      <button type="button" class="atlas-layer icon-btn glass-map-control" data-open="basemaps" aria-label="Lapisan dan tampilan peta" title="Lapisan peta"><i data-lucide="layers"></i></button>
      @auth
        <button type="button" class="icon-btn glass-map-control" data-open="my-areas" title="Area saya" aria-label="Area saya"><i data-lucide="house"></i></button>
        <button type="button" class="icon-btn glass-map-control" data-open="add-venue" aria-label="Ajukan tempat atau UMKM" title="Ajukan tempat atau UMKM"><i data-lucide="map-pin-plus"></i></button>
      @else
        <a class="icon-btn glass-map-control" href="/map?propose=1" aria-label="Masuk untuk mengajukan tempat" title="Ajukan tempat atau UMKM"><i data-lucide="map-pin-plus"></i></a>
      @endauth
      <button type="button" class="icon-btn glass-map-control" data-open="recent-panel" title="Terbaru" aria-label="Tempat terbaru"><i data-lucide="history"></i></button>
      <button type="button" class="icon-btn glass-map-control" id="tilt-map" aria-pressed="false" title="Mode 3D">3D</button>
      <button type="button" class="icon-btn glass-map-control" data-open="map-more" aria-label="Alat peta"><i data-lucide="ellipsis"></i></button>
      <button type="button" class="icon-btn glass-map-control" data-action="locate-me" aria-label="Posisi saya" title="Posisi saya"><i data-lucide="locate-fixed" aria-hidden="true"></i></button>
      <button type="button" class="icon-btn glass-map-control" data-action="recenter" aria-label="Tampilkan semua pin" title="Tampilkan semua pin"><i data-lucide="focus" aria-hidden="true"></i></button>
      <div class="map-zoom">
        <button type="button" class="icon-btn" data-action="map-zoom-in" aria-label="Perbesar peta"><i data-lucide="plus" aria-hidden="true"></i></button>
        <button type="button" class="icon-btn" data-action="map-zoom-out" aria-label="Perkecil peta"><i data-lucide="minus" aria-hidden="true"></i></button>
      </div>
    </div>

    <p id="map-feedback" class="map-feedback glass-map-control" role="status" hidden>Peta dasar belum dapat dimuat.</p>
  </section>

  @foreach ($pinned as $moment)
    <template id="pin-card-{{ $moment->id }}">
      <article class="map-popup pin-card">
        <header>
          <x-avatar :user-id="$moment->user_id" :name="$moment->name" :photo="(bool) $moment->has_avatar" size="small" />
          <div>
            <strong>{{ $moment->name }}{{ $moment->is_friend ? ' · Temanmu' : '' }}</strong>
            <small><i data-lucide="map-pin" aria-hidden="true"></i>{{ $moment->place_name ?: 'Lokasi momen' }}</small>
          </div>
        </header>
        <div class="pin-audience"><i data-lucide="{{ $moment->is_mine ? 'user-round' : $moment->audience_icon }}"></i>{{ $moment->is_mine ? 'Anda' : $moment->audience_label }} · <span data-posted="{{ $moment->posted_at }}">Baru saja</span>
          @if ($moment->circle_badge)<span>{{ $moment->audience === 'circle' ? '' : 'Satu Circle · ' }}{{ $moment->circle_badge['name'] }}</span>@endif
          @if ($moment->business_post)<span><i data-lucide="store"></i>Pengelola usaha</span>@endif
        </div>
        @if ($moment->media_type === 'video')
          <div class="pin-preview">
            <video muted playsinline controls preload="metadata" aria-label="Video momen {{ $moment->name }}"></video>
          </div>
        @else
          <button type="button" class="pin-preview" data-action="view-story" data-id="{{ $moment->id }}" aria-label="Buka momen {{ $moment->name }}">
            <img class="preview-backdrop" src="{{ $moment->media_url }}" aria-hidden="true" alt="">
            <img src="{{ $moment->media_url }}" alt="">
          </button>
        @endif
        @if ($moment->caption)<p>{{ $moment->caption }}</p>@endif
        <div class="pin-actions">
          <button type="button" class="btn-light" data-pin-route><i data-lucide="navigation"></i>Rute</button>
          <button type="button" class="btn-light" data-action="comments" aria-expanded="false" aria-controls="moment-comments" data-id="{{ $moment->id }}"><i data-lucide="message-circle"></i>Komentar</button>
        </div>
        <footer>
          <button type="button" class="btn-primary" data-action="view-story" data-id="{{ $moment->id }}">Lihat momen</button>
          @if ($moment->venue_id && $venues->contains('id',$moment->venue_id))
            <a class="icon-btn" title="Lihat tempat dan rating" aria-label="Lihat tempat dan rating" href="{{ auth()->check() ? '/map' : '/' }}?venue={{ $moment->venue_id }}"><i data-lucide="store"></i></a>
          @endif
          @if ($moment->is_friend)<a href="/chat?with={{ $moment->user_id }}&moment={{ $moment->id }}" class="icon-btn" aria-label="Balas pribadi"><i data-lucide="reply"></i></a>@endif
          @include('partials.save-moment')
        </footer>
      </article>
    </template>
  @endforeach
  @include('partials.venue-map')
  @include('partials.map-stories')
  @include('partials.moment-comments')
  <script id="circle-contacts" type="application/json">{!! json_encode($contacts->merge($trusted)->unique('id')->map(fn($p)=>['id'=>$p->id,'name'=>$p->name])->values(),JSON_HEX_TAG|JSON_HEX_AMP) !!}</script>
  <script id="map-moments" type="application/json">{!! json_encode($pinned, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
  @isset($savedPlace)
    <script id="map-saved-place" type="application/json">{!! json_encode($savedPlace, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
  @endisset
@endsection
