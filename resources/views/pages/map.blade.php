@extends('layouts.app')

@section('content')
  @php
    $pinned = $moments->whereNotNull('latitude')->whereNotNull('longitude')->values();
  @endphp
  <h1 class="sr-only">Peta</h1>
  <section class="map-canvas" aria-label="Peta CIRCLE">
    <div id="social-map" aria-label="Peta interaktif CIRCLE"></div>

    <div class="map-top-controls">
      <div class="map-moment-tray glass-map-control">
        <div class="map-story-rail" id="map-moment-list" role="group" aria-label="Pilih momen di peta">
          @foreach ($pinned as $moment)
            @php($badge = $moment->circle_badge)
            <button type="button" class="map-story" data-action="focus-moment" data-id="{{ $moment->id }}"
              data-public="{{ $moment->is_public ? '1' : '0' }}" aria-pressed="false"
              title="{{ $moment->name }}{{ $moment->place_name ? ' · ' . $moment->place_name : '' }}" aria-label="Momen {{ $moment->name }}{{ $moment->place_name ? ' di ' . $moment->place_name : '' }}">
              <span class="map-story-thumb" @if ($badge) style="--circle-color:{{ $badge['color'] }}" @endif>
                @if ($moment->media_type === 'video')
                  <i data-lucide="play" aria-hidden="true"></i>
                @else
                  <img src="/media/{{ $moment->id }}" width="46" height="46" loading="{{ $loop->index < 8 ? 'eager' : 'lazy' }}" alt="">
                @endif
              </span>
              <span class="map-story-name">{{ $moment->name }}</span>
            </button>
          @endforeach
          <p class="muted small-text" id="map-moments-empty" @if ($pinned->isNotEmpty()) hidden @endif>Belum ada momen dengan lokasi.</p>
        </div>
      </div>
      <div class="map-hud">
        @auth
          <div class="map-view glass-map-control" role="group" aria-label="Tampilan momen di peta">
            <button type="button" class="map-chip" data-map-view="all" aria-pressed="true">Semua</button>
            <button type="button" class="map-chip" data-map-view="public" aria-pressed="false">Publik</button>
          </div>
          <div class="map-share glass-map-control" id="share-badge" data-state="private">
            <button type="button" id="share-button" data-action="share" aria-pressed="false" aria-label="Bagikan lokasi">
              <i data-lucide="navigation" aria-hidden="true"></i><span>Bagikan</span>
            </button>
            <span id="share-state" class="sr-only" role="status">Lokasimu privat</span>
            <span id="share-context" class="map-share-audience" hidden></span>
          </div>
        @else
          <a class="glass-map-control map-guest-link" href="/moments"><i data-lucide="images" aria-hidden="true"></i>Momen publik</a>
        @endauth
      @auth
        <details class="map-member-menu glass-map-control" id="live-members">
          <summary><span class="map-live-dot" aria-hidden="true"></span><span id="map-live-count" role="status">Memuat live…</span><i data-lucide="chevron-down" aria-hidden="true"></i></summary>
          <div class="map-member-panel">
            <p id="map-live-empty" class="muted">Memeriksa lokasi yang dibagikan…</p>
            <div id="map-live-people"></div>
          </div>
        </details>
        <div class="map-follow glass-map-control" id="map-follow" hidden>
          <i data-lucide="navigation" aria-hidden="true"></i><span id="map-follow-name"></span>
          <button type="button" class="icon-btn" data-action="unfollow-person" aria-label="Berhenti mengikuti" title="Berhenti mengikuti"><i data-lucide="x" aria-hidden="true"></i></button>
        </div>
      @endauth
      </div>
    </div>

    <div class="map-actions" aria-label="Kontrol peta">
      <button type="button" class="icon-btn glass-map-control" data-action="map-satellite" aria-label="Layer satelit" aria-pressed="false" title="Layer satelit"><i data-lucide="layers" aria-hidden="true"></i></button>
      <button type="button" class="icon-btn glass-map-control" data-action="locate-me" aria-label="Posisi saya" title="Posisi saya"><i data-lucide="locate-fixed" aria-hidden="true"></i></button>
      <button type="button" class="icon-btn glass-map-control" data-action="recenter" aria-label="Tampilkan semua pin" title="Tampilkan semua pin"><i data-lucide="focus" aria-hidden="true"></i></button>
      <div class="map-zoom glass-map-control">
        <button type="button" class="icon-btn" data-action="map-zoom-in" aria-label="Perbesar peta"><i data-lucide="plus" aria-hidden="true"></i></button>
        <button type="button" class="icon-btn" data-action="map-zoom-out" aria-label="Perkecil peta"><i data-lucide="minus" aria-hidden="true"></i></button>
      </div>
    </div>

    <p id="map-feedback" class="map-feedback glass-map-control" role="status" hidden>Peta dasar belum dapat dimuat.</p>
  </section>

  <script id="map-moments" type="application/json">{!! json_encode($pinned, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
  @isset($savedPlace)
    <script id="map-saved-place" type="application/json">{!! json_encode($savedPlace, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
  @endisset
@endsection
