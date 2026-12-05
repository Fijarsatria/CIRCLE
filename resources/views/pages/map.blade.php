@extends('layouts.app')

{{-- PIC Fijar (FR05/FR06). PageController::map dan discover membuka Blade ini. --}}
@section('content')
  <section class="map-card" aria-label="Peta sosial CIRCLE">
    {{-- map.ts mengambil #social-map dan menyerahkannya ke L.map() untuk membuat peta. --}}
    <div id="social-map"></div>

    <div class="map-toolbar">
      <div class="map-title">
        <i data-lucide="map-pin" aria-hidden="true"></i>
        <div>
          <h1>{{ auth()->check() ? 'Peta Circle' : 'Jelajahi peta' }}</h1>
          <p id="map-layer-status" aria-live="polite">Menampilkan titik momen.</p>
        </div>
      </div>
      @auth
        {{-- map.ts membaca data-map-filter dan memasang lapisan yang dipilih. --}}
        {{-- Pin momen memakai koordinat posting. Lokasi Circle dimuat lewat GET /api/locations. --}}
        <div class="map-filters" role="group" aria-label="Lapisan peta">
          <button type="button" data-map-filter="moments" aria-pressed="true" class="chip active">
            Momen
          </button>
          <button type="button" data-map-filter="locations" aria-pressed="false" class="chip">
            Lokasi circle
          </button>
        </div>
      @endauth
    </div>

    {{-- Aksi recenter ditangani map.ts untuk memusatkan lapisan yang tampil. --}}
    <button type="button" class="map-center icon-btn" data-action="recenter" aria-label="Pusatkan peta">
      <i data-lucide="locate-fixed" aria-hidden="true"></i>
    </button>

    @auth
      <div class="map-bottom">
        <div class="map-status">
          <span class="status-dot" aria-hidden="true"></span>
          <div>
            <strong id="share-state" aria-live="polite">Lokasi kamu privat</strong>
            <small>Berbagi hanya ke circle pilihanmu.</small>
          </div>
        </div>
        {{-- ui.ts mengarahkan data-action="share" ke location.ts. --}}
        {{-- location.ts membuka dialog persetujuan atau menghentikan sesi aktif. --}}
        <button type="button" class="btn-primary" id="share-button" data-action="share">
          <i data-lucide="navigation" aria-hidden="true"></i>Bagikan lokasi
        </button>
      </div>
    @endauth

    {{-- map.ts menampilkan pesan ini jika gambar peta dasar gagal diunduh. --}}
    <div id="map-feedback" class="map-feedback" role="status" hidden>
      Peta dasar belum dapat dimuat. Periksa koneksi internet.
    </div>
  </section>

  {{-- PageController mengirim $moments setelah Visibility menyaring akses pengguna. --}}
  {{-- map.ts membaca isi elemen JSON dan membuat pin untuk momen yang punya koordinat. --}}
  {{-- Opsi JSON_HEX melindungi tag script saat isi momen memuat karakter HTML. --}}
  <script id="map-moments" type="application/json">{!! json_encode($moments, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
  @isset($savedPlace)
    {{-- Koordinat tempat privat dikirim setelah PageController memeriksa pemiliknya. --}}
    <script id="map-saved-place" type="application/json">{!! json_encode($savedPlace, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
  @endisset
@endsection
