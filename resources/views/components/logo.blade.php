{{-- Komponen x-logo dipakai di layout. Klik logo kembali ke peta. --}}
@props(['href' => auth()->check() ? '/map' : '/'])
<a class="brand" href="{{ $href }}" aria-label="CIRCLE beranda"><img src="data:image/svg+xml;base64,{{ base64_encode(file_get_contents(public_path('media/logo.svg'))) }}"
    alt="" width="34" height="34"><span>circle<span class="brand-dot">.</span></span></a>
