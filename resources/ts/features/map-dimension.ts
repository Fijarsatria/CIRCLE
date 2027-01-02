import type { Map as GLMap } from 'maplibre-gl';
import { $, $$ } from '../ui';
import { motion } from './map-tools';

type View = 'flat' | 'overhead' | 'angled';
const buildings = 'circle-buildings';

export function mountMapDimension(map: GLMap, theme: () => string) {
  const toggle = $('#tilt-map')!;
  const options = $$('button[data-view-angle]');
  const host = map.getContainer();
  let three = false;
  let ready = false;

  function renderBuildings() {
    if (!ready) return;
    if (map.getLayer(buildings)) {
      map.setLayoutProperty(
        buildings,
        'visibility',
        three ? 'visible' : 'none',
      );
      return;
    }
    if (!three) return;

    if (!map.getSource('mapidtiles'))
      map.addSource('mapidtiles', {
        type: 'vector',
        tiles: ['https://basemap.mapid.io/data/mapidtiles/{z}/{x}/{y}.pbf'],
        maxzoom: 14,
      });

    // Sebagian gaya MAPID memuat label sebelum denah bangunan. Letakkan
    // atap di atas seluruh permukaan dasar agar denah tidak menutupi atap.
    const layers = map.getStyle().layers;
    let ground = -1;
    layers.forEach((layer, i) => {
      if (['fill', 'raster', 'line'].includes(layer.type)) ground = i;
    });
    const label = layers.slice(ground + 1).find((l) => l.type === 'symbol');
    map.addLayer(
      {
        id: buildings,
        type: 'fill-extrusion',
        source: 'mapidtiles',
        'source-layer': 'building',
        minzoom: 14,
        paint: {
          'fill-extrusion-height': [
            'max',
            1,
            ['to-number', ['coalesce', ['get', 'render_height'], 6], 6],
          ],
          'fill-extrusion-base': [
            'max',
            0,
            ['to-number', ['get', 'render_min_height'], 0],
          ],
          'fill-extrusion-color': theme() === 'dark' ? '#40534f' : '#e0e2dd',
          'fill-extrusion-opacity': 1,
          'fill-extrusion-vertical-gradient': true,
        },
      },
      label?.id,
    );
  }

  function reflect() {
    const view: View = !three
      ? 'flat'
      : map.getPitch() > 0
        ? 'angled'
        : 'overhead';
    if (host.dataset.viewAngle === view) return;
    host.dataset.viewAngle = view;
    host.dataset.dimension = three ? '3' : '2';
    toggle.textContent = three ? '2D' : '3D';
    toggle.title = three ? 'Kembali ke 2D' : 'Lihat bangunan 3D';
    toggle.setAttribute('aria-label', toggle.title);
    toggle.setAttribute('aria-pressed', String(three));
    for (const el of options)
      el.setAttribute('aria-pressed', String(el.dataset.viewAngle === view));
  }

  function choose(view: View) {
    map.stop();
    three = view !== 'flat';
    renderBuildings();
    map.easeTo({
      pitch: view === 'angled' ? 56 : 0,
      bearing: view === 'flat' ? 0 : map.getBearing(),
      zoom: three ? Math.max(16, map.getZoom()) : map.getZoom(),
      duration: motion() ? 580 : 0,
    });
    reflect();
  }

  // Gestur mengubah kamera langsung. Jangan panggil easeTo saat menyeret,
  // dan pertahankan bangunan ketika kamera kembali tepat di atas peta.
  function gesture(event: { originalEvent?: Event }) {
    if (three || !event.originalEvent) return;
    three = true;
    renderBuildings();
    reflect();
  }
  map.on('pitchstart', gesture);
  map.on('rotatestart', gesture);
  map.on('pitch', reflect);
  map.on('style.load', () => {
    ready = true;
    for (const layer of map.getStyle().layers)
      if (layer.type === 'fill-extrusion') map.removeLayer(layer.id);
    if (map.getTerrain()) map.setTerrain(null);
    renderBuildings();
  });
  toggle.onclick = () => choose(three ? 'flat' : 'angled');
  for (const el of options)
    el.onclick = () => choose(el.dataset.viewAngle as View);
  reflect();

  return (url: string) => {
    ready = false;
    map.setStyle(url, { diff: false });
  };
}
