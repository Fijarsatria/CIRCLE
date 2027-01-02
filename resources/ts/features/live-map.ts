import { type Map as GLMap, type Marker } from 'maplibre-gl';
import { api, RequestError } from '../http';
import { $, $$, escapeHtml as esc, parseDate, toast, userId } from '../ui';
import {
  pin,
  center,
  hidePanel,
  showPanel,
  line,
  clearLine,
  distance,
  motion,
  type Point,
} from './map-tools';

type Position = {
  user_id: number;
  name: string;
  avatar_url: string | null;
  circle_name: string;
  latitude: number;
  longitude: number;
  observed_at: string;
  expires_at: string;
  accuracy: number;
  speed: number | null;
  stationary: number | null;
  distance: number;
  average_speed: number | null;
  duration_seconds: number;
  trail: [number, number, number][];
};
type LivePin = {
  marker: Marker;
  row: Position;
  point: Point;
  frame: number;
  groups: string[];
};
export function mountLivePeople(map: GLMap) {
  const list = $('#map-live-people')!,
    count = $('#map-live-count')!,
    empty = $('#map-live-empty')!;
  const contacts: {
    id: number;
    name: string;
    avatar_url: string | null;
    friend: boolean;
  }[] = JSON.parse($('#circle-contacts')!.textContent!);
  const friends = new Set(contacts.filter((p) => p.friend).map((p) => p.id));
  const pins = new Map<number, LivePin>();
  let selected = 0,
    requested = Number(new URLSearchParams(location.search).get('person'));
  let pending: AbortController | null = null;
  let disconnected = false;
  let source: EventSource | null = null;
  const duration = (seconds: number) =>
    seconds < 60 ? 'kurang dari semenit' : Math.floor(seconds / 60) + ' menit';
  function state(r: Position) {
    const elapsed = (Date.now() - parseDate(r.observed_at).getTime()) / 1000;
    if (disconnected || elapsed > 30) return 'Sinyal tertunda';
    if (r.stationary && Date.now() / 1000 - r.stationary >= 30)
      return 'Diam · ' + duration(Date.now() / 1000 - r.stationary);
    return r.speed === null
      ? 'GPS aktif'
      : (r.speed > 3 ? 'Bergerak · ' : '') + r.speed + ' km/jam';
  }
  function details() {
    const item = pins.get(selected);
    if (!item) return;
    const r = item.row;
    const body = document.createElement('article');
    body.className = 'journey-card';
    const trail = r.trail.map(([x, y]) => [x, y] as Point);
    body.innerHTML = `<span class="relation">Lokasi live</span><h2>${esc(r.name)}</h2><p>${esc(item.groups.join(' · '))}</p>
    <strong>${esc(state(r))}</strong><div class="ride-stats"><div>Kecepatan<b>${r.speed ?? '—'} km/jam</b></div><div>Jarak sesi<b>${(r.distance / 1000).toFixed(2)} km</b></div>
    <div>Rata-rata<b>${r.average_speed?.toLocaleString('id-ID') ?? '—'} km/jam</b></div>
    <div>Durasi sesi<b>${Math.floor(r.duration_seconds / 60)} mnt ${r.duration_seconds % 60} dtk</b></div></div>
    <p>Rata-rata termasuk waktu berhenti. Sesi baru dimulai jika GPS terputus lebih dari 35 detik atau kurang akurat.</p>
    <p>Akurasi ±${r.accuracy} m · ${parseDate(r.observed_at).toLocaleTimeString('id-ID')}</p>
    <h4>Jejak terbaru</h4><p>${r.trail.length > 1 ? 'Garis pada peta menunjukkan jejak hingga 30 menit.' : 'Menunggu perpindahan yang terukur.'}</p>
    ${r.trail
      .filter((_, i) => i === 0 || i === r.trail.length - 1)
      .map(
        ([x, y, t]) =>
          `<button class="text-link" data-jump="${x},${y}">${new Date(t * 1000).toLocaleTimeString('id-ID')} · ${y.toFixed(4)}, ${x.toFixed(4)}</button>`,
      )
      .join('')}`;
    if (selected !== userId)
      body.innerHTML +=
        '<a class="text-link" href="/moments?author=' +
        selected +
        '">Lihat momen</a>';
    for (const button of $$('[data-jump]', body))
      button.onclick = () =>
        center(map, button.dataset.jump!.split(',').map(Number) as Point);
    if ($('#map-detail')?.dataset.key === 'live-' + selected)
      $('#detail-body')!.replaceChildren(body);
    else showPanel(body, 'live-' + selected);
    if (trail.length > 1) line(map, 'trail', trail);
    else clearLine(map, 'trail');
  }
  function show(id: number) {
    const item = pins.get(id);
    if (!item) return;
    selected = id;
    details();
    center(map, item.point);
    $<HTMLDetailsElement>('#live-members')!.open = false;
  }
  function deselect() {
    selected = 0;
    clearLine(map, 'trail');
  }
  document.addEventListener('circle:pin-closed', deselect);
  document.addEventListener('circle:pin-open', () => {
    if (!$('#map-detail')!.dataset.key?.startsWith('live-')) deselect();
  });
  map.on('style.load', details);
  function move(item: LivePin, to: Point) {
    const old = item.marker.getLngLat(),
      from: Point = [old.lng, old.lat];
    const meters = distance(from, to);
    cancelAnimationFrame(item.frame);
    item.point = to;
    if (
      meters >= 2 &&
      selected === item.row.user_id &&
      !$('#route-bar:not([hidden])')
    )
      center(map, to, 16);
    if (!motion() || meters < 1 || meters > 800) {
      item.marker.setLngLat(to);
      return;
    }
    const begin = performance.now();
    const tick = (time: number) => {
      const t = Math.min(1, (time - begin) / 1800);
      const k = t * t * (3 - 2 * t);
      item.marker.setLngLat([
        from[0] + (to[0] - from[0]) * k,
        from[1] + (to[1] - from[1]) * k,
      ]);
      if (t < 1) item.frame = requestAnimationFrame(tick);
    };
    item.frame = requestAnimationFrame(tick);
  }
  function remove(id: number) {
    const item = pins.get(id)!;
    cancelAnimationFrame(item.frame);
    item.marker.remove();
    pins.delete(id);
    if (selected === id) hidePanel('live-' + id);
  }
  const menu = $<HTMLDetailsElement>('#live-members')!;
  // Daftar ini tidak meminta izin GPS atau memulai sesi berbagi.
  const wideMap = matchMedia('(min-width: 1150px) and (min-height: 680px)');
  menu.open = wideMap.matches;
  wideMap.addEventListener('change', () => (menu.open = wideMap.matches));
  $('#hide-members')!.onclick = () => (menu.open = false);
  document.addEventListener('pointerdown', (event) => {
    if (
      !menu.contains(event.target as Node) &&
      (!wideMap.matches ||
        (event.target as Element).closest('.atlas-head, .map-actions'))
    ) {
      menu.open = false;
    }
  });
  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') menu.open = false;
  });
  function drawList() {
    const rows = [...pins.values()].map((p) => ({
      id: p.row.user_id,
      name: p.row.name,
      avatar_url: p.row.avatar_url,
      friend: friends.has(p.row.user_id),
    }));
    for (const p of contacts) if (!pins.has(p.id)) rows.push(p);
    count.textContent = disconnected
      ? 'Terputus'
      : pins.size
        ? pins.size + ' aktif'
        : 'Kontak';
    count
      .closest('summary')
      ?.classList.toggle('offline', disconnected || !pins.size);
    empty.hidden = !!rows.length;
    empty.textContent = 'Belum ada teman atau anggota Circle.';
    const html = rows
      .map((p) => {
        const r = pins.get(p.id)?.row;
        const face = p.avatar_url
          ? `<img src="${esc(p.avatar_url)}" alt="" data-avatar-image>`
          : esc(p.name.slice(0, 1));
        const status = r
          ? state(r)
          : disconnected
            ? 'Status belum tersedia'
            : 'Tidak berbagi lokasi';
        const distanceLabel =
          r && !disconnected
            ? (r.distance / 1000).toLocaleString('id-ID', {
                maximumFractionDigits: 2,
              }) + ' km'
            : '';
        const content = `<span class="contact-face">${face}</span><span><b>${esc(p.name)}</b><small>${esc(status)}</small></span>`;
        if (r)
          return `<button type="button" data-watch="${p.id}">${content}<em>${distanceLabel}</em></button>`;
        return p.friend
          ? `<a href="/chat?with=${p.id}">${content}<em>Chat</em></a>`
          : `<div>${content}</div>`;
      })
      .join('');
    if (list.innerHTML !== html) list.innerHTML = html;
  }
  list.onclick = (e) => {
    const button = (e.target as Element).closest<HTMLElement>('[data-watch]');
    if (button) {
      menu.open = false;
      show(Number(button.dataset.watch));
    }
  };
  function sync(rows: Position[]) {
    disconnected = false;
    const seen = new Set<number>();
    for (const row of rows) {
      if (parseDate(row.expires_at).getTime() <= Date.now()) continue;
      const id = row.user_id;
      if (seen.has(id)) {
        pins.get(id)?.groups.push(row.circle_name);
        continue;
      }
      seen.add(id);
      const point: Point = [Number(row.longitude), Number(row.latitude)];
      let item = pins.get(id);
      if (!item) {
        const pic = row.avatar_url
          ? `<img data-avatar-image alt="" src="${esc(row.avatar_url)}">`
          : '';
        const marker = pin(
          map,
          point,
          'live-dot',
          row.name,
          `<span>${esc(row.name[0])}${pic}</span><small></small>`,
          () => show(id),
        );
        item = { marker, row, point, frame: 0, groups: [] };
        pins.set(id, item);
      }
      if (item.point[0] !== point[0] || item.point[1] !== point[1])
        move(item, point);
      item.row = row;
      item.groups = [row.circle_name];
      $('small', item.marker.getElement())!.textContent =
        (id === userId ? 'Saya' : row.name.split(' ')[0]) +
        (row.speed === null ? '' : ' · ' + row.speed + ' km/jam');
    }
    for (const id of pins.keys()) if (!seen.has(id)) remove(id);
    drawList();
    details();
    if (requested) {
      if (pins.has(requested)) show(requested);
      else toast('Anggota ini sedang tidak berbagi lokasi.');
      requested = 0;
    }
  }
  // Respons polling lama tidak boleh mengembalikan pin yang sudah dicabut lewat SSE.
  function cancelRefresh() {
    pending?.abort();
    pending = null;
  }
  async function refresh() {
    if (pending || document.hidden) return;
    const request = new AbortController();
    pending = request;
    const timeout = window.setTimeout(() => request.abort(), 10000);
    try {
      const rows = await api<Position[]>(
        '/api/locations',
        'GET',
        undefined,
        request.signal,
      );
      if (pending === request && !document.hidden) sync(rows);
    } catch (error) {
      if (pending !== request) return;
      if (error instanceof RequestError && [401, 403].includes(error.status))
        sync([]);
      disconnected = true;
      drawList();
    } finally {
      clearTimeout(timeout);
      if (pending === request) pending = null;
    }
  }
  function connect() {
    if (document.hidden) return;
    void refresh();
    if (!window.EventSource || source) return;
    const stream = new EventSource('/api/locations/stream');
    source = stream;
    stream.onmessage = (e) => {
      if (source !== stream || document.hidden) return;
      cancelRefresh();
      sync(JSON.parse(e.data));
    };
    stream.addEventListener('revoked', () => {
      if (source === stream) pause();
    });
    stream.onerror = () => {
      if (source !== stream) return;
      stream.close();
      source = null;
      void refresh();
    };
  }
  function pause() {
    cancelRefresh();
    source?.close();
    source = null;
    sync([]);
  }
  document.addEventListener('circle:location', () => {
    cancelRefresh();
    void refresh();
  });
  window.addEventListener('pagehide', pause);
  window.addEventListener('pageshow', connect);
  document.addEventListener('visibilitychange', () =>
    document.hidden ? pause() : connect(),
  );
  setInterval(() => {
    if (document.hidden) return;
    for (const [id, p] of pins)
      if (parseDate(p.row.expires_at).getTime() <= Date.now()) remove(id);
    drawList();
    details();
    if (!source) void refresh();
  }, 3000);
  connect();
  return pins;
}
