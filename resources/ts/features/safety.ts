import { api } from '../http';
import { $, $$, busy, openDialog, userId, toast } from '../ui';
import { recentLiveFix } from './location';
import { readPosition } from './location/geolocation';
const form = $<HTMLFormElement>('#sos-form');
if (form) {
  const key = 'circle.sos.' + userId;
  const choices = $$<HTMLInputElement>('.recipient-list input', form);
  const status = $('#sos-status')!;
  const value = (c: HTMLInputElement) => c.name + c.value;
  try {
    const saved = JSON.parse(localStorage.getItem(key) || '[]');
    choices.forEach((c) => (c.checked = saved.includes(value(c))));
  } catch {}
  $('#remember-sos')!.onclick = () => {
    try {
      localStorage.setItem(
        key,
        JSON.stringify(choices.filter((c) => c.checked).map(value)),
      );
      status.textContent = 'Pilihan disimpan di perangkat ini.';
    } catch {
      status.textContent = 'Perangkat tidak mengizinkan penyimpanan.';
    }
  };
  $('#need-help')!.onclick = () => {
    $<HTMLDialogElement>('#check-in')!.close();
    openDialog('sos-sheet');
  };
  form.closest('dialog')!.addEventListener('circle:dialog-opened', () => {
    status.textContent = '';
  });
  form.onsubmit = async (e) => {
    e.preventDefault();
    if (!choices.some((c) => c.checked)) {
      status.textContent = 'Pilih penerima SOS.';
      return;
    }
    if (form.getAttribute('aria-busy') === 'true') return;
    const data = new FormData(form);
    const dialog = form.closest('dialog')!;
    let cancelled = false;
    const cancel = () => {
      cancelled = true;
    };
    dialog.addEventListener('close', cancel);
    busy(form, true);
    try {
      if (data.has('position')) {
        status.textContent = 'Mengambil posisi, maksimal 4 detik…';
        const location =
          recentLiveFix() ??
          (await Promise.race([
            readPosition().catch(() => null),
            new Promise<null>((resolve) =>
              setTimeout(() => resolve(null), 4000),
            ),
          ]));
        if (
          location &&
          location.coords.accuracy <= 100 &&
          Date.now() - location.timestamp < 60000
        ) {
          for (const field of ['latitude', 'longitude', 'accuracy'] as const)
            data.set(field, String(location.coords[field]));
          data.set('located_at', String(Math.round(location.timestamp)));
        }
      }
      if (cancelled || !dialog.open) return;
      status.textContent = 'Mengirim SOS…';
      const result = await api('/api/sos', 'POST', data);
      status.textContent = result.message;
      toast(result.message);
    } catch (error) {
      status.textContent =
        'Pengiriman belum terkonfirmasi. ' + (error as Error).message;
    } finally {
      busy(form, false);
      dialog.removeEventListener('close', cancel);
    }
  };
}
