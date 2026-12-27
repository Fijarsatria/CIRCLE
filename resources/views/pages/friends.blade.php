@extends('layouts.app')

{{-- Pencarian akun dan respons permintaan teman. --}}
{{-- PIC Abdul (FR03). Halaman menyediakan wadah hasil dan form pencarian. --}}
@section('content')
  <section class="page-intro">
    <div>
      <h1>Teman</h1>
      <p class="muted">Cari nama, kirim permintaan, dan terhubung setelah disetujui.</p>
    </div>
  </section>
  {{-- friends.ts mengirim q ke /api/people lalu mengisi hasil dan permintaan masuk. --}}
  <form id="people-search" class="search-form">
    <label class="sr-only" for="people-q">Cari nama
      pengguna</label><i data-lucide="search"></i>
    <input id="people-q" name="q" type="search" value="{{ request()->string('q') }}" maxlength="100" placeholder="Cari nama teman…">
    <button class="btn-primary">Cari</button>
  </form>
  <div class="friends-grid">
    <section class="panel" aria-labelledby="people-heading">
      <h2 id="people-heading">Temukan orang</h2>
      <div id="people-results" class="people-results"><p class="muted">Memuat pengguna…</p></div>
    </section>
    <div class="friends-aside">
      <section class="panel" aria-labelledby="requests-heading">
        <h2 id="requests-heading">Permintaan masuk</h2>
        <div id="friend-requests" class="people-results"><p class="muted">Memuat permintaan…</p></div>
      </section>
      <section class="panel" aria-labelledby="blocked-heading">
        <h2 id="blocked-heading">Akun diblokir</h2>
        <div id="blocked-people" class="people-results"></div>
      </section>
    </div>
  </div>
@endsection
