<!doctype html>
<html lang="id" data-design="{{ request()->is('admin') ? 'night' : (request()->is('/', 'map') ? 'lime' : 'explore') }}">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover, interactive-widget=resizes-content">
  {{-- http.ts membaca token untuk request POST, PATCH, dan DELETE. --}}
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <link rel="icon" type="image/svg+xml" href="/media/logo.svg">
  <meta name="description" content="CIRCLE menghubungkan tempat, momen, dan orang terdekat, dengan privasi di tanganmu.">
  <meta name="theme-color" content="#fffbf3">
  <link rel="preload" href="{{ Vite::asset('resources/fonts/dm.woff2') }}" as="font" type="font/woff2" crossorigin>
  <style>@view-transition { navigation: auto; }</style>
  <script>
    // Terapkan tema sebelum CSS dimuat agar navigasi tidak memunculkan kilatan terang.
    (() => {
      let style;
      try {
        const prefs=JSON.parse(localStorage.getItem('circle.look.{{ auth()->id() ?? 0 }}') || '{}');
        document.documentElement.dataset.palette = prefs.palette || 'circle';
        document.documentElement.dataset.icons = prefs.icons || 'line';
      } catch {}
      const root = document.documentElement;
      try {
        const collapsed = localStorage.getItem('circle.sidebarCollapsed');
        root.classList.toggle('compact-sidebar', collapsed === null ? root.dataset.design === 'lime' : collapsed === 'true');
      } catch {}
      try {
        style = localStorage.getItem('circle.style');
      } catch {}
      root.dataset.theme = root.dataset.design === 'night' || style === 'dark' || style === 'satellite' ? 'dark' : 'light';
      document.querySelector('meta[name=theme-color]').content = root.dataset.theme === 'dark'
        ? '#101917' : root.dataset.design === 'lime' ? '#f5f6f3' : '#fffbf3';
      if (!matchMedia('(prefers-reduced-motion: reduce)').matches) {
        try {
          if (!sessionStorage.getItem('circle.entered')) {
            document.documentElement.classList.add('show-launch');
            setTimeout(() => document.documentElement.classList.remove('show-launch'), 2200);
          }
        } catch {}
      }
    })();
  </script>
  <title>@yield('title', 'CIRCLE · Dekat dengan duniamu')</title>
  <link rel="manifest" href="/circle.webmanifest">
  <link rel="icon" type="image/svg+xml" href="/media/logo.svg">
  {{-- Vite memuat CSS dan TypeScript yang dipakai oleh seluruh halaman. --}}
  @vite(['resources/css/app.css', 'resources/ts/app.ts'])
</head>

{{-- ui.ts membaca ID dari data-user untuk membedakan akun aktif dari guest. --}}

<body data-user="{{ auth()->id() ?? '' }}" data-account-status="{{ auth()->user()?->status ?? '' }}">
  <div class="launch-screen" aria-hidden="true">
    <div class="launch-identity">
      <div class="launch-orb"><img src="/media/logo.svg" width="58" height="58" alt=""></div>
      <strong>CIRCLE</strong>
      <span class="launch-progress"></span>
    </div>
  </div>
  <a class="skip-link" href="#main">Langsung ke isi</a>
  @yield('body')
  @unless(request()->is('settings'))
    @include('partials.settings')
  @endunless
  @auth
    @unless(request()->is('notifications'))
      @include('partials.notifications')
    @endunless
  @endauth
  <div id="toast" role="status" aria-live="polite"></div>
  @if (session('notice'))
    <div class="initial-notice" data-notice="{{ session('notice') }}"></div>
  @endif
</body>

</html>
