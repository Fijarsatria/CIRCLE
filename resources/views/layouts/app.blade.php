@extends('layouts.base')
{{-- PageController mengirim $page. Array menu ini dipakai bersama di desktop dan mobile. --}}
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
  $title =
      [
          'map' => 'Peta',
          'moments' => 'Momen',
          'circles' => 'Circle',
          'chat' => 'Chat',
          'profile' => 'Profil',
          'places' => 'Tempat tersimpan',
          'friends' => 'Temukan teman',
      ][$activePage] ?? 'CIRCLE';
@endphp

@section('body')
  {{-- PIC Abdul (FR11): satu navigasi untuk desktop dan dock untuk layar kecil. --}}
  <div class="app-shell{{ $isMap ? ' app-shell-map' : '' }}">
    <aside class="sidebar">
      <button class="icon-btn sidebar-toggle" type="button" id="sidebar-toggle" aria-controls="circle-sidebar"
        aria-expanded="true" aria-label="Tutup sidebar" title="Tutup sidebar">
        <i data-lucide="panel-left" aria-hidden="true"></i>
      </button>
      <div class="sidebar-content" id="circle-sidebar">
        <x-logo />
        <nav aria-label="Navigasi utama">
          @foreach ($nav as [$key, $icon, $label])
            <a class="nav-link {{ $activePage === $key ? 'selected' : '' }}"
              href="{{ !auth()->check() && $key === 'map' ? '/' : '/' . $key }}"
              @if ($activePage === $key) aria-current="page" @endif>
              <i data-lucide="{{ $icon }}" aria-hidden="true"></i>{{ $label }}
            </a>
          @endforeach
          <div class="rail-divider"></div>
          <a class="nav-link {{ $page === 'places' ? 'selected' : '' }}" href="/places"
            @if ($page === 'places') aria-current="page" @endif>
            <i data-lucide="bookmark" aria-hidden="true"></i>Tempat tersimpan
          </a>
          <a class="nav-link {{ $page === 'friends' ? 'selected' : '' }}" href="/friends"
            @if ($page === 'friends') aria-current="page" @endif>
            <i data-lucide="user-round-plus" aria-hidden="true"></i>Temukan teman
          </a>
        </nav>
      </div>
    </aside>
    <div class="workspace">
      <header class="app-header">
        <div class="mobile-brand"><x-logo /></div>
        <div class="desktop-breadcrumb"><strong>{{ $title }}</strong></div>
        <div class="header-actions">
          @auth
            <button class="btn-primary small-btn create-moment-button" type="button" data-action="open-create">
              <i data-lucide="image-plus" aria-hidden="true"></i>Buat momen
            </button>
          @endauth
          @include('partials.theme-control')
          @auth
            @include('partials.account-menu')
          @else
            <a class="btn-light small-btn" href="/login">Masuk</a>
            <a class="btn-primary small-btn" href="/register">Daftar</a>
          @endauth
        </div>
      </header>
      {{-- @section content dari pages/*.blade.php masuk ke blok ini. --}}
      <main id="main" class="main-content {{ $isMap ? 'map-main' : '' }}">
        @yield('content')
      </main>
    </div>
  </div>
  <nav class="bottom-nav" aria-label="Navigasi mobile">
    @foreach ($nav as [$key, $icon, $label])
      <a href="{{ !auth()->check() && $key === 'map' ? '/' : '/' . $key }}"
        class="{{ $activePage === $key ? 'selected' : '' }}"
        @if ($activePage === $key) aria-current="page" @endif>
        <i data-lucide="{{ $icon }}" aria-hidden="true"></i><span>{{ $label }}</span>
      </a>
    @endforeach
  </nav>
  @auth
    {{-- Form dialog diletakkan sekali di layout supaya tersedia dari tiap halaman akun. --}}
    @include('partials.dialogs')
  @endauth
@endsection
