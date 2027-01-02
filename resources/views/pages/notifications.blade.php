@extends('layouts.app')

@section('content')
  <div class="preferences">
    <header>
      <a href="/profile" class="back-link"><i data-lucide="arrow-left"></i>Profil</a>
      <h1 id="page-title">Notifikasi</h1>
      <p class="muted">Kabar dari teman, Circle, dan perjalananmu.</p>
    </header>
    <nav class="inbox-categories" aria-label="Filter notifikasi">
      @foreach(['all'=>'Semua', 'journey'=>'Perjalanan & SOS', 'social'=>'Sosial', 'account'=>'Akun'] as $key=>$label)
        <a href="/notifications?category={{ $key }}" @if(request('category','all') === $key) aria-current="page" @endif>{{ $label }}</a>
      @endforeach
    </nav>
    @include('partials.notifications', ['inline'=>true])
  </div>
@endsection
