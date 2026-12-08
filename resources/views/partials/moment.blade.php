<article class="moment-card moment-slide" id="moment-{{ $moment->id }}" data-moment="{{ $moment->id }}" data-author="{{ $moment->user_id }}" @unless ($selected) hidden @endunless>
  <div class="moment-slide-media" data-media="{{ $moment->media_type }}">
    @if ($moment->media_type === 'video')
      <video controls playsinline preload="metadata" data-src="/media/{{ $moment->id }}"
        @if ($selected) src="/media/{{ $moment->id }}" @endif aria-label="Video momen {{ $moment->name }}"></video>
    @else
      <img src="/media/{{ $moment->id }}" alt="Momen {{ $moment->name }}{{ $moment->place_name ? ' di ' . $moment->place_name : '' }}"
        width="650" height="650" loading="{{ $selected ? 'eager' : 'lazy' }}" decoding="async" draggable="false">
    @endif
  </div>
  <div class="moment-details">
    <div class="moment-author">
      <x-avatar :user-id="$moment->user_id" :name="$moment->name" :photo="(bool) $moment->has_avatar" />
      <div>
        <h2>{{ $moment->name }}</h2>
        <small>{{ \Carbon\Carbon::parse($moment->created_at)->locale('id')->diffForHumans() }}</small>
      </div>
      @auth
        @if (auth()->id() === (int) $moment->user_id)
          <button type="button" class="icon-btn report-trigger" data-action="delete-moment" data-id="{{ $moment->id }}" aria-label="Hapus momen" title="Hapus momen"><i data-lucide="trash-2" aria-hidden="true"></i></button>
        @else
          <button type="button" class="icon-btn report-trigger" data-action="report" data-id="{{ $moment->id }}" aria-label="Laporkan momen" title="Laporkan momen"><i data-lucide="flag" aria-hidden="true"></i></button>
        @endif
      @endauth
    </div>
    <div class="moment-audience">
      <i data-lucide="{{ $moment->is_public ? 'globe-2' : 'lock-keyhole' }}" aria-hidden="true"></i>
      <span>{{ ['public' => 'Publik', 'friends' => 'Teman', 'circle' => 'Circle', 'self' => 'Hanya saya'][$moment->audience] }}</span>
      @auth
        @if ((int) $moment->user_id !== auth()->id() && ($moment->is_public || $moment->is_following))
          <button class="moment-follow" type="button" data-action="follow-author" data-id="{{ $moment->user_id }}"
            aria-label="Ikuti {{ $moment->name }}" aria-pressed="{{ $moment->is_following ? 'true' : 'false' }}">
            <i data-lucide="{{ $moment->is_following ? 'user-round-check' : 'user-round-plus' }}" aria-hidden="true"></i>
            <span>{{ $moment->is_following ? 'Mengikuti' : 'Ikuti' }}</span>
          </button>
        @endif
      @endauth
      @if ($moment->circle_badge)
        <span class="circle-chip" style="--circle-color:{{ $moment->circle_badge['color'] }}"><span aria-hidden="true">{{ $moment->circle_badge['initials'] }}</span>{{ $moment->circle_badge['name'] }}</span>
      @endif
    </div>
    <p class="moment-caption">{{ $moment->caption }}</p>
    <div class="moment-slide-actions">
      <button type="button" class="btn-light" data-action="comments" data-id="{{ $moment->id }}"><i data-lucide="message-circle" aria-hidden="true"></i>Komentar</button>
      @if ($moment->latitude !== null && $moment->longitude !== null)
        <a class="text-link" href="{{ auth()->check() ? '/map' : '/discover' }}?moment={{ $moment->id }}"><i data-lucide="map-pin" aria-hidden="true"></i>{{ $moment->place_name ?: 'Lihat di peta' }}</a>
      @elseif ($moment->place_name)
        <span class="moment-place-name muted small-text"><i data-lucide="map-pin" aria-hidden="true"></i>{{ $moment->place_name }}</span>
      @endif
    </div>
  </div>
</article>
