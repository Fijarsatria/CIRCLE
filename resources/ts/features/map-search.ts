import {
  type Map as GLMap,
  type MapGeoJSONFeature,
  type MapMouseEvent,
  type Marker,
} from 'maplibre-gl';
import { $, escapeHtml, openDialog } from '../ui';
import { iconify } from '../icons';
import { api } from '../http';
import {
  center,
  distance,
  hidePanel,
  pin,
  showPanel,
  type Point,
} from './map-tools';
import type { mountVenues } from './venues';

type Hit = {
  image?: string | null;
  aliases?: string;
  address?: string;
  name: string;
  subtitle: string;
  point: Point;
  open?: () => void;
};
type Destination = (point: Point, name: string) => void;
const clean = (value: string) =>
  value
    .normalize('NFD')
    .replace(/[\u0300-\u036f]/g, '')
    .toLowerCase()
    .replace(/[^\p{L}\p{N}]/gu, ' ')
    .trim();
const normalize = (q: string) =>
  clean(q)
    .replace(/\brs\b/g, 'rumah sakit')
    .replace(/\bjl\b/g, 'jalan')
    .replace(/\bcafe\b/g, 'kafe')
    .replace(/\bapotik\b/g, 'apotek')
    .replace(/\s+/g, ' ');
const category: Record<string, string> = {
  hospital: 'Rumah sakit',
  clinic: 'Klinik',
  school: 'Sekolah',
  college: 'Kampus',
  restaurant: 'Restoran',
  cafe: 'Kafe',
  park: 'Taman',
  pharmacy: 'Apotek',
  bus_stop: 'Halte',
  bank: 'Bank',
  hotel: 'Hotel',
  supermarket: 'Supermarket',
  university: 'Universitas',
  station: 'Stasiun',
  parking: 'Parkir',
};
function identify(
  feature: Pick<MapGeoJSONFeature, 'geometry' | 'properties'>,
  click?: Point,
  sourceLayer?: string,
): Hit | null {
  const p = feature.properties;
  const name = String(
    p?.name ||
      p?.['name:id'] ||
      p?.['name:latin'] ||
      p?.['name:en'] ||
      p?.ref ||
      '',
  ).trim();
  if (!name) return null;
  const shape = feature.geometry;
  let point: Point;
  if (shape.type === 'Point')
    point = [shape.coordinates[0], shape.coordinates[1]];
  else if (click) point = click;
  else if (shape.type === 'LineString')
    point = shape.coordinates[
      Math.floor(shape.coordinates.length / 2)
    ] as Point;
  else if (shape.type === 'MultiLineString' && shape.coordinates[0]?.length)
    point = shape.coordinates[0][
      Math.floor(shape.coordinates[0].length / 2)
    ] as Point;
  else return null;
  const subtitle =
    sourceLayer === 'transportation_name'
      ? 'Jalan'
      : category[p.subclass] ||
        category[p.class] ||
        (sourceLayer === 'place' ? 'Kawasan' : 'Tempat di peta');
  const aliases = [
    p['name:id'],
    p['name:en'],
    p['name:latin'],
    p['alt_name'],
    p.ref,
  ]
    .filter(Boolean)
    .join(' ');
  return { name, point, subtitle, aliases };
}

