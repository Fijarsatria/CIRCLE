<div class="chat-alerts" id="chat-alerts" aria-label="Pesan masuk"
  data-cursor="{{ (int) \Illuminate\Support\Facades\DB::table('user_notifications')->where('user_id', auth()->id())->max('id') }}"></div>
@if($inline ?? false)
  <section class="preference-card" id="notifications" aria-labelledby="page-title">
@else
  <dialog class="sheet inbox-sheet" id="notifications" aria-labelledby="notifications-title">
    <div class="dialog-heading">
      <div class="heading-with-icon"><span class="feature-icon"><i data-lucide="bell" aria-hidden="true"></i></span><h2 id="notifications-title">Notifikasi</h2></div>
      <button type="button" class="icon-btn" data-close aria-label="Tutup" autofocus><i data-lucide="x" aria-hidden="true"></i></button>
    </div>
@endif
  <div class="inbox-toolbar">
    <span id="inbox-unread">Memuat notifikasi…</span>
    <button type="button" class="text-link" data-action="inbox-read-all" title="Berlaku untuk semua kategori" disabled><i data-lucide="check-check" aria-hidden="true"></i>Tandai semua dibaca</button>
  </div>
  <div class="inbox-feedback" id="inbox-feedback" role="status"></div>
  <div class="inbox-list" id="inbox-list"></div>
  <button type="button" class="btn-light full" data-action="inbox-more" hidden>Muat notifikasi sebelumnya</button>
@if($inline ?? false)
  </section>
@else
  </dialog>
@endif
