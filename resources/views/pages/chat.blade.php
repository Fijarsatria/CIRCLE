@extends('layouts.app')

{{-- PIC Roby (FR10). PageController::chat mengirim $friends ke halaman ini. --}}
@section('content')
  <section class="page-intro">
    <div>
      <h1>Chat</h1>
      <p class="muted">Percakapan pribadi dengan teman yang disetujui.</p>
    </div>
  </section>

  <div class="chat-layout">
    <aside class="chat-list">
      <h2>Percakapan</h2>
      {{-- chat.ts membaca data-chat-user sebagai ID penerima di URL API. --}}
      @forelse ($friends as $friend)
        <button class="person-row chat-person" type="button" data-chat-user="{{ $friend->id }}"
          data-name="{{ $friend->name }}">
          <x-avatar :user-id="$friend->id" :name="$friend->name" :photo="(bool) $friend->avatar_path" class="tone-{{ $loop->index % 3 }}" />
          <span>
            <strong>{{ $friend->name }}</strong>
          </span>
          <i data-lucide="chevron-right"></i>
        </button>
      @empty
        <p class="muted">Belum ada teman untuk diajak chat.</p>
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
          <small class="muted">Hanya kamu dan temanmu</small>
        </div>
        <button type="button" id="chat-report" class="icon-btn report-trigger" data-action="report-user"
          aria-label="Laporkan pengguna" title="Laporkan pengguna" hidden><i data-lucide="flag" aria-hidden="true"></i></button>
      </header>

      {{-- loadMessages() mengisi #messages dari GET /api/messages/{user}. --}}
      <p id="chat-feedback" class="chat-feedback" role="status" hidden></p>
      <div id="messages" class="messages" role="log" aria-label="Pesan" tabindex="0">
        <div class="chat-empty">
          <i data-lucide="messages-square"></i>
          <p>Pilih teman dari daftar untuk membaca atau mengirim pesan.</p>
        </div>
      </div>

      {{-- chat.ts mengaktifkan form setelah penerima dipilih dan mengirim field body lewat POST. --}}
      <form id="chat-form" class="chat-composer">
        <label class="sr-only" for="message-body">Tulis pesan</label>
        <input id="message-body" name="body" placeholder="Tulis kabar kecilmu." maxlength="2000" required disabled>
        <button class="btn-primary" type="submit" aria-label="Kirim pesan" disabled>
          <i data-lucide="send"></i>
        </button>
      </form>
    </section>
  </div>
@endsection
