@extends('layouts.base')
@php
  $activePage = $page === 'discover' ? 'map' : $page;
  if (($feed ?? null) === 'saved') {
      $activePage = 'places';
  }
  $home = auth()->check() ? '/map' : '/';
  $links = [
      'map' => ['house', 'Beranda', $home],
      'moments' => ['clapperboard', 'Momen', '/moments'],
      'search' => ['search', 'Cari', '/search'],
      'chat' => ['messages-square', 'Chat', '/chat'],
      'circles' => ['orbit', 'Circle', '/circles'],
      'friends' => ['users-round', 'Teman', '/friends'],
      'places' => ['bookmark', 'Tersimpan', '/places'],
  ];
  $title = $links[$activePage][1] ?? (['settings' => 'Pengaturan', 'notifications' => 'Notifikasi'][$activePage] ?? 'Profil');
@endphp

@section('title', $title . ' · CIRCLE')

@section('body')
  <div class="network" data-page="{{ $page === 'discover' ? 'map' : $page }}">
    <aside class="rail" id="circle-sidebar" aria-label="Menu utama">
      <div class="rail-brand">
        <x-logo />
        <button class="icon-btn" type="button" id="sidebar-toggle" aria-controls="circle-sidebar" aria-expanded="true"
          aria-label="Perkecil sidebar" title="Perkecil sidebar">
          <img class="collapsed-logo" src="/media/logo.svg" width="36" height="36" alt="">
          <x-nav-icon name="panel-left" />
        </button>
        <button class="icon-btn close-rail" type="button" data-close aria-label="Tutup menu"><x-nav-icon name="x" /></button>
      </div>
      <nav class="rail-links" aria-label="Navigasi utama">
        @foreach ($links as $key => [$icon, $label, $url])
          @continue(!auth()->check() && in_array($key, ['chat', 'circles', 'friends']))
          <a href="{{ $url }}" class="rail-link" title="{{ $label }}" aria-label="{{ $label }}"
            @if ($activePage === $key) aria-current="page" @endif>
            <x-nav-icon :name="$icon" /><span
              class="rail-label">{{ $label }}</span>
            @if (in_array($key, ['chat', 'friends']))
              @include('partials.nav-notification-badge', ['type' => $key === 'chat' ? 'chat' : 'friend'])
            @endif
          </a>
          @if ($key === 'chat')
            <a href="/notifications" class="rail-link" aria-label="Notifikasi" title="Notifikasi"
              @if ($page === 'notifications') aria-current="page" @endif>
              <x-nav-icon name="bell" /><span class="rail-label">Notifikasi</span>
              <span class="notification-count nav-notification-count" data-notification-count aria-hidden="true"
                hidden></span>
            </a>
            <span class="sr-only" id="notification-announcement" role="status" aria-atomic="true"></span>
          @endif
        @endforeach
        <button class="rail-link rail-compose" type="button" data-action="open-create" title="Buat momen"
          aria-label="Buat momen">
          <x-nav-icon name="plus" /><span class="rail-label">Buat momen</span>
        </button>
      </nav>
      <div class="rail-foot">
        @auth
          <a class="rail-link" href="/settings" title="Pengaturan" aria-label="Pengaturan"
            @if ($page === 'settings') aria-current="page" @endif>
            <x-nav-icon name="settings" /><span class="rail-label">Pengaturan</span>
          </a>
          @include('partials.account-menu')
        @else
          <button type="button" class="rail-link" data-open="settings" aria-haspopup="dialog" aria-label="Pengaturan"
            title="Pengaturan">
            <x-nav-icon name="settings" /><span class="rail-label">Pengaturan</span>
          </button>
          <div class="rail-login">
            <a class="btn-primary" href="/login" title="Masuk" aria-label="Masuk"><x-nav-icon name="log-in" /><span class="rail-label">Masuk</span></a>
            <a class="btn-light" href="/register" title="Daftar" aria-label="Daftar"><x-nav-icon name="user-round-plus" /><span class="rail-label">Daftar</span></a>
          </div>
        @endauth
      </div>
    </aside>

    <div class="workspace">
      <main id="main" class="page-body" tabindex="-1">
        @if($page !== 'map' && $page !== 'discover')
          <a hidden class="resume-route" id="resume-route" href="{{ $home }}"><i data-lucide="navigation"></i><span></span><i data-lucide="chevron-right"></i></a>
        @endif
        @if(in_array($page, ['moments', 'friends', 'circles', 'search']))
          <div class="social-layout">
            <div class="social-primary">@yield('content')</div>
            @include('partials.social-aside')
          </div>
        @else
          @yield('content')
        @endif
      </main>
    </div>
    <nav class="dock" aria-label="Navigasi ponsel">
      @foreach (['map', 'moments', 'chat'] as $key)
        @if ($key === 'chat')
          <button class="dock-create" type="button" data-action="open-create" aria-label="Buat momen">
            <x-nav-icon name="plus" />
          </button>
        @endif
        <a href="{{ $links[$key][2] }}" @if ($activePage === $key) aria-current="page" @endif>
          <x-nav-icon :name="$links[$key][0]" />{{ $links[$key][1] }}
          @if($key==='chat'&&auth()->check()) @include('partials.nav-notification-badge',['type'=>'chat','label'=>'Chat']) @endif
        </a>
      @endforeach
      <a href="{{ auth()->check() ? '/profile' : '/login' }}" @if($page === 'profile') aria-current="page" @endif><i data-lucide="user-round"></i>Profil
        @auth<span class="notification-count" data-notification-count aria-hidden="true" hidden></span>@endauth
      </a>
    </nav>
  </div>
  @auth
    @include('partials.dialogs')
  @endauth
@endsection
