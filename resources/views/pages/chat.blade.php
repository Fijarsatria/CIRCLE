@extends('layouts.app')

{{-- Daftar teman dan panel percakapan. --}}
@section('content')
    <section class="page-intro">
        <div><span class="eyebrow">LANJUTKAN OBROLAN</span>
            <h1>Sapa dari dekat.</h1>
            <p class="muted">Percakapan pribadi dengan teman yang disetujui.</p>
        </div>
    </section>
    <div class="chat-layout">
        <aside class="chat-list">
            <h2>Percakapan</h2>
            @forelse($friends as $friend)
                <button class="person-row chat-person" data-chat-user="{{ $friend->id }}"
                    data-name="{{ $friend->name }}"><span
                        class="avatar tone-{{ $loop->index % 3 }}">{{ mb_substr($friend->name, 0, 1) }}</span><span><strong>{{ $friend->name }}</strong><small>Ketuk
                            untuk membuka obrolan</small></span><i
                    data-lucide="chevron-right"></i></button>@empty<p class="muted">Belum ada teman
                    untuk diajak chat.</p><a href="/friends">Temukan teman</a>
            @endforelse
        </aside>
        <section class="chat-window">
            <header><button class="icon-btn chat-back" data-chat-back
                    aria-label="Kembali ke daftar percakapan"><i
                        data-lucide="arrow-left"></i></button><span class="avatar"
                    id="chat-avatar">C</span>
                <div>
                    <h2 id="chat-name">Pilih percakapan</h2><small class="muted">Hanya kamu dan
                        temanmu</small>
                </div>
            </header>
            <div id="messages" class="messages" aria-live="polite">
                <div class="chat-empty"><i data-lucide="messages-square"></i>
                    <p>Satu sapaan bisa memulai cerita.</p>
                </div>
            </div>
            <form id="chat-form" class="chat-composer"><label class="sr-only" for="message-body">Tulis
                    pesan</label><input id="message-body" name="body"
                    placeholder="Tulis kabar kecilmu…" maxlength="2000" required disabled><button
                    class="btn-primary" aria-label="Kirim pesan" disabled><i
                        data-lucide="send"></i></button></form>
        </section>
    </div>
@endsection
