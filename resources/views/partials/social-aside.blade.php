<aside class="social-aside" aria-label="Jelajahi Circle">
  @php($joined = $circles->where('state','accepted')->take(3))
  @if($page === 'circles')
    <section class="circle-guide">
      <header><h2>Lokasi & perjalanan</h2></header>
      <button type="button" class="social-row" data-action="share">
        <span class="social-orb"><i data-lucide="navigation"></i></span>
        <span><strong>Lokasi live</strong><small>Pilih siapa yang bisa melihatmu</small></span>
      </button>
      <a class="social-row" href="/map?areas=1">
        <span class="social-orb"><i data-lucide="house"></i></span>
        <span><strong>Area saya</strong><small>Atur kabar tiba dan pergi</small></span>
      </a>
    </section>
  @endif
  @auth
    @if($joined->isNotEmpty() && !in_array($page, ['circles','chat']))
      <section>
        <header><h2>Circle saya</h2><a href="/circles">Semua</a></header>
        @foreach($joined as $room)
          <a class="social-row" href="/chat?with=c{{ $room->id }}">
            <span class="social-orb">
              @if($room->photo_path)<img loading="lazy" src="/circles/{{ $room->id }}/photo" alt="">
              @else<i data-lucide="orbit"></i>@endif
            </span>
            <span><strong>{{ $room->name }}</strong><small>Buka obrolan</small></span>
            <i data-lucide="chevron-right"></i>
          </a>
        @endforeach
      </section>
    @endif
    @if($trusted->isNotEmpty() && !in_array($page, ['friends','chat']))
      <section>
        <header><h2>Teman</h2><a href="/friends">Semua</a></header>
        @foreach($trusted->take(4) as $person)
          <a class="social-row" href="/chat?with={{ $person->id }}">
            <x-avatar :user-id="$person->id" :name="$person->name" :photo="(bool)$person->avatar_path"/>
            <strong>{{ $person->name }}</strong><i data-lucide="message-circle"></i>
          </a>
        @endforeach
      </section>
    @endif
  @endauth
  @if($page === 'search')
    <section>
      <header><h2>Pintasan</h2></header>
      <a class="social-row" href="/moments?feed=public"><span class="social-orb"><i data-lucide="clapperboard"></i></span><strong>Momen publik</strong><i data-lucide="chevron-right"></i></a>
      @if($page === 'circles')
    <section class="circle-guide">
      <header><h2>Lokasi & perjalanan</h2></header>
      <button type="button" class="social-row" data-action="share">
        <span class="social-orb"><i data-lucide="navigation"></i></span>
        <span><strong>Lokasi live</strong><small>Pilih siapa yang bisa melihatmu</small></span>
      </button>
      <a class="social-row" href="/map?areas=1">
        <span class="social-orb"><i data-lucide="house"></i></span>
        <span><strong>Area saya</strong><small>Atur kabar tiba dan pergi</small></span>
      </a>
    </section>
  @endif
  @auth
        <a class="social-row" href="/places"><span class="social-orb"><i data-lucide="bookmark"></i></span><strong>Tempat tersimpan</strong><i data-lucide="chevron-right"></i></a>
        <a class="social-row" href="/circles#communities"><span class="social-orb"><i data-lucide="globe"></i></span><strong>Komunitas</strong><i data-lucide="chevron-right"></i></a>
      @endauth
    </section>
  @endif
  @if($suggestions->isNotEmpty() && $page !== 'search')
    <section>
      <header><h2>Jelajahi tempat</h2><a href="/search">Cari</a></header>
      @foreach($suggestions as $spot)
        <a class="social-row" href="{{ $home }}?venue={{ $spot->id }}">
          <img loading="lazy" class="social-photo" alt="" referrerpolicy="no-referrer" src="{{ $spot->photo_url ?: '/api/venues/'.$spot->id.'/photo' }}">
          <span><strong>{{ $spot->name }}</strong><small>{{ $spot->category }} @if($spot->votes) · ★ {{ $spot->score }} @endif</small></span>
          <i data-lucide="arrow-up-right"></i>
        </a>
      @endforeach
    </section>
  @endif
  <a class="social-map-link" href="{{ $home }}"><i data-lucide="map"></i><strong>Buka peta</strong><i data-lucide="arrow-up-right"></i></a>
</aside>
