@extends('layouts.app')

@section('content')
    {{-- PIC Fijar (FR05/FR06): peta memenuhi area kerja, kontrol tetap berada di atas peta. --}}
    <section class="map-card" aria-label="Peta sosial CIRCLE">
        <div id="social-map"></div>
        <div class="map-toolbar">
            <div class="map-title">
                <i data-lucide="map-pin" aria-hidden="true"></i>
                <div><h1>{{ auth()->check() ? 'Peta Circle' : 'Jelajahi peta' }}</h1>
                    <p id="map-layer-status" aria-live="polite">Menampilkan titik momen.</p></div>
            </div>
            @auth
                <div class="map-filters" role="group" aria-label="Lapisan peta">
                    <button type="button" data-map-filter="moments" aria-pressed="true" class="chip active">Momen</button>
                    <button type="button" data-map-filter="locations" aria-pressed="false" class="chip">Lokasi circle</button>
                </div>
            @endauth
        </div>
        <button type="button" class="map-center icon-btn" data-action="recenter" aria-label="Pusatkan peta">
            <i data-lucide="locate-fixed" aria-hidden="true"></i>
        </button>
        @auth
            <div class="map-bottom">
                <div class="map-status"><span class="status-dot" aria-hidden="true"></span>
                    <div><strong id="share-state" aria-live="polite">Lokasi kamu privat</strong>
                        <small>Berbagi hanya ke circle pilihanmu.</small></div>
                </div>
                <button type="button" class="btn-primary" id="share-button" data-action="share">
                    <i data-lucide="navigation" aria-hidden="true"></i>Bagikan lokasi
                </button>
            </div>
        @endauth
        <div id="map-feedback" class="map-feedback" role="status" hidden>
            Peta dasar belum dapat dimuat. Periksa koneksi internet.
        </div>
    </section>

    {{-- Server menyaring momen sebelum koordinatnya dikirim ke browser. --}}
    <script id="map-moments" type="application/json">{!! json_encode($moments, JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) !!}</script>
@endsection
