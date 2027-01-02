{{-- Daftar dialog lintas halaman. Atribut data-open di tombol harus sesuai
     dengan id dialog. Form data-api ditangani oleh resources/ts/http.ts. --}}
@include('partials.camera')
@include('partials.dialogs.moment')
@include('partials.dialogs.circle')
{{-- PIC Fijar. location.ts meminta izin GPS setelah form persetujuan dikirim. --}}
@include('partials.share-location')
@include('partials.invite-circle')
@include('partials.dialogs.members')
@include('partials.dialogs.moderation')
@include('partials.dialogs.place')
@include('partials.dialogs.confirm')
@include('partials.safety')
