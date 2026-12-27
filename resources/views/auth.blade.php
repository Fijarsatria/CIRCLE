@extends('layouts.base')
@section('title', ($register ? 'Daftar' : 'Masuk') . ' · CIRCLE')
{{-- PIC Abdul (FR01). AuthController::form memilih mode masuk atau daftar. --}}
@section('body')
  <main id="main" class="auth-layout" tabindex="-1">
    <section class="auth-art"><x-logo />
      <div class="auth-art-copy">
        <h2>Dekat dalam satu peta.</h2>
        <p>Temukan tempat favorit dan ikuti cerita temanmu dalam satu jam terakhir.</p>
      </div>
      <div class="orbit-art" aria-hidden="true"><span></span><span></span><span></span><div class="orbit-node node-store"><i data-lucide="store"></i></div><div class="orbit-node node-people"><i data-lucide="users-round"></i></div><div class="orbit-node node-camera"><i data-lucide="camera"></i></div><div class="orbit-core"><i data-lucide="map-pin"></i></div></div>
      <div class="auth-privacy"><i data-lucide="shield-check" aria-hidden="true"></i>Berbagi lokasi hanya dimulai dengan izinmu.</div>
    </section>
    <section class="auth-form">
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
