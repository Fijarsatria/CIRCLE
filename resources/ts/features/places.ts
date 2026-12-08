import { api } from '../http';
import { iconify } from '../icons';
import { $, busy, confirmAction, escapeHtml, onActions, toast } from '../ui';
import { readPosition } from './location';

// PIC Azizah (FR12). Bentuk data tempat yang dikembalikan PlaceController.
type Place = {
  id: number;
  name: string;
  note: string;
  latitude: number;
  longitude: number;
};

// Buka tempat privat di peta CIRCLE. Tombol Bagikan tetap mengirim tautan koordinat umum.
async function loadPlaces() {
  if (!$('#place-results')) return;
  try {
    const rows = await api<Place[]>('/api/places');
    $('#place-results')!.innerHTML = rows.length
      ? rows
          .map((p) => {
            const url = `https://www.google.com/maps/search/?api=1&query=${Number(p.latitude)},${Number(p.longitude)}`;
            return `<article class="circle-card"><div class="circle-art"><i data-lucide="map-pinned"></i><span>TEMPAT TERSIMPAN</span></div><h2>${escapeHtml(p.name)}</h2><p class="muted">${escapeHtml(p.note)}</p><div class="button-row"><a class="btn-primary" href="/map?place=${Number(p.id)}">Lihat di peta <i data-lucide="map-pin"></i></a><button class="btn-light" data-action="share-place" data-text="${escapeHtml(p.name + ' · ' + url)}">Bagikan</button><button class="danger-link" data-action="delete-place" data-id="${p.id}">Hapus</button></div></article>`;
          })
          .join('')
      : '<div class="empty-state"><h2>Tempat favorit berikutnya menunggu.</h2><p>Simpan titik temu pertamamu.</p><button class="btn-primary" data-open="save-place">Simpan tempat</button></div>';
    iconify();
  } catch (error) {
    $('#place-results')!.textContent = (error as Error).message;
  }
}
void loadPlaces();
$<HTMLFormElement>('form[data-api="/api/places"]')?.addEventListener('circle:saved', (event) => {
  (event.currentTarget as HTMLFormElement).reset();
  $('#place-location-feedback')!.textContent = '';
  void loadPlaces();
});

const useLocation = $<HTMLButtonElement>('#place-use-location');
useLocation?.addEventListener('click', async () => {
  const form = useLocation.form!;
  const feedback = $('#place-location-feedback', form)!;
  useLocation.disabled = true;
  busy(form, true);
  feedback.textContent = 'Mengambil lokasi perangkat…';
  try {
    const { coords } = await readPosition();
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
