<div class="venue-cards">
  @foreach($venues as $venue)
    <article>
      <a href="{{ auth()->check() ? '/map' : '/' }}?venue={{ $venue->id }}">
        <div class="venue-image">
          <i data-lucide="{{ $venue->is_business ? 'store' : 'landmark' }}"></i>
          <img data-venue-image loading="lazy" referrerpolicy="no-referrer" alt="{{ $venue->name }}" src="{{ $venue->photo_url ?: '/api/venues/'.$venue->id.'/photo' }}">
        </div>
        <div><small>{{ $venue->category }} @if($venue->votes) · ★ {{ $venue->score }} ({{ $venue->votes }}) @endif</small>
          <strong>{{ $venue->name }}</strong>
          <span class="venue-address">{{ $venue->address }}</span>
          <span class="venue-cta"><i data-lucide="map-pin"></i>Lihat di peta<i data-lucide="arrow-up-right"></i></span>
        </div>
      </a>
      @if($venue->credit_url)<a class="photo-credit" target="_blank" rel="noopener noreferrer" href="{{ $venue->credit_url }}">Foto detikcom</a>@endif
    </article>
  @endforeach
</div>
