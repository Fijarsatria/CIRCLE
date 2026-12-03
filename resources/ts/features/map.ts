import L from 'leaflet';
import { api } from '../http';
import { iconify } from '../icons';
import { $, $$, busy, closeDialog, escapeHtml, formError, onActions, openDialog, parseDate, toast, userId } from '../ui';

// Tampilkan dua jenis pin dan kirim posisi perangkat hanya ketika pengguna memberi izin.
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
let emptyLocationsAnnounced = false;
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
  const tiles = L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution:
      '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
    maxZoom: 19,
  });
  tiles.on('tileerror', () => {
    if (++tileErrors > 3) $('#map-feedback')!.hidden = false;
  });
  tiles.addTo(map);
  drawMoments(moments);
  const momentId = Number(new URLSearchParams(location.search).get('moment'));
  const m = moments.find((x) => x.id === momentId);
  if (m?.latitude && m?.longitude)
    map.setView([Number(m.latitude), Number(m.longitude)], 17);
}
async function refreshLocations() {
  if (!map || !personLayer || !userId || document.hidden) return;
  try {
    const rows = await api<PositionRow[]>('/api/locations');
    personLayer.clearLayers();
    for (const r of rows) {
      const popup = document.createElement('div');
      popup.className = 'map-popup';
      popup.innerHTML = `<strong>${escapeHtml(r.name)}</strong><p>Berbagi ke circle · diperbarui ${escapeHtml(parseDate(r.observed_at).toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' }))}</p>`;
      L.marker([Number(r.latitude), Number(r.longitude)], {
        icon: L.divIcon({
          className: 'map-avatar',
          html: escapeHtml(r.name.charAt(0)),
          iconSize: [42, 42],
        }),
        title: `Lokasi ${r.name}, dibagikan dengan izin`,
      })
        .bindPopup(popup)
        .addTo(personLayer);
    }
    if (filter === 'locations' && !rows.length && !emptyLocationsAnnounced) {
      toast('Belum ada lokasi circle yang aktif dan akurat.');
      emptyLocationsAnnounced = true;
    }
    if (rows.length) emptyLocationsAnnounced = false;
  } catch {
    personLayer.clearLayers();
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
      momentLayer?.remove();
      personLayer?.addTo(map);
      await refreshLocations();
    } else {
      emptyLocationsAnnounced = false;
      personLayer?.remove();
      momentLayer?.addTo(map);
    }
  });

/* Izin diminta setelah pengguna memilih circle dan durasi. Browser di latar belakang tidak dilacak. */
let watchId: number | undefined;
let sharing = false;
let sharingEnds = 0;
let lastPositionSent = 0;
let positionRequestBusy = false;
function clearWatch() {
  if (watchId !== undefined) {
    navigator.geolocation.clearWatch(watchId);
    watchId = undefined;
  }
}
function updateSharingUI(active: boolean) {
  const b = $<HTMLButtonElement>('#share-button');
  if (b) {
    b.dataset.active = active ? '1' : '0';
    b.innerHTML = `<i data-lucide="${active ? 'pause' : 'navigation'}"></i><span>${active ? 'Jeda berbagi' : 'Bagikan lokasi'}</span>`;
  }
  const s = $('#share-state');
  if (s)
    s.textContent = active ? 'Sesi berbagi aktif' : 'Lokasimu belum dibagikan';
  iconify();
}
async function sendPosition(p: GeolocationPosition) {
  if (!sharing || document.hidden) return;
  if (Date.now() >= sharingEnds) {
    await stopSharing();
    return;
  }
  // GPS dapat memberi banyak sampel; batasi kiriman agar hemat dan tidak menabrak batas server.
  if (positionRequestBusy || Date.now() - lastPositionSent < 10000) return;
  positionRequestBusy = true;
  lastPositionSent = Date.now();
  try {
    await api('/api/location/update', 'POST', {
      latitude: p.coords.latitude,
      longitude: p.coords.longitude,
      accuracy: p.coords.accuracy,
    });
    if (p.coords.accuracy > 100)
      toast(
        'Lokasi belum cukup akurat. Pin disembunyikan sampai akurasi membaik.',
      );
    await refreshLocations();
  } catch (e) {
    clearWatch();
    sharing = false;
    toast((e as Error).message);
  } finally {
    positionRequestBusy = false;
  }
}
function beginWatch() {
  clearWatch();
  if (!sharing || document.hidden) return;
  watchId = navigator.geolocation.watchPosition(
    (p) => void sendPosition(p),
    async () => {
      await stopSharing();
      toast(
        'Akses lokasi terhenti. Kamu masih bisa menggunakan fitur lainnya.',
      );
    },
    { enableHighAccuracy: true, timeout: 20000, maximumAge: 10000 },
  );
}
async function stopSharing() {
  clearWatch();
  sharing = false;
  await api('/api/location/stop', 'POST', {});
  personLayer?.clearLayers();
  updateSharingUI(false);
  toast('Berbagi lokasi dijeda.');
}
$<HTMLFormElement>('#share-form')?.addEventListener('submit', async (e) => {
  e.preventDefault();
  const f = e.currentTarget as HTMLFormElement;
  busy(f, true);
  try {
    if (!window.isSecureContext || !navigator.geolocation)
      throw new Error(
        'Berbagi lokasi membutuhkan HTTPS atau localhost dan dukungan lokasi browser.',
      );
    const first = await new Promise<GeolocationPosition>((resolve, reject) =>
      navigator.geolocation.getCurrentPosition(
        resolve,
        () =>
          reject(
            new Error(
              'Izin lokasi ditolak atau lokasi belum tersedia. Kamu tetap bisa menggunakan fitur lainnya.',
            ),
          ),
        { enableHighAccuracy: true, timeout: 20000 },
      ),
    );
    const d = Object.fromEntries(new FormData(f));
    await api('/api/location/start', 'POST', {
      circle_id: Number(d.circle_id),
      minutes: Number(d.minutes),
    });
    sharing = true;
    lastPositionSent = 0;
    sharingEnds = Date.now() + Number(d.minutes) * 60000;
    await sendPosition(first);
    beginWatch();
    updateSharingUI(true);
    closeDialog(f.closest('dialog')!);
    toast('Lokasi dibagikan ke circle pilihanmu.');
  } catch (error) {
    formError(f, error);
  } finally {
    busy(f, false);
  }
});
window.setInterval(() => {
  if (sharing && Date.now() > sharingEnds) void stopSharing();
}, 15000);
document.addEventListener('visibilitychange', () => {
  if (document.hidden) {
    clearWatch();
    personLayer?.clearLayers();
  } else {
    beginWatch();
    void refreshLocations();
  }
});

onActions({
  recenter() {
    map?.setView(center, 16, {
      animate: !matchMedia('(prefers-reduced-motion: reduce)').matches,
    });
  },
  async share(button) {
    if (button.dataset.active === '1') await stopSharing();
    else openDialog('share-location');
  },
  'stop-share': stopSharing,
});

window.setInterval(() => {
  if (!document.hidden && filter === 'locations') void refreshLocations();
}, 10000);
