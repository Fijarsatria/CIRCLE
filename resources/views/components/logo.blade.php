{{-- Komponen x-logo dipakai di layout. Klik logo kembali ke peta. --}}
<a class="brand" href="{{ auth()->check() ? '/map' : '/' }}" aria-label="CIRCLE beranda"><img src="/media/logo.svg"
    alt="" width="34" height="34"><span>circle<span class="brand-dot">.</span></span></a>
