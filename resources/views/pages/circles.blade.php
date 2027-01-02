@extends('layouts.app')

{{-- Daftar circle, undangan, dan tindakan anggota. --}}
{{-- PIC Fijar (FR04). Tombol data-open membuka dialog create-circle dari partial. --}}
@section('content')
  <section class="page-intro">
    <div>
      <h1>Circle kamu</h1>
      <p class="muted">Grup privat hingga 10 orang, termasuk kamu.</p>
    </div>
    <button class="btn-primary" data-open="create-circle"><i data-lucide="plus"></i>Buat
      circle</button>
  </section>
  {{-- Partial ini juga dikirim ulang oleh PageController::circles saat fragment=1. --}}
  <nav class="space-tabs" aria-label="Ruang"><a href="#circles" aria-current="page">Circle</a><a href="#communities">Komunitas</a></nav>
  <nav class="circle-shortcuts" aria-label="Lokasi dan perjalanan">
    <button type="button" data-action="share"><i data-lucide="navigation"></i>Lokasi live</button>
    <a href="/map?areas=1"><i data-lucide="house"></i>Area saya</a>
  </nav>
  <div id="private-circles">@include('partials.circle-list')</div>
  @include('partials.communities')
  <dialog id="circle-photo-dialog" class="sheet" aria-labelledby="circle-photo-title">
    <div class="dialog-heading">
      <h2 id="circle-photo-title">Foto circle</h2>
      <button type="button" class="icon-btn" data-close aria-label="Tutup"><i data-lucide="x" aria-hidden="true"></i></button>
    </div>
    <form id="circle-photo-form" enctype="multipart/form-data">
      <label>Foto circle
        <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" required aria-describedby="circle-photo-help">
      </label>
      <p id="circle-photo-help" class="muted small-text">JPG, PNG, atau WebP. Maksimal {{ config('circle.avatar_limit_kb') / 1024 }} MB. Foto terlihat oleh anggota circle.</p>
      <div class="form-error" role="alert" hidden></div>
      <div class="button-row">
        <button type="submit" class="btn-primary">Simpan foto</button>
        <button type="button" class="danger-link" data-action="remove-circle-photo" hidden>Hapus foto</button>
      </div>
    </form>
  </dialog>
@endsection
