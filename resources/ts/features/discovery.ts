import { $, $$, onActions, toast } from '../ui';
import { api } from '../http';
import { iconify } from '../icons';

const form = $<HTMLFormElement>('.discover-form');
if (form) {
  const field = $<HTMLInputElement>('input', form)!;
  const results = $('#search-results')!;
  const status = $('#search-status')!;
  let timer = 0;
  let request: AbortController | undefined;
  let expiryTimer = 0;
  function expireResults() {
    clearTimeout(expiryTimer);
    let next = Infinity;
    for (const result of results.querySelectorAll<HTMLElement>(
      '[data-expiry]',
    )) {
      const expiry = Number(result.dataset.expiry);
      if (expiry <= Date.now()) {
        const section = result.closest('.result-section');
        result.remove();
        if (!section?.querySelector('a')) section?.remove();
      } else next = Math.min(next, expiry);
    }
    if (Number.isFinite(next))
      expiryTimer = window.setTimeout(
        expireResults,
        Math.max(0, next - Date.now() + 20),
      );
    if (!results.childElementCount)
      status.textContent = 'Momen telah berakhir.';
  }
  window.addEventListener('pageshow', expireResults);
  function search(delay: number) {
    const mapLink = $<HTMLAnchorElement>('.discover-locations');
    if (mapLink) {
      const url = new URL(mapLink.href);
      url.searchParams.set('cari', field.value.trim().slice(0, 90));
      mapLink.href = url.toString();
    }
    clearTimeout(timer);
    request?.abort();
    timer = window.setTimeout(async () => {
      const url = new URL('/search', location.origin);
      const query = field.value.trim();
      if (query) url.searchParams.set('q', query);
      const controller = new AbortController();
      request = controller;
      results.setAttribute('aria-busy', 'true');
      try {
        const endpoint = new URL(url);
        endpoint.searchParams.set('fragment', '1');
        const response = await fetch(endpoint, { signal: controller.signal });
        if (!response.ok || response.redirected) throw Error();
        const content = await response.text();
        if (controller.signal.aborted) return;
        results.innerHTML = content;
        expireResults();
        iconify();
        history.replaceState(null, '', url);
        status.textContent =
          results.querySelectorAll('a:not(.photo-credit)').length +
          ' hasil pencarian';
      } catch {
        if (!controller.signal.aborted) toast('Pencarian gagal. Coba lagi.');
      } finally {
        if (request === controller) results.removeAttribute('aria-busy');
      }
    }, delay);
  }
  field.addEventListener('input', (e) => {
    if (!(e as InputEvent).isComposing) search(260);
  });
  form.addEventListener('submit', (event) => {
    event.preventDefault();
    search(0);
  });
}

onActions({
  async 'save-moment'(element, id) {
    const button = element as HTMLButtonElement;
    const save = button.getAttribute('aria-pressed') !== 'true';
    button.disabled = true;
    try {
      const result = await api(
        '/api/moments/' + id + '/save',
        save ? 'PUT' : 'DELETE',
      );
      const selector = '[data-action="save-moment"][data-id="' + id + '"]';
      const template = $<HTMLTemplateElement>('#pin-card-' + id);
      const matches = $$(selector);
      if (template) matches.push(...$$(selector, template.content));
      for (const item of [button, ...matches]) {
        item.setAttribute('aria-pressed', String(save));
        item.title = save ? 'Hapus dari Tersimpan' : 'Simpan momen';
        item.setAttribute('aria-label', item.title);
      }
      if (!save && $('[data-feed="saved"]')) {
        document.dispatchEvent(
          new CustomEvent('circle:moment-unsaved', { detail: id }),
        );
      }
      toast(result.message);
    } finally {
      button.disabled = false;
    }
  },
});
