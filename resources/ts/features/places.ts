import '../../css/areas.css';
import { api } from '../http';
import { iconify } from '../icons';
import {
  $,
  busy,
  confirmAction,
  escapeHtml,
  onActions,
  toast,
  openDialog,
  closeDialog,
  formError,
  parseDate,
} from '../ui';
import { readPosition } from './location/geolocation';

// PIC Azizah (FR12). Bentuk data tempat yang dikembalikan PlaceController.
export type Place = {
  id: number;
  name: string;
  note: string;
  media: string | null;
  video: boolean;
  alerts: { circles?: number[]; friends?: number[]; radius: number } | null;
  last_visit: string | null;
  latitude: number;
  longitude: number;
};

// Buka tempat privat di peta CIRCLE. Tombol Bagikan tetap mengirim tautan koordinat umum.
let saved: Place[] = [];
async function loadPlaces() {
  if (!$('#place-results')) return;
  try {
    const rows = await api<Place[]>('/api/places');
    saved = rows;
    const recent = $('#recent-places')!;
    recent.replaceChildren();
    const visits = rows
      .filter((p) => p.last_visit)
      .sort((a, b) => b.last_visit!.localeCompare(a.last_visit!));
    if (visits.length) {
      recent.innerHTML =
        '<h2>Terakhir dikunjungi</h2>' +
        visits
          .slice(0, 6)
          .map(
            (p) =>
              `<a href="/map?place=${p.id}" class="btn-light">${escapeHtml(p.name)} · ${parseDate(p.last_visit!).toLocaleString('id-ID', { dateStyle: 'short', timeStyle: 'short' })}</a>`,
          )
          .join('');
    }
    $('#place-results')!.innerHTML = rows.length
      ? rows
          .map((p) => {
            const url = `https://www.google.com/maps/search/?api=1&query=${Number(p.latitude)},${Number(p.longitude)}`;
            const media = p.media
              ? p.video
                ? `<video controls playsinline preload="metadata" src="${escapeHtml(p.media)}"></video>`
                : `<img alt="" src="${escapeHtml(p.media)}" loading="lazy" referrerpolicy="no-referrer">`
              : '<i data-lucide="map-pinned"></i><span>Tempat pribadi</span>';
            return `<article class="circle-card">
              <div class="circle-art saved-art">
                ${media}
                <label class="change-media icon-btn" title="Ubah foto atau video">
                  <i data-lucide="image-plus"></i>
                  <input type="file" class="sr-only" data-edit-media="${p.id}" accept="image/jpeg,image/png,image/webp,video/mp4,video/webm" aria-label="Ubah foto atau video tempat">
                </label>
                <button type="button" class="icon-btn" data-action="delete-place" data-id="${p.id}" aria-label="Hapus ${escapeHtml(p.name)}" title="Hapus tempat"><i data-lucide="trash-2"></i></button>
              </div>
              <h2>${escapeHtml(p.name)}</h2>
              ${p.note ? '<p class="muted">' + escapeHtml(p.note) + '</p>' : ''}
              <div class="button-row">
                <a class="btn-primary" href="/map?place=${Number(p.id)}">Lihat di peta <i data-lucide="map-pin"></i></a>
                <button type="button" data-action="edit-fence" data-id="${p.id}" class="btn-light">
                  <i data-lucide="bell"></i>${p.alerts ? 'Tiba & pergi · ' + Number(p.alerts.radius) + ' m' : 'Atur pengingat'}
                </button>
                <button class="btn-light" data-action="share-place" data-text="${escapeHtml(p.name + ' · ' + url)}">Bagikan</button>
              </div>
            </article>`;
          })
          .join('')
      : '<div class="empty-state"><h2>Tempat favorit berikutnya menunggu.</h2><p>Simpan titik temu pertamamu.</p><button class="btn-primary" data-open="save-place">Simpan tempat</button></div>';
    iconify();
  } catch (error) {
    $('#place-results')!.textContent = (error as Error).message;
  }
}
void loadPlaces();
$('#place-results')?.addEventListener('change', async (e) => {
  const input = e.target as HTMLInputElement;
  const id = input.dataset.editMedia;
  const file = input.files?.[0];
  if (!id || !file) return;
  if (file.size > 30 * 1024 * 1024) {
    toast('Maksimal 30 MB.');
    input.value = '';
    return;
  }
  const data = new FormData();
  data.set('_method', 'PUT');
  data.set('media', file);
  input.disabled = true;
  try {
    const result = await api('/api/places/' + id + '/media', 'POST', data);
    await loadPlaces();
    toast(result.message);
  } catch (error) {
    toast((error as Error).message);
  } finally {
    input.disabled = false;
    input.value = '';
  }
});
$<HTMLFormElement>('#save-place form')?.addEventListener(
  'circle:saved',
  (event) => {
    (event.currentTarget as HTMLFormElement).reset();
    $('#place-location-feedback')!.textContent = '';
    document.dispatchEvent(new Event('circle:areas-changed'));
    void loadPlaces();
  },
);

