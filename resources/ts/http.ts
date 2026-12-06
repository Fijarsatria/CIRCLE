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

// Form dengan data-api memakai alur validasi dan umpan balik yang sama.
for (const form of $$<HTMLFormElement>('form[data-api]'))
  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    if (form.getAttribute('aria-busy') === 'true') return;
    busy(form, true);
    const error = $<HTMLElement>('.form-error', form);
    if (error) error.hidden = true;
    try {
      const result = await api<{ message: string; id?: number }>(
        form.dataset.api!,
        form.dataset.method || 'POST',
        new FormData(form),
      );
      toast(result.message);
      if (form.dataset.api === '/api/reports') {
        document.dispatchEvent(new Event('circle:notifications-changed'));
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
      if (form.dataset.reload) window.setTimeout(() => location.reload(), 500);
    } catch (error) {
      formError(form, error);
    } finally {
      busy(form, false);
    }
  });
