<!doctype html>
<html lang="id">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover, interactive-widget=resizes-content">
  {{-- http.ts membaca token untuk request POST, PATCH, dan DELETE. --}}
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <meta name="description" content="CIRCLE menghubungkan tempat, momen, dan orang terdekat, dengan privasi di tanganmu.">
  <meta name="theme-color" content="#f4f2ff">
  <style>@view-transition { navigation: auto; }</style>
  <script>
    // Terapkan tema sebelum CSS dimuat agar navigasi tidak memunculkan kilatan terang.
    (() => {
      let theme;
      const root = document.documentElement;
      const animateContent = () => root.classList.add('page-motion-fallback');
      if ('onpagereveal' in window) {
        window.addEventListener('pagereveal', ({ viewTransition }) => {
          if (viewTransition) viewTransition.ready.catch(animateContent);
          else if (document.referrer) animateContent();
        });
        window.addEventListener('pageswap', ({ viewTransition }) => {
          viewTransition?.ready.catch(() => {});
        });
      } else {
        animateContent();
      }
      try {
        document.documentElement.classList.toggle('compact-sidebar', localStorage.getItem('circle.sidebarCollapsed') === 'true');
      } catch {}
      try {
        theme = localStorage.getItem('circle.theme');
      } catch {}
      document.documentElement.dataset.theme = theme === 'dark' || theme === 'light' ?
        theme : (matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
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
  @auth
    @include('partials.notifications')
  @endauth
  <div id="toast" role="status" aria-live="polite"></div>
  @if (session('notice'))
    <div class="initial-notice" data-notice="{{ session('notice') }}"></div>
  @endif
</body>

</html>