for (const field of document.querySelectorAll(
  '#save-place input[type=number]',
)) {
  field.addEventListener('input', () => {
    $<HTMLInputElement>('#save-place input[name=venue_id]')!.value = '';
    $('#place-location-feedback')!.textContent =
      'Menggunakan koordinat pilihanmu.';
  });
}
const useLocation = $<HTMLButtonElement>('#place-use-location');
useLocation?.addEventListener('click', async () => {
  const form = useLocation.form!;
  const feedback = $('#place-location-feedback', form)!;
  useLocation.disabled = true;
  busy(form, true);
  feedback.textContent = 'Mengambil lokasi perangkat…';
  try {
    const { coords } = await readPosition();
    $<HTMLInputElement>('[name="venue_id"]', form)!.value = '';
    $<HTMLInputElement>('[name="latitude"]', form)!.value =
      coords.latitude.toFixed(7);
    $<HTMLInputElement>('[name="longitude"]', form)!.value =
      coords.longitude.toFixed(7);
    feedback.textContent = `Koordinat terisi. Perkiraan akurasi ±${Math.round(coords.accuracy)} m.`;
  } catch {
    feedback.textContent =
      'Lokasi belum tersedia. Periksa izin browser atau isi koordinat secara manual.';
  } finally {
    useLocation.disabled = false;
    busy(form, false);
  }
});

const editor = $<HTMLFormElement>('#edit-alerts');
editor?.addEventListener('submit', async (event) => {
  event.preventDefault();
  busy(editor, true);
  const data = new FormData(editor);
  data.set('_method', 'PATCH');
  try {
    const result = await api(
      '/api/places/' + editor.dataset.id + '/alerts',
      'POST',
      data,
    );
    closeDialog(editor.closest('dialog')!);
    toast(result.message);
    document.dispatchEvent(new Event('circle:areas-changed'));
    await loadPlaces();
  } catch (error) {
    formError(editor, error);
  } finally {
    busy(editor, false);
  }
});
onActions({
  'edit-fence'(_, id) {
    const place = saved.find((p) => p.id === id);
    if (place) editArea(place);
  },
});
export function editArea(place: Place) {
  if (!place || !editor) return;
  editor.reset();
  editor.dataset.id = String(place.id);
  $('.form-error', editor)!.hidden = true;
  $<HTMLInputElement>(
    'input[name=radius][value="' + (place.alerts?.radius || 150) + '"]',
    editor,
  )!.checked = true;
  $('#alert-settings h2')!.textContent = 'Pengingat · ' + place.name;
  for (const check of editor.querySelectorAll<HTMLInputElement>(
    'input[type=checkbox]',
  )) {
    const values =
      check.name === 'circles[]'
        ? place.alerts?.circles
        : place.alerts?.friends;
    check.checked = !!values?.map(Number).includes(Number(check.value));
  }
  openDialog('alert-settings');
}
onActions({
  // Setelah konfirmasi, hapus tempat melalui API dan perbarui kartu.
  'delete-place'(_button, id) {
    confirmAction('Hapus tempat ini dari daftar tersimpan?', async () => {
      await api(`/api/places/${id}`, 'DELETE');
      await loadPlaces();
    });
  },
  // Buka menu berbagi perangkat jika tersedia. Jika tidak, salin tautan.
  async 'share-place'(button) {
    const text = button.dataset.text!;
    if (navigator.share) await navigator.share({ text });
    else if (navigator.clipboard) {
      await navigator.clipboard.writeText(text);
      toast('Tautan titik temu disalin.');
    } else toast(text);
  },
});
