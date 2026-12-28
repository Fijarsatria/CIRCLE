import type { Map as GLMap } from 'maplibre-gl';
import { api } from '../http';
import {
  $,
  $$,
  busy,
  escapeHtml as esc,
  formError,
  openDialog,
  toast,
  userId,
  parseDate,
} from '../ui';
import { iconify } from '../icons';
import { pin, center, showPanel, hidePanel, type Point } from './map-tools';
type Review = {
  mine: boolean;
  name: string;
  text: string | null;
  stars: number;
  photo: string | null;
  updated_at: string;
};
type Rating = { votes: number; score: number; mine: number };

function mountReviews(card: HTMLElement, id: string) {
  const path = '/api/venues/' + id;
  const list = $('.review-list', card)!;
  const form = $<HTMLFormElement>('.write-review form', card);
  let stars = 0;
  let version = 0;
  // Jika pengguna sudah mulai mengetik, respons GET yang terlambat tidak boleh mengubah draf.
  let editing = false;
  form?.addEventListener('input', () => {
    editing = true;
  });
  function choose(value: number) {
    stars = value;
    for (const el of $$('[data-value]', card)) {
      el.classList.toggle('filled', Number(el.dataset.value) <= value);
      el.setAttribute(
        'aria-pressed',
        String(Number(el.dataset.value) === value),
      );
    }
  }
  async function refresh() {
    const current = ++version;
    try {
      const reviews = await api<Review[]>(path + '/reviews');
      if (current !== version) return;
      list.innerHTML =
        reviews
          .map(
            (r) =>
              `<article><strong>${esc(r.name)}</strong><span>${'★'.repeat(r.stars)}</span><small>${parseDate(r.updated_at).toLocaleDateString('id-ID', { dateStyle: 'medium' })}</small><p>${esc(r.text)}</p>${r.photo ? `<a href="${esc(r.photo)}" target="_blank" rel="noopener"><img loading="lazy" src="${esc(r.photo)}" alt="Foto ulasan"></a>` : ''}</article>`,
          )
          .join('') ||
        `<div class="reviews-empty"><strong>Belum ada ulasan</strong>${form ? '<small>Ceritakan apa yang kamu sukai dari tempat ini.</small>' : ''}</div>`;
      const mine = reviews.find((r) => r.mine);
      if (form && mine) {
        $('[data-review-label]', card)!.textContent = 'Ubah ulasanmu';
        if (!editing) {
          choose(mine.stars);
          $<HTMLTextAreaElement>('textarea', form)!.value = mine.text || '';
        }
        $('.venue-check', form)!.hidden = !mine.photo;
      }
    } catch {
      if (current === version) list.textContent = 'Ulasan tidak dapat dimuat.';
    }
  }
  void refresh();
  if (!form) return;
  for (const el of $$('[data-value]', form))
    el.onclick = () => {
      editing = true;
      choose(Number(el.dataset.value));
    };
  form.onsubmit = async (e) => {
    e.preventDefault();
    if (form.getAttribute('aria-busy') === 'true') return;
    if (!stars) {
      formError(form, new Error('Pilih jumlah bintang dahulu.'));
      return;
    }
    const data = new FormData(form);
    data.set('_method', 'PUT');
    data.set('stars', String(stars));
    busy(form, true);
    try {
      const result = await api<Rating>(path + '/rating', 'POST', data);
      $('[data-score]', card)!.textContent =
        '★ ' + result.score + ' · ' + result.votes + ' penilaian';
      form.reset();
      editing = false;
      $('.form-error', form)!.hidden = true;
      $<HTMLDetailsElement>('.write-review', card)!.open = false;
      toast('Ulasan tersimpan.');
      await refresh();
    } catch (error) {
      formError(form, error);
    } finally {
      busy(form, false);
    }
  };
}

