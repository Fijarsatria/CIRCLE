import { distance, type Point } from './map-tools';
import type { Route, Step } from './route-session';

export const meters = (value: number) =>
  value < 1000
    ? Math.round(value) + ' m'
    : (value / 1000).toLocaleString('id-ID', { maximumFractionDigits: 1 }) +
      ' km';
export function duration(seconds: number) {
  const m = Math.max(1, Math.round(seconds / 60));
  return m < 60
    ? m + ' mnt'
    : Math.floor(m / 60) + ' jam' + (m % 60 ? ' ' + (m % 60) + ' mnt' : '');
}
export function arrival(seconds: number) {
  return new Date(Date.now() + seconds * 1000).toLocaleTimeString('id-ID', {
    hour: '2-digit',
    minute: '2-digit',
  });
}
export function heading(a: Point, b: Point) {
  return (
    (Math.atan2((b[0] - a[0]) * Math.cos((a[1] * Math.PI) / 180), b[1] - a[1]) *
      180) /
    Math.PI
  );
}
// Proyeksikan GPS ke ruas terdekat. Jarak ke belokan dihitung sepanjang garis jalan.
export function project(points: Point[], here: Point, progress: number) {
  let gap = Infinity,
    index = progress;
  const cos = Math.cos((here[1] * Math.PI) / 180);
  for (let i = Math.max(0, progress - 1); i < points.length - 1; i++) {
    const a = points[i],
      b = points[i + 1];
    const dx = (b[0] - a[0]) * cos,
      dy = b[1] - a[1];
    const t = Math.min(
      1,
      Math.max(
        0,
        ((here[0] - a[0]) * cos * dx + (here[1] - a[1]) * dy) /
          (dx * dx + dy * dy || 1),
      ),
    );
    const d = distance(here, [a[0] + (b[0] - a[0]) * t, a[1] + dy * t]);
    if (d < gap) {
      gap = d;
      index = i;
    }
  }
  return { gap, index: Math.max(progress, index) };
}
export function instruction(
  route: Route,
  index: number,
  left: number,
  remaining: number[],
) {
  const next = route.steps.find((s) => s.way_points[0] > index);
  const active = route.steps.find((s) => s.way_points[1] > index);
  const target = next?.way_points[0] ?? route.points.length - 1;
  const until = Math.max(0, left - (remaining[target] ?? 0));
  const arriving = !next || next.type === 10;
  const step = arriving ? active : next;
  return {
    until: arriving ? left : until,
    text: arriving
      ? active?.instruction || 'Lanjutkan ke tujuan'
      : next.instruction,
    icon: symbol(step),
  };
}
function symbol(step?: Step) {
  const type = step?.type;
  if (type === 0 || type === 2 || type === 4 || type === 12) return 'left';
  if (type === 1 || type === 3 || type === 5 || type === 13) return 'right';
  if (type === 9) return 'uturn';
  if (type === 7 || type === 8) return 'roundabout';
  if (type === 10) return 'finish';
  return 'straight';
}
