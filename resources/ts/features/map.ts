import workerUrl from 'maplibre-gl/dist/maplibre-gl-worker.mjs?worker&url';
import {
  Map as GLMap,
  setWorkerUrl,
  LngLatBounds,
  type Marker,
} from 'maplibre-gl';
import {
  $,
  $$,
  escapeHtml as esc,
  onActions,
  openDialog,
  toast,
  userId,
} from '../ui';
import { iconify } from '../icons';
import { api } from '../http';
import { mountLivePeople } from './live-map';
import { readPosition } from './location';
import { mountStories, type MapMoment } from './stories';
import { applyStyleTheme } from '../theme';
import { layerOptions } from './layer-options';
import { mountMapSearch } from './map-search';
import { mountVenues } from './venues';
import { mountDirections } from './directions';
import {
  showPanel,
  hidePanel,
  center,
  pin,
  motion,
  type Point,
} from './map-tools';

const host = $('#social-map')!;
const feedback = $('#map-feedback')!;
const key = host.dataset.mapKey;
const params = new URLSearchParams(location.search);
const styles = ['light', 'dark', 'basic', 'satellite'];
let theme =
  document.documentElement.dataset.theme === 'dark' ? 'dark' : 'light';
try {
  const saved = localStorage.getItem('circle.style');
  if (saved && styles.includes(saved)) theme = saved;
} catch {}
const styleURL = () =>
  theme === 'satellite'
    ? 'https://basemap.mapid.io/styles/satellite/style.json'
    : '/basemap/' + theme + '.json';
// Momen tetap dapat dibuka jika perangkat tidak mendukung WebGL.
const moments: MapMoment[] = JSON.parse($('#map-moments')!.textContent!);
const entries = moments.map((m) => ({
  hidden: false,
  m,
  story: $('[data-action="focus-moment"][data-id="' + m.id + '"]'),
  open: (): void => toast('Peta belum tersedia.'),
}));
mountStories(entries);

