<label>Warna badge
  <select name="accent">
    <option value="">Warna otomatis</option>
    @foreach (\App\Services\CircleBadge::COLORS as $key => [$label, $color])
      <option value="{{ $key }}" @selected($currentColor === $key)>{{ $label }}</option>
    @endforeach
  </select>
</label>
