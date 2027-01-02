import type { Map as GLMap, GeoJSONSource, Marker } from 'maplibre-gl';
import { api } from '../http';
import { $, escapeHtml, openDialog } from '../ui';
import { editArea, type Place } from './places';
import { readPosition } from './location/geolocation';
import { hidePanel, pin, type Point } from './map-tools';


// Radius dalam meter mengikuti skala bumi, termasuk ketika peta dimiringkan.
function boundary(
  [lng, lat]: Point,
  meters: number,
): GeoJSON.Feature<GeoJSON.Polygon> {
  const dy = meters / 111195;
  const dx = dy / Math.cos((lat * Math.PI) / 180);
  const ring = Array.from({ length: 80 }, (_, i) => {
    const angle = (i * Math.PI) / 40;
    return [lng + dx * Math.cos(angle), lat + dy * Math.sin(angle)];
  });
  ring.push(ring[0]);
  return {
    type: 'Feature',
    properties: {},
    geometry: { type: 'Polygon', coordinates: [ring] },
  };
}

export function mountAreas(map: GLMap) {
  const menu = $<HTMLDialogElement>('#my-areas')!;
  const preview = $('#area-preview')!;
  const create = $<HTMLDialogElement>('#area-create')!;
  const form = $<HTMLFormElement>('form', create)!;
  const list = $('#area-list')!;
  const feedback = $('#area-feedback')!;
  let places: Place[] = [];
  const pins: Marker[] = [];
  const sourceId = 'circle-private-areas';
  const radius = () =>
    Number($<HTMLInputElement>('input:checked', preview)!.value);
  function draw() {
    if (!map.getSource(sourceId) && !map.isStyleLoaded()) return;
    const data: GeoJSON.FeatureCollection<GeoJSON.Polygon> = {
      type: 'FeatureCollection',
      features: preview.hidden
        ? places.map((p) =>
            boundary([+p.longitude, +p.latitude], p.alerts!.radius),
          )
        : [boundary(map.getCenter().wrap().toArray(), radius())],
    };
    const source = map.getSource<GeoJSONSource>(sourceId);
    if (source) {
      source.setData(data);
      return;
    }
    if (!data.features.length) return;
    const color =
      getComputedStyle(preview).getPropertyValue('--brand').trim() || '#7540eb';
    map.addSource(sourceId, { type: 'geojson', data });
    map.addLayer({
      id: sourceId,
      type: 'fill',
      source: sourceId,
      paint: { 'fill-color': color, 'fill-opacity': 0.15 },
    });
    map.addLayer({
      id: sourceId + '-edge',
      type: 'line',
      source: sourceId,
      paint: { 'line-color': color, 'line-width': 2.5 },
    });
  }
  map.on('idle', () => {
    if (!map.getSource(sourceId)) draw();
  });
  map.on('move', () => {
    if (!preview.hidden) draw();
  });
  function fit(point: Point, meters: number) {
    const { clientHeight, clientWidth } = map.getContainer();
    const width = Math.max(80, Math.min(clientHeight - 395, clientWidth - 64));
    const zoom = Math.log2(
      (width * 40030174 * Math.cos((point[1] * Math.PI) / 180)) /
        (1024 * meters),
    );
    map.jumpTo({ center: point, zoom, pitch: 0, bearing: 0 });
    draw();
  }
  function edit(place: Place) {
    menu.close();
    fit([+place.longitude, +place.latitude], place.alerts!.radius);
    editArea(place);
  }
  let revision = 0;
  async function refresh() {
    const version = ++revision;
    try {
      const rows = await api<Place[]>('/api/places');
      if (version !== revision) return;
      places = rows.filter((p) => p.alerts);
      pins.splice(0).forEach((m) => m.remove());
      list.replaceChildren();
      for (const p of places) {
        const title = p.name + ' · ' + Number(p.alerts!.radius) + ' m';
        pins.push(
          pin(
            map,
            [+p.longitude, +p.latitude],
            'area-pin',
            title,
            escapeHtml(title),
            () => edit(p),
          ).setOffset([0, 38]),
        );
        const button = document.createElement('button');
        button.className = 'btn-light full';
        button.textContent = title + ' · Atur';
        button.onclick = () => edit(p);
        list.append(button);
      }
      draw();
    } catch {
      list.textContent =
        'Area belum bisa dimuat. Buka kembali untuk mencoba lagi.';
    }
  }
  void refresh();
  document.addEventListener('circle:areas-changed', refresh);
  menu.addEventListener('circle:dialog-opened', () => {
    feedback.textContent =
      $('#share-badge')?.dataset.state === 'live'
        ? 'Lokasi live aktif'
        : 'Pastikan Lokasi live aktif sebelum berangkat.';
    void refresh();
  });
  $('#manage-areas')?.addEventListener('click', () => {
    $<HTMLDialogElement>('#share-location')?.close();
    openDialog('my-areas');
  });
  $('#area-live')!.onclick = () => {
    menu.close();
    $('#share-button')?.click();
  };
  function begin(point: Point) {
    menu.close();
    hidePanel();
    form.reset();
    $('.form-error', form)!.hidden = true;
    $<HTMLInputElement>('input[value="150"]', preview)!.checked = true;
    preview.hidden = false;
    fit(point, radius());
  }
  $('#area-manual')!.onclick = () => begin(map.getCenter().wrap().toArray());
  const gps = $<HTMLButtonElement>('#area-gps')!;
  gps.onclick = async () => {
    gps.disabled = true;
    feedback.textContent = 'Mencari posisi perangkat…';
    try {
      const { coords } = await readPosition();
      if (!menu.open || menu.classList.contains('is-closing')) return;
      if (coords.accuracy > 40) {
        feedback.textContent =
          'GPS kurang akurat. Pilih titik di peta atau coba lagi di tempat terbuka.';
        return;
      }
      begin([coords.longitude, coords.latitude]);
    } catch {
      feedback.textContent =
        'GPS tidak tersedia. Pilih titik di peta atau izinkan akses lokasi.';
    } finally {
      gps.disabled = false;
    }
  };
  preview.onchange = () => fit(map.getCenter().wrap().toArray(), radius());
  $('#area-cancel')!.onclick = () => {
    preview.hidden = true;
    draw();
    openDialog('my-areas');
  };
  $('#area-next')!.onclick = () => {
    const point = map.getCenter().wrap();
    for (const [name, value] of Object.entries({
      latitude: point.lat,
      longitude: point.lng,
      radius: radius(),
    }))
      $<HTMLInputElement>('input[name=' + name + ']', form)!.value =
        String(value);
    $('#area-back')!.textContent =
      'Radius ' + radius() + ' m · Ubah titik atau radius';
    openDialog('area-create');
  };
  $('#area-back')!.onclick = () => create.close();
  form.addEventListener('circle:saved', () => {
    preview.hidden = true;
    void refresh();
    if ($('#share-badge')?.dataset.state !== 'live')
      $('#share-button')?.click();
  });
  if (new URLSearchParams(location.search).has('areas')) openDialog('my-areas');
}
