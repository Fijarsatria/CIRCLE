@extends('layouts.app')

{{-- Daftar tempat privat yang dimuat dari server. --}}
{{-- PIC Azizah (FR12). places.ts mengisi daftar dari /api/places khusus akun aktif. --}}
@section('content')
  <section class="page-intro">
    <div><span class="eyebrow">UNTUK PERTEMUAN BERIKUTNYA</span>
      <h1>Tempat yang punya cerita.</h1>
      <p class="muted">Daftar ini hanya untukmu sampai kamu membagikannya.</p>
    </div>
    <button class="btn-primary" data-open="save-place"><i data-lucide="plus"></i>Simpan
      tempat</button>
  </section>
  <div id="place-results" class="circle-grid"></div>
@endsection
