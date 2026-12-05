import L from 'leaflet';
import { api } from '../http';
import { $, $$, escapeHtml, onActions, parseDate, userId } from '../ui';

// PIC Fijar (FR05): gambar pin momen dan lokasi anggota pada lapisan terpisah.
type Moment = {
  id: number;
  user_id: number;
  name: string;
  caption: string;
  image_path: string;
  latitude: number | null;
  longitude: number | null;
  place_name: string | null;
};
type PositionRow = {
  user_id: number;
  name: string;
  latitude: number;
  longitude: number;
  observed_at: string;
  expires_at: string;
};

/* Peta hanya menerima data yang sudah disaring server. Marker momen dan orang berbeda bentuk. */
let map: L.Map | undefined;
let momentLayer: L.LayerGroup | undefined;
let personLayer: L.LayerGroup | undefined;
let filter = 'moments';
let previousPositions = new Map<number, L.Marker>();
let focusPositions = true;
let locationRequest = 0;
const center: L.LatLngTuple = [-6.9732, 107.6325];
const moments: Moment[] = JSON.parse($('#map-moments')?.textContent || '[]');
function drawMoments(rows: Moment[]) {
  if (!map || !momentLayer) return;
  momentLayer.clearLayers();
  for (const m of rows) {
    if (m.latitude === null || m.longitude === null) continue;
    const popup = document.createElement('div');
    popup.className = 'map-popup';
    popup.innerHTML = `<strong>${escapeHtml(m.name)}</strong><p>${escapeHtml(m.caption)}</p><small>${escapeHtml(m.place_name)} · Lokasi posting</small><br><a href="/moments">Lihat momen →</a>`;
    L.marker([Number(m.latitude), Number(m.longitude)], {
      icon: L.divIcon({
        className: 'map-marker',
        html: `<img alt="" src="/media/${m.id}">`,
        iconSize: [45, 45],
        iconAnchor: [22, 45],
      }),
      title: `Momen ${m.name}: ${m.place_name || 'lokasi posting'}`,
    })
      .bindPopup(popup)
      .addTo(momentLayer);
  }
}
if ($('#social-map')) {
  map = L.map('social-map', {
    center,
    zoom: 16,
    zoomControl: false,
    scrollWheelZoom: false,
  });
  momentLayer = L.layerGroup().addTo(map);
  personLayer = L.layerGroup();
  let tileErrors = 0;
  L.control
    .zoom({
      position: 'bottomright',
      zoomInTitle: 'Perbesar peta',
      zoomOutTitle: 'Perkecil peta',
    })
    .addTo(map);
  const tiles = L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution:
      '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
    maxZoom: 19,
  });
  tiles.on('tileerror', () => {
    if (++tileErrors > 3) $('#map-feedback')!.hidden = false;
  });
  tiles.on('tileload', () => {
    tileErrors = 0;
    $('#map-feedback')!.hidden = true;
  });
  tiles.addTo(map);
  new ResizeObserver(() => map?.invalidateSize({ pan: false })).observe(
    $('#social-map')!,
  );
  drawMoments(moments);
  const momentId = Number(new URLSearchParams(location.search).get('moment'));
  const m = moments.find((x) => x.id === momentId);
  if (m && m.latitude !== null && m.longitude !== null)
    map.setView([Number(m.latitude), Number(m.longitude)], 17);
}
async function refreshLocations() {
  if (
    !map?.getContainer().isConnected ||
    !personLayer ||
    !userId ||
    document.hidden
  )
    return;
  const request = ++locationRequest;
  try {
    const rows = await api<PositionRow[]>('/api/locations');
    if (
      request !== locationRequest ||
      !map.getContainer().isConnected ||
      document.hidden ||
      filter !== 'locations'
    )
      return;
    const markers = new Map<number, L.Marker>();
    for (const row of rows) {
      if (markers.has(row.user_id)) continue;
      const popup = document.createElement('div');
      popup.className = 'map-popup';
      popup.innerHTML = `<strong>${escapeHtml(row.name)}</strong><p>Diperbarui ${escapeHtml(parseDate(row.observed_at).toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' }))}</p>`;
      const point = L.latLng(Number(row.latitude), Number(row.longitude));
      const existing = previousPositions.get(row.user_id);
      const marker =
        existing ??
        L.marker(point, {
          icon: L.divIcon({
            className: 'map-avatar',
            html: escapeHtml(row.name.charAt(0)),
            iconSize: [42, 42],
          }),
          title: `Lokasi ${row.name}, dibagikan dengan izin`,
        })
          .bindPopup(popup)
          .addTo(personLayer);
      if (existing) marker.setLatLng(point).setPopupContent(popup);
      markers.set(row.user_id, marker);
    }

    for (const [id, marker] of previousPositions) {
      if (!markers.has(id)) personLayer.removeLayer(marker);
    }
    previousPositions = markers;
    $('#map-layer-status')!.textContent = rows.length
      ? `${markers.size} anggota sedang berbagi`
      : 'Belum ada lokasi anggota yang aktif.';
    if (focusPositions && markers.size) {
      focusPositions = false;
      map.fitBounds(L.featureGroup([...markers.values()]).getBounds(), {
        maxZoom: 16,
        padding: [40, 48],
      });
    }
  } catch {
    if (request !== locationRequest || !map.getContainer().isConnected) return;
    previousPositions.clear();
    personLayer.clearLayers();
    $('#map-layer-status')!.textContent = 'Lokasi anggota belum dapat dimuat.';
  }
}
for (const btn of $$<HTMLButtonElement>('[data-map-filter]'))
  btn.addEventListener('click', async () => {
    filter = btn.dataset.mapFilter!;
    for (const x of $$('[data-map-filter]')) {
      x.classList.toggle('active', x === btn);
      x.setAttribute('aria-pressed', String(x === btn));
    }
    if (!map) return;
    if (filter === 'locations') {
      focusPositions = true;
      momentLayer?.remove();
      personLayer?.addTo(map);
      await refreshLocations();
    } else {
      $('#map-layer-status')!.textContent = 'Menampilkan titik momen.';
      personLayer?.remove();
      momentLayer?.addTo(map);
    }
  });

// Peta hanya menampilkan posisi yang diperbolehkan server.
document.addEventListener('circle:location', () => {
  if (filter === 'locations') void refreshLocations();
});
document.addEventListener('visibilitychange', () => {
  if (document.hidden) {
    previousPositions.clear();
    personLayer?.clearLayers();
  } else if (filter === 'locations') void refreshLocations();
});

onActions({
  recenter() {
    const bounds =
      personLayer && L.featureGroup(personLayer.getLayers()).getBounds();
    if (filter === 'locations' && bounds?.isValid())
      map?.fitBounds(bounds, { maxZoom: 16, padding: [40, 48] });
    else
      map?.setView(center, 16, {
        animate: !matchMedia('(prefers-reduced-motion: reduce)').matches,
      });
  },
});

window.setInterval(() => {
  if (filter === 'locations') void refreshLocations();
}, 10000);
