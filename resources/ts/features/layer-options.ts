import type { Map as GLMap } from 'maplibre-gl';
import { $, $$ } from '../ui';

const offsets = { off: null, sparse: 2, normal: 0, dense: -1.5 };
const thresholds: Record<string, number> = {
  poi_z14: 14,
  poi_z15: 15,
  poi_z16: 16,
  poi_transit: 16.5,
  poi_satellite: 15,
};
const sizes = { small: 0.8, medium: 1, large: 1.18 };
function preference<T extends object>(
  key: string,
  options: T,
  fallback: keyof T,
) {
  try {
    const value = localStorage.getItem(key);
    if (value && Object.hasOwn(options, value)) return value as keyof T;
  } catch {}
  return fallback;
}
export function layerOptions(map: GLMap) {
  let density = preference('circle.density', offsets, 'normal');
  let size = preference('circle.pinSize', sizes, 'medium');
  const host = map.getContainer();
  function apply() {
    host.style.setProperty('--pin-scale', String(sizes[size]));
    for (const b of $$('button[data-density]'))
      b.setAttribute('aria-pressed', String(b.dataset.density === density));
    for (const b of $$('[data-pin-size]'))
      b.setAttribute('aria-pressed', String(b.dataset.pinSize === size));
    const offset = offsets[density];
    host.dataset.density = density;
    if (!map.getStyle()?.sources) return;
    for (const [id, zoom] of Object.entries(thresholds)) {
      if (!map.getLayer(id)) continue;
      map.setLayoutProperty(
        id,
        'visibility',
        offset === null ? 'none' : 'visible',
      );
      if (offset !== null) map.setLayerZoomRange(id, zoom + offset, 24);
      map.setLayoutProperty(id, 'text-size', Math.round(12 * sizes[size]));
      const layer = map.getStyle().layers.find((l) => l.id === id);
      if (layer?.type === 'symbol' && layer.layout?.['icon-image']) {
        map.setLayoutProperty(id, 'icon-size', sizes[size]);
      }
    }
    document.dispatchEvent(new Event('circle:pin-size'));
  }
  for (const b of $$('button[data-density]'))
    b.onclick = () => {
      density = b.dataset.density as keyof typeof offsets;
      try {
        localStorage.setItem('circle.density', density);
      } catch {}
      apply();
    };
  for (const b of $$('[data-pin-size]'))
    b.onclick = () => {
      size = b.dataset.pinSize as keyof typeof sizes;
      try {
        localStorage.setItem('circle.pinSize', size);
      } catch {}
      apply();
    };
  map.on('style.load', () => {
    // Peta satelit memisahkan citra dan nama tempat dalam dua sumber.
    if (map.getSource('maptiler_planet') && !map.getLayer('poi_satellite')) {
      map.addLayer({
        id: 'poi_satellite',
        type: 'symbol',
        source: 'maptiler_planet',
        'source-layer': 'poi',
        minzoom: 15,
        filter: ['has', 'name'],
        layout: {
          'text-font': ['Noto Sans Regular'],
          'text-field': ['get', 'name'],
          'text-size': 12,
          'text-padding': 7,
          'symbol-sort-key': ['to-number', ['get', 'rank'], 1000],
        },
        paint: {
          'text-color': '#ffffff',
          'text-halo-color': '#15111b',
          'text-halo-width': 1.5,
        },
      });
    }
    apply();
  });
  $('#basemaps')!.addEventListener('circle:dialog-opened', () => {
    if (!host.dataset.density) apply();
  });
}
