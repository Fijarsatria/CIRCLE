{{-- PIC Fijar (FR04). PageController mengirim status keanggotaan akun saat ini dalam $circles. --}}
{{-- Partial ini juga dikirim ulang setelah perubahan anggota untuk memperbarui layar tanpa reload. --}}
<div id="circle-list" class="circle-grid">
  @forelse($circles as $circle)
    @php($badge = \App\Services\CircleBadge::make($circle->id, $circle->name, $circle->accent))
    <article class="circle-card" id="circle-{{ $circle->id }}">
      <div class="circle-art" style="--circle-color:{{ $badge['color'] }}">
        <span class="circle-badge-initials" aria-hidden="true">
          {{ $badge['initials'] }}
          @if ($circle->state === 'accepted' && $circle->photo_path)
            <img src="/circles/{{ $circle->id }}/photo" alt="" width="46" height="46" decoding="async" data-avatar-image>
          @endif
        </span>
        <span>{{ $circle->state === 'invited' ? 'Undangan baru' : ($circle->owner_id === auth()->id() ? 'Pemilik' : 'Anggota') }}</span>
        @if ($circle->state === 'accepted' && $circle->owner_id === auth()->id())
          <div class="circle-tools">
            <button type="button" class="icon-btn" data-action="edit-circle-photo" data-id="{{ $circle->id }}"
              data-name="{{ $circle->name }}" data-has-photo="{{ $circle->photo_path ? '1' : '0' }}"
              aria-label="Ubah foto {{ $circle->name }}" title="Ubah foto circle">
              <i data-lucide="image-up" aria-hidden="true"></i>
            </button>
            <button type="button" class="icon-btn" data-action="edit-circle-badge" data-id="{{ $circle->id }}"
              data-name="{{ $circle->name }}" data-accent="{{ $circle->accent }}" aria-label="Ubah badge untuk {{ $circle->name }}" title="Ubah badge">
              <i data-lucide="palette" aria-hidden="true"></i>
            </button>
          </div>
        @endif
      </div>
      <h2>{{ $circle->name }}</h2>
      <p class="muted">{{ $circle->description }}</p>
      @if ($circle->state === 'invited')
        {{-- circles.ts menerjemahkan data-accept ke boolean untuk CircleController::respond(). --}}
        <div class="button-row">
          <button class="btn-primary" data-action="respond-circle" data-id="{{ $circle->id }}" data-accept="1">Terima
            undangan</button>
          <button class="btn-light" data-action="respond-circle" data-id="{{ $circle->id }}"
            data-accept="0">Tolak</button>
        </div>
      @elseif($circle->state === 'accepted')
        @php($members = $membersByCircle->get($circle->id, collect()))
        <div class="circle-roster">
          <div>
            @foreach($members->take(5) as $member)
              <x-avatar :user-id="$member->id" :name="$member->name" :photo="(bool)$member->avatar_path" />
            @endforeach
          </div>
          <span>{{ $members->count() }} anggota</span>
        </div>
        <button type="button" class="activity-link" data-action="members" data-id="{{ $circle->id }}" data-name="{{ $circle->name }}">
          <i data-lucide="radio"></i><span data-live-group="{{ $circle->id }}">Aktivitas anggota</span><i data-lucide="chevron-right"></i>
        </button>
        <div class="button-row">
          <a class="btn-light" href="/chat?with=c{{ $circle->id }}"><i data-lucide="messages-square"></i>Chat</a>
          <button class="btn-light" data-action="members" data-id="{{ $circle->id }}"
            data-name="{{ $circle->name }}"><i data-lucide="users-round"></i>Anggota</button>
          @if ($circle->owner_id === auth()->id())
            {{-- Tombol mengikuti peran pada Circle ini. Pemeriksaan pemilik juga dilakukan di server. --}}
            <button class="btn-primary" data-action="invite" data-id="{{ $circle->id }}" data-name="{{ $circle->name }}">Undang teman</button>

          @else<button class="danger-link" data-action="leave" data-id="{{ $circle->id }}">Keluar</button>
          @endif
        </div>
      @endif
    </article>
  @empty<div class="empty-state"><i data-lucide="users-round"></i>
      <h2>Belum ada circle</h2>
      <p>Buat circle, lalu undang orang yang kamu percaya.</p>
      <button class="btn-primary" data-open="create-circle">Buat circle pertama</button>
    </div>
  @endforelse
</div>
{{-- Dropdown berbagi lokasi dan audiens momen menerima Circle berstatus accepted. --}}
{{-- circles.ts menyalin opsi ini setelah pengguna menerima undangan atau keluar dari Circle. --}}
<template id="circle-choices">
  @foreach ($circles->where('state', 'accepted') as $circle)
    <option value="{{ $circle->id }}">{{ $circle->name }}</option>
  @endforeach
</template>
