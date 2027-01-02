@extends('layouts.app')

@section('content')
  <section class="moment-screen" id="moment-viewer" data-feed="{{ $feed }}" aria-labelledby="moment-heading">
    <header class="moment-screen-title">
      @if($author || $feed === 'saved')
        <h1 id="moment-heading">{{ $author?->name ?? 'Tersimpan' }}</h1>
      @else
        <h1 id="moment-heading">Momen</h1>
        <button type="button" class="icon-btn new-post" data-action="open-create" aria-label="Buat momen"><i data-lucide="plus"></i></button>
      @endif
      @if($feed === 'saved')
        <nav class="moment-feed-switch" aria-label="Koleksi"><a href="/places">Tempat</a><a href="/moments?feed=saved" aria-current="page">Momen</a></nav>
      @elseif($author)
        <div class="button-row">
          @if(auth()->check() && auth()->id() !== $author->id)<a class="btn-light" href="/friends?q={{ urlencode($author->name) }}">Teman</a>@endif
          <a class="btn-light" href="/search">Cari</a>
        </div>
      @else
        @auth
          <nav class="moment-feed-switch feed-tabs" aria-label="Filter momen">
            @foreach(['all'=>'Terbaru','following'=>'Mengikuti','public'=>'Publik','friends'=>'Teman','circle'=>'Circle','self'=>'Pribadi'] as $key=>$label)
              <a href="/moments{{ $key === 'all' ? '' : '?feed='.$key }}" @if($feed===$key) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
          </nav>
          <p class="sr-only feed-description">{{ match ($feed) {
              'public' => 'Terlihat oleh siapa saja, termasuk pengunjung tanpa akun.',
              'friends' => 'Khusus teman yang sudah diterima oleh penulis.',
              'circle' => 'Hanya dibagikan ke anggota Circle yang dipilih penulis.',
              'self' => 'Hanya kamu yang bisa melihat momen ini.',
              'following' => 'Unggahan dari akun yang kamu ikuti dan bisa kamu lihat.',
              default => 'Momen yang bisa kamu lihat, diurutkan dari yang terbaru.',
          } }}</p>
        @endauth
      @endif
    </header>
    @if($focusMoment && !$moments->contains('id',$focusMoment))
      <p class="geo-help" role="status">Momen ini sudah berakhir atau tidak tersedia.</p>
    @endif
    <div id="moment-feed-empty" @if($moments->isNotEmpty()) hidden @endif>
      <div class="empty-state">
        <i data-lucide="clock-3"></i>
        <h2>{{ $feed === 'following' ? 'Belum ada momen dari akun yang kamu ikuti' : ($feed === 'saved' ? 'Belum ada momen tersimpan' : 'Belum ada momen aktif') }}</h2>
        @if(($feed !== 'all' && auth()->check()) || $author)
          <a class="text-link" href="/moments">Kembali ke momen terbaru</a>
        @else
          <p>Bagikan cerita pertama dari sekitarmu.</p>
        @endif
      </div>
      @if($venues->isNotEmpty() && !$author && in_array($feed, ['public','all']))
        <div class="explore-head"><h2>Jelajahi tempat</h2><a href="/search">Cari lainnya <i data-lucide="arrow-up-right"></i></a></div>
        @include('partials.venue-cards',['venues'=>$venues->take(4)->merge($venues->where('is_business',false)->take(2))->unique('id')])
      @endif
    </div>
    <div class="moment-stage">
      @foreach ($moments as $moment)
        @include('partials.moment', ['selected'=>$focusMoment ? $focusMoment === $moment->id : $loop->first])
      @endforeach
    </div>
  </section>

  <dialog id="photo-viewer" class="sheet photo-viewer" aria-label="Foto ukuran penuh">
    <button type="button" class="icon-btn" data-close aria-label="Tutup foto" autofocus><i data-lucide="x"
        aria-hidden="true"></i></button>
    <img alt="">
  </dialog>
  @include('partials.moment-comments')
@endsection
