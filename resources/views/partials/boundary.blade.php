<label>Radius area<select name="radius">
 @foreach([100,150,250,500] as $radius)<option value="{{ $radius }}" @selected($radius===150)>{{ $radius }} meter</option>@endforeach
</select></label>
<p class="small-text muted">Simpan area ini, lalu aktifkan Lokasi live di Beranda. Penerima di bawah akan mendapat notifikasi saat kamu tiba atau keluar. Bagikan lokasi live ke Circle yang sama agar mereka juga bisa melihat pergerakanmu di peta.</p>
@include('partials.recipients')
