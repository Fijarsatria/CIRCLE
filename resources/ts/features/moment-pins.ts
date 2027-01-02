import type { Map as GLMap, Marker } from 'maplibre-gl';
import { motion, type Point } from './map-tools';
import type { MapMoment } from './stories';

type Pin = {
  m: MapMoment;
  point: Point;
  marker: Marker;
  entry: { hidden: boolean };
  open: () => void;
};

type Position = { x: number; y: number };
const detailZoom = 17;
const distance = (a: Position, b: Position) => Math.hypot(a.x - b.x, a.y - b.y);

// Koordinat asli selalu dipakai untuk detail dan rute. Hanya posisi ikon yang bergeser.
function freeOffset(
  anchor: Position,
  used: Position[],
  spacing: number,
): Point {
  const free = (x: number, y: number) =>
    used.every(
      (p) => distance(p, { x: anchor.x + x, y: anchor.y + y }) >= spacing,
    );
  if (free(0, 0)) return [0, 0];
  for (let ring = 1; ; ring++) {
    for (let n = 0; n < 6 * ring; n++) {
      const angle = (Math.PI * n) / (3 * ring) - Math.PI / 2;
      const x = Math.round(Math.cos(angle) * ring * (spacing + 2));
      const y = Math.round(Math.sin(angle) * ring * (spacing + 2));
      if (free(x, y)) return [x, y];
    }
  }
}

export function mountMomentPins(map: GLMap, pins: Pin[]) {
  const items = pins.map((pin) => {
    const el = pin.marker.getElement();
    const title = el.title;
    const faces = document.createElement('span');
    faces.className = 'moment-profiles';
    faces.setAttribute('aria-hidden', 'true');
    const badge = document.createElement('span');
    badge.className = 'moment-count';
    badge.setAttribute('aria-hidden', 'true');
    badge.hidden = true;
    el.append(faces, badge);
    el.onclick = (event) => {
      event.stopPropagation();
      if (!badge.hidden) {
        map.easeTo({
          center: pin.point,
          zoom: detailZoom + 0.5,
          duration: motion() ? 420 : 0,
        });
      } else pin.open();
    };
    return { ...pin, el, title, badge, faces };
  });

  function arrange() {
    const scale =
      Number(map.getContainer().style.getPropertyValue('--pin-scale')) || 1;
    const spacing = Math.ceil(56 * scale) + 10;
    const detail = map.getZoom() >= detailZoom;
    const groups: { anchor: Position; members: typeof items }[] = [];
    for (const item of items) {
      if (item.entry.hidden) {
        item.el.hidden = true;
        continue;
      }
      const anchor = map.project(item.point);
      const near =
        !detail && groups.find((g) => distance(g.anchor, anchor) < spacing + 8);
      if (near) {
        near.members.push(item);
        item.el.hidden = true;
      } else groups.push({ anchor, members: [item] });
    }
    const used: Position[] = [];
    for (const { anchor, members } of groups) {
      const { el, marker, title, badge, faces, m } = members[0];
      const merged = members.length > 1;
      el.hidden = false;
      const authors = new Map<number, MapMoment>();
      for (const item of members) {
        if (!authors.has(item.m.user_id)) authors.set(item.m.user_id, item.m);
      }
      const profiles = authors.size;
      const preview = profiles > 1 ? [...authors.values()].slice(0, 3) : [];
      const ids = preview.map((a) => a.id).join(',');
      if (faces.dataset.ids !== ids) {
        faces.dataset.ids = ids;
        faces.replaceChildren(
          ...preview.map((author) => {
            const face = document.createElement('span');
            face.textContent = author.name.slice(0, 1);
            if (author.has_avatar || author.media_type !== 'video') {
              const image = new Image();
              image.alt = '';
              image.src = author.has_avatar
                ? '/avatar/' + author.user_id
                : author.media_url;
              image.onerror = () => image.remove();
              face.append(image);
            }
            return face;
          }),
        );
      }
      const label = merged
        ? (profiles === 1 ? m.name : profiles + ' profil') +
          ' · ' +
          members.length +
          ' momen · Perbesar'
        : title;
      if (el.title !== label) {
        el.title = label;
        el.setAttribute('aria-label', label);
      }
      el.classList.toggle('merged', merged);
      badge.hidden = !merged;
      const count = String(profiles === 1 ? members.length : profiles);
      if (merged && badge.textContent !== count) badge.textContent = count;
      const base: Point = m.venue_id ? [34, -30] : [0, 0];
      const [dx, dy] = freeOffset(
        { x: anchor.x + base[0], y: anchor.y + base[1] },
        used,
        spacing,
      );
      const offset: Point = [base[0] + dx, base[1] + dy];
      used.push({ x: anchor.x + offset[0], y: anchor.y + offset[1] });
      const old = marker.getOffset();
      if (old.x !== offset[0] || old.y !== offset[1]) {
        marker.setOffset(offset);
        el.style.setProperty('--stem-length', Math.hypot(...offset) + 'px');
        el.style.setProperty(
          '--stem-angle',
          Math.atan2(-offset[1], -offset[0]) + 'rad',
        );
      }
    }
  }
  map.on('moveend', arrange);
  map.on('resize', arrange);
  document.addEventListener('circle:pin-size', arrange);
  return arrange;
}
