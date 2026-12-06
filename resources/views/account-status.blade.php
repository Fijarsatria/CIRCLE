@extends('layouts.base')
@section('title', 'Status akun · CIRCLE')

@section('body')
  <div class="status-layout">
    <header class="app-header">
      <x-logo href="/account-status" />
      <div class="header-actions">
        @include('partials.notification-trigger')
        @include('partials.theme-control')
      </div>
    </header>
    <main id="main" tabindex="-1" class="status-card panel">
      <span class="feature-icon warning"><i data-lucide="shield-alert" aria-hidden="true"></i></span>
      <h1>{{ $user->status === 'deleted' ? 'Akses akun dihapus' : 'Akun kamu dibatasi' }}</h1>
      <p class="muted">{{ $user->name }}, akses ke peta, chat, dan fitur berbagi sedang dinonaktifkan.</p>
      <div class="status-reason">
        <h2>Alasan keputusan</h2>
        <p>{{ $decision?->reason ?? 'Admin belum mencatat alasan pada keputusan ini.' }}</p>
      </div>
      <div class="button-row">
        <button type="button" class="btn-light" data-open="notifications"><i data-lucide="bell" aria-hidden="true"></i>Lihat notifikasi</button>
        <form method="post" action="/logout">
          @csrf
          <button type="submit" class="btn-primary"><i data-lucide="log-out" aria-hidden="true"></i>Keluar</button>
        </form>
      </div>
    </main>
  </div>
@endsection
