@if($inline ?? false)
  <section class="preference-card" id="settings" aria-labelledby="page-title">
@else
  <dialog class="sheet settings-sheet" id="settings" aria-labelledby="settings-title">
    <div class="dialog-heading">
      <h2 id="settings-title">Pengaturan</h2>
      <button type="button" class="icon-btn" data-close aria-label="Tutup pengaturan"><i data-lucide="x"
          aria-hidden="true"></i></button>
    </div>
@endif
  <a class="setting-row" href="{{ auth()->check() ? '/map' : '/' }}?layers=1"><i data-lucide="layers"></i>Lapisan peta<i data-lucide="chevron-right"></i></a>
  @if (auth()->user()?->status === 'active')
    @include('partials.personalization')
    <a href="/profile#edit-profile" class="setting-row"><i data-lucide="user-round" aria-hidden="true"></i>Edit profil<i
        data-lucide="chevron-right" aria-hidden="true"></i></a>
    <a href="/profile#privacy" class="setting-row"><i data-lucide="shield-check" aria-hidden="true"></i>Privasi dan
      lokasi<i data-lucide="chevron-right" aria-hidden="true"></i></a>
  @endif
@if($inline ?? false)
  </section>
@else
  </dialog>
@endif
