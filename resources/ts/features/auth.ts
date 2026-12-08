import { $, busy, formError } from '../ui';

const form = $<HTMLFormElement>('[data-auth-form]');

if (form) {
  const token = $<HTMLInputElement>('[name="_token"]', form)!;
  const feedback = $('.form-error', form)!;

  form.addEventListener('submit', async (event) => {
    event.preventDefault();
    if (form.getAttribute('aria-busy') === 'true') return;
    busy(form, true);
    feedback.hidden = true;
    const controller = new AbortController();
    const timeout = window.setTimeout(() => controller.abort(), 7000);

    try {
      const response = await fetch('/auth/form-session', {
        credentials: 'same-origin',
        cache: 'no-store',
        signal: controller.signal,
      });
      if (!response.ok) throw new Error();
      const session = await response.json();
      if (typeof session.token !== 'string' || !session.token)
        throw new Error();
      token.value = session.token;
      HTMLFormElement.prototype.submit.call(form);
    } catch {
      busy(form, false);
      formError(
        form,
        new Error('Sesi belum dapat dimuat. Periksa koneksi lalu coba lagi.'),
      );
    } finally {
      window.clearTimeout(timeout);
    }
  });

  window.addEventListener('pageshow', () => busy(form, false));
}
