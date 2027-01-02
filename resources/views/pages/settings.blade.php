@extends('layouts.app')

@section('content')
  <div class="preferences">
    <header>
      <a href="/profile" class="back-link"><i data-lucide="arrow-left"></i>Profil</a>
      <h1 id="page-title">Pengaturan</h1>
      <p class="muted">Sesuaikan tampilan, privasi, dan notifikasi perangkat.</p>
    </header>
    @include('partials.settings', ['inline'=>true])
  </div>
@endsection
