import { api } from '../http';
import { $, $$, openDialog } from '../ui';
import { readPosition } from './location/geolocation';
import { distance, type Point } from './map-tools';
import type { Route } from './route-session';
import { duration, meters, arrival } from './guidance';

// Hitung sekali per moda. Memilih hasil tidak mengirim permintaan yang sama lagi.
export function routePicker(
  select: (
    data: Route,
    origin: Point,
    to: Point,
    title: string,
    mode: string,
  ) => void,
) {
  const sheet = $<HTMLDialogElement>('#route-options')!;
  const status = $('#route-status')!;
  const buttons = $$<HTMLButtonElement>('[data-route-mode]', sheet);
  let active: AbortController | undefined;
  sheet.addEventListener('close', () => {
    if (!sheet.open) active?.abort();
  });
  async function open(to: Point, title: string) {
    active?.abort();
    const request = new AbortController();
    active = request;
    const signal = request.signal;
    if (!sheet.open) openDialog('route-options');
    $('#route-dest')!.textContent = title;
    status.textContent = 'Mencari posisi awal…';
    $('#route-retry')!.hidden = true;
    $('#route-retry')!.onclick = () => void open(to, title);
    sheet.setAttribute('aria-busy', 'true');
    for (const button of buttons) {
      button.disabled = true;
      button.onclick = null;
      $('small', button)!.textContent = 'Menghitung…';
    }
    try {
      const { coords } = await readPosition();
      if (signal.aborted) return;
      if (coords.accuracy > 100)
        throw Error('Gunakan GPS presisi untuk menentukan titik awal.');
      const from: Point = [coords.longitude, coords.latitude];
      if (distance(from, to) < 15 && coords.accuracy < 30)
        throw Error('Tujuan sudah dekat. Periksa titiknya di peta.');
      status.textContent = 'Membandingkan rute…';
      let valid = 0;
      await Promise.all(
        buttons.map(async (button) => {
          const label = $('small', button)!;
          try {
            const data = await api<Route>(
              '/api/directions',
              'POST',
              { from, to, profile: button.dataset.routeMode },
              signal,
            );
            if (signal.aborted) return;
            if (data.points.length < 2 || data.summary.distance < 1)
              throw Error();
            label.textContent =
              meters(data.summary.distance) +
              ' · ' +
              duration(data.summary.duration) +
              ' · Tiba ' +
              arrival(data.summary.duration);
            button.disabled = false;
            valid++;
            button.onclick = () => {
              request.abort();
              sheet.close();
              select(data, from, to, title, button.dataset.label!);
            };
          } catch (error) {
            if (!signal.aborted)
              label.textContent =
                (error as Error).message || 'Rute tidak tersedia';
          }
        }),
      );
      if (!signal.aborted) {
        status.textContent = valid
          ? 'Pilih moda untuk melihat perjalanan di peta.'
          : 'Belum ada rute yang tersedia.';
        $('#route-retry')!.hidden = valid === buttons.length;
      }
    } catch (e) {
      if (!signal.aborted) {
        status.textContent =
          e instanceof Error ? e.message : 'Periksa izin lokasi di perangkat.';
        for (const button of buttons)
          $('small', button)!.textContent = 'Belum dihitung';
        $('#route-retry')!.hidden = false;
      }
    } finally {
      if (active === request) sheet.setAttribute('aria-busy', 'false');
    }
  }
  return open;
}
