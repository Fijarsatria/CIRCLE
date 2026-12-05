{{-- PIC Roby. Partial menerima satu $moment. URL /media memeriksa izin sebelum mengirim foto. --}}
<article class="moment-card" data-moment="{{ $moment->id }}">
  <div class="moment-image"><img src="/media/{{ $moment->id }}"
      alt="Ilustrasi momen {{ $moment->place_name ?: $moment->name }}" loading="lazy" width="600" height="400"><span
      class="image-label"><i
        data-lucide="{{ $moment->audience === 'public' ? 'globe-2' : 'lock-keyhole' }}"></i>{{ ['public' => 'Publik', 'friends' => 'Teman', 'circle' => 'Circle', 'self' => 'Hanya saya'][$moment->audience] }}</span>
  </div>
  <div class="moment-body">
    <div class="moment-author"><span
        class="avatar small tone-{{ $moment->user_id % 3 }}">{{ mb_substr($moment->name, 0, 1) }}</span>
      <div>
        <strong>{{ $moment->name }}</strong><small>{{ \Carbon\Carbon::parse($moment->created_at)->diffForHumans() }}</small>
      </div>@auth<button class="icon-btn report-trigger" data-action="report" data-id="{{ $moment->id }}"
          aria-label="Laporkan momen {{ $moment->name }}"><i data-lucide="flag"></i></button>
      @endauth
    </div>
    <p>{{ $moment->caption }}</p>
    {{-- Parameter moment mengarahkan map.ts untuk fokus ke pin momen ini. --}}
    @if ($moment->place_name || ($moment->latitude !== null && $moment->longitude !== null))
      <a class="place-link" href="{{ auth()->check() ? '/map' : '/discover' }}?moment={{ $moment->id }}"><i
          data-lucide="map-pin"></i>{{ $moment->place_name ?: 'Lihat lokasi di peta' }}<i data-lucide="arrow-up-right"></i></a>
    @endif
  </div>
</article>
