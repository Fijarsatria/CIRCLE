import L from 'leaflet';
import { api } from '../http';
import { iconify } from '../icons';
import { $, escapeHtml, onActions, parseDate, userId } from '../ui';

export type CircleBadge = {
  id: number;
  name: string;
  initials: string;
  color: string;
};
type Position = {
  user_id: number;
  name: string;
  circle_badge: CircleBadge;
  avatar_url: string | null;
  latitude: number | string;
  longitude: number | string;
  accuracy: number;
  observed_at: string;
  expires_at: string;
};
type Sample = { point: L.LatLng; time: number };
type Pin = {
  marker: L.Marker;
  popup: HTMLElement;
  trail: L.Polyline;
  samples: Sample[];
  row: Position;
  frame: number;
  moving: boolean;
};

export function badgeMarkup(badge: CircleBadge) {
  return `<span class="circle-chip" style="--circle-color:${escapeHtml(badge.color)}"><span aria-hidden="true">${escapeHtml(badge.initials)}</span>${escapeHtml(badge.name)}</span>`;
}

function markerIcon(row: Position) {
  const label = escapeHtml([...row.name][0]);
  const image = row.avatar_url
    ? `<img data-avatar-image src="${escapeHtml(row.avatar_url)}" alt="" width="44" height="44">`
    : '';
  return L.divIcon({
    className: 'live-map-icon',
    html: `<span class="live-marker-face" style="--circle-color:${escapeHtml(row.circle_badge.color)}">${label}${image}</span>
      <span class="live-marker-badge" style="--circle-color:${escapeHtml(row.circle_badge.color)}" aria-hidden="true">${escapeHtml(row.circle_badge.initials)}</span>`,
    iconSize: [49, 55],
    iconAnchor: [24, 27],
    popupAnchor: [0, -30],
  });
}

function sameBadge(a: Position, b: Position) {
  return (
    a.circle_badge.id === b.circle_badge.id &&
    a.circle_badge.name === b.circle_badge.name &&
    a.circle_badge.color === b.circle_badge.color
  );
}

