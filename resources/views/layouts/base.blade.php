<!doctype html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description"
        content="CIRCLE menghubungkan tempat, momen, dan orang terdekat, dengan privasi di tanganmu.">
    <meta name="theme-color" content="#6552d9">
    <title>@yield('title', 'CIRCLE · Dekat dengan duniamu')</title>
    <link rel="icon" type="image/svg+xml" href="/media/logo.svg">
    {{-- Vite memuat CSS dan TypeScript yang dipakai oleh seluruh halaman. --}}
    @vite(['resources/css/app.css', 'resources/ts/app.ts'])
</head>

<body data-user="{{ auth()->id() ?? '' }}">
    <a class="skip-link" href="#main">Langsung ke isi</a>
    @yield('body')
    <div id="toast" role="status" aria-live="polite"></div>
    @if (session('notice'))
        <div class="initial-notice" data-notice="{{ session('notice') }}"></div>
    @endif
</body>

</html>
