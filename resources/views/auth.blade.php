@extends('layouts.base')
@section('title', ($register ? 'Daftar' : 'Masuk') . ' · CIRCLE')
{{-- PIC Abdul (FR01). AuthController::form memilih mode masuk atau daftar. --}}
@section('body')
  <main id="main" class="auth-layout" tabindex="-1">
    <section class="auth-art"><x-logo />
      <div class="auth-art-copy">
        <h2>Dekat dalam satu peta.</h2>
        <p>Temukan tempat favorit dan ikuti cerita temanmu selama 24 jam terakhir.</p>
      </div>
      <div class="orbit-art" aria-hidden="true"><span></span><span></span><span></span><div class="orbit-node node-store"><i data-lucide="store"></i></div><div class="orbit-node node-people"><i data-lucide="users-round"></i></div><div class="orbit-node node-camera"><i data-lucide="camera"></i></div><div class="orbit-core"><i data-lucide="map-pin"></i></div></div>
      <div class="auth-privacy"><i data-lucide="shield-check" aria-hidden="true"></i>Berbagi lokasi hanya dimulai dengan izinmu.</div>
    </section>
    <section class="auth-form">
      <svg class="auth-trails" aria-hidden="true" viewBox="0 0 640 850" preserveAspectRatio="xMidYMid slice" fill="none">
        <defs>
          <pattern id="city-blocks" width="200" height="164" patternUnits="userSpaceOnUse" patternTransform="rotate(-22)">
            <path d="M0 0H200V164H0Z M68 0V164M128 0V80H200M0 104H68M68 126H200" stroke="currentColor" stroke-width="4" opacity=".08"/>
            <path d="M8 8H59V95H8ZM77 136H190V155H77Z" fill="currentColor" opacity=".05"/>
          </pattern>
          <g id="waypoint">
            <circle r="28" fill="currentColor" opacity=".1"/>
            <circle r="17" fill="currentColor" opacity=".14"/>
            <circle r="9" fill="currentColor" stroke="var(--solid)" stroke-width="4"/>
          </g>
        </defs>
        <rect width="640" height="850" fill="url(#city-blocks)"/>
        <path d="M-30 186 L106 132 Q122 125 137 132 L295 203 M420 490 L582 583 Q600 595 583 622 L526 698 Q512 716 490 716 L228 716 Q195 716 180 746 L115 880" stroke="currentColor" opacity=".42" stroke-dasharray="5 10" stroke-width="3" stroke-linecap="round"/>
        <use href="#waypoint" x="120" y="129"/><use href="#waypoint" x="578" y="629"/><use href="#waypoint" x="192" y="729"/>
      </svg>
      <div class="auth-topbar">
        <a class="back-link" href="/"><i data-lucide="arrow-left" aria-hidden="true"></i>Kembali ke peta</a>
        @include('partials.theme-control')
      </div>
      <div class="auth-card"><x-logo /><div class="mobile-radar" aria-hidden="true"><i data-lucide="map-pin"></i></div>
        <h1>{{ $register ? 'Buat akun' : 'Masuk ke CIRCLE' }}</h1>
        <p class="muted">
          {{ $register ? 'Buat akun. Lokasimu tetap privat sejak awal.' : 'Masuk dan lihat kabar orang terdekatmu.' }}
        </p>
        @if ($errors->any())
          <div class="form-error" role="alert" tabindex="-1"><strong>Periksa kembali datamu</strong>
            <ul>
              @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
              @endforeach
            </ul>
          </div>
        @endif
        {{-- POST standar Laravel mengirim data ke AuthController dan mengarahkan browser setelah sukses. --}}
        <form method="post" action="{{ $register ? '/register' : '/login' }}" data-auth-form>@csrf
          @if ($register)
            <label>Nama<input name="name" autocomplete="name" value="{{ old('name') }}" maxlength="60"
                required></label>
          @endif
          <label>Email<input type="email" name="email" autocomplete="{{ $register ? 'email' : 'username' }}" value="{{ old('email') }}"
              placeholder="nama@email.com" required></label>
          <label>Kata sandi<input type="password" name="password"
              autocomplete="{{ $register ? 'new-password' : 'current-password' }}" {{ $register ? 'minlength=8' : '' }}
              required></label>
          @if ($register)
            <label>Ulangi kata sandi<input type="password" name="password_confirmation" autocomplete="new-password"
                minlength="8" required></label><small class="muted">Minimal 8
              karakter. Pendaftaran tidak meminta izin lokasi.</small>
          @endif
          <p class="form-error" role="alert" hidden></p>
          <button class="btn-primary full" type="submit">{{ $register ? 'Buat akun' : 'Masuk ke CIRCLE' }} <i
              data-lucide="arrow-right"></i></button>
        </form>
        <p class="auth-switch">{{ $register ? 'Sudah punya akun?' : 'Baru di sini?' }} <a
            href="{{ $register ? '/login' : '/register' }}">{{ $register ? 'Masuk' : 'Buat akun' }}</a></p>
        @if (!$register && app()->environment('local'))
          <details class="demo-accounts">
            <summary>Akun demo lokal</summary>
            <p>Masuk sebagai <strong>Fijar</strong> untuk mencoba chat dengan Azizah, Abdul, dan Roby.
              Pakai jendela privat untuk membuka akun penerima pada server CIRCLE yang sama.</p>
            <ul class="demo-list">
              {{-- Daftar akun contoh mengikuti seeder lokal untuk demonstrasi. --}}
              @foreach (['Fijar', 'Azizah', 'Abdul', 'Roby', 'Admin'] as $name)
                <li><strong>{{ $name }}</strong><span>{{ strtolower($name) }}@circle.test</span></li>
              @endforeach
            </ul>
            <p>Kata sandi demo <code>CircleDemo!2026</code></p>
          </details>
        @endif
      </div>
    </section>
  </main>
@endsection
