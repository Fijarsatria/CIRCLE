import { Marker, type Map, type GeoJSONSource } from 'maplibre-gl';
import { $ } from '../ui';
import { iconify } from '../icons';
export type Point = [number, number];
export const motion = () =>
  !matchMedia('(prefers-reduced-motion:reduce)').matches;
export function pin(
  map: Map,
  point: Point,
  kind: string,
  title: string,
  html: string,
  action?: () => void,
) {
  const el = document.createElement('button');
  el.type = 'button';
  el.className = kind;
  el.title = title;
  el.setAttribute('aria-label', title);
  el.innerHTML = html;
  el.onclick = (e) => {
    e.stopPropagation();
    action?.();
  };
  return new Marker({ element: el, anchor: 'center' })
    .setLngLat(point)
    .addTo(map);
}
export function showPanel(content: HTMLElement, key: string) {
  const panel = $('#map-detail')!;
  panel.dataset.key = key;
  $('#detail-body')!.replaceChildren(content);
  panel.hidden = false;
  panel.scrollTop = 0;
  iconify();
  document.dispatchEvent(new Event('circle:pin-open'));
}
export function hidePanel(key?: string) {
  const panel = $('#map-detail')!;
  if (panel.hidden) return;
  if (key && panel.dataset.key !== key) return;
  panel.hidden = true;
  delete panel.dataset.key;
  $('#detail-body')!.replaceChildren();
  document.dispatchEvent(new Event('circle:pin-closed'));
}
export function center(map: Map, point: Point, zoom = 16) {
  const small = map.getContainer().clientWidth <= 700;
  map.easeTo({
    center: point,
    zoom: Math.max(zoom, map.getZoom()),
    offset: small ? [0, -map.getContainer().clientHeight * 0.21] : [176, 0],
    duration: motion() ? 480 : 0,
  });
}
export function line(
  map: Map,
  id: string,
  points: Point[],
  color = getComputedStyle(document.documentElement)
    .getPropertyValue('--brand')
    .trim() || '#354922',
  width = 5,
) {
  const data: GeoJSON.Feature<GeoJSON.LineString> = {
    type: 'Feature',
    properties: {},
    geometry: {
      type: 'LineString',
      coordinates: points.length > 1 ? points : [],
    },
  };
  const source = map.getSource<GeoJSONSource>(id);
  if (source) {
    source.setData(data);
    return;
  }
  if (points.length < 2 || !map.getStyle()?.sources) return;
  map.addSource(id, { type: 'geojson', data });
  map.addLayer({
    id: id + '-outline',
    type: 'line',
    source: id,
    layout: { 'line-cap': 'round', 'line-join': 'round' },
    paint: {
      'line-color': '#ffffff',
      'line-width': width + 4,
      'line-opacity': 0.84,
    },
  });
  map.addLayer({
    id,
    type: 'line',
    source: id,
    layout: { 'line-cap': 'round', 'line-join': 'round' },
    paint: { 'line-color': color, 'line-width': width },
  });
}
export function clearLine(map: Map, id: string) {
  for (const layer of [id, id + '-outline'])
    if (map.getLayer(layer)) map.removeLayer(layer);
  if (map.getSource(id)) map.removeSource(id);
}
export function distance(a: Point, b: Point) {
  return (
    Math.hypot(
      (a[0] - b[0]) * Math.cos(((a[1] + b[1]) * Math.PI) / 360),
      a[1] - b[1],
    ) * 111195
  );
}
