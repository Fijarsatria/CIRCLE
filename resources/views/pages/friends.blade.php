@extends('layouts.app')

{{-- Pencarian akun dan respons permintaan teman. --}}
{{-- PIC Abdul (FR03). Halaman menyediakan wadah hasil dan form pencarian. --}}
@section('content')
  <section class="page-intro">
    <div><span class="eyebrow">PERLUAS CIRCLE-MU</span>
      <h1>Berawal dari satu sapaan.</h1>
      <p class="muted">Cari nama, kirim permintaan, dan terhubung setelah disetujui.</p>
    </div>
  </section>
  {{-- friends.ts mengirim q ke /api/people lalu mengisi hasil dan permintaan masuk. --}}
  <form id="people-search" class="search-form">
    <label class="sr-only" for="people-q">Cari nama
      pengguna</label><i data-lucide="search"></i>
    <input id="people-q" name="q" placeholder="Cari nama teman…">
    <button class="btn-primary">Cari</button>
  </form>
  <h2>Permintaan masuk</h2>
  <div id="friend-requests" class="people-results"></div>
  <h2>Temukan orang</h2>
  <div id="people-results" class="people-results"></div>
@endsection
