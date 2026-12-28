<dialog class="sheet" id="map-filter" aria-labelledby="filter-heading">
  <div class="dialog-heading">
    <h2 id="filter-heading">Tampilan peta</h2>
    <button type="button" class="icon-btn" data-close aria-label="Tutup"><i data-lucide="x"></i></button>
  </div>
  <form id="filter-options" method="dialog">
    <fieldset>
      <legend>Momen aktif · 24 jam</legend>
      <p class="muted small-text">Ikon pada foto menunjukkan siapa yang boleh melihat momen.</p>
      <div class="scope-options">
        @foreach(['public'=>['globe','Publik','Siapa saja'],'friends'=>['users-round','Teman','Teman penulis'],'circle'=>['orbit','Circle','Anggota terpilih'],'self'=>['lock-keyhole','Hanya saya','Momen pribadimu']] as $key=>[$icon,$label,$help])
          @continue(!auth()->check() && $key !== 'public')
          <label><input type="checkbox" value="{{ $key }}" data-scope checked><i data-lucide="{{ $icon }}"></i>
            <span>{{ $label }}<small>{{ $help }}</small></span></label>
        @endforeach
      </div>
    </fieldset>
    <fieldset>
      <legend>Tempat permanen</legend>
      <p class="muted small-text">Toko menandai usaha lokal atau UMKM. Gedung dan tiket menandai tempat umum atau hiburan.</p>
      <div class="scope-options">
        <label><input type="checkbox" data-kind value="business" checked><i data-lucide="store"></i>Usaha lokal</label>
        <label><input type="checkbox" data-kind value="place" checked><i data-lucide="landmark"></i>Tempat umum</label>
      </div>
      <label>Kategori<select name="category"><option value="">Seluruh kategori</option>
        @foreach($venues->pluck('category')->unique()->sort() as $category)<option>{{ $category }}</option>@endforeach
      </select></label>
    </fieldset>
    <div class="button-row"><button class="btn-light" type="reset">Atur ulang</button><button class="btn-primary">Lihat peta</button></div>
  </form>
</dialog>
<dialog class="sheet" id="add-venue" aria-labelledby="venue-heading">
  <div class="dialog-heading"><h2 id="venue-heading">Ajukan tempat</h2>
    <button type="button" class="icon-btn" data-close aria-label="Tutup"><i data-lucide="x"></i></button>
  </div>
  <p class="muted small-text">Ajukan dari lokasi tempat. Setelah disetujui admin, pin dan foto tampil untuk publik tanpa batas waktu dan bisa diberi rating.</p>
  <form data-api="/api/venues" data-geo enctype="multipart/form-data">
    <label>Nama tempat<input name="name" required minlength="3" maxlength="80"></label>
    <label>Alamat lengkap<input name="address" required minlength="6" maxlength="200"></label>
    <label>Kategori<select name="category" required>
      @foreach(\App\Services\Venues::CATEGORIES as $category)<option>{{ $category }}</option>@endforeach
    </select></label>
    <label class="venue-check"><input type="checkbox" name="is_business" value="1">Ini usaha atau UMKM yang saya kelola</label>
    <label>Foto tempat atau produk · maksimal 5 MB<input type="file" name="photo" required accept="image/jpeg,image/webp,image/png"></label>
    <label class="venue-check"><input type="checkbox" name="permission" required>Saya berhak membagikan foto dan menyetujui publikasi titik lokasi ini.</label>
    <p class="form-error" role="alert" hidden></p>
    <button class="btn-primary" type="submit"><i data-lucide="map-pin"></i>Kirim lokasi untuk ditinjau</button>
  </form>