function boot() {
  setWorkerUrl(workerUrl);
  const map = new GLMap({
    container: host,
    center: [107.614, -6.914],
    zoom: 14.9,
    minZoom: 3,
    maxZoom: 20,
    maxPitch: 0,
    touchPitch: false,
    dragRotate: false,
    style: styleURL(),
    transformRequest(url) {
      const request = new URL(url, location.href);
      if (
        key &&
        request.origin === 'https://basemap.mapid.io' &&
        !request.searchParams.has('key')
      ) {
        request.searchParams.set('key', key);
        return { url: request.href };
      }
      return { url };
    },
    attributionControl: {
      customAttribution: '© <a href="https://mapid.io">MAPID</a>',
    },
  });
  // Beri ruang untuk kontrol saat layar sempit tanpa menghilangkan akses kredit.
  function resize() {
    map.resize();
    const credit = host.querySelector('details.maplibregl-ctrl-attrib');
    if (host.clientWidth <= 640)
      credit?.classList.remove('maplibregl-compact-show');
  }
  new ResizeObserver(resize).observe(host);
  map.once('load', resize);
  map.on('styleimagemissing', ({ id }) => {
    // Beberapa gaya MAPID tidak menyediakan semua simbol POI dalam sprite.
    if (!id || map.hasImage(id)) return;
    const pixels = new Uint8Array(12 * 12 * 4);
    for (let y = 0; y < 12; y++)
      for (let x = 0; x < 12; x++) {
        const r = Math.hypot(x - 5.5, y - 5.5);
        if (r < 5)
          pixels.set(
            r < 3.6 ? [118, 105, 140, 200] : [255, 255, 255, 230],
            (y * 12 + x) * 4,
          );
      }
    map.addImage(
      id,
      { width: 12, height: 12, data: pixels },
      { pixelRatio: 2 },
    );
  });
  const tilt = $('#tilt-map')!;
  let three = false;
  let styleReady = false;
  map.touchZoomRotate.disableRotation();
  function buildings() {
    const style = map.getStyle();
    if (!style?.sources) return;
    // Gaya Jalan juga membawa ekstrusi bawaan. Satu-satunya sumber 3D harus sakelar pengguna.
    for (const layer of style.layers)
      if (layer.type === 'fill-extrusion') map.removeLayer(layer.id);
    if (map.getTerrain()) map.setTerrain(null);
    if (!three) return;
    if (!map.getSource('mapidtiles'))
      map.addSource('mapidtiles', {
        type: 'vector',
        tiles: ['https://basemap.mapid.io/data/mapidtiles/{z}/{x}/{y}.pbf'],
        maxzoom: 14,
      });
    map.addLayer(
      {
        id: 'circle-buildings',
        type: 'fill-extrusion',
        source: 'mapidtiles',
        'source-layer': 'building',
        minzoom: 14,
        paint: {
          'fill-extrusion-height': ['coalesce', ['get', 'render_height'], 6],
          'fill-extrusion-base': ['coalesce', ['get', 'render_min_height'], 0],
          'fill-extrusion-color': theme === 'dark' ? '#55505f' : '#e1d8ea',
          'fill-extrusion-opacity': theme === 'satellite' ? 0.56 : 0.84,
        },
      },
      style.layers.find((l) => l.type === 'symbol')?.id,
    );
  }
  function reflectTilt() {
    host.dataset.dimension = three ? '3' : '2';
    tilt.textContent = three ? '2D' : '3D';
    tilt.setAttribute('aria-pressed', String(three));
    tilt.title = three ? 'Kembali ke 2D' : 'Mode 3D';
    tilt.setAttribute('aria-label', tilt.title);
    for (const el of $$('button[data-dimension]'))
      el.setAttribute(
        'aria-pressed',
        String(el.dataset.dimension === host.dataset.dimension),
      );
  }
  function switchDimension(value: boolean) {
    if (three === value) return;
    three = value;
    reflectTilt();
    map.stop();
    if (three) map.setMaxPitch(70);
    if (styleReady) buildings();
    map.easeTo({
      pitch: three ? 56 : 0,
      bearing: three ? -23 : 0,
      zoom: three ? Math.max(16, map.getZoom()) : map.getZoom(),
      duration: motion() ? 640 : 0,
    });
    if (!three) {
      const flat = () => {
        if (!three) map.setMaxPitch(0);
      };
      if (map.isMoving()) map.once('moveend', flat);
      else flat();
    }
  }
  tilt.onclick = () => switchDimension(!three);
  for (const el of $$('button[data-dimension]'))
    el.onclick = () => switchDimension(el.dataset.dimension === '3');
  map.on('style.load', () => {
    styleReady = true;
    buildings();
  });
  layerOptions(map);
  reflectTilt();
  map.on('error', (event) => {
    if (
      !map.isStyleLoaded() &&
      /failed to fetch|networkerror|404/i.test(event.error.message)
    ) {
      feedback.hidden = false;
      feedback.textContent =
        'Peta dasar belum bisa dimuat. Periksa internet atau pilih lapisan lain.';
    }
    if (/401|403|unauthori/i.test(event.error.message)) {
      feedback.hidden = false;
      feedback.textContent =
        'MAPID menolak akses. Periksa izin domain untuk kunci peta.';
    }
  });
  map.on('idle', () => {
    if (map.areTilesLoaded() && map.isStyleLoaded()) feedback.hidden = true;
  });
  const buttons = $$('[data-style]');
  function highlight() {
    applyStyleTheme(theme);
    host.dataset.styleName = theme;
    buttons.forEach((button) =>
      button.setAttribute(
        'aria-pressed',
        String(button.dataset.style === theme),
      ),
    );
  }
  for (const button of buttons)
    button.onclick = () => {
      if (theme === button.dataset.style) return;
      theme = button.dataset.style!;
      try {
        localStorage.setItem('circle.style', theme);
      } catch {}
      highlight();

      styleReady = false;
      map.setStyle(styleURL(), { diff: false });
    };
  highlight();
  document.addEventListener('circle:map-style', (event) => {
    const style = (event as CustomEvent).detail;
    if (styles.includes(style) && style !== theme) {
      theme = style;
      highlight();
      styleReady = false;
      map.setStyle(styleURL(), { diff: false });
    }
  });
  if (params.has('layers')) {
    openDialog('basemaps');
    const cleanUrl = new URL(location.href);
    cleanUrl.searchParams.delete('layers');
    history.replaceState(history.state, '', cleanUrl);
  }
  const route = mountDirections(map);
  const venues = mountVenues(map, route);
  const live = userId ? mountLivePeople(map) : null;
  const controls = $<HTMLFormElement>('#filter-options')!;
  $('.close-detail')!.onclick = () => hidePanel();
  mountMapSearch(map, venues, route);
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && !$('dialog[open]')) hidePanel();
  });
  document.addEventListener('circle:pin-closed', () => {
    $$('[data-action="focus-moment"]').forEach((button) =>
      button.setAttribute('aria-pressed', 'false'),
    );
  });
  const pins = entries.map((entry) => {
    const { m, story } = entry;
    const point: Point = [+m.longitude, +m.latitude];

    const thumb =
      m.media_type === 'video'
        ? '<i data-lucide="play"></i>'
        : '<img alt="" src="' + esc(m.media_url) + '">';
    const marker = pin(
      map,
      point,
      'moment-pin',
      m.name + ' · ' + m.audience_label,
      thumb +
        '<span class="audience-dot"><i data-lucide="' +
        m.audience_icon +
        '"></i></span>',
      open,
    );
    if (m.venue_id) marker.setOffset([31, -24]);
    function open() {
      if (m.expires_at <= Date.now()) {
        toast('Momen sudah berakhir.');
        return;
      }
      const card = $<HTMLTemplateElement>(
        '#pin-card-' + m.id,
      )!.content.firstElementChild!.cloneNode(true) as HTMLElement;
      const video = $<HTMLVideoElement>('video', card);
      if (video) video.src = m.media_url;
      showPanel(card, 'moment-' + m.id);
      center(map, point);
      for (const el of $$('[data-action="focus-moment"]'))
        el.setAttribute('aria-pressed', String(el === story));
    }

    entry.open = open;
    return { marker, entry, point, open, m };
  });

  function sync() {
    const scopes = $$<HTMLInputElement>('[data-scope]:checked', controls).map(
      (c) => c.value,
    );
    for (const { marker, entry, m } of pins) {
      const hidden = m.expires_at <= Date.now() || !scopes.includes(m.audience);
      entry.hidden = marker.getElement().hidden = hidden;
      if (entry.story) entry.story.hidden = hidden;
      if (hidden) hidePanel('moment-' + m.id);
    }
    venues.arrange();
    $('.atlas-filter')!.classList.toggle(
      'filtered',
      !!$('input:not(:checked)', controls) ||
        !!$<HTMLSelectElement>('select', controls)?.value,
    );
  }
  controls.onchange = sync;
  controls.onreset = () => setTimeout(sync);
  for (const m of moments)
    setTimeout(sync, Math.max(0, m.expires_at - Date.now() + 25));
  window.addEventListener('pageshow', sync);
  sync();
  if (params.has('moment')) {
    const target = pins.find((p) => p.m.id === Number(params.get('moment')));
    if (target) target.open();
    else toast('Momen sudah berakhir atau tidak tersedia.');
  }
  if (params.has('propose') && userId) openDialog('add-venue');
  let self: Marker | undefined;
  let placePoint: Point | undefined;
  function special(
    point: Point,
    name: string,
    note: string,
    kind = 'saved',
    expires?: number,
    chatUser?: number,
  ) {
    placePoint = point;
    const info = document.createElement('div');
    info.className = 'journey-card';
    info.innerHTML =
      '<h2>' +
      esc(name) +
      '</h2><p>' +
      esc(note) +
      '</p><button class="btn-primary">Rute ke sini</button>';
    $('button', info)!.onclick = () => route(point, name);
    if (chatUser)
      info.insertAdjacentHTML(
        'beforeend',
        '<a class="btn-light" href="/chat?with=' +
          Number(chatUser) +
          '">Kirim pesan</a>',
      );
    function open() {
      showPanel(info, 'special');
      center(map, point);
    }
    const marker = pin(
      map,
      point,
      'special-pin ' + kind,
      name,
      kind === 'emergency' ? 'SOS' : '★',
      open,
    );
    open();
    if (expires)
      window.setTimeout(
        () => {
          marker.remove();
          placePoint = undefined;
          $('#route-end')?.click();
          $<HTMLDialogElement>('#route-options')?.close();
          hidePanel('special');
          toast('Masa akses lokasi SOS berakhir.');
        },
        Math.max(0, expires - Date.now()),
      );
  }
  const saved = $('#map-saved-place')?.textContent;
  if (saved) {
    const p = JSON.parse(saved);
    special([+p.longitude, +p.latitude], p.name, p.note);
  }
  if (userId && params.has('signal')) {
    api<{
      name: string;
      latitude: number | null;
      longitude: number;
      expires_at: number;
      can_chat: boolean;
      user_id: number;
    }>('/api/sos/' + Number(params.get('signal')))
      .then((s) => {
        if (s.latitude === null) {
          const info = document.createElement('article');
          info.className = 'journey-card';
          info.innerHTML =
            '<h2>SOS dari ' +
            esc(s.name) +
            '</h2><p>Pengirim meminta bantuan. Lokasi tidak disertakan. Segera hubungi pengirim.</p>' +
            (s.can_chat
              ? '<a class="btn-primary" href="/chat?with=' +
                Number(s.user_id) +
                '">Kirim pesan</a>'
              : '');
          showPanel(info, 'signal');
          return;
        }
        special(
          [+s.longitude, +s.latitude],
          'SOS dari ' + s.name,
          'Posisi saat SOS dikirim. Segera hubungi pengirim.',
          'emergency',
          s.expires_at,
          s.can_chat ? s.user_id : undefined,
        );
      })
      .catch(() => toast('Lokasi SOS tidak tersedia atau sudah berakhir.'));
  }
  onActions({
    'map-zoom-in': () => {
      map.zoomIn();
    },
    'map-zoom-out': () => {
      map.zoomOut();
    },
    recenter() {
      hidePanel();
      const bounds = new LngLatBounds();
      for (const p of pins) if (!p.entry.hidden) bounds.extend(p.point);
      for (const p of venues.places) bounds.extend(p.point);
      live?.forEach((item) => bounds.extend(item.point));
      if (self) bounds.extend(self.getLngLat());
      if (placePoint) bounds.extend(placePoint);
      if (!bounds.isEmpty())
        map.fitBounds(bounds, {
          padding: { top: 113, left: 45, right: 70, bottom: 106 },
          maxZoom: 16,
        });
    },
    async 'locate-me'() {
      try {
        const { coords } = await readPosition();
        const point: Point = [coords.longitude, coords.latitude];
        self?.remove();
        hidePanel();
        const open = () => {
          const body = document.createElement('article');
          body.className = 'journey-card';
          body.innerHTML =
            '<h2>Posisi saya</h2><p>' +
            coords.latitude.toFixed(5) +
            ', ' +
            coords.longitude.toFixed(5) +
            ' · Akurasi ±' +
            Math.round(coords.accuracy) +
            ' m</p><div class="button-row">' +
            (userId
              ? '<button type="button" class="btn-primary" data-mark><i data-lucide="bookmark"></i>Simpan titik</button>'
              : '') +
            '<button class="btn-light" data-action="open-create"><i data-lucide="camera"></i>Buat momen</button></div>';
          const mark = $('[data-mark]', body);
          if (mark)
            mark.onclick = () => {
              const form = $<HTMLFormElement>('#save-place form')!;
              form.reset();
              $<HTMLInputElement>('[name=venue_id]', form)!.value = '';
              $<HTMLInputElement>('[name=latitude]', form)!.value = String(
                coords.latitude,
              );
              $<HTMLInputElement>('[name=longitude]', form)!.value = String(
                coords.longitude,
              );
              $('#place-location-feedback')!.textContent =
                'Posisi dari GPS · akurasi ±' +
                Math.round(coords.accuracy) +
                ' m.';
              openDialog('save-place');
            };
          showPanel(body, 'here');
          center(map, point, 17);
        };
        self = pin(map, point, 'nav-dot', 'Posisi saya', '', open);
        open();
      } catch {
        toast('Periksa izin lokasi di perangkatmu.');
      }
    },
  });
  iconify();
}
try {
  boot();
} catch (error) {
  feedback.hidden = false;
  feedback.textContent =
    'Peta tidak bisa dimuat. Periksa dukungan WebGL dan koneksi.';
  console.error(error instanceof Error ? error.name : 'Peta');
}
