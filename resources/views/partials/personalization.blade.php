<section class="custom-look" aria-labelledby="look-heading">
  <h3 id="look-heading"><i data-lucide="palette"></i> Tampilan di perangkat ini</h3>
  <div class="swatches" role="group" aria-label="Palet warna">
    @foreach(['circle'=>'CIRCLE','violet'=>'Ungu','ocean'=>'Biru','ruby'=>'Merah','forest'=>'Hijau','dusk'=>'Senja','aurora'=>'Aurora'] as $color=>$label)
      <button type="button" data-tone="{{ $color }}" aria-pressed="false"><span><i data-lucide="check-check"></i></span>{{ $label }}</button>
    @endforeach
  </div>
  <div class="icon-styles" role="group" aria-label="Gaya ikon">
    @foreach(['line'=>'Garis','bold'=>'Tebal','halo'=>'Bulat'] as $style=>$label)
      <button type="button" data-glyph="{{ $style }}" aria-pressed="false"><i data-lucide="house"></i>{{ $label }}</button>
    @endforeach
  </div>
</section>
<section class="push-choice">
  <div><h3>Notifikasi perangkat</h3><small id="push-info">Memeriksa dukungan browser…</small></div>
  <button type="button" id="push-toggle" disabled class="btn-light" data-key="{{ config('circle.push.publicKey') }}" data-linked="{{ session('push_linked') ? 1 : 0 }}">Periksa</button>
</section>
