import { api } from '../http';
import { iconify } from '../icons';
import { $, confirmAction, escapeHtml, onActions, toast } from '../ui';

// Muat tempat milik pengguna dan siapkan tautan Google Maps untuk titik temu.
// PIC Azizah (FR12). Bentuk data tempat yang dikembalikan PlaceController.
type Place = {
  id: number;
  name: string;
  note: string;
  latitude: number;
  longitude: number;
};

// Isi #place-results dari MySQL melalui GET /api/places dan siapkan tautan koordinat.
async function loadPlaces() {
  if (!$('#place-results')) return;
  try {
    const rows = await api<Place[]>('/api/places');
    $('#place-results')!.innerHTML = rows.length
      ? rows
          .map((p) => {
            const url = `https://www.google.com/maps/search/?api=1&query=${Number(p.latitude)},${Number(p.longitude)}`;
            return `<article class="circle-card"><div class="circle-art"><i data-lucide="map-pinned"></i><span>TEMPAT TERSIMPAN</span></div><h2>${escapeHtml(p.name)}</h2><p class="muted">${escapeHtml(p.note)}</p><div class="button-row"><a class="btn-primary" href="${url}" target="_blank" rel="noopener">Buka peta <i data-lucide="arrow-up-right"></i></a><button class="btn-light" data-action="share-place" data-text="${escapeHtml(p.name + ' · ' + url)}">Bagikan</button><button class="danger-link" data-action="delete-place" data-id="${p.id}">Hapus</button></div></article>`;
          })
          .join('')
      : '<div class="empty-state"><h2>Tempat favorit berikutnya menunggu.</h2><p>Simpan titik temu pertamamu.</p><button class="btn-primary" data-open="save-place">Simpan tempat</button></div>';
    iconify();
  } catch (error) {
    $('#place-results')!.textContent = (error as Error).message;
  }
}
void loadPlaces();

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
