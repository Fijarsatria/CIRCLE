@extends('layouts.app')

@section('content')
  @php
    $feedQuery = $feed === 'all' ? [] : ['feed' => $feed];
    $selectedMoment = $moments->firstWhere('id', $focusMoment)?->id ?? $moments->first()?->id;
  @endphp
  <section class="moment-screen" id="moment-viewer" data-feed="{{ $feed }}" aria-labelledby="moment-heading">
    <header class="moment-screen-title">
      <h1 id="moment-heading">Momen</h1>
      <button type="button" class="btn-primary" data-action="open-create"><i data-lucide="plus" aria-hidden="true"></i>Buat momen</button>
    </header>
    @auth
      <nav class="moment-feed-switch" aria-label="Jenis feed momen">
        @foreach (['all' => 'Semua', 'public' => 'Publik', 'following' => 'Mengikuti'] as $key => $label)
          <a href="{{ '/moments' . ($key === 'all' ? '' : '?feed=' . $key) }}" @if ($feed === $key) aria-current="page" @endif>{{ $label }}</a>
        @endforeach
      </nav>
    @endauth
    <div class="empty-state" id="moment-feed-empty" @if ($moments->isNotEmpty()) hidden @endif>
      <i data-lucide="camera" aria-hidden="true"></i>
      <h2>{{ $feed === 'following' ? 'Belum ada momen dari akun yang kamu ikuti' : 'Belum ada momen' }}</h2>
      @if ($feed === 'following')
        <a class="btn-light" href="/moments?feed=public">Jelajahi momen publik</a>
      @endif
    </div>
    @if ($moments->isNotEmpty())
      <nav class="moment-stories" aria-label="Pilih momen">
        @foreach ($moments as $moment)
          <a class="moment-story" href="{{ url('/moments') . '?' . http_build_query([...$feedQuery, 'moment' => $moment->id]) }}" data-select-moment="{{ $moment->id }}"
            @if ($moment->id === $selectedMoment) aria-current="true" @endif
            aria-label="Buka momen {{ $moment->name }}{{ $moment->place_name ? ' di ' . $moment->place_name : '' }}">
            <span class="moment-story-ring" @if ($moment->circle_badge) style="--circle-color:{{ $moment->circle_badge['color'] }}" @endif>
              @if ($moment->has_avatar)
                <x-avatar :user-id="$moment->user_id" :name="$moment->name" :photo="true" />
                @if ($moment->media_type === 'video')<span class="moment-story-type"><i data-lucide="play" aria-hidden="true"></i></span>@endif
              @elseif ($moment->media_type === 'video')
                <span class="moment-story-play"><i data-lucide="play" aria-hidden="true"></i></span>
              @else
                <img src="/media/{{ $moment->id }}" width="54" height="54" loading="{{ $loop->index < 6 ? 'eager' : 'lazy' }}" alt="">
              @endif
            </span>
            <span>{{ $moment->name }}</span>
          </a>
        @endforeach
      </nav>

      <div class="moment-stage">
        @foreach ($moments as $moment)
          @include('partials.moment', ['selected' => $moment->id === $selectedMoment])
        @endforeach
      </div>
      <div class="moment-pager" aria-label="Navigasi momen">
        <button type="button" class="icon-btn" data-step-moment="-1" aria-label="Momen sebelumnya"><i data-lucide="chevron-left" aria-hidden="true"></i></button>
        <span id="moment-counter" role="status">{{ $moments->search(fn ($moment) => $moment->id === $selectedMoment) + 1 }} / {{ $moments->count() }}</span>
        <button type="button" class="icon-btn" data-step-moment="1" aria-label="Momen berikutnya"><i data-lucide="chevron-right" aria-hidden="true"></i></button>
      </div>
    @endif
  </section>

  <dialog class="sheet comment-sheet" id="moment-comments" aria-labelledby="comments-heading">
    <div class="dialog-heading">
      <h2 id="comments-heading">Komentar</h2>
      <button type="button" class="icon-btn" data-close aria-label="Tutup komentar" autofocus><i data-lucide="x" aria-hidden="true"></i></button>
    </div>
    <p class="muted small-text" id="comment-status" role="status"></p>
    <div class="comment-list" id="comment-list"></div>
    <button type="button" class="btn-light full" data-action="comments-more" hidden>Muat komentar sebelumnya</button>
    @auth
      <form id="comment-form">
        <label>Komentarmu<textarea name="body" maxlength="500" rows="2" required aria-describedby="comment-audience"></textarea></label>
        <p class="muted small-text" id="comment-audience">Komentarmu mengikuti audiens momen ini.</p>
        <div class="form-error" role="alert" hidden></div>
        <button type="submit" class="btn-primary"><i data-lucide="send" aria-hidden="true"></i>Kirim komentar</button>
      </form>
    @else
      <a class="btn-light full" href="/login">Masuk untuk berkomentar</a>
    @endauth
  </dialog>
@endsection
