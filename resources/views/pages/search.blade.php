@extends('layouts.app')
@section('content')
  <section class="discover-page">
    <header class="page-intro">
      <div><h1>Jelajahi</h1><p class="muted">Cari teman, momen, atau tempat untuk dikunjungi.</p></div>
    </header>
    <form action="/search" role="search" class="discover-form">
      <i data-lucide="search" aria-hidden="true"></i>
      <input type="search" aria-label="Cari orang, tempat, atau momen" name="q" maxlength="100"
        placeholder="Cari orang, tempat, atau momen" value="{{ $term }}" autocomplete="off" autofocus>
      <button type="submit" class="btn-primary">Cari</button>
    </form>
    <nav class="quick-categories" aria-label="Jelajahi kategori">
      @foreach(['Kuliner'=>'store', 'Taman'=>'map-pin', 'Hiburan'=>'ticket', 'Wisata'=>'landmark', 'Belanja'=>'bookmark'] as $category=>$symbol)
        <a class="btn-light" href="/search?q={{ urlencode($category) }}"><i data-lucide="{{ $symbol }}"></i>{{ $category }}</a>
      @endforeach
    </nav>
    <a class="discover-locations" href="{{ auth()->check() ? '/map' : '/' }}?cari={{ urlencode($term) }}"><i data-lucide="map-pin"></i> Cari alamat atau tempat di peta <i data-lucide="arrow-up-right"></i></a>
    <p class="sr-only" id="search-status" role="status"></p>
    <div id="search-results">
      @include('partials.search-results')
    </div>
  </section>
@endsection
