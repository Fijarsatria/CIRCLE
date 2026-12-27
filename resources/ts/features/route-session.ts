import { $, userId, toast } from '../ui';
import type { Point } from './map-tools';

export type Step = {
  instruction: string;
  type?: number;
  name?: string;
  way_points: [number, number];
};
export type Route = {
  points: Point[];
  summary: { duration: number; distance: number };
  steps: Step[];
};
export type Travel = {
  route: Route;
  title: string;
  destination: Point;
  mode: string;
  started: boolean;
  progress: number;
  time: number;
};
const key = 'circle.journey.' + userId;
// Hanya simpan pilihan di tab yang sedang dipakai. Jangan simpan riwayat posisi GPS.
export function readTravel(): Travel | null {
  try {
    const trip = JSON.parse(
      sessionStorage.getItem(key) || 'null',
    ) as Travel | null;
    if (
      trip &&
      trip.route.points.length > 1 &&
      Date.now() - trip.time < 6 * 3600000
    )
      return trip;
    sessionStorage.removeItem(key);
  } catch {}
  return null;
}
export function saveTravel(trip: Travel | null) {
  try {
    if (trip) sessionStorage.setItem(key, JSON.stringify(trip));
    else sessionStorage.removeItem(key);
  } catch {
    if (trip) toast('Rute hanya tersedia di halaman ini.');
  }
}
for (const form of document.querySelectorAll('form[action="/logout"]'))
  form.addEventListener('submit', () => saveTravel(null));

function resumeLink() {
  const link = $('#resume-route');
  if (!link) return;
  const trip = readTravel();
  link.hidden = !trip;
  if (trip)
    $('span', link)!.textContent =
      (trip.started ? 'Lanjutkan navigasi' : 'Lihat rute') + ' · ' + trip.title;
}
resumeLink();
window.addEventListener('pageshow', resumeLink);
