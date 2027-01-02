{{-- map-moments.ts dan stories.ts menyalin template ini saat pengguna membuka Momen. --}}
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
      <div class="pin-audience"><i
          data-lucide="{{ $moment->is_mine ? 'user-round' : $moment->audience_icon }}"></i>{{ $moment->is_mine ? 'Anda' : $moment->audience_label }}
        · <span data-posted="{{ $moment->posted_at }}">Baru saja</span>
        @if ($moment->circle_badge)
          <span>{{ $moment->audience === 'circle' ? '' : 'Satu Circle · ' }}{{ $moment->circle_badge['name'] }}</span>
        @endif
        @if ($moment->business_post)
          <span><i data-lucide="store"></i>Pengelola usaha</span>
        @endif
      </div>
      @if ($moment->media_type === 'video')
        <div class="pin-preview">
          <video muted playsinline controls preload="metadata" aria-label="Video momen {{ $moment->name }}"></video>
        </div>
      @else
        <button type="button" class="pin-preview" data-action="view-story" data-id="{{ $moment->id }}"
          aria-label="Buka momen {{ $moment->name }}">
          <img class="preview-backdrop" src="{{ $moment->media_url }}" aria-hidden="true" alt="">
          <img src="{{ $moment->media_url }}" alt="">
        </button>
      @endif
      @if ($moment->caption)
        <p>{{ $moment->caption }}</p>
      @endif
      <div class="pin-actions">
        <button type="button" class="btn-light" data-pin-route><i data-lucide="navigation"></i>Rute</button>
        <button type="button" class="btn-light" data-action="comments" aria-expanded="false" aria-controls="moment-comments" data-id="{{ $moment->id }}"><i
            data-lucide="message-circle"></i>Komentar</button>
      </div>
      <footer>
        <button type="button" class="btn-primary" data-action="view-story" data-id="{{ $moment->id }}">Lihat
          momen</button>
        @if ($moment->venue_id && $venues->contains('id', $moment->venue_id))
          <a class="icon-btn" title="Lihat tempat dan rating" aria-label="Lihat tempat dan rating"
            href="{{ auth()->check() ? '/map' : '/' }}?venue={{ $moment->venue_id }}"><i data-lucide="store"></i></a>
        @endif
        @if ($moment->is_friend)
          <a href="/chat?with={{ $moment->user_id }}&moment={{ $moment->id }}" class="icon-btn"
            aria-label="Balas pribadi"><i data-lucide="reply"></i></a>
        @endif
        @include('partials.save-moment')
      </footer>
    </article>
  </template>
@endforeach
