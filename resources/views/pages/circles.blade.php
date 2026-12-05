@extends('layouts.app')

{{-- Daftar circle, undangan, dan tindakan anggota. --}}
@section('content')
    <section class="page-intro">
        <div><span class="eyebrow">ORANG PILIHANMU</span>
            <h1>Ruang kecil untuk kita.</h1>
            <p class="muted">Circle hanya berisi orang yang menerima undangan.</p>
        </div><button class="btn-primary" data-open="create-circle"><i data-lucide="plus"></i>Buat
            circle</button>
    </section>
    @include('partials.circle-list')
@endsection