</dialog>
@foreach($venues as $venue)
  @php($icon = $venue->is_business ? 'store' : ($venue->category === 'Hiburan' ? 'ticket' : 'landmark'))
  <template data-venue="{{ $venue->id }}" data-name="{{ $venue->name }}" data-category="{{ $venue->category }}"
    data-icon="{{ $icon }}" data-kind="{{ $venue->is_business ? 'business' : 'place' }}"
    data-lat="{{ $venue->latitude }}" data-lng="{{ $venue->longitude }}">
    <article class="venue-popup destination">
      <div class="venue-image"><i data-lucide="{{ $icon }}"></i>
        <img data-venue-image referrerpolicy="no-referrer" alt="{{ $venue->name }}" src="{{ $venue->photo_url ?: '/api/venues/'.$venue->id.'/photo' }}">
        @if($venue->credit_url)<a class="photo-credit" target="_blank" rel="noopener noreferrer" href="{{ $venue->credit_url }}">Foto detikcom</a>@endif
      </div>
      <div class="venue-meta"><span><i data-lucide="{{ $icon }}"></i>{{ $venue->is_business ? 'Usaha lokal · ' : '' }}{{ $venue->category }}</span>
        @if($venue->source_url)<a href="{{ $venue->source_url }}" target="_blank" rel="noopener noreferrer">Sumber</a>@endif
      </div>
      <h3>{{ $venue->name }}</h3>
      <p>{{ $venue->address }}</p>
      @php($active = $moments->firstWhere('venue_id', $venue->id))
      @if($active)
        <a class="text-link venue-active" data-active-expiry="{{ $active->expires_at }}" href="/moments?moment={{ $active->id }}"><i data-lucide="camera"></i>Lihat momen di sini</a>
      @endif
      <strong data-score role="status">{{ $venue->votes ? '★ '.$venue->score.' · '.$venue->votes.' penilaian' : 'Belum ada penilaian' }}</strong>
      <div class="dest-actions">
        <button class="btn-primary" type="button" data-directions><i data-lucide="navigation"></i>Rute</button>
        @auth<button type="button" class="btn-light" data-save-venue><i data-lucide="bookmark"></i>Simpan</button>@endauth
        <button class="btn-light" type="button" data-action="open-create" data-venue-id="{{ $venue->id }}"><i data-lucide="camera"></i>Momen</button>
      </div>
      <details class="place-info">
        <summary><i data-lucide="map-pin"></i>Informasi lokasi<i data-lucide="chevron-down"></i></summary>
        <div class="place-coordinates">
          <small>Koordinat GPS</small>
          <strong>{{ $venue->latitude }}, {{ $venue->longitude }}</strong>
          <a class="text-link" target="_blank" rel="noopener noreferrer" href="https://www.google.com/maps/search/?api=1&query={{ $venue->latitude }},{{ $venue->longitude }}">Buka di Google Maps ↗</a>
        </div>
      </details>
      <h4 class="review-heading"><i data-lucide="message-circle"></i>Ulasan pengunjung</h4>
      @auth
      @if(!$venue->is_owner)
       <details class="write-review">
       <summary><i data-lucide="star"></i><span data-review-label>Tulis ulasan</span><i data-lucide="chevron-down"></i></summary>
       <form>
        <div class="place-stars" role="group" aria-label="Rating">
         @foreach(range(1,5) as $star)
           <button type="button" data-value="{{ $star }}" aria-label="{{ $star }} bintang"><i data-lucide="star"></i></button>
         @endforeach
        </div>
        <label>Pengalamanmu<textarea rows="3" name="review" maxlength="700" placeholder="Apa yang kamu rekomendasikan?"></textarea></label>
        <label>Tambahkan foto · maks. 5 MB<input type="file" name="photo" accept="image/jpeg,image/png,image/webp"></label>
        <label class="venue-check" hidden><input type="checkbox" name="remove_photo" value="1">Hapus foto lama</label>
        <small>Ulasan dan foto akan terlihat publik.</small>
        <div class="form-error" role="alert" hidden></div>
        <button class="btn-primary" type="submit">Simpan ulasan</button>
       </form></details>
      @else <p>Tempat yang kamu ajukan</p> @endif
      @else <a class="text-link" href="/map?venue={{ $venue->id }}">Masuk untuk menilai</a> @endauth
      <div class="review-list" aria-live="polite">Memuat ulasan…</div>
    </article>
  </template>
@endforeach
