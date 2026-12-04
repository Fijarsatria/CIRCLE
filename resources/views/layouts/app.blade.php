@extends('layouts.base')
@php
    $isMap = in_array($page, ['map', 'discover']);
    $nav = [
        ['map', 'map', 'Peta'],
        ['moments', 'images', 'Momen'],
        ['circles', 'users-round', 'Circle'],
        ['chat', 'messages-square', 'Chat'],
        ['profile', 'user-round', 'Profil'],
    ];
@endphp
@section('body')
    <div class="app-shell">
        <aside class="sidebar"><x-logo /><span class="rail-label">DUNIAMU, LEBIH DEKAT</span>
            <nav aria-label="Navigasi utama">
                @foreach ($nav as [$key, $icon, $label])
                    <a class="nav-link {{ $page === $key || ($key === 'map' && $page === 'discover') ? 'selected' : '' }}"
                        href="{{ !auth()->check() && $key === 'map' ? '/' : '/' . $key }}"
                        @if ($page === $key || ($key === 'map' && $page === 'discover')) aria-current="page" @endif><i
                            data-lucide="{{ $icon }}"></i>{{ $label }}</a>
                @endforeach
            </nav>
            <div class="rail-divider"></div><a class="nav-link" href="/places"><i data-lucide="bookmark"></i>Tempat
                tersimpan</a><a class="nav-link" href="/friends"><i data-lucide="user-round-plus"></i>Temukan teman</a>
            <div class="rail-bottom">
                <div class="privacy-note"><i data-lucide="shield-check"></i><strong>Kendali ada di kamu.</strong>
                    <p>Berbagi lokasi selalu pilihanmu.</p>
                </div>@auth<a class="account-link" href="/profile"><span
                            class="avatar">{{ mb_substr(auth()->user()->name, 0, 1) }}</span><span><strong>{{ auth()->user()->name }}</strong><small>Akun
                                {{ auth()->user()->visibility === 'public' ? 'publik' : 'privat' }}</small></span><i
                        data-lucide="chevron-right"></i></a>@else<a class="btn-primary full" href="/login">Masuk ke
                    CIRCLE</a>@endauth
            </div>
        </aside>
        <div class="workspace">
            <header class="app-header">
                <div class="mobile-brand"><x-logo /></div>
                <div class="desktop-breadcrumb">Duniamu <i data-lucide="chevron-right"></i>
                    <strong>{{ ['map' => 'Peta', 'discover' => 'Jelajahi', 'moments' => 'Momen', 'circles' => 'Circle', 'chat' => 'Chat', 'profile' => 'Profil', 'places' => 'Tempat tersimpan', 'friends' => 'Temukan teman'][$page] ?? 'CIRCLE' }}</strong>
                </div>
                <div class="header-actions"><span class="demo-pill">Data contoh Bandung</span>@auth<button class="icon-btn"
                            data-action="open-create" aria-label="Buat momen"><i data-lucide="plus"></i></button><a
                            class="avatar small" href="/profile"
                        aria-label="Buka profil">{{ mb_substr(auth()->user()->name, 0, 1) }}</a>@else<a
                            class="btn-light small-btn" href="/login">Masuk</a><a class="btn-primary small-btn"
                        href="/register">Daftar</a>@endauth
                </div>
            </header>
            <main id="main" class="main-content {{ $isMap ? 'map-main' : '' }}">
                @yield('content')
                <footer class="app-footer">CIRCLE <span>Tempat, momen, dan orang terdekat.</span><small>Prototipe tugas
                        besar · Data awal adalah ilustrasi.</small></footer>
            </main>
        </div>
    </div>
    <nav class="bottom-nav" aria-label="Navigasi mobile">
        @foreach ($nav as [$key, $icon, $label])
            <a href="{{ !auth()->check() && $key === 'map' ? '/' : '/' . $key }}"
                class="{{ $page === $key || ($key === 'map' && $page === 'discover') ? 'selected' : '' }}"
                @if ($page === $key || ($key === 'map' && $page === 'discover')) aria-current="page" @endif><i
                    data-lucide="{{ $icon }}"></i><span>{{ $label }}</span></a>
        @endforeach
    </nav>
    @include('partials.dialogs')
@endsection
