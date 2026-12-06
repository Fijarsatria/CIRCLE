@extends('layouts.app')

{{-- Form profil dan akses keluar. --}}
{{-- PIC Abdul (FR02). Blade menampilkan atribut akun yang sedang login. --}}
@section('content')
  <section class="page-intro">
    <div>
      <h1>Profil</h1>
      <p class="muted">Perbarui informasi akun dan atur privasi.</p>
    </div>
  </section>
  <div class="profile-layout">
    <section class="panel">
      <div class="profile-heading">
        <x-avatar :user-id="auth()->id()" :name="auth()->user()->name" :photo="(bool) auth()->user()->avatar_path" size="large" id="profile-avatar" />
        <div>
          <h2>{{ auth()->user()->name }}</h2>
          <p class="muted">{{ auth()->user()->email }}</p>
        </div>
      </div>
      <form class="avatar-form" data-api="/api/profile/avatar" data-reload="1" enctype="multipart/form-data">
        <label>Foto profil
          <input type="file" name="avatar" id="avatar-input" accept="image/jpeg,image/png,image/webp" required
            data-max-bytes="{{ config('circle.avatar_limit_kb') * 1024 }}" aria-describedby="avatar-help">
        </label>
        <p class="muted small-text" id="avatar-help">JPG, PNG, atau WebP, maksimal 4 MB.</p>
        <div class="form-error" role="alert" hidden></div>
        <div class="button-row">
          <button type="submit" class="btn-light">Simpan foto</button>
          @if (auth()->user()->avatar_path)
            <button type="button" class="danger-link" data-action="avatar-remove">Hapus foto</button>
          @endif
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
            <option value="private" @selected(auth()->user()->visibility === 'private')>Privat · Teman dan circle
              sesuai audiens</option>
            <option value="public" @selected(auth()->user()->visibility === 'public')>Publik · Profil dan momen
              publik dapat dijelajahi</option>
          </select></label>
        <div class="inline-note"><i data-lucide="info"></i>Profil publik tidak membagikan lokasi
          perangkat. Setiap momen tetap memiliki pilihan audiens.</div>
        <div class="form-error" role="alert" hidden></div>
        <button class="btn-primary">Simpan
          perubahan</button>
      </form>
    </section>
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
