import L from 'leaflet';
import { api } from '../http';
import { $, $$, escapeHtml, onActions, parseDate, userId } from '../ui';

// PIC Fijar (FR05). Leaflet menampilkan tile OpenStreetMap sebagai dasar.
// Data pin momen datang dari Blade, sedangkan posisi anggota diminta lewat API Laravel.
// Bentuk data momen dari JSON pada map.blade.php.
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
// Bentuk respons GET /api/locations dari LocationController::locations().
type PositionRow = {
  user_id: number;
  name: string;
  latitude: number;
  longitude: number;
  observed_at: string;
  expires_at: string;
};
type SavedPlace = {
  name: string;
  note: string;
  latitude: number | string;
  longitude: number | string;
};

/* Peta hanya menerima data yang sudah disaring server. Marker momen dan orang berbeda bentuk. */
let map: L.Map | undefined;
let momentLayer: L.LayerGroup | undefined;
let personLayer: L.LayerGroup | undefined;
let savedPlaceMarker: L.Marker | undefined;
let filter = 'moments';
// Indeks berdasarkan user_id agar pembaruan posisi dapat menggeser pin yang sudah ada.
let previousPositions = new Map<number, L.Marker>();
let focusPositions = true;
let locationRequest = 0;
// Titik awal untuk membuka peta sebelum pengguna memilih sebuah lokasi.
const center: L.LatLngTuple = [-6.9732, 107.6325];
// Blade menulis data awal ke #map-moments. JSON.parse mengubahnya menjadi array.
const moments: Moment[] = JSON.parse($('#map-moments')?.textContent || '[]');

// Buka pin tempat privat dari /map?place=ID tanpa meninggalkan aplikasi.
function showSavedPlace(targetMap: L.Map, place: SavedPlace) {
  // PageController hanya mengirim tempat tersimpan yang dimiliki akun yang sedang login.
  const point = L.latLng(Number(place.latitude), Number(place.longitude));
  const popup = document.createElement('div');
  popup.className = 'map-popup';
  const name = document.createElement('strong');
  // Gunakan textContent agar nama dan catatan dibaca sebagai teks di popup.
  name.textContent = place.name;
  const note = document.createElement('p');
  note.textContent = place.note;
  popup.append(name, note);
  savedPlaceMarker = L.marker(point, {
    title: place.name,
    icon: L.divIcon({
      className: 'map-avatar',
      html: '<span aria-hidden="true">★</span>',
      iconSize: [42, 42],
    }),
  })
    .addTo(targetMap)
    .bindPopup(popup);
  targetMap.setView(point, 17);
  savedPlaceMarker.openPopup();
}

