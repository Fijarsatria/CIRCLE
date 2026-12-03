import { $, $$, busy, closeDialog, formError, toast } from './ui';

// Semua request JSON memakai sesi Laravel dan token CSRF dari layout Blade.
export async function api<T = { message: string }>(
  path: string,
  method = 'GET',
  data?: FormData | Record<string, unknown>,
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
      throw new Error('Sesi berakhir. Masuk kembali untuk melanjutkan.');
    if (response.status === 419)
      throw new Error(
        'Sesi formulir berakhir. Muat ulang halaman lalu coba lagi.',
      );
    throw new Error(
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
      const result = await api(
        form.dataset.api!,
        form.dataset.method || 'POST',
        new FormData(form),
      );
      toast(result.message);
      const dialog = form.closest('dialog');
      if (dialog) closeDialog(dialog);
      if (form.dataset.reload) window.setTimeout(() => location.reload(), 500);
    } catch (error) {
      formError(form, error);
    } finally {
      busy(form, false);
    }
  });
