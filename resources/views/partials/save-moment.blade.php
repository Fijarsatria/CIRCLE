@auth
  <button type="button" class="icon-btn save-moment" data-action="save-moment" data-id="{{ $moment->id }}"
    title="{{ $moment->is_saved ? 'Hapus dari Tersimpan' : 'Simpan momen' }}" aria-label="Simpan momen"
    aria-pressed="{{ $moment->is_saved ? 'true' : 'false' }}">
    <i data-lucide="bookmark" aria-hidden="true"></i>
  </button>
@endauth
