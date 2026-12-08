import { api } from '../http';
import {
  $,
  busy,
  confirmAction,
  formError,
  onActions,
  openDialog,
  toast,
  userId,
} from '../ui';
import { readPosition } from './location';

// Buka form momen atau laporan dan tampilkan pratinjau foto sebelum dikirim.
// PIC Roby (FR08/FR09) dan Azizah (FR16 untuk laporan).
const mediaInput = $<HTMLInputElement>('#moment-media-input');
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

mediaInput?.addEventListener('change', () => {
  const uploadForm = mediaInput.form!;
  $('.form-error', uploadForm)!.hidden = true;
  if (previewUrl) URL.revokeObjectURL(previewUrl);
  const image = $<HTMLImageElement>('#photo-preview')!;
  const video = $<HTMLVideoElement>('#video-preview')!;
  video.pause();
  video.removeAttribute('src');
  video.load();
  image.removeAttribute('src');
  image.hidden = video.hidden = true;
  const file = mediaInput.files?.[0];
  if (!file) return;
  const isVideo =
    file.type.startsWith('video/') || /\.(mp4|webm)$/i.test(file.name);
  const limit = Number(
    isVideo ? mediaInput.dataset.videoLimit : mediaInput.dataset.photoLimit,
  );
  if (file.size > limit) {
    mediaInput.value = '';
    formError(
      uploadForm,
      new Error(
        `Pilih ${isVideo ? 'video' : 'foto'} berukuran maksimal ${limit / 1024 / 1024} MB.`,
      ),
    );
    return;
  }
  previewUrl = URL.createObjectURL(file);
  const preview = isVideo ? video : image;
  preview.src = previewUrl;
  preview.hidden = false;
});
$('#create-moment')?.addEventListener('close', () =>
  $<HTMLVideoElement>('#video-preview')?.pause(),
);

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
    openReport(
      'moment_id',
      id,
      'Laporkan momen',
      'Admin akan meninjau teks momen yang kamu laporkan.',
    );
  },
  'delete-moment'(_button, id) {
    confirmAction('Hapus momen ini dari feed dan peta?', async () => {
      const result = await api(`/api/moments/${id}`, 'DELETE');
      toast(result.message);
      document.dispatchEvent(new CustomEvent('circle:moment-deleted', { detail: id }));
    });
  },
  'report-user'(button, id) {
    openReport(
      'reported_user_id',
      id,
      `Laporkan ${button.dataset.name || 'pengguna'}`,
      'Laporan hanya dikirim ke admin. Pengguna ini tidak menerima identitas pelapor.',
    );
  },
});

function openReport(field: string, id: number, title: string, help: string) {
  const form = $<HTMLFormElement>('#report-dialog form')!;
  form.reset();
  $<HTMLInputElement>(`[name="${field}"]`, form)!.value = String(id);
  $('.form-error', form)!.hidden = true;
  $('#report-title')!.textContent = title;
  $('#report-help')!.textContent = help;
  openDialog('report-dialog');
}
