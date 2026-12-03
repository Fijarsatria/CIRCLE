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
        <section class="auth-form"><a class="back-link" href="/">← Jelajahi sebagai guest</a>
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
                <details class="demo-accounts">
                    <summary>Akun untuk mencoba demo lokal</summary>
                    <p>User: <strong>fijar@circle.test</strong><br>Admin: <strong>admin@circle.test</strong><br>Kata sandi
                        keduanya: <strong>CircleDemo!2026</strong></p><small>Data contoh untuk demonstrasi. Ganti akun ini
                        sebelum publikasi.</small>
                </details>
            </div><small class="auth-footer">CIRCLE · Tugas Besar Web Programming · Kelompok 8</small>
        </section>
    </main>
@endsection
