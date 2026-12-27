@extends('layouts.app')

{{-- Form profil dan akses keluar. --}}
{{-- PIC Abdul (FR02). Blade menampilkan atribut akun yang sedang login. --}}
@section('content')
  <header class="account-hero">
    <div class="account-cover">
      <svg viewBox="0 0 760 124" aria-hidden="true" preserveAspectRatio="xMidYMid slice">
        <g fill="none" stroke="white" opacity=".13" stroke-width="2">
          <path d="M90 -10L250 144M115 -10L278 144M287 -15L402 133M440 -10L560 150M670 -15L785 110M0 86L732 -12M226 124L785 50M0 12L760 94M0 30L759 112M623 -10L518 142M570 -10L465 142"/>
          <path stroke-width="12" d="M0 142Q170 20 300 60T650 25L790 0"/>
        </g>
        <path d="M186 148C282 -70 378 144 515 54S676 146 793 62" stroke="#fff" stroke-width="2.5" opacity=".75" stroke-dasharray="5 7" fill="none"/>
        <g fill="#fff"><circle cx="515" cy="54" r="19" opacity=".25"/><circle cx="515" cy="54" r="8"/><circle cx="306" cy="45" r="5"/></g>
      </svg>
    </div>
    <div class="account-info">
      <x-avatar :user-id="auth()->id()" :name="auth()->user()->name" :photo="(bool) auth()->user()->avatar_path" size="large" id="profile-avatar" />
      <div><h1 data-profile-name>{{ auth()->user()->name }}</h1><small>{{ auth()->user()->email }}</small></div>
      <button type="button" class="btn-light" id="edit-account"><i data-lucide="user-round"></i>Edit profil</button>
    </div>
    <p data-profile-bio>{{ auth()->user()->bio }}</p>
    <nav class="account-stats" aria-label="Ringkasan profil">
      <a href="#my-moments"><strong>{{ $history->where('active',true)->count() }}</strong> Momen aktif</a>
      <a href="/circles"><strong>{{ $circles->where('state','accepted')->count() }}</strong> Circle</a>
      <button type="button" data-open="settings"><i data-lucide="palette"></i> Tampilan</button>
    </nav>
  </header>
  @include('partials.mobile-navigation')
  <details id="edit-profile" class="panel edit-account">
    <summary>Ubah informasi profil <i data-lucide="chevron-down"></i></summary>
      <form class="avatar-form" data-api="/api/profile/avatar" enctype="multipart/form-data">
        <label><span class="btn-light"><i data-lucide="image-up"></i>Pilih foto profil</span>
          <input class="sr-only" type="file" name="avatar" id="avatar-input" accept="image/jpeg,image/png,image/webp" required
            data-max-bytes="{{ config('circle.avatar_limit_kb') * 1024 }}" aria-describedby="avatar-help">
        </label>
        <p class="muted small-text" id="avatar-help">JPG, PNG, atau WebP, maksimal 4 MB.</p>
        <div class="form-error" role="alert" hidden></div>
        <div class="button-row">
          <button type="submit" class="btn-light">Simpan foto</button>
          <button type="button" class="danger-link" data-action="avatar-remove" @unless (auth()->user()->avatar_path) hidden @endunless>Hapus foto</button>
        </div>
      </form>
      {{-- http.ts mengirim PATCH ini ke ProfileController::profile. --}}
      <form data-api="/api/profile" data-method="PATCH">
        <label>Nama<input name="name" value="{{ auth()->user()->name }}" maxlength="60" required></label>
        <label>Bio
          singkat
          <textarea name="bio" maxlength="160">{{ auth()->user()->bio }}</textarea>
        </label>
        <label>Visibilitas profil<select name="visibility">
            <option value="private" @selected(auth()->user()->visibility === 'private')>Privat</option>
            <option value="public" @selected(auth()->user()->visibility === 'public')>Publik</option>
          </select></label>
        <div class="inline-note"><i data-lucide="info"></i>Profil publik bisa ditemukan di Cari. Lokasi live dan setiap momen punya pilihan audiens sendiri.</div>
        <div class="form-error" role="alert" hidden></div>
        <button class="btn-primary">Simpan
          perubahan</button>
      </form>
  </details>
  <div class="profile-layout">
    @include('partials.my-moments')
    <aside class="panel profile-privacy" id="privacy"><span class="feature-icon"><i data-lucide="shield-check" aria-hidden="true"></i></span>
      <h2>Privasi dan keamanan</h2>
      <p class="muted">Kamu bisa menghentikan sesi berbagi dari semua tab yang memakai akun ini.</p>
      <button type="button" class="btn-light full" data-action="stop-all-shares">Hentikan semua berbagi lokasi</button><a class="btn-light full"
        href="/friends">Teman dan blokir</a>
      @if (auth()->user()->role === 'admin')
        <a class="btn-light full" href="/admin">Buka panel admin</a>
      @endif
      {{-- AuthController mengakhiri sesi dan menghentikan berbagi lokasi akun. --}}
      <form method="post" action="/logout" class="logout-form">
        @csrf
        <button class="danger-link">Keluar dari akun</button>
      </form>
    </aside>
  </div>
@endsection
