import { $, busy, onActions, openDialog, toast, userId } from '../ui';
import { readPosition } from './location';

// Buka form momen atau laporan dan tampilkan pratinjau foto sebelum dikirim.
// PIC Roby (FR08/FR09) dan Azizah (FR16 untuk laporan).
const photo = $<HTMLInputElement>('#photo-input');
let previewUrl: string | undefined;

const audience = $<HTMLSelectElement>('#moment-audience');
const circleField = $('#moment-circle-field');
const circleSelect = $<HTMLSelectElement>('#moment-circle-field select');

// FormData melewati kolom yang disabled. Kosongkan pilihan lama saat audiens berubah.
function updateCircleField() {
  if (!circleField || !circleSelect) return;
  const chooseCircle = audience?.value === 'circle';
  circleField.hidden = !chooseCircle;
  circleSelect.disabled = !chooseCircle;
  circleSelect.required = chooseCircle;
  if (!chooseCircle) circleSelect.value = '';
}

audience?.addEventListener('change', updateCircleField);
window.addEventListener('pageshow', updateCircleField);
updateCircleField();

const momentForm = $<HTMLFormElement>('#create-moment form');
const useLocation = $<HTMLButtonElement>('#moment-use-location');
const clearLocation = $<HTMLButtonElement>('#moment-clear-location');
const status = $('#moment-location-status');

if (momentForm && useLocation && clearLocation && status) {
  const latitude = $<HTMLInputElement>('[name="latitude"]', momentForm)!;
  const longitude = $<HTMLInputElement>('[name="longitude"]', momentForm)!;
  const placeName = $<HTMLInputElement>('[name="place_name"]', momentForm)!;
  const dialog = momentForm.closest('dialog')!;
  const defaultStatus = status.textContent;
  let request = 0;

  useLocation.addEventListener('click', async () => {
    if (momentForm.getAttribute('aria-busy') === 'true') return;
    const current = ++request;
    useLocation.disabled = true;
    busy(momentForm, true);
    status.textContent = 'Sedang mengambil lokasi…';

    try {
      // Ambil satu posisi untuk foto ini. Fitur ini tidak memulai sesi berbagi lokasi.
      const { coords } = await readPosition();
      if (request !== current || !dialog.open) return;
      latitude.value = coords.latitude.toFixed(7);
      longitude.value = coords.longitude.toFixed(7);
      status.textContent = `Lokasi ditambahkan · ${coords.latitude.toFixed(5)}, ${coords.longitude.toFixed(5)} · akurasi sekitar ${Math.round(coords.accuracy)} m.`;
    } catch (error) {
      if (request !== current || !dialog.open) return;
      const detail =
        error instanceof Error
          ? error.message
          : 'Posisi belum tersedia. Periksa izin lokasi browser dan coba lagi.';
      status.textContent =
        latitude.value && longitude.value
          ? `${detail} Koordinat sebelumnya masih terisi.`
          : detail;
    } finally {
      if (request === current) {
        useLocation.disabled = false;
        busy(momentForm, false);
      }
    }
  });

  clearLocation.addEventListener('click', () => {
    if (
      momentForm.getAttribute('aria-busy') === 'true' &&
      !useLocation.disabled
    )
      return;
    ++request;
    if (useLocation.disabled) {
      useLocation.disabled = false;
      busy(momentForm, false);
    }
    latitude.value = '';
    longitude.value = '';
    placeName.value = '';
    status.textContent = defaultStatus;
  });

  dialog.addEventListener('close', () => {
    if (!useLocation.disabled) return;
    ++request;
    useLocation.disabled = false;
    busy(momentForm, false);
    status.textContent =
      latitude.value && longitude.value
        ? 'Koordinat sebelumnya masih terisi.'
        : defaultStatus;
  });
}

// Buat pratinjau dari file yang dipilih. Form di dialogs.blade.php yang mengunggahnya.
photo?.addEventListener('change', () => {
  if (previewUrl) URL.revokeObjectURL(previewUrl);
  const img = $<HTMLImageElement>('#photo-preview')!;
  const file = photo.files?.[0];
  if (!file) {
    img.hidden = true;
    return;
  }
  if (file.size > 5 * 1024 * 1024) {
    photo.value = '';
    img.hidden = true;
    toast('Pilih foto berukuran maksimal 5 MB.');
    return;
  }
  previewUrl = URL.createObjectURL(file);
  img.src = previewUrl;
  img.hidden = false;
});

onActions({
  // Klik Buat momen di header membuka dialog atau mengarahkan guest untuk login.
  'open-create'() {
    if (!userId) {
      location.href = '/login';
      return;
    }
    updateCircleField();
    openDialog('create-moment');
  },
  // Isikan ID momen tersembunyi sebelum laporan dikirim.
  report(_button, id) {
    $<HTMLInputElement>('#report-dialog [name="moment_id"]')!.value =
      String(id);
    openDialog('report-dialog');
  },
});
