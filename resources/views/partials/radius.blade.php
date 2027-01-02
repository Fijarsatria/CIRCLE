<fieldset class="area-radius">
  <legend>Radius area</legend>
  @foreach([50, 100, 150, 250, 500] as $radius)
    <label><input type="radio" class="sr-only" name="radius" value="{{ $radius }}" @checked($radius === 150)>{{ $radius }} m</label>
  @endforeach
</fieldset>
