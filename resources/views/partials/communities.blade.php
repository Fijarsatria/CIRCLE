<section id="communities" hidden>
  <label class="community-search"><i data-lucide="search"></i><input type="search" aria-label="Cari komunitas" placeholder="Cari nama atau topik"></label>
  <div class="circle-grid">
    @foreach ($communities as $community)
      <article class="circle-card community-card" data-community>
        <div class="room-label"><span class="room-orb"><i data-lucide="globe"></i></span>
          <small>{{ $community->members }} anggota</small></div>
        <h2>{{ $community->name }}</h2>
        <p class="muted">{{ $community->description }}</p>
        <div class="button-row">
          @if($community->joined_at)
            <a class="btn-primary" href="/chat?with=g{{ $community->id }}"><i data-lucide="messages-square"></i>Chat komunitas</a>
            @if($community->owner_id !== auth()->id())
              <button class="text-link" data-action="leave-community" data-id="{{ $community->id }}">Keluar</button>
            @else
              <small>Pemilik</small>
            @endif
          @else
            <button class="btn-primary" data-action="join-community" data-id="{{ $community->id }}">Gabung dan buka chat</button>
          @endif
        </div>
      </article>
    @endforeach
  </div>
  <div class="empty-state" id="no-community" @if($communities->isNotEmpty()) hidden @endif>
    <i data-lucide="globe"></i><h2>Belum ada komunitas di sini</h2>
    <p>Mulai ruang diskusi untuk kampus, hobi, atau warga sekitar.</p>

  </div>
</section>
<dialog class="sheet" id="create-community">
  <div class="dialog-heading"><h2>Buat komunitas</h2><button class="icon-btn" data-close aria-label="Tutup"><i data-lucide="x"></i></button></div>
  <p class="muted">Siapa pun yang masuk ke CIRCLE bisa bergabung dan membaca riwayat diskusi. Lokasi live tetap privat.</p>
  <form data-api="/api/communities">
    <label>Nama<input name="name" required maxlength="60" placeholder="Misalnya, Bandung Bersepeda"></label>
    <label>Tentang komunitas<textarea name="description" required maxlength="240" rows="3" placeholder="Topik dan kegiatan bersama"></textarea></label>
    <div class="form-error" role="alert" hidden></div>
    <button class="btn-primary">Buat komunitas</button>
  </form>
</dialog>
