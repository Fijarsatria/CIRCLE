@extends('layouts.app')

{{-- Daftar circle, undangan, dan tindakan anggota. --}}
{{-- PIC Fijar (FR04). Tombol data-open membuka dialog create-circle dari partial. --}}
@section('content')
  <section class="page-intro">
    <div><span class="eyebrow">ORANG PILIHANMU</span>
      <h1>Ruang kecil untuk kita.</h1>
      <p class="muted">Circle hanya berisi orang yang menerima undangan.</p>
    </div>
    <button class="btn-primary" data-open="create-circle"><i data-lucide="plus"></i>Buat
      circle</button>
  </section>
  {{-- Partial ini juga dikirim ulang oleh PageController::circles saat fragment=1. --}}
  @include('partials.circle-list')
@endsection