export function mountLivePeople(
  map: L.Map,
  onFirstSelf: (point: L.LatLng) => void,
) {
  const peopleLayer = L.layerGroup().addTo(map);
  const list = $('#map-live-people')!;
  const counter = $('#map-live-count')!;
  const empty = $('#map-live-empty')!;
  const followPill = $('#map-follow')!;
  const reduceMotion = matchMedia('(prefers-reduced-motion: reduce)');
  const timeFormat = new Intl.DateTimeFormat('id-ID', {
    hour: '2-digit',
    minute: '2-digit',
    second: '2-digit',
  });
  const pins = new Map<number, Pin>();
  let following: number | null = null;
  let firstOwnPosition = true;
  let listKey = '';
  let source: EventSource | null = null;
  let streamUnavailable = false;
  let lastSignal = 0;
  let lastPoll = 0;
  let inFlight: AbortController | null = null;

  function showStatus(label: string, message = label) {
    if (counter.textContent !== label) counter.textContent = label;
    if (empty.textContent !== message) empty.textContent = message;
    empty.hidden = Boolean(pins.size);
  }

  function move(pin: Pin, point: L.LatLng) {
    cancelAnimationFrame(pin.frame);
    const from = pin.marker.getLatLng();
    const distance = map.distance(from, point);
    if (
      reduceMotion.matches ||
      distance < 1 ||
      distance > 1200 ||
      Math.abs(point.lng - from.lng) > 180
    ) {
      pin.marker.setLatLng(point);
      return;
    }
    const start = performance.now();
    const frame = (now: number) => {
      const t = Math.min((now - start) / 520, 1);
      const p = 1 - (1 - t) ** 2;
      pin.marker.setLatLng([
        from.lat + (point.lat - from.lat) * p,
        from.lng + (point.lng - from.lng) * p,
      ]);
      if (t < 1) pin.frame = requestAnimationFrame(frame);
    };
    pin.frame = requestAnimationFrame(frame);
  }

  function rememberPoint(pin: Pin, row: Position, point: L.LatLng) {
    const time = parseDate(row.observed_at).getTime();
    if (
      Math.abs((pin.samples.at(-1)?.point.lng ?? point.lng) - point.lng) > 180
    )
      pin.samples = [];
    const earlier = pin.samples.at(-1);
    const distance = earlier ? map.distance(earlier.point, point) : 0;
    const meaningfulChange =
      distance >= Math.max(5, Math.min(row.accuracy * 0.65, 26));
    if (earlier && time <= earlier.time) return;
    pin.moving =
      meaningfulChange &&
      Boolean(
        earlier && time - parseDate(pin.row.observed_at).getTime() < 18000,
      );
    pin.samples = pin.samples.filter((sample) => time - sample.time < 60000);
    if (!earlier || meaningfulChange || !pin.samples.length) {
      pin.samples.push({ point, time });
      pin.samples = pin.samples.slice(-24);
    }
    pin.trail.setLatLngs(pin.samples.map((sample) => sample.point));
  }

  function updatePopup(pin: Pin) {
    const row = pin.row;
    const status = pin.moving ? 'Bergerak' : 'Posisi terkini';
    $('.live-popup-meta', pin.popup)!.textContent =
      `${status} · akurasi ±${Math.round(row.accuracy)} m`;
    $('.live-popup-time', pin.popup)!.textContent =
      `Diperbarui ${timeFormat.format(parseDate(row.observed_at))}`;
    const follow = $<HTMLButtonElement>(
      '[data-action="follow-person"]',
      pin.popup,
    )!;
    follow.textContent =
      following === row.user_id ? 'Berhenti mengikuti' : 'Ikuti pergerakan';
    follow.setAttribute('aria-pressed', String(following === row.user_id));
  }

  function updateList() {
    const rows = [...pins.values()]
      .map((pin) => pin.row)
      .sort((a, b) => a.name.localeCompare(b.name, 'id'));
    const key = JSON.stringify(
      rows.map((row) => [
        row.user_id,
        row.name,
        row.circle_badge,
        row.avatar_url,
      ]),
    );
    if (key === listKey) return;
    listKey = key;
    list.innerHTML = rows
      .map(
        (
          row,
        ) => `<button type="button" class="map-member-row" data-action="focus-person" data-id="${row.user_id}">
      <span class="avatar small" style="--circle-color:${escapeHtml(row.circle_badge.color)}" aria-hidden="true">${escapeHtml([...row.name][0])}${row.avatar_url ? `<img data-avatar-image src="${escapeHtml(row.avatar_url)}" alt="" width="34" height="34">` : ''}</span>
      <span><strong>${escapeHtml(row.name)}${row.user_id === userId ? ' (kamu)' : ''}</strong><small>${escapeHtml(row.circle_badge.name)}</small></span>
      <i data-lucide="chevron-right" aria-hidden="true"></i>
    </button>`,
      )
      .join('');
    iconify();
  }

  function unfollow() {
    const pin = following !== null ? pins.get(following) : undefined;
    following = null;
    followPill.hidden = true;
    if (!pin) return;
    pin.trail.remove();
    updatePopup(pin);
  }

  function remove(id: number, pin: Pin) {
    if (following === id) unfollow();
    cancelAnimationFrame(pin.frame);
    peopleLayer.removeLayer(pin.marker);
    pin.trail.remove();
    pins.delete(id);
  }

  function clear() {
    for (const [id, pin] of pins) remove(id, pin);
    updateList();
  }

  function render(rows: Position[]) {
    const shown = new Set<number>();
    for (const row of rows) {
      const id = row.user_id;
      if (shown.has(id) || parseDate(row.expires_at).getTime() <= Date.now())
        continue;
      shown.add(id);
      const point = L.latLng(Number(row.latitude), Number(row.longitude));
      let pin = pins.get(id);
      if (
        !pin ||
        !sameBadge(pin.row, row) ||
        pin.row.avatar_url !== row.avatar_url ||
        pin.row.name !== row.name
      ) {
        if (pin) remove(id, pin);
        const popup = document.createElement('div');
        popup.className = 'map-popup';
        popup.innerHTML = `<strong>${escapeHtml(row.name)}${id === userId ? ' (kamu)' : ''}</strong>
          ${badgeMarkup(row.circle_badge)}<p class="live-popup-meta"></p><small class="live-popup-time"></small>
          <button type="button" class="btn-light small-btn" data-action="follow-person" data-id="${id}">Ikuti pergerakan</button>`;
        const marker = L.marker(point, {
          icon: markerIcon(row),
          title: `Lokasi live ${row.name} · ${row.circle_badge.name}`,
          zIndexOffset: 600,
        })
          .bindPopup(popup, {
            autoPanPaddingTopLeft: [35, 153],
            autoPanPaddingBottomRight: [35, 148],
          })
          .addTo(peopleLayer);
        const trail = L.polyline([], {
          color: row.circle_badge.color,
          weight: 4,
          dashArray: '5 8',
          opacity: 0.85,
          interactive: false,
          className: 'live-trail',
        });
        pin = {
          marker,
          popup,
          trail,
          samples: [],
          row,
          frame: 0,
          moving: false,
        };
        pins.set(id, pin);
      }
      if (pin.row.observed_at !== row.observed_at || !pin.samples.length) {
        rememberPoint(pin, row, point);
        move(pin, point);
        if (following === id) map.panTo(point, { animate: false });
      }
      pin.row = row;
      updatePopup(pin);
      if (firstOwnPosition && id === userId) {
        firstOwnPosition = false;
        onFirstSelf(point);
      }
    }
    for (const [id, pin] of pins) if (!shown.has(id)) remove(id, pin);
    updateList();
    showStatus(
      `${pins.size} live`,
      pins.size ? '' : 'Belum ada anggota yang sedang berbagi.',
    );
  }

  function canReceive() {
    return !document.hidden && map.getContainer().isConnected;
  }

  function abortPoll() {
    inFlight?.abort();
    inFlight = null;
  }

  async function poll() {
    if (
      !canReceive() ||
      !navigator.onLine ||
      inFlight ||
      Date.now() - lastSignal < 6500
    )
      return;
    const controller = new AbortController();
    inFlight = controller;
    lastPoll = Date.now();
    const timeout = window.setTimeout(() => controller.abort(), 5500);
    try {
      const rows = await api<Position[]>(
        '/api/locations',
        'GET',
        undefined,
        controller.signal,
      );
      if (canReceive() && inFlight === controller) render(rows);
    } catch {
      if (canReceive() && inFlight === controller) {
        clear();
        showStatus(
          'Live terputus',
          'Mencoba menyambungkan kembali lokasi live.',
        );
      }
    } finally {
      window.clearTimeout(timeout);
      if (inFlight === controller) inFlight = null;
    }
  }

  function connect() {
    if (!canReceive() || !navigator.onLine) return;
    void poll();
    if (source || streamUnavailable || !('EventSource' in window)) return;
    const connection = new EventSource('/api/locations/stream');
    source = connection;
    connection.addEventListener('message', (event: MessageEvent<string>) => {
      if (source !== connection || !canReceive()) return;
      lastSignal = Date.now();
      abortPoll();
      render(JSON.parse(event.data) as Position[]);
    });
    connection.addEventListener('heartbeat', () => {
      if (source === connection) lastSignal = Date.now();
    });
    connection.addEventListener('revoked', () => {
      if (source !== connection) return;
      disconnect();
      streamUnavailable = true;
      showStatus('Live terputus', 'Masuk kembali untuk melihat lokasi live.');
    });
    connection.addEventListener('error', () => {
      if (source !== connection) return;
      lastSignal = 0;
      if (connection.readyState === EventSource.CLOSED) {
        streamUnavailable = true;
        source = null;
      }
      if (Date.now() - lastPoll >= 2400) void poll();
    });
  }

  function disconnect() {
    abortPoll();
    source?.close();
    source = null;
    lastSignal = 0;
    clear();
  }

  onActions({
    'focus-person'(_button, id) {
      const pin = pins.get(id);
      if (!pin) return;
      unfollow();
      $<HTMLDetailsElement>('#live-members')!.open = false;
      map.setView(pin.marker.getLatLng(), Math.max(16, map.getZoom()), {
        animate: false,
      });
      pin.marker.openPopup();
    },
    'follow-person'(_button, id) {
      const pin = pins.get(id);
      if (!pin) return;
      const alreadyFollowing = following === id;
      unfollow();
      if (alreadyFollowing) return;
      following = id;
      $('#map-follow-name')!.textContent = `Mengikuti ${pin.row.name}`;
      followPill.hidden = false;
      pin.trail.addTo(map);
      pin.marker.closePopup();
      map.setView(pin.marker.getLatLng(), Math.max(18, map.getZoom()), {
        animate: false,
      });
      updatePopup(pin);
    },
    'unfollow-person': unfollow,
  });

  map.on('dragstart', unfollow);
  document.addEventListener('circle:location', () => void poll());
  document.addEventListener('circle:page-changed', () => {
    if (canReceive()) connect();
    else disconnect();
  });
  document.addEventListener('visibilitychange', () => {
    if (document.hidden) disconnect();
    else connect();
  });
  window.addEventListener('pagehide', disconnect);
  window.addEventListener('pageshow', connect);
  window.addEventListener('online', connect);
  window.addEventListener('offline', () => {
    disconnect();
    showStatus('Live terputus', 'Pembaruan dilanjutkan saat koneksi kembali.');
  });
  window.setInterval(() => {
    if (!canReceive()) return;
    const now = Date.now();
    const rows = [...pins.values()].map((pin) => pin.row);
    if (rows.some((row) => parseDate(row.expires_at).getTime() <= now))
      render(rows);
    if (now - lastPoll >= 2400) void poll();
  }, 1200);
  connect();

  return {
    unfollow,
    getBounds: () =>
      L.featureGroup(peopleLayer.getLayers() as L.Marker[]).getBounds(),
  };
}