export function mountVenues(
  map: GLMap,
  route: (point: Point, name: string) => void,
) {
  const key = 'circle.explored.' + userId;
  let recent: string[] = [];
  try {
    recent = JSON.parse(localStorage.getItem(key) || '[]');
  } catch {}
  const templates = $$<HTMLTemplateElement>('template[data-venue]');
  const places = templates.map((template) => {
    const {
      name,
      lat,
      lng,
      venue: id,
      icon,
      kind,
      category,
    } = template.dataset as Record<string, string>;
    const point: Point = [Number(lng), Number(lat)];
    const marker = pin(
      map,
      point,
      'business-pin ' + kind,
      name,
      `<i data-lucide="${esc(icon)}"></i><span>${esc(name)}</span>`,
      open,
    );
    const card = template.content.firstElementChild as HTMLElement;
    let ready = false;
    function open() {
      recent = [id, ...recent.filter((r) => r !== id)].slice(0, 12);
      try {
        localStorage.setItem(key, JSON.stringify(recent));
      } catch {}
      if (!ready) {
        mountReviews(card, id);
        ready = true;
        $('[data-directions]', card)!.onclick = () => route(point, name);
        const save = $('[data-save-venue]', card);
        if (save)
          save.onclick = () => {
            const form = $<HTMLFormElement>('#save-place form')!;
            form.reset();
            for (const [field, value] of Object.entries({
              name,
              latitude: lat,
              longitude: lng,
              venue_id: id,
            }))
              $<HTMLInputElement>('[name=' + field + ']', form)!.value = value;
            $('#place-location-feedback')!.textContent =
              'Titik dan foto tempat ini digunakan jika tidak diubah.';
            openDialog('save-place');
          };
      }
      const active = $('[data-active-expiry]', card);
      if (active)
        active.hidden = Number(active.dataset.activeExpiry) <= Date.now();
      showPanel(card, 'venue-' + id);
      center(map, point, 17);
    }
    const image = template.content
      .querySelector('img[data-venue-image]')
      ?.getAttribute('src');
    return { point, marker, kind, category, name, id, open, image };
  });
  const filters = $('#filter-options')!;
  function arrange() {
    const category = $<HTMLSelectElement>('select', filters)!.value;
    const kinds = $$<HTMLInputElement>('[data-kind]:checked', filters).map(
      (el) => el.value,
    );
    const occupied: { x: number; y: number }[] = [];
    const zoom = map.getZoom();
    const scale =
      Number(map.getContainer().style.getPropertyValue('--pin-scale')) || 1;
    const density = map.getContainer().dataset.density;
    const threshold =
      density === 'sparse' ? 16.4 : density === 'dense' ? 13 : 14.4;
    const panel = $('#map-detail')!;
    for (const item of places) {
      const el = item.marker.getElement();
      const match =
        kinds.includes(item.kind) && (!category || item.category === category);
      if (!match) hidePanel('venue-' + item.id);
      const pos = map.project(item.point);
      const dense = occupied.some(
        (p) =>
          Math.abs(pos.x - p.x) < (zoom >= 16 ? 112 : 48) * scale &&
          Math.abs(pos.y - p.y) < (zoom >= 16 ? 67 : 48) * scale,
      );
      el.hidden =
        !match ||
        ((density === 'off' || zoom < threshold || dense) &&
          panel.dataset.key !== 'venue-' + item.id);
      el.classList.toggle('show-label', zoom >= 16);
      if (!el.hidden) occupied.push(pos);
    }
  }
  document.addEventListener('circle:pin-size', arrange);
  map.on('move', arrange);
  map.on('resize', arrange);
  document.addEventListener('circle:pin-closed', () => {
    if ($('#map-detail')!.hidden) arrange();
  });
  arrange();
  // Titik hasil pencarian hanya berada di memori halaman, terpisah dari riwayat tempat CIRCLE.
  const recentPoints = new Map<string, { name: string; open: () => void }>();
  function rememberPoint(name: string, point: Point, open: () => void) {
    const id = name + '@' + point.join(',');
    recentPoints.delete(id);
    recentPoints.set(id, { name, open });
    if (recentPoints.size > 10)
      recentPoints.delete(recentPoints.keys().next().value!);
  }
  function drawRecent() {
    const list = $('#recent-list')!;
    list.replaceChildren();
    for (const item of Array.from(recentPoints.values()).reverse()) {
      const row = document.createElement('button');
      row.type = 'button';
      row.textContent = item.name + ' · Peta';
      row.onclick = () => {
        $<HTMLDialogElement>('#recent-panel')!.close();
        item.open();
      };
      list.append(row);
    }
    for (const id of recent) {
      const item = places.find((p) => p.id === id);
      if (!item) continue;
      const row = document.createElement('button');
      row.type = 'button';
      row.textContent = item.name + ' · ' + item.category;
      row.onclick = () => {
        $<HTMLDialogElement>('#recent-panel')!.close();
        item.open();
      };
      list.append(row);
    }
    if (!list.childElementCount)
      list.textContent = 'Belum ada tempat yang dibuka.';
  }
  $('#recent-panel')!.addEventListener('circle:dialog-opened', drawRecent);
  $('#clear-history')!.onclick = () => {
    recent = [];
    recentPoints.clear();
    drawRecent();
    try {
      localStorage.removeItem(key);
    } catch {}
  };
  const target = new URLSearchParams(location.search).get('venue');
  if (target) {
    const match = places.find((p) => p.id === target);
    if (match) match.open();
    else toast('Tempat tidak tersedia.');
  }
  iconify();
  return { arrange, places, rememberPoint };
}
