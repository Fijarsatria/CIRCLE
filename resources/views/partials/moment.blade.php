<article class="moment-card moment-slide" id="moment-{{ $moment->id }}" data-moment="{{ $moment->id }}"
  data-author="{{ $moment->user_id }}" data-expires="{{ $moment->expires_at }}">
  <div class="moment-heading">
    <div class="moment-author">
      <x-avatar :user-id="$moment->user_id" :name="$moment->name" :photo="(bool) $moment->has_avatar" />
      <div>
        <h2>{{ $moment->name }} @if($moment->is_mine)<small class="connection-label">· Anda</small>@endif @if($moment->is_friend)<small class="connection-label">· Temanmu</small>@endif</h2>
        <small data-posted="{{ $moment->posted_at }}">Baru saja</small>
      </div>
      @auth
        @if (auth()->id() === (int) $moment->user_id)
          <button type="button" class="icon-btn report-trigger" data-action="delete-moment" data-id="{{ $moment->id }}"
            aria-label="Hapus momen" title="Hapus momen"><i data-lucide="trash-2" aria-hidden="true"></i></button>
        @else
          <button type="button" class="icon-btn report-trigger" data-action="report" data-id="{{ $moment->id }}"
            aria-label="Laporkan momen" title="Laporkan momen"><i data-lucide="flag" aria-hidden="true"></i></button>
        @endif
      @endauth
    </div>
    <div class="moment-audience">
      <i data-lucide="{{ $moment->audience_icon }}" aria-hidden="true"></i>
      <span>{{ $moment->audience === 'friends' ? 'Khusus teman' : $moment->audience_label }}</span>
      @if ($moment->circle_badge)
        <span class="relation"><i data-lucide="orbit"></i>{{ $moment->audience === 'circle' ? '' : 'Satu Circle · ' }}{{ $moment->circle_badge['name'] }}</span>
      @endif
      @auth
        @if ((int) $moment->user_id !== auth()->id() && ($moment->is_public || $moment->is_following))
          <button class="moment-follow" type="button" data-action="follow-author" data-id="{{ $moment->user_id }}"
            aria-label="Ikuti {{ $moment->name }}" aria-pressed="{{ $moment->is_following ? 'true' : 'false' }}">
            <i data-lucide="{{ $moment->is_following ? 'user-round-check' : 'user-round-plus' }}" aria-hidden="true"></i>
            <span>{{ $moment->is_following ? 'Mengikuti' : 'Ikuti' }}</span>
          </button>
        @endif
      @endauth
      @if ($moment->business_post)
        <span class="relation"><i data-lucide="store"></i>Pengelola usaha</span>
      @endif
    </div>
  </div>
  <div class="moment-slide-media" data-media="{{ $moment->media_type }}">
    @if ($moment->media_type === 'video')
      <video controls playsinline preload="metadata" data-src="{{ $moment->media_url }}"
        @if ($selected) src="{{ $moment->media_url }}" @endif
        aria-label="Video momen {{ $moment->name }}"></video>
    @else
      <button type="button" class="expand-photo" data-action="expand-photo" aria-label="Lihat foto lengkap">
        <img src="{{ $moment->media_url }}"
          alt="Momen {{ $moment->name }}{{ $moment->place_name ? ' di ' . $moment->place_name : '' }}" width="650"
          height="650" loading="{{ $selected ? 'eager' : 'lazy' }}" decoding="async" draggable="false">
        <i data-lucide="maximize-2" aria-hidden="true"></i>
      </button>
    @endif
  </div>
  <div class="moment-details">
    @if ($moment->caption)
      <p class="moment-caption">{{ $moment->caption }}</p>
    @endif
    <div class="moment-slide-actions">
      <button type="button" class="btn-light" aria-label="Komentar" data-action="comments" aria-expanded="false" aria-controls="moment-comments"
        data-id="{{ $moment->id }}"><i data-lucide="message-circle" aria-hidden="true"></i>Komentar</button>
      @if($moment->is_friend)
        <a class="text-link private-reply" href="/chat?with={{ $moment->user_id }}&moment={{ $moment->id }}"><i data-lucide="reply"></i>Balas pribadi</a>
      @endif
      @include('partials.save-moment')
    </div>
    <div class="post-location">
      @if ($moment->venue_id && $venues->contains('id',$moment->venue_id))
        <a class="text-link" href="{{ auth()->check() ? '/map' : '/' }}?venue={{ $moment->venue_id }}"><i data-lucide="map-pin"></i>{{ $moment->place_name }}</a>
      @elseif ($moment->latitude !== null && $moment->longitude !== null)
        <a class="text-link" href="{{ auth()->check() ? '/map' : '/discover' }}?moment={{ $moment->id }}"><i
            data-lucide="map-pin" aria-hidden="true"></i>{{ $moment->place_name ?: 'Lihat di peta' }}</a>
      @elseif ($moment->place_name)
        <span class="moment-place-name muted small-text"><i data-lucide="map-pin"
            aria-hidden="true"></i>{{ $moment->place_name }}</span>
      @endif
    </div>
  </div>
</article>
