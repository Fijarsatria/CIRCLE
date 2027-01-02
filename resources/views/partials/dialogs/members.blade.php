{{-- PIC Fijar. circles.ts mengisi #members-list dari respons GET /api/circles/{circle}. --}}
<dialog id="members-dialog" class="sheet" aria-labelledby="members-title">
  <div class="dialog-heading">
    <h2 id="members-title">Anggota circle</h2>
    <button class="icon-btn" data-close aria-label="Tutup"><i data-lucide="x"></i></button>
  </div>
  <p class="muted small-text">Jarak dan kecepatan berasal dari sesi live yang dibagikan ke Circle ini. Nama tempat
    menunjukkan perkiraan lokasi terdekat.</p>
  <div id="members-list"></div>
</dialog>
