@extends('layouts.app')

{{-- PIC Roby (FR10). PageController::chat mengirim $friends ke halaman ini. --}}
@section('content')
  <header class="chat-title">
    <x-logo />
    <h1 class="sr-only">Chat</h1>
    <div><a href="/friends" class="btn-light"><i data-lucide="user-round-plus"></i>Teman</a>
    <button type="button" class="icon-btn" data-open="notifications" aria-label="Notifikasi"><i data-lucide="bell"></i><span data-notification-count class="notification-count" hidden></span></button></div>
  </header>

  <div class="chat-layout">
    <aside class="chat-list">
      <div class="room-label"><h2>Percakapan</h2><a href="/circles#communities" class="icon-btn new-conversation" aria-label="Cari komunitas"><i data-lucide="plus"></i></a></div>
      <label class="chat-filter"><i data-lucide="search" aria-hidden="true"></i><input type="search" placeholder="Cari percakapan" aria-label="Cari percakapan di Chat" id="chat-filter"></label>
      <div class="room-tabs" aria-label="Jenis percakapan">
        @foreach(['all'=>'Semua','personal'=>'Pribadi','rooms'=>'Grup'] as $scope=>$caption)
        <button type="button" data-conversations="{{ $scope }}" aria-pressed="{{ $scope==='all'?'true':'false' }}">{{ $caption }}</button>
        @endforeach
      </div>
      <p id="chat-no-result" class="muted small-text" role="status" hidden>Tidak ada percakapan yang cocok.</p>
      @include('partials.chat-rooms')
      @if($friends->isNotEmpty())<h3 class="room-section">Teman</h3>@endif
      {{-- chat.ts membaca data-chat-user sebagai ID penerima di URL API. --}}
      @forelse ($friends as $friend)
        <button class="person-row chat-person" type="button" data-chat-user="{{ $friend->id }}"
          data-name="{{ $friend->name }}">
          <x-avatar :user-id="$friend->id" :name="$friend->name" :photo="(bool) $friend->avatar_path" class="tone-{{ $loop->index % 3 }}" />
          <span>
            <strong>{{ $friend->name }}</strong>
            <small class="last-message">{{ $friend->sender_id==auth()->id() ? 'Kamu · ' : '' }}{{ $friend->preview ?? 'Mulai percakapan' }}</small>
          </span>
          @if($count = $unread->get('/chat?with='.$friend->id))<b class="unread-chat">{{ $count }}</b>@endif
        </button>
      @empty
        <p class="muted">Tambahkan teman untuk chat pribadi.</p>
        <a href="/friends">Temukan teman</a>
      @endforelse
    </aside>

    <section class="chat-window">
      {{-- Saat teman dipilih, chat.ts mengganti nama dan inisial di header. --}}
      <header>
        <button class="icon-btn chat-back" type="button" data-chat-back aria-label="Kembali ke daftar percakapan">
          <i data-lucide="arrow-left"></i>
        </button>
        <span class="avatar" id="chat-avatar">C</span>
        <div>
          <h2 id="chat-name" tabindex="-1">Pilih percakapan</h2>
          <small class="muted" id="chat-scope">Hanya kamu dan temanmu</small>
        </div>
        <button type="button" id="chat-report" class="icon-btn report-trigger" data-action="report-user"
          aria-label="Laporkan pengguna" title="Laporkan pengguna" hidden><i data-lucide="flag" aria-hidden="true"></i></button>
      </header>

      {{-- loadMessages() membaca /api/messages/{user} untuk teman dan /api/rooms/{room} untuk grup. --}}
      <p id="chat-feedback" class="chat-feedback" role="status" hidden></p>
      <div id="messages" class="messages" role="log" aria-label="Pesan" tabindex="0">
        <div class="chat-empty">
          <i data-lucide="messages-square"></i>
          <p>Pilih percakapan dari daftar untuk membaca atau mengirim pesan.</p>
        </div>
      </div>

      {{-- chat.ts mengaktifkan form setelah penerima dipilih dan mengirim field body lewat POST. --}}
      <form id="chat-form" class="chat-composer">
        <button type="button" id="chat-reply" class="reply-context" hidden></button>
        <label class="sr-only" for="message-body">Tulis pesan</label>
        <div class="attachment-preview" hidden><img alt="Foto terpilih"><button class="icon-btn" type="button" aria-label="Batalkan foto">×</button></div>
        <label class="icon-btn attach-photo" title="Kirim gambar"><i data-lucide="image-plus"></i><input id="chat-photo" class="sr-only" type="file" accept="image/png,image/jpeg,image/webp" aria-label="Kirim gambar"></label>
        <input id="message-body" name="body" placeholder="Tulis pesan…" maxlength="2000" disabled>
        <button class="btn-primary" type="submit" aria-label="Kirim pesan" disabled>
          <i data-lucide="send"></i>
        </button>
      </form>
    </section>
  </div>
@endsection
