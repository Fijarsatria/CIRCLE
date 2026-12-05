@extends('layouts.base')
@section('title', ($register ? 'Daftar' : 'Masuk') . ' · CIRCLE')
@section('body')
    <main id="main" class="auth-layout">
        <section class="auth-art"><x-logo />
            <div><span class="eyebrow">TEMPAT · MOMEN · ORANG TERDEKAT</span>
                <h1>Cerita kecil.<br>Koneksi yang<br>berarti.</h1>
                <p>Satu tempat untuk tahu kabar, berbagi momen,<br>dan merencanakan pertemuan berikutnya.</p>
            </div>
            <div class="orbit-art"><span>A</span><span>F</span><span>R</span><i></i><i></i></div><small>Lokasimu, pilihanmu.
                Berbagi hanya saat kamu mengizinkan.</small>
        </section>
        <section class="auth-form">
            <div class="auth-topbar">
                <a class="back-link" href="/">Kembali ke peta</a>
                @include('partials.theme-control')
            </div>
            <div class="auth-card"><x-logo /><span class="eyebrow">SELAMAT DATANG DI CIRCLE</span>
                <h1>{{ $register ? 'Mulai cerita barumu.' : 'Senang bertemu lagi.' }}</h1>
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
                <form method="post" action="{{ $register ? '/register' : '/login' }}">@csrf
                    @if ($register)
                        <label>Nama<input name="name" autocomplete="name" value="{{ old('name') }}" maxlength="60"
                                required></label>
                    @endif
                    <label>Email<input type="email" name="email" autocomplete="email" value="{{ old('email') }}"
                            placeholder="nama@email.com" required></label>
                    <label>Kata sandi<input type="password" name="password"
                            autocomplete="{{ $register ? 'new-password' : 'current-password' }}"
                            {{ $register ? 'minlength=8' : '' }} required></label>
                    @if ($register)
                        <label>Ulangi kata sandi<input type="password" name="password_confirmation"
                                autocomplete="new-password" minlength="8" required></label><small class="muted">Minimal 8
                            karakter. Pendaftaran tidak meminta izin lokasi.</small>
                    @endif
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
