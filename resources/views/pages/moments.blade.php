@extends('layouts.app')

{{-- Feed momen dengan kartu yang dipakai ulang di peta. --}}
{{-- PIC Roby (FR08/FR09). PageController::moments menyiapkan momen sesuai audiens. --}}
@section('content')
  <section class="page-intro">
    <div><span class="eyebrow">CERITA YANG INGIN DISIMPAN</span>
      <h1>Setiap momen berarti.</h1>
      <p class="muted">Momen publik dan cerita yang dibagikan kepadamu.</p>
    </div>
    <button class="btn-primary" data-action="open-create"><i data-lucide="plus"></i>Buat
      momen</button>
  </section>
  <div class="moment-grid feed-grid">
    @forelse($moments as $moment)
      {{-- Setiap momen dirender menjadi satu kartu menggunakan partial berikut. --}}
      @include('partials.moment')
    @empty
      <div class="empty-state"><i data-lucide="camera"></i>
        <h2>Hal kecil bisa jadi cerita pertama.</h2>
        <button class="btn-primary" data-action="open-create">Buat momen</button>
      </div>
    @endforelse
  </div>
@endsection
