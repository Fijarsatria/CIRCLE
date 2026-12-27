<label>Radius area<select name="radius">
 @foreach([100,150,250,500] as $radius)<option value="{{ $radius }}" @selected($radius===150)>{{ $radius }} meter</option>@endforeach
</select></label>
<p class="small-text muted">Saat live aktif, penerima pilihan ini juga akan diberi tahu nama tempat ketika kamu masuk atau keluar area, meski mereka tidak melihat pin live.</p>
@include('partials.recipients')
