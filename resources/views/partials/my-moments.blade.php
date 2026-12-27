<section class="panel my-library" id="my-moments">
  <h2>Momen saya</h2>
  <nav class="library-tabs" aria-label="Momen saya">
    <button type="button" data-library="my-history" aria-pressed="true">Riwayat</button>
    <button type="button" data-library="my-drafts" aria-pressed="false">Draf</button>
  </nav>
  <div id="my-history">
    <p class="muted small-text">Momen dihapus setelah 24 jam. Hanya kamu yang bisa melihat catatan 30 unggahan terakhir.</p>
    @forelse ($history as $item)
      <article class="past-moment" data-entry="{{ $item->id }}">
        @if($item->active)
          <a href="/moments?moment={{ $item->id }}" aria-label="Buka momen">
            @if($item->media_type === 'video')<video muted playsinline preload="metadata" src="/media/{{ $item->id }}"></video>
            @else<img src="/media/{{ $item->id }}" alt="Foto momen" loading="lazy">@endif
          </a>
        @else<span><i data-lucide="history"></i></span>@endif
        <div><strong>{{ $item->media_type === 'video' ? 'Video' : 'Foto' }} · {{ ['self'=>'Pribadi','circle'=>'Circle','friends'=>'Teman','public'=>'Publik'][$item->audience] ?? 'Pribadi' }}</strong>
          <small>{{ \Illuminate\Support\Carbon::parse($item->created_at)->timezone('Asia/Jakarta')->translatedFormat('d M Y · H.i') }} WIB</small>
        </div>
        @if($item->active)<a class="text-link" href="/moments?moment={{ $item->id }}">Lihat</a>@else<small>Berakhir</small>@endif
      </article>
    @empty
      <button class="btn-light" type="button" data-action="open-create"><i data-lucide="camera"></i>Buat momen pertama</button>
    @endforelse
  </div>
  <div id="my-drafts" hidden></div>
</section>
