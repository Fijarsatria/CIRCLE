@extends('layouts.app')

{{-- Daftar circle, undangan, dan tindakan anggota. --}}
{{-- PIC Fijar (FR04). Tombol data-open membuka dialog create-circle dari partial. --}}
@section('content')
  <section class="page-intro">
    <div>
      <h1>Circle kamu</h1>
      <p class="muted">Kelola grup privat dan undangan orang terdekatmu.</p>
    </div>
    <button class="btn-primary" data-open="create-circle"><i data-lucide="plus"></i>Buat
      circle</button>
  </section>
  {{-- Partial ini juga dikirim ulang oleh PageController::circles saat fragment=1. --}}
  @include('partials.circle-list')
@endsection