export function mountMapSearch(
  map: GLMap,
  directory: ReturnType<typeof mountVenues>,
  route: Destination,
) {
  const form = $<HTMLFormElement>('#atlas-search')!,
    input = $<HTMLInputElement>('#atlas-query')!;
  const results = $('#atlas-results')!,
    items = $('#atlas-items')!,
    status = $('#atlas-status')!;
  const more = $('#atlas-more')!,
    clear = $('.atlas-clear', form)!,
    social = $<HTMLAnchorElement>('#atlas-social')!;
  new ResizeObserver(() => {
    input.placeholder =
      input.clientWidth < 182 ? 'Cari tempat' : 'Cari tempat atau jalan';
  }).observe(input);
  let request: AbortController | undefined;
  let marker: Marker | undefined;
  let nearby: Hit[] = [];
  let external: Hit[] = [];
  let timer = 0;
  let wide = false;
  const index = new WeakMap<Hit, string>();
  const indexed = (hit: Hit) => {
    if (!index.has(hit))
      index.set(
        hit,
        normalize([hit.name, hit.subtitle, hit.aliases].join(' ')),
      );
    return index.get(hit)!;
  };
  const cancel = () => {
    clearTimeout(timer);
    request?.abort();
    request = undefined;
  };
  const venues = directory.places.map((place) => ({
    name: place.name,
    image: place.image,
    point: place.point,
    subtitle: place.category + ' · CIRCLE',
    open: place.open,
  }));
  function close() {
    cancel();
    results.hidden = true;
    clear.hidden = true;
    form.classList.remove('searching');
    input.blur();
  }
  function show(hit: Hit) {
    close();
    input.value = hit.name;
    marker?.remove();
    marker = undefined;
    if (hit.open) {
      hit.open();
      return;
    }
    const { point, name, subtitle, address } = hit;
    directory.rememberPoint(name, point, () => show(hit));
    const card = document.createElement('article');
    card.className = 'journey-card atlas-card';
    card.innerHTML =
      '<span class="relation"><i data-lucide="map-pin"></i>' +
      escapeHtml(address === subtitle ? 'Hasil pencarian' : subtitle) +
      '</span><h2>' +
      escapeHtml(name) +
      '</h2>' +
      (address
        ? '<p class="atlas-address">' + escapeHtml(address) + '</p>'
        : '') +
      '<p class="atlas-coords">' +
      point[1].toFixed(5) +
      ', ' +
      point[0].toFixed(5) +
      ' · © OpenStreetMap</p><div class="button-row"><button class="btn-primary" data-to><i data-lucide="navigation"></i>Rute</button>' +
      ($('#save-place')
        ? '<button class="btn-light" data-save><i data-lucide="bookmark"></i>Simpan</button>'
        : '') +
      '</div>';
    $('[data-to]', card)!.onclick = () => route(point, name);
    const save = $('[data-save]', card);
    if (save)
      save.onclick = () => {
        const place = $<HTMLFormElement>('#save-place form')!;
        place.reset();
        for (const [key, value] of Object.entries({
          name: name.slice(0, 80),
          latitude: point[1],
          longitude: point[0],
          venue_id: '',
        }))
          $<HTMLInputElement>('[name=' + key + ']', place)!.value =
            String(value);
        $('#place-location-feedback')!.textContent =
          'Titik dari peta. Periksa sebelum menyimpan.';
        openDialog('save-place');
      };
    marker = pin(
      map,
      point,
      'atlas-point',
      name,
      '<i data-lucide="map-pin"></i>',
      () => show(hit),
    );
    showPanel(card, 'lookup');
    center(map, point, 16);
  }
  function render() {
    const query = input.value.trim(),
      key = normalize(query),
      words = key.split(' ');
    const centerPoint = map.getCenter().toArray() as Point;
    const score = (hit: Hit) => {
      const name = normalize(hit.name);
      return (
        (name === key
          ? 0
          : name.startsWith(key)
            ? 1
            : name.includes(key)
              ? 2
              : 3) +
        (hit.open ? 0 : 0.05) +
        Math.min(distance(centerPoint, hit.point) / 90000, 0.8)
      );
    };
    const choices = key
      ? [...venues, ...nearby].filter((hit) => {
          const detail = indexed(hit);
          return words.every((w) => detail.includes(w));
        })
      : [...venues]
          .sort(
            (a, b) =>
              distance(a.point, centerPoint) - distance(b.point, centerPoint),
          )
          .slice(0, 6);
    const list: Hit[] = [];
    const ranked = [...choices, ...external]
      .map((hit) => ({ hit, value: score(hit) }))
      .sort((a, b) => a.value - b.value);
    for (const { hit } of ranked) {
      if (
        list.some(
          (other) =>
            normalize(other.name) === normalize(hit.name) &&
            distance(hit.point, other.point) < 100,
        )
      )
        continue;
      const match = external.find(
        (e) =>
          normalize(e.name) === normalize(hit.name) &&
          distance(e.point, hit.point) < 100,
      );
      list.push(match ? { ...hit, address: match.subtitle } : hit);
      if (list.length === 20) break;
    }
    items.replaceChildren();
    results.scrollTop = 0;

    for (const item of list) {
      const el = document.createElement('button');
      el.type = 'button';
      el.innerHTML =
        '<i data-lucide="' +
        (item.open ? 'store' : 'map-pin') +
        '"></i><span><strong>' +
        escapeHtml(item.name) +
        '</strong><small>' +
        escapeHtml(item.address || item.subtitle) +
        ' · ' +
        (distance(centerPoint, item.point) / 1000).toLocaleString('id-ID', {
          maximumFractionDigits: 1,
        }) +
        ' km dari pusat peta</small></span><i data-lucide="arrow-up-right"></i>';
      if (item.open && item.image) {
        const photo = document.createElement('img');
        photo.src = item.image;
        photo.alt = '';
        photo.referrerPolicy = 'no-referrer';
        photo.loading = 'lazy';
        photo.addEventListener('error', () => photo.remove());
        photo.addEventListener('load', () => el.classList.add('with-photo'));
        el.prepend(photo);
      }
      el.onclick = () => show(item);
      items.append(el);
    }
    status.textContent = !query
      ? 'Jelajahi tempat'
      : list.length
        ? external.length
          ? 'Hasil pencarian'
          : 'Di sekitar peta'
        : 'Belum ditemukan di area ini.';
    more.hidden = query.length < 2;
    more.textContent = wide ? 'Cari di Indonesia' : 'Cari di seluruh dunia';
    social.href = '/search?q=' + encodeURIComponent(query);
    iconify();
  }
  function refreshIndex() {
    nearby = [];
    if (!map.getStyle()?.sources) return;
    const source = map.getSource('maptiler_planet')
      ? 'maptiler_planet'
      : 'mapidtiles';
    if (!map.getSource(source)) return;
    const layers = new Set([
      'poi',
      'place',
      'transportation_name',
      'water_name',
      'waterway',
      'aerodrome_label',
    ]);
    for (const layer of map.getStyle().layers)
      if (
        layer.type === 'symbol' &&
        layer.source === source &&
        layer['source-layer']
      )
        layers.add(layer['source-layer']);
    for (const sourceLayer of layers) {
      for (const feature of map.querySourceFeatures(source, { sourceLayer })) {
        const hit = identify(feature, undefined, sourceLayer);
        if (hit) nearby.push(hit);
      }
    }
  }
  input.onfocus = () => {
    hidePanel();
    results.hidden = false;
    clear.hidden = false;
    form.classList.add('searching');
    refreshIndex();
    render();
  };
  input.oninput = () => {
    cancel();
    external = [];
    render();
    if (input.value.trim().length >= 3) timer = window.setTimeout(search, 650);
  };
  clear.onclick = () => {
    input.value = '';
    external = [];
    wide = false;
    close();
  };
  more.onclick = () => {
    wide = !wide;
    void search();
  };
  form.onkeydown = (e) => {
    if (e.key === 'Escape') {
      close();
      return;
    }
    if (!['ArrowDown', 'ArrowUp'].includes(e.key) || results.hidden) return;
    const buttons = Array.from(items.querySelectorAll('button'));
    if (!buttons.length) return;
    e.preventDefault();
    const at = buttons.findIndex((b) => b === document.activeElement);
    if (at === 0 && e.key === 'ArrowUp') input.focus();
    else
      buttons[
        at === -1
          ? e.key === 'ArrowDown'
            ? 0
            : buttons.length - 1
          : (at + (e.key === 'ArrowDown' ? 1 : -1)) % buttons.length
      ].focus();
  };
  form.onsubmit = (e) => {
    e.preventDefault();
    if (results.hidden) input.focus();
    void search();
  };
  async function search() {
    const q = input.value.trim();
    if (normalize(q).length < 2) {
      input.focus();
      status.textContent = 'Ketik minimal dua karakter.';
      return;
    }
    cancel();
    const task = new AbortController();
    request = task;
    status.textContent = wide
      ? 'Mencari di seluruh dunia…'
      : 'Mencari di Indonesia…';
    try {
      const matches = await api<Hit[]>(
        '/api/map/search',
        'POST',
        { q, world: wide },
        task.signal,
      );
      if (task.signal.aborted) return;
      if (items.contains(document.activeElement)) {
        status.textContent = 'Hasil di sekitar peta';
        return;
      }
      external = matches;
      render();
      if (!matches.length)
        status.textContent = items.childElementCount
          ? 'Hasil di sekitar peta'
          : 'Tidak ditemukan. Tambahkan nama kota atau jalan.';
    } catch {
      if (task.signal.aborted) return;
      more.textContent = wide ? 'Cari di Indonesia' : 'Cari di seluruh dunia';
      status.textContent =
        'Pencarian luar belum tersedia. Pilih hasil lokal atau coba lagi.';
    } finally {
      if (request === task) request = undefined;
    }
  }
  const url = new URL(location.href);
  if (url.searchParams.has('cari')) {
    input.value = url.searchParams.get('cari')!.slice(0, 90);
    url.searchParams.delete('cari');
    history.replaceState(history.state, '', url);
    input.focus();
    if (input.value.trim().length >= 2) void search();
  }
  document.addEventListener('pointerdown', (e) => {
    if (!results.hidden && !form.contains(e.target as Node)) close();
  });
  form.addEventListener('focusout', (e) => {
    if (e.relatedTarget instanceof Node && !form.contains(e.relatedTarget))
      close();
  });
  map.on('idle', () => {
    if (!results.hidden && document.activeElement === input) {
      refreshIndex();
      if (!request && !external.length) render();
    }
  });
  // Batasi pemeriksaan kursor ke label, tanpa menyalin seluruh gaya peta saat mouse bergerak.
  let labelLayers: string[] = [];
  map.on('style.load', () => {
    labelLayers = map
      .getStyle()
      .layers.filter((l) => l.type === 'symbol' && l.layout?.['text-field'])
      .map((l) => l.id);
  });
  function labelAt(e: MapMouseEvent) {
    if (!labelLayers.length || !map.getLayer(labelLayers[0])) return;
    return map
      .queryRenderedFeatures(e.point, { layers: labelLayers })
      .find((f) => {
        const p = f.properties;
        return (
          p.name || p['name:id'] || p['name:latin'] || p['name:en'] || p.ref
        );
      });
  }
  map.on('click', (e) => {
    if ($('#area-preview:not([hidden])')) return;
    const label = labelAt(e);
    const hit =
      label && identify(label, [e.lngLat.lng, e.lngLat.lat], label.sourceLayer);
    if (hit) show(hit);
    else hidePanel();
  });
  map.on('mousemove', (e) => {
    if (!map.isMoving())
      map.getCanvas().style.cursor = labelAt(e) ? 'pointer' : '';
  });
  function clearPoint() {
    marker?.remove();
    marker = undefined;
    input.value = '';
    external = [];
    wide = false;
  }
  document.addEventListener('circle:pin-closed', clearPoint);
  document.addEventListener('circle:pin-open', () => {
    if ($('#map-detail')?.dataset.key !== 'lookup') clearPoint();
  });
}
