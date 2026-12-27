import { clearPublishedDraft } from './features/drafts';
import { $, $$, busy, closeDialog, formError, toast } from './ui';

export class RequestError extends Error {
  constructor(
    public status: number,
    message: string,
  ) {
    super(message);
  }
}

// Semua request JSON memakai sesi Laravel dan token CSRF dari layout Blade.
export async function api<T = { message: string }>(
  path: string,
  method = 'GET',
  data?: FormData | Record<string, unknown>,
  signal?: AbortSignal,
): Promise<T> {
  const headers: Record<string, string> = {
    Accept: 'application/json',
    'X-Requested-With': 'XMLHttpRequest',
    'X-CSRF-TOKEN': $('meta[name="csrf-token"]')!.getAttribute('content')!,
  };
  if (data && !(data instanceof FormData))
    headers['Content-Type'] = 'application/json';
  let response: Response;
  try {
    response = await fetch(path, {
      method,
      headers,
      credentials: 'same-origin',
      cache: 'no-store',
      signal,
      body:
        data instanceof FormData
          ? data
          : data
            ? JSON.stringify(data)
            : undefined,
    });
  } catch {
    throw new Error('Koneksi terputus. Periksa internet lalu coba lagi.');
  }
  const payload = await response.json().catch(() => ({
    message: 'Layanan belum dapat dihubungi. Coba lagi.',
  }));
  if (!response.ok) {
    if (response.status === 401)
      throw new RequestError(
        401,
        'Sesi berakhir. Masuk kembali untuk melanjutkan.',
      );
    if (response.status === 419)
      throw new RequestError(
        419,
        'Sesi formulir berakhir. Muat ulang halaman lalu coba lagi.',
      );
    throw new RequestError(
      response.status,
      payload.errors
        ? Object.values(payload.errors).flat().join('\n')
        : payload.message,
    );
  }
  return payload as T;
}

// Posisi sekali pakai. Tidak membuat atau mengubah sesi lokasi live.
async function attachPosition(data: FormData, form: HTMLFormElement) {
  if (!window.isSecureContext || !navigator.geolocation)
    throw new Error('Buka lewat HTTPS atau localhost untuk mengakses lokasi.');
  const dialog = form.closest('dialog');
  let cancelled = false;
  const cancel = () => {
    cancelled = true;
  };
  dialog?.addEventListener('close', cancel);
  try {
    const position = await new Promise<GeolocationPosition>((resolve, reject) =>
      navigator.geolocation.getCurrentPosition(
        resolve,
        (error) =>
          reject(
            new Error(
              error.code === 1
                ? 'Izinkan lokasi di pengaturan browser untuk mengirim.'
                : 'Belum mendapat posisi. Aktifkan GPS lalu coba lagi.',
            ),
          ),
        { enableHighAccuracy: true, maximumAge: 0, timeout: 15000 },
      ),
    );
    if (cancelled || !dialog?.open || dialog.classList.contains('is-closing'))
      return false;
    const { latitude, longitude, accuracy } = position.coords;
    if (accuracy > 100)
      throw new Error(
        'Akurasi lokasi saat ini ' +
          Math.ceil(accuracy) +
          ' m. Aktifkan lokasi presisi hingga akurasinya 100 m atau lebih baik.',
      );
    data.set('latitude', String(latitude));
    data.set('longitude', String(longitude));
    data.set('accuracy', String(accuracy));
    data.set('located_at', String(Math.round(position.timestamp)));
    return true;
  } finally {
    dialog?.removeEventListener('close', cancel);
  }
}

// Form dengan data-api memakai alur validasi dan umpan balik yang sama.
for (const form of $$<HTMLFormElement>('form[data-api]'))
  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    if (form.getAttribute('aria-busy') === 'true') return;
    busy(form, true);
    const error = $<HTMLElement>('.form-error', form);
    if (error) error.hidden = true;
    try {
      const data = new FormData(form);
      if (form.hasAttribute('data-geo') && !(await attachPosition(data, form)))
        return;
      const result = await api<{ message: string; id?: number }>(
        form.dataset.api!,
        form.dataset.method || 'POST',
        data,
      );
      toast(result.message);
      if (form.dataset.api === '/api/venues') form.reset();
      if (form.dataset.api === '/api/reports') {
        document.dispatchEvent(new Event('circle:notifications-changed'));
      }
      if (form.hasAttribute('data-moment-create') && result.id) {
        await clearPublishedDraft();
      }
      const dialog = form.closest('dialog');
      if (dialog) closeDialog(dialog);
      if (form.hasAttribute('data-circle-create')) {
        form.reset();
        document.dispatchEvent(new Event('circle:memberships-changed'));
      }
      if (form.hasAttribute('data-moment-create') && result.id) {
        location.assign(`/moments?moment=${result.id}`);
        return;
      }
      form.dispatchEvent(new Event('circle:saved', { bubbles: true }));
    } catch (error) {
      formError(form, error);
    } finally {
      busy(form, false);
    }
  });
