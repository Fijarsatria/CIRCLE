@extends('layouts.app')

{{-- Form profil dan akses keluar. --}}
@section('content')
    <section class="page-intro">
        <div><span class="eyebrow">DIRIMU, PILIHANMU</span>
            <h1>Ruang untuk jadi kamu.</h1>
        </div>
    </section>
    <div class="profile-layout">
        <section class="panel">
            <div class="profile-heading"><span
                    class="avatar large">{{ mb_substr(auth()->user()->name, 0, 1) }}</span>
                <div>
                    <h2>{{ auth()->user()->name }}</h2>
                    <p class="muted">{{ auth()->user()->email }}</p>
                </div>
            </div>
            <form data-api="/api/profile" data-method="PATCH"><label>Nama<input name="name"
                        value="{{ auth()->user()->name }}" maxlength="60" required></label><label>Bio
                    singkat
                    <textarea name="bio" maxlength="160">{{ auth()->user()->bio }}</textarea>
                </label><label>Visibilitas profil<select name="visibility">
                        <option value="private" @selected(auth()->user()->visibility === 'private')>Privat · Teman dan circle
                            sesuai audiens</option>
                        <option value="public" @selected(auth()->user()->visibility === 'public')>Publik · Profil dan momen
                            publik dapat dijelajahi</option>
                    </select></label>
                <div class="inline-note"><i data-lucide="info"></i>Profil publik tidak membagikan lokasi
                    perangkat. Setiap momen tetap memiliki pilihan audiens.</div>
                <div class="form-error" role="alert" hidden></div><button class="btn-primary">Simpan
                    perubahan</button>
            </form>
        </section>
        <aside class="panel"><i data-lucide="shield-check" class="feature-icon"></i>
            <h2>Privasi dalam genggaman.</h2>
            <p class="muted">Jeda berbagi kapan saja. Sesi yang habis tidak dapat diakses penerima.</p>
            <button class="btn-light full" data-action="stop-share">Jeda semua berbagi lokasi</button><a
                class="btn-light full" href="/friends">Teman dan blokir</a>
            @if (auth()->user()->role === 'admin')
                <a class="btn-light full" href="/admin">Buka panel admin</a>
            @endif
            <form method="post" action="/logout" class="logout-form">
                @csrf<button class="danger-link">Keluar dari akun</button></form>
        </aside>
    </div>
@endsection
