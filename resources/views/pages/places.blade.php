@extends('layouts.app')

{{-- Daftar tempat privat yang dimuat dari server. --}}
{{-- PIC Azizah (FR12). places.ts mengisi daftar dari /api/places khusus akun aktif. --}}
@section('content')
  <section class="page-intro">
    <div>
      <h1>Tempat tersimpan</h1>
      <p class="muted">Simpan titik favoritmu untuk dibuka kembali di peta.</p>
    </div>
    <button class="btn-primary" data-open="save-place"><i data-lucide="plus"></i>Simpan
      tempat</button>
  </section>
  <div id="place-results" class="circle-grid"></div>
@endsection
