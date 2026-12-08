@extends('layouts.base')
@php
  $isMap = in_array($page, ['map', 'discover'], true);
  $activePage = $isMap ? 'map' : $page;
  $nav = [
      ['map', 'map', 'Peta'],
      ['moments', 'images', 'Momen'],
      ['circles', 'users-round', 'Circle'],
      ['chat', 'messages-square', 'Chat'],
      ['profile', 'user-round', 'Profil'],
  ];
  if (!auth()->check()) {
      $nav = array_slice($nav, 0, 2);
  }
  $secondary = [['friends', 'user-round-plus', 'Teman'], ['places', 'bookmark', 'Tempat tersimpan']];
  $title = ['map' => 'Peta', 'moments' => 'Momen', 'circles' => 'Circle', 'chat' => 'Chat', 'profile' => 'Profil',
      'places' => 'Tempat tersimpan', 'friends' => 'Teman'][$activePage];
@endphp

@section('title', $title . ' · CIRCLE')

@section('body')
  <div class="app-shell{{ $isMap ? ' app-shell-map' : '' }}">
    <aside class="sidebar" aria-label="Sidebar">
      <div class="sidebar-brand">
        <x-logo />
        <button class="icon-btn sidebar-toggle" type="button" id="sidebar-toggle" aria-controls="circle-sidebar"
          aria-expanded="true" aria-label="Perkecil sidebar" title="Perkecil sidebar">
          <i data-lucide="panel-left" aria-hidden="true"></i>
        </button>
      </div>
      <div class="sidebar-content" id="circle-sidebar">
        <nav aria-label="Navigasi utama">
          <p class="nav-label">Jelajahi</p>
          @foreach ($nav as [$key, $icon, $label])
            <a class="nav-link {{ $activePage === $key ? 'selected' : '' }}" title="{{ $label }}"
              href="{{ !auth()->check() && $key === 'map' ? '/' : '/' . $key }}"
              @if ($activePage === $key) aria-current="page" @endif>
              <i data-lucide="{{ $icon }}" aria-hidden="true"></i><span>{{ $label }}</span>
              @if ($key === 'chat')
                @include('partials.nav-notification-badge', ['type' => 'chat'])
              @endif
            </a>
          @endforeach
          @auth
            <p class="nav-label">Ruangmu</p>
            @foreach ($secondary as [$key, $icon, $label])
              <a class="nav-link {{ $activePage === $key ? 'selected' : '' }}" title="{{ $label }}" href="/{{ $key }}"
                @if ($activePage === $key) aria-current="page" @endif>
                <i data-lucide="{{ $icon }}" aria-hidden="true"></i><span>{{ $label }}</span>
                @if ($key === 'friends')
                  @include('partials.nav-notification-badge', ['type' => 'friend'])
                @endif
              </a>
            @endforeach
          @endauth
        </nav>
        <div class="rail-bottom">
          <div class="privacy-note">
            <span class="privacy-icon"><i data-lucide="shield-check" aria-hidden="true"></i></span>
            <strong>Lokasi di tanganmu</strong>
            <p>Hanya circle yang kamu pilih yang bisa melihat posisimu.</p>
            @auth<a class="text-link" href="/profile#privacy">Atur privasi <i data-lucide="arrow-right" aria-hidden="true"></i></a>@endauth
          </div>
        </div>
      </div>
    </aside>
    <div class="workspace">
      <header class="app-header">
        <div class="mobile-brand"><x-logo /></div>
        <div class="desktop-breadcrumb"><span>CIRCLE</span><i data-lucide="chevron-right" aria-hidden="true"></i><strong>{{ $title }}</strong></div>
        <div class="header-actions">
          @auth
            @if ($page !== 'moments')
              <button class="btn-light create-moment-button" type="button" data-action="open-create">
                <i data-lucide="image-plus" aria-hidden="true"></i>Buat momen
              </button>
            @endif
            @include('partials.notification-trigger')
          @endauth
          @include('partials.theme-control')
          @auth
            @include('partials.account-menu')
          @else
            <a class="btn-light small-btn" href="/login">Masuk</a>
            <a class="btn-primary small-btn guest-register" href="/register">Daftar</a>
          @endauth
        </div>
      </header>
      <main id="main" class="main-content {{ $isMap ? 'map-main' : '' }}" tabindex="-1">
        @yield('content')
      </main>
    </div>
  </div>
  <nav class="bottom-nav{{ auth()->check() ? '' : ' guest-nav' }}" aria-label="Navigasi ponsel">
    @foreach ($nav as [$key, $icon, $label])
      <a href="{{ !auth()->check() && $key === 'map' ? '/' : '/' . $key }}"
        class="{{ $activePage === $key ? 'selected' : '' }}"
        @if ($activePage === $key) aria-current="page" @endif>
        <i data-lucide="{{ $icon }}" aria-hidden="true"></i><span>{{ $label }}</span>
        @if ($key === 'chat')
          @include('partials.nav-notification-badge', ['type' => 'chat'])
        @endif
      </a>
    @endforeach
  </nav>
  @auth
    @include('partials.dialogs')
  @endauth
@endsection
