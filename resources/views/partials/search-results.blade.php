@php($home = auth()->check() ? '/map' : '/')
@if ($people->isNotEmpty())
  <section class="result-section">
    <h2>Orang</h2>
    <div class="discover-people">
      @foreach ($people as $person)
        <a href="/moments?author={{ $person->id }}" title="Momen {{ $person->name }}">
          <x-avatar :user-id="$person->id" :name="$person->name" :photo="(bool) $person->avatar_path" />
          <span>{{ $person->name }}</span>
        </a>
      @endforeach
    </div>
  </section>
@endif
@if ($venues->isNotEmpty())
  <section class="result-section"><h2>Tempat di peta</h2>
    @include('partials.venue-cards')
  </section>
@endif
@if ($places->isNotEmpty() || $pins->isNotEmpty())
  <section class="result-section">
    <h2>Tempat</h2>
    <div class="discover-places">
      @foreach ($places as $place)
        <a class="btn-light" href="/map?place={{ $place->id }}"><i data-lucide="bookmark"
            aria-hidden="true"></i>{{ $place->name }}</a>
      @endforeach
      @foreach ($pins as $place)
        <a class="btn-light" data-expiry="{{ $place->expires_at }}" href="{{ $home }}?moment={{ $place->id }}"><i data-lucide="map-pin"
            aria-hidden="true"></i>{{ $place->name }}</a>
      @endforeach
    </div>
  </section>
@endif
@if ($moments->isNotEmpty())
  <section class="result-section">
    <h2>Momen</h2>
    <div class="discover-grid">
      @foreach ($moments as $moment)
        <a data-expiry="{{ $moment->expires_at }}" href="/moments?moment={{ $moment->id }}" title="{{ $moment->caption }}">
          @if ($moment->media_type === 'video')
            <i data-lucide="play" aria-label="Video"></i>
          @else
            <img src="{{ $moment->media_url }}" alt="" loading="lazy">
          @endif
          <span><strong>{{ $moment->name }}</strong>{{ $moment->place_name }}</span>
        </a>
      @endforeach
    </div>
  </section>
@elseif ($people->isEmpty() && $places->isEmpty() && $pins->isEmpty() && $venues->isEmpty())
  <div class="empty-state"><i data-lucide="search" aria-hidden="true"></i>
    <h2>Tidak ada hasil</h2>
    <p>Coba nama lain atau kata yang lebih singkat.</p>
  </div>
@endif
