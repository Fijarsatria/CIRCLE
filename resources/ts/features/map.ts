import L from 'leaflet';
import { iconify } from '../icons';
import { $, $$, escapeHtml, onActions, toast, userId } from '../ui';
import { badgeMarkup, mountLivePeople, type CircleBadge } from './live-map';
import { readPosition } from './location';

type MapMoment = {
  id: number;
  name: string;
  caption: string;
  media_type: 'image' | 'video';
  is_public: boolean;
  circle_badge: CircleBadge | null;
  latitude: number | string;
  longitude: number | string;
  place_name: string | null;
};
type SavedPlace = {
  name: string;
  note: string;
  latitude: string;
  longitude: string;
};

const element = $('#social-map');
if (element) initializeMap(element);

function initializeMap(element: HTMLElement) {
  const center: L.LatLngTuple = [-6.9732, 107.6325];
  const map = L.map(element, {
    center,
    zoom: 16,
    zoomControl: false,
    minZoom: 3,
    maxZoom: 19,
    scrollWheelZoom: true,
  });
  map.attributionControl.setPrefix(false);
  const moments: MapMoment[] = JSON.parse(
    $('#map-moments')?.textContent || '[]',
  );
  const momentLayer = L.layerGroup().addTo(map);
  const markers = new Map<number, L.Marker>();
  const modeButtons = $$<HTMLButtonElement>('[data-map-view]');
  const storyButtons = $$<HTMLButtonElement>('[data-action="focus-moment"]');
  const feedback = $('#map-feedback')!;
  const reduceMotion = matchMedia('(prefers-reduced-motion: reduce)');
  let savedMarker: L.Marker | undefined;
  let localAccuracy: L.Circle | undefined;
  let localPoint: L.CircleMarker | undefined;
  let selectedMoment = 0;
  let publicOnly = false;
  let mapMoved = false;
  const street = L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution:
      '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
    maxZoom: 19,
    className: 'street-tiles',
  });
  const satellite = L.tileLayer(
    'https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}',
    {
      attribution: '<a href="https://goto.arcgisonline.com/maps/World_Imagery">Esri, Vantor, Earthstar Geographics dan GIS User Community</a>',
      maxZoom: 19,
      maxNativeZoom: 18,
      className: 'satellite-tiles',
    },
  );
  const layerButton = $<HTMLButtonElement>('[data-action="map-satellite"]')!;
  let currentLayer = street;
  let loadedTiles = 0;
  for (const layer of [street, satellite]) {
    layer.on('loading', () => { loadedTiles = 0; });
    layer.on('tileload', () => {
      loadedTiles++;
      feedback.hidden = true;
    });
    layer.on('load', () => {
      if (layer !== currentLayer || loadedTiles) return;
      if (layer === satellite) {
        switchLayer(street);
        toast('Layer satelit belum bisa dimuat. Peta jalan ditampilkan.');
      } else feedback.hidden = false;
    });
  }
  street.addTo(map);

  function switchLayer(layer: L.TileLayer) {
    currentLayer.remove();
    currentLayer = layer;
    currentLayer.addTo(map);
    layerButton.setAttribute('aria-pressed', String(layer === satellite));
  }
  new ResizeObserver(() => map.invalidateSize({ pan: false })).observe(element);
  map.on('dragstart zoomstart', () => {
    mapMoved = true;
  });

  for (const moment of moments) {
    const badge = moment.circle_badge;
    const place = moment.place_name || 'Lokasi posting';
    const popup = document.createElement('div');
    popup.className = 'map-popup';
    popup.innerHTML = `<strong>${escapeHtml(moment.name)}</strong>${badge ? badgeMarkup(badge) : ''}
      <p>${escapeHtml(moment.caption.length > 130 ? moment.caption.slice(0, 127) + '…' : moment.caption)}</p>
      <small>${escapeHtml(place)} · Lokasi momen</small>
      <a class="text-link" href="/moments?moment=${moment.id}">Buka momen</a>`;
    const thumb =
      moment.media_type === 'video'
        ? '<span class="map-video-marker"><i data-lucide="play" aria-hidden="true"></i></span>'
        : `<img src="/media/${moment.id}" width="42" height="42" alt="">`;
    const icon = L.divIcon({
      className: 'map-photo-icon',
      html: `<span class="map-photo-face" ${badge ? `style="--circle-color:${escapeHtml(badge.color)}"` : ''}>${thumb}</span>`,
      iconSize: [46, 46],
      iconAnchor: [23, 42],
      popupAnchor: [0, -39],
    });
    const marker = L.marker(
      [Number(moment.latitude), Number(moment.longitude)],
      {
        icon,
        title: `Momen ${moment.name} · ${place}${badge ? ` · ${badge.name}` : ''}`,
      },
    )
      .bindPopup(popup, {
        autoPanPaddingTopLeft: [35, element.clientHeight < 500 ? 115 : 190],
        autoPanPaddingBottomRight: [35, 142],
      })
      .addTo(momentLayer);
    marker.on('popupopen', () => setSelectedMoment(moment.id));
    marker.on('popupclose', () => {
      if (selectedMoment === moment.id) setSelectedMoment(0);
    });
    markers.set(moment.id, marker);
  }
  iconify();

  const saved = $('#map-saved-place')?.textContent;
  if (saved) {
    const place = JSON.parse(saved) as SavedPlace;
    const popup = document.createElement('div');
    popup.className = 'map-popup';
    popup.innerHTML = `<strong>${escapeHtml(place.name)}</strong><p>${escapeHtml(place.note)}</p><small>Tempat tersimpan</small>`;
    savedMarker = L.marker([Number(place.latitude), Number(place.longitude)], {
      title: place.name,
      icon: L.divIcon({
        className: 'map-avatar saved-pin',
        html: '<span aria-hidden="true">★</span>',
        iconSize: [44, 44],
        iconAnchor: [22, 22],
      }),
    })
      .bindPopup(popup)
      .addTo(map);
    focusPin(savedMarker);
  }

  const initialId = Number(new URLSearchParams(location.search).get('moment'));
  const initialPin = markers.get(initialId);
  if (initialPin && !savedMarker) focusPin(initialPin);

  const live = userId
    ? mountLivePeople(map, (point) => {
        if (!mapMoved && !initialPin && !savedMarker)
          map.setView(point, Math.max(16, map.getZoom()), { animate: false });
      })
    : undefined;

  function setSelectedMoment(id: number) {
    selectedMoment = id;
    storyButtons.forEach((button) =>
      button.setAttribute(
        'aria-pressed',
        String(Number(button.dataset.id) === id),
      ),
    );
  }

  function focusPin(marker: L.Marker) {
    mapMoved = true;
    map.setView(marker.getLatLng(), Math.max(16, map.getZoom()), {
      animate: false,
    });
    marker.openPopup();
  }

  for (const button of modeButtons) {
    button.addEventListener('click', () => {
      publicOnly = button.dataset.mapView === 'public';
      modeButtons.forEach((mode) =>
        mode.setAttribute('aria-pressed', String(mode === button)),
      );
      let count = 0;
      for (const moment of moments) {
        const marker = markers.get(moment.id)!;
        if (!publicOnly || moment.is_public) {
          momentLayer.addLayer(marker);
          count++;
        } else momentLayer.removeLayer(marker);
      }
      for (const item of storyButtons)
        item.hidden = publicOnly && item.dataset.public !== '1';
      const empty = $('#map-moments-empty')!;
      empty.hidden = count > 0;
      empty.textContent = publicOnly
        ? 'Belum ada momen publik dengan lokasi.'
        : 'Belum ada momen dengan lokasi.';
      iconify();
    });
  }

  function updateZoomButtons() {
    const zoom = map.getZoom();
    $<HTMLButtonElement>('[data-action="map-zoom-in"]')!.disabled =
      zoom >= map.getMaxZoom();
    $<HTMLButtonElement>('[data-action="map-zoom-out"]')!.disabled =
      zoom <= map.getMinZoom();
  }
  map.on('zoomend', updateZoomButtons);
  updateZoomButtons();

  onActions({
    'map-satellite': () => switchLayer(currentLayer === street ? satellite : street),
    'focus-moment'(_button, id) {
      const marker = markers.get(id);
      if (!marker || !momentLayer.hasLayer(marker)) return;
      live?.unfollow();
      focusPin(marker);
    },
    recenter() {
      live?.unfollow();
      const bounds = L.featureGroup(
        momentLayer.getLayers() as L.Marker[],
      ).getBounds();
      const people = live?.getBounds();
      if (people?.isValid()) bounds.extend(people);
      if (savedMarker) bounds.extend(savedMarker.getLatLng());
      if (localPoint) bounds.extend(localPoint.getLatLng());
      if (bounds.isValid()) {
        const compact = element.clientWidth < 700;
        map.fitBounds(bounds, {
          maxZoom: 16,
          paddingTopLeft: [compact ? 32 : 120, element.clientHeight < 500 ? 115 : 180],
          paddingBottomRight: [55, 145],
          animate: !reduceMotion.matches,
        });
      } else map.setView(center, 16, { animate: !reduceMotion.matches });
    },
    async 'locate-me'(control) {
      const button = control as HTMLButtonElement;
      button.disabled = true;
      try {
        const { coords } = await readPosition();
        if (!element.isConnected || document.hidden) return;
        live?.unfollow();
        const point = L.latLng(coords.latitude, coords.longitude);
        localPoint?.remove();
        localAccuracy?.remove();
        localPoint = L.circleMarker(point, {
          color: '#fff',
          fillColor: '#2464cb',
          fillOpacity: 1,
          weight: 3,
          radius: 8,
        }).addTo(map);
        localAccuracy = L.circle(point, {
          color: '#3677d3',
          weight: 1,
          radius: coords.accuracy,
          fillOpacity: 0.11,
          interactive: false,
        }).addTo(map);
        mapMoved = true;
        map.setView(point, 17, { animate: !reduceMotion.matches });
      } catch (error) {
        toast(
          error instanceof Error
            ? error.message
            : 'Posisi belum tersedia. Periksa izin lokasi perangkat.',
        );
      } finally {
        button.disabled = false;
      }
    },
    'map-zoom-in': () => {
      map.zoomIn(1, { animate: !reduceMotion.matches });
    },
    'map-zoom-out': () => {
      map.zoomOut(1, { animate: !reduceMotion.matches });
    },
  });
}
