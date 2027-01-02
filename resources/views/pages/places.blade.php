@extends('layouts.app')

{{-- Daftar tempat privat yang dimuat dari server. --}}
{{-- PIC Azizah (FR12). places.ts mengisi daftar dari /api/places khusus akun aktif. --}}
@section('content')
  <section class="page-intro">
    <div>
      <h1>Tersimpan</h1>
      <p class="muted">Hanya kamu yang bisa melihat koleksi ini.</p>
    </div>
    <button class="btn-primary" data-open="save-place"><i data-lucide="plus"></i>Simpan
      tempat</button>
  </section>
  <nav class="moment-feed-switch" aria-label="Koleksi">
    <a href="/places" aria-current="page">Tempat</a>
    <a href="/moments?feed=saved">Momen</a>
  </nav>
  <a class="btn-light" href="/map?areas=1"><i data-lucide="house"></i>Area saya · Kabar tiba &amp; pergi</a>
  <div id="recent-places"></div>
  <div id="place-results" class="circle-grid"></div>
@endsection
