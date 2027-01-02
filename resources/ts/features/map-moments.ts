import type { LngLatBounds, Map as GLMap } from 'maplibre-gl';
import { $, $$, escapeHtml as esc, toast } from '../ui';
import { showPanel, hidePanel, center, pin, type Point } from './map-tools';
import { mountStories, type MapMoment, type Story } from './stories';

// Jalankan sebelum boot() membuat peta. Jika WebGL gagal, deretan cerita
// masih bisa digunakan. Hanya tombol menuju lokasi yang perlu menunggu peta.
export function prepareMapMoments(): Story[] {
  const moments: MapMoment[] = JSON.parse($('#map-moments')!.textContent!);
  const entries: Story[] = moments.map((moment) => ({
    hidden: false,
    moment,
    story: $('[data-action="focus-moment"][data-id="' + moment.id + '"]'),
    open: (): void => toast('Peta belum tersedia.'),
  }));
  mountStories(entries);

  return entries;
}

export function mountMomentPins(
  map: GLMap,
  entries: Story[],
  arrangePlaces: () => void,
  route: (point: Point, name: string) => void,
  params: URLSearchParams,
) {
  const controls = $<HTMLFormElement>('#filter-options')!;
  document.addEventListener('circle:pin-closed', () => {
    $$('[data-action="focus-moment"]').forEach((button) =>
      button.setAttribute('aria-pressed', 'false'),
    );
  });
  const pins = entries.map((entry) => {
    const { moment, story } = entry;
    const point: Point = [+moment.longitude, +moment.latitude];

    const thumb =
      moment.media_type === 'video'
        ? '<i data-lucide="play"></i>'
        : '<img alt="" src="' + esc(moment.media_url) + '">';
    const marker = pin(
      map,
      point,
      'moment-pin',
      moment.name + ' · ' + (moment.is_mine ? 'Anda' : moment.audience_label),
      thumb +
        '<span class="audience-dot"><i data-lucide="' +
        (moment.is_mine ? 'user-round' : moment.audience_icon) +
        '"></i></span>',
      open,
    );
    // Geser pin Momen agar penanda tempat di koordinat yang sama tetap bisa ditekan.
    if (moment.venue_id) marker.setOffset([31, -24]);
    function open() {
      if (moment.expires_at <= Date.now()) {
        toast('Momen sudah berakhir.');
        return;
      }
      const card = $<HTMLTemplateElement>(
        '#pin-card-' + moment.id,
      )!.content.firstElementChild!.cloneNode(true) as HTMLElement;
      const video = $<HTMLVideoElement>('video', card);
      if (video) video.src = moment.media_url;
      $('[data-pin-route]', card)!.onclick = () =>
        route(point, moment.place_name || 'Lokasi momen');
      showPanel(card, 'moment-' + moment.id);
      center(map, point);
      for (const el of $$('[data-action="focus-moment"]'))
        el.setAttribute('aria-pressed', String(el === story));
    }

    entry.open = open;
    return { marker, entry, point, open, moment };
  });

  // Tidak setiap pin memiliki ikon cerita. Blade hanya menampilkan satu
  // ikon per orang terdekat, sementara peta juga berisi Momen publik.
  function applyFilters() {
    const scopes = $$<HTMLInputElement>('[data-scope]:checked', controls).map(
      (c) => c.value,
    );
    for (const { marker, entry, moment } of pins) {
      const hidden =
        moment.expires_at <= Date.now() || !scopes.includes(moment.audience);
      entry.hidden = marker.getElement().hidden = hidden;
      if (entry.story) entry.story.hidden = hidden;
      if (hidden) hidePanel('moment-' + moment.id);
    }
    arrangePlaces();
    $('.atlas-filter')!.classList.toggle(
      'filtered',
      !!$('input:not(:checked)', controls) ||
        !!$<HTMLSelectElement>('select', controls)?.value,
    );
  }
  controls.onchange = applyFilters;
  // Tunggu browser mengembalikan nilai awal form sebelum membaca filter.
  controls.onreset = () => setTimeout(applyFilters);
  for (const { moment } of entries)
    setTimeout(applyFilters, Math.max(0, moment.expires_at - Date.now() + 25));
  window.addEventListener('pageshow', applyFilters);
  applyFilters();
  if (params.has('moment')) {
    const target = pins.find(
      (p) => p.moment.id === Number(params.get('moment')),
    );
    if (target) target.open();
    else toast('Momen sudah berakhir atau tidak tersedia.');
  }

  // Tombol "Tampilkan semua pin" hanya memperhitungkan pin yang lolos filter.
  return function extendMomentBounds(bounds: LngLatBounds) {
    for (const { entry, point } of pins) {
      if (!entry.hidden) bounds.extend(point);
    }
  };
}
