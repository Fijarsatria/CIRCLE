import { api } from '../http';
import { iconify } from '../icons';

type Place = { name: string; subtitle: string; tag: string };

export function setupPlaceSearch(
  dialog: HTMLDialogElement,
  input: HTMLInputElement,
  list: HTMLElement,
) {
  const status = document.createElement('p');
  status.className = 'tag-status';
  status.setAttribute('role', 'status');
  const world = document.createElement('button');
  world.type = 'button';
  world.className = 'text-link tag-world';
  input.after(status, world);
  let select: HTMLSelectElement | null = null;
  let timer = 0;
  let wide = false;
  let request: AbortController | undefined;

  function cancel() {
    clearTimeout(timer);
    request?.abort();
    list.querySelectorAll('[data-map-result]').forEach((el) => el.remove());
  }

  function lookup() {
    cancel();
    const field = select;
    if (!field) return;
    const q = input.value.trim();
    world.textContent = wide ? 'Cari di Indonesia' : 'Cari di seluruh dunia';
    status.textContent =
      'Ketik minimal 2 karakter untuk mencari alamat atau tempat di peta.';
    if (q.length < 2) return;
    status.textContent = 'Mencari di peta…';
    const task = (request = new AbortController());
    timer = window.setTimeout(async () => {
      try {
        const hits = await api<Place[]>(
          '/api/map/search',
          'POST',
          { q, world: wide, for_moment: true },
          task.signal,
        );
        if (task.signal.aborted) return;
        status.textContent = hits.length
          ? 'Peta · OpenStreetMap · ' + hits.length + ' hasil'
          : 'Tidak ada hasil tambahan di peta.';
        const rows = hits.map((hit) => {
          const row = document.createElement('button');
          row.type = 'button';
          row.dataset.mapResult = '';
          row.innerHTML =
            '<i data-lucide="map-pin"></i><span><strong></strong><small></small></span>';
          row.querySelector('strong')!.textContent = hit.name;
          row.querySelector('small')!.textContent = hit.subtitle;
          row.onclick = () => {
            field.querySelector('option[data-tag]')?.remove();
            const option = new Option(hit.name, '', false, true);
            option.dataset.tag = hit.tag;
            field.append(option);
            option.selected = true;
            field.dispatchEvent(new Event('change', { bubbles: true }));
            dialog.close();
          };
          return row;
        });
        list.append(...rows);
        iconify();
      } catch {
        if (!task.signal.aborted)
          status.textContent =
            'Peta tidak terhubung. Daftar tempat Circle tetap bisa dipilih.';
      }
    }, 420);
  }

  // Nilai kosong pada opsi eksternal tidak pernah dipakai sebagai ID tempat lokal.
  const venue = document.querySelector<HTMLSelectElement>('#moment-venue');
  venue?.form?.addEventListener('formdata', (event) => {
    const tag = venue.selectedOptions[0]?.dataset.tag;
    if (tag) event.formData.set('map_tag', tag);
  });
  venue?.form?.addEventListener('reset', () =>
    venue.querySelector('option[data-tag]')?.remove(),
  );
  venue?.addEventListener('change', () => {
    if (!venue.selectedOptions[0]?.dataset.tag)
      venue.querySelector('option[data-tag]')?.remove();
  });
  input.addEventListener('input', lookup);
  world.onclick = () => {
    wide = !wide;
    lookup();
  };
  dialog.addEventListener('close', cancel);
  return (field: HTMLSelectElement | null) => {
    select = field;
    wide = false;
    status.hidden = world.hidden = !field;
    input.placeholder = field
      ? 'Cari tempat, jalan, atau alamat'
      : 'Cari pilihan';
    input.setAttribute('aria-label', input.placeholder);
    input.maxLength = field ? 90 : 150;
    lookup();
  };
}
