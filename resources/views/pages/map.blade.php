@extends('layouts.app')

{{-- Peta Leaflet dan kontrol berbagi GPS. --}}
@section('content')
    <section class="page-intro">
        <div><span class="eyebrow">SEBUAH TEMPAT UNTUK TERHUBUNG</span>
            <h1>{{ auth()->check() ? 'Dekat, meski sibuk.' : 'Cerita di sekitarmu.' }}<span
                    class="heading-dot">●</span></h1>
            <p class="muted">
                {{ auth()->check() ? 'Lihat momen, temukan titik temu, sapa orang terdekat.' : 'Jelajahi momen publik. Cerita berikutnya bisa jadi milikmu.' }}
            </p>
        </div><a class="text-link" href="/moments">Semua momen <i data-lucide="arrow-up-right"></i></a>
    </section>
    <div class="map-layout">
        <section class="map-card" aria-label="Peta sosial CIRCLE">
            <div id="social-map"></div>
            <div class="map-toolbar">
                <div class="map-title"><i data-lucide="map-pin"></i><span>Bandung, Jawa Barat<small>Lokasi
                            pada momen contoh</small></span></div>
                <div class="map-filters" role="group" aria-label="Jenis pin peta"><button
                        data-map-filter="moments" aria-pressed="true"
                        class="chip active">Momen</button>@auth<button data-map-filter="locations"
                        aria-pressed="false" class="chip">Lokasi circle</button>@endauth
                </div>
            </div><button class="map-center icon-btn" data-action="recenter"
                aria-label="Pusatkan peta ke area contoh"><i data-lucide="locate-fixed"></i></button>
            <div class="map-key"><span class="key-moment"></span> Momen pada lokasi posting <span
                    class="key-person"></span> Lokasi anggota berizin</div>
            <div class="map-bottom">
                <div class="map-status"><span class="status-dot"></span><span><strong
                            id="share-state">{{ $active ? 'Sesi berbagi aktif' : 'Lokasimu belum dibagikan' }}</strong><small>Hanya
                            dibagikan dengan izin dan durasi pilihanmu.</small></span></div>@auth<button
                        class="btn-primary" id="share-button" data-active="{{ $active ? '1' : '0' }}"
                        data-action="share"><i
                        data-lucide="{{ $active ? 'pause' : 'navigation' }}"></i><span>{{ $active ? 'Jeda berbagi' : 'Bagikan lokasi' }}</span></button>@else<a
                        class="btn-primary" href="/register">Buat circle-mu <i
                        data-lucide="arrow-right"></i></a>@endauth
            </div>
            <div id="map-feedback" class="map-feedback" role="status" hidden>Peta belum dapat dimuat. Momen
                tetap tersedia di bawah.</div>
        </section>
        <aside class="map-aside">
            <div class="aside-heading">
                <h2>{{ auth()->check() ? 'Circle dekat' : 'Buat ruang untuk ceritamu' }}</h2><a
                    href="{{ auth()->check() ? '/circles' : '/register' }}" class="icon-btn"
                    aria-label="{{ auth()->check() ? 'Kelola circle' : 'Buat akun' }}"><i
                        data-lucide="arrow-up-right"></i></a>
            </div>@auth<p class="muted small-text">Koneksi kecil, cerita yang berarti.</p>
                <div class="people-list">
                    @forelse($friends as $friend)
                        <a href="/chat?with={{ $friend->id }}" class="person-row"><span
                                class="avatar tone-{{ $loop->index % 3 }}">{{ mb_substr($friend->name, 0, 1) }}</span><span><strong>{{ $friend->name }}</strong><small>Teman
                                    · ketuk untuk menyapa</small></span><i
                            data-lucide="message-circle"></i></a>@empty<div class="empty-mini">Mulai dari
                            orang yang kamu kenal.<a href="/friends">Temukan teman →</a></div>
                    @endforelse
                </div>
                <a class="invite-link" href="/circles"><i data-lucide="user-round-plus"></i> Undang ke
                circle</a>@else<p class="muted">Teman, foto, dan tempat favorit. Semua terhubung dalam
                    circle pilihanmu.</p>
                <div class="guest-orbits"><span class="avatar">A</span><span
                        class="avatar tone-1">F</span><span class="avatar tone-2">R</span></div><a
                class="btn-primary full" href="/register">Mulai terhubung</a>@endauth
            <div class="quiet-card">
                <span class="tiny-label">SEDIKIT PENGINGAT</span><i data-lucide="sparkles"></i>
                <h3>Momen biasa.<br>Jadi luar biasa.</h3>
                <p>Tangkap hal kecil hari ini dan bagikan ke orang yang tepat.</p><button class="text-link"
                    data-action="open-create">Buat momen <i data-lucide="arrow-right"></i></button>
            </div>
        </aside>
    </div>
    <section class="moment-section">
        <div class="section-heading">
            <div><span class="eyebrow">DARI ORANG TERDEKAT</span>
                <h2>Momen kecil hari ini</h2>
            </div><a class="text-link" href="/moments">Lihat semua <i data-lucide="arrow-right"></i></a>
        </div>
        <div class="moment-grid">
            @foreach ($moments->take(3) as $moment)
                @include('partials.moment')
            @endforeach
        </div>
        @if ($moments->isEmpty())
            <div class="empty-state"><i data-lucide="images"></i>
                <h2>Belum ada momen di sini.</h2>
                <p>Coba bagikan momen pertama atau tambahkan teman.</p>
            </div>
        @endif
    </section>

    {{-- Data awal marker momen yang sudah disaring oleh server. --}}
    <script id="map-moments" type="application/json">{!! json_encode($moments,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) !!}</script>
@endsection
