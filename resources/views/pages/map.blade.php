@extends('layouts.app')

@section('content')
  @php
    $pinned = $moments->whereNotNull('latitude')->whereNotNull('longitude')->values();

    // Satu Momen aktif per orang. Kontak lainnya tetap bisa dilihat di daftar lokasi.
    $storyLimit = 12;
    $people = $trusted->merge($contacts)->unique('id');
    $network = $people->pluck('id')->push(auth()->id());
    $stories = $pinned->whereIn('user_id', $network)->unique('user_id')->take($storyLimit);

    // Pertahankan urutan kontak Circle lebih dahulu di daftar status live.
    $friendIds = $trusted->keyBy('id');
    $mapContacts = $contacts->merge($trusted)->unique('id')
        ->map(fn ($person) => [
            'id' => $person->id,
            'name' => $person->name,
            'avatar_url' => $person->avatar_path ? '/avatar/'.$person->id : null,
            'friend' => $friendIds->has($person->id),
        ])
        ->values();
    $jsonFlags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
  @endphp
  <h1 class="sr-only">Peta</h1>
  <section class="map-canvas" aria-label="Peta CIRCLE">
    <div id="social-map" data-map-key="{{ config('circle.basemap_key') }}" aria-label="Peta interaktif CIRCLE"></div>

    @include('partials.map-controls')
    @include('partials.map-search')
    @include('partials.map.overview')
    @auth
      @include('partials.area-map')
    @endauth
    @include('partials.map.actions')

    <p id="map-feedback" class="map-feedback glass-map-control" role="status" hidden>Peta dasar belum dapat dimuat.</p>
  </section>

  @include('partials.map.moment-cards')
  @include('partials.venue-map')
  @include('partials.map-stories')
  @include('partials.moment-comments')

  {{-- JSON_HEX_TAG mencegah teks pengguna menutup elemen script. --}}
  <script id="circle-contacts" type="application/json">{!! json_encode($mapContacts, JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
  <script id="map-moments" type="application/json">{!! json_encode($pinned, $jsonFlags) !!}</script>
  @isset($savedPlace)
    <script id="map-saved-place" type="application/json">{!! json_encode($savedPlace, $jsonFlags) !!}</script>
  @endisset
@endsection