// Buat pin untuk momen yang punya koordinat. Foto dimuat melalui MomentController::media.
function drawMoments(rows: Moment[]) {
  if (!map || !momentLayer) return;
  momentLayer.clearLayers();
  for (const m of rows) {
    // Koordinat momen bersifat opsional. Momen tanpa koordinat masih dapat tampil di feed.
    if (m.latitude === null || m.longitude === null) continue;
    const popup = document.createElement('div');
    popup.className = 'map-popup';
    popup.innerHTML = `<strong>${escapeHtml(m.name)}</strong><p>${escapeHtml(m.caption)}</p><small>${escapeHtml(m.place_name)} · Lokasi posting</small><br><a href="/moments">Lihat momen →</a>`;
    // Database dapat mengirim angka desimal sebagai string. Leaflet menerima angka dari Number().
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
// Modul ini ikut dimuat di semua halaman. Inisialisasi Leaflet hanya jika wadah peta ada.
const mapElement = $('#social-map');
const mapFeedback = $('#map-feedback');
if (mapElement) {
  // Di baris ini Leaflet mengubah div kosong dari Blade menjadi peta interaktif.
  map = L.map(mapElement, {
    center,
    zoom: 16,
    zoomControl: false,
    scrollWheelZoom: true,
  });
  // Momen langsung ditambahkan ke peta sebagai tampilan awal. Lapisan posisi anggota
  // baru dipasang saat pengguna memilih Lokasi Circle.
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
  // OpenStreetMap mengirim gambar per petak. z adalah zoom, x dan y adalah indeks petak.
  const tiles = L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution:
      '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
    maxZoom: 19,
  });
  tiles.on('tileerror', () => {
    if (++tileErrors > 3 && mapFeedback) mapFeedback.hidden = false;
  });
  tiles.on('tileload', () => {
    tileErrors = 0;
    if (mapFeedback) mapFeedback.hidden = true;
  });
  tiles.addTo(map);
  // Hitung ulang ukuran Leaflet ketika layar berubah atau peta terpasang kembali.
  new ResizeObserver(() => map?.invalidateSize({ pan: false })).observe(
    mapElement,
  );
  drawMoments(moments);
  // Tautan dari kartu momen membawa ?moment=ID untuk memfokuskan peta.
  const momentId = Number(new URLSearchParams(location.search).get('moment'));
  const m = moments.find((x) => x.id === momentId);
  if (m && m.latitude !== null && m.longitude !== null)
    map.setView([Number(m.latitude), Number(m.longitude)], 17);
  const placeData = $('#map-saved-place')?.textContent;
  if (placeData) showSavedPlace(map, JSON.parse(placeData) as SavedPlace);
}
// Ambil titik GPS dari LocationController::locations untuk lapisan Lokasi circle.
async function refreshLocations() {
  // Jalankan polling hanya saat peta ada, pengguna login, dan lapisan Lokasi Circle terlihat.
  if (
    !map?.getContainer().isConnected ||
    !personLayer ||
    !userId ||
    document.hidden ||
    filter !== 'locations'
  )
    return;
  const request = ++locationRequest;
  try {
    const rows = await api<PositionRow[]>('/api/locations');
    // Pengguna bisa pindah halaman atau filter saat request berjalan. Nomor request
    // dan kondisi layar memastikan respons lama tidak digambar pada tampilan yang baru.
    if (
      request !== locationRequest ||
      !map.getContainer().isConnected ||
      document.hidden ||
      filter !== 'locations'
    )
      return;
    // Pakai ulang marker yang masih tampil. Jika satu orang muncul dari beberapa Circle,
    // tampilkan satu pin berdasarkan baris pertama yang diterima.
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

    // Respons server menentukan daftar saat ini. Posisi yang hilang dari respons dihapus dari peta.
    for (const [id, marker] of previousPositions) {
      if (!markers.has(id)) personLayer.removeLayer(marker);
    }
    previousPositions = markers;
    const hasCircle = $('#share-form option:not([value=""])');
    $('#map-layer-status')!.textContent = markers.size
      ? `${markers.size} anggota sedang berbagi`
      : hasCircle
        ? 'Belum ada posisi terbaru. Anggota perlu mengaktifkan Bagikan lokasi.'
        : 'Gabung circle untuk melihat lokasi yang dibagikan anggota.';
    if (focusPositions && markers.size) {
      // Sesuaikan zoom saat posisi pertama muncul, lalu biarkan pengguna mengendalikan peta.
      focusPositions = false;
      map.fitBounds(L.featureGroup([...markers.values()]).getBounds(), {
        maxZoom: 16,
        padding: [40, 48],
      });
    }
  } catch {
    if (
      request !== locationRequest ||
      !map.getContainer().isConnected ||
      filter !== 'locations'
    )
      return;
    // Jika data baru gagal dimuat, kosongkan posisi lama agar tidak terlihat masih aktif.
    previousPositions.clear();
    personLayer.clearLayers();
    $('#map-layer-status')!.textContent = 'Lokasi anggota belum dapat dimuat.';
  }
}
// Cocokkan klik tombol Blade dengan lapisan Leaflet yang sesuai.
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
      $('#map-layer-status')!.textContent = 'Memeriksa lokasi yang dibagikan…';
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
  // Klik Pusatkan peta. Jika tidak ada posisi untuk difokuskan, gunakan titik awal.
  recenter() {
    const bounds =
      personLayer && L.featureGroup(personLayer.getLayers()).getBounds();
    if (filter === 'locations' && bounds?.isValid())
      map?.fitBounds(bounds, { maxZoom: 16, padding: [40, 48] });
    else if (savedPlaceMarker) {
      map?.setView(savedPlaceMarker.getLatLng(), 17);
      savedPlaceMarker.openPopup();
    } else
      map?.setView(center, 16, {
        animate: !matchMedia('(prefers-reduced-motion: reduce)').matches,
      });
  },
});

// Penyegar posisi penerima berjalan tiap 10 detik ketika lapisan Lokasi dipilih.
window.setInterval(() => {
  if (filter === 'locations') void refreshLocations();
}, 10000);
