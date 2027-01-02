import { openCamera } from './camera';
import { readPosition } from './location/geolocation';
import { api } from '../http';
import {
  $,
  confirmAction,
  formError,
  onActions,
  openDialog,
  toast,
  userId,
} from '../ui';

// Buka form momen atau laporan dan tampilkan pratinjau foto sebelum dikirim.
// PIC Roby (FR08/FR09) dan Azizah (FR16 untuk laporan).
const nearby = $<HTMLButtonElement>('#nearby-options');
const selector = $<HTMLSelectElement>('#moment-venue');
const nearbyStatus = $('#nearby-status');
if (nearby && selector && nearbyStatus) {
  const options = Array.from(selector.options).slice(1);
  const reset = () => {
    options.forEach((option) => (option.hidden = false));
    nearbyStatus.hidden = true;
    nearby.textContent =
      'Cari tempat dalam ' + selector.dataset.distance + ' m';
    delete nearby.dataset.filtered;
  };
  $('#create-moment')?.addEventListener('close', reset);
  nearby.addEventListener('click', async () => {
    if (nearby.dataset.filtered) return reset();
    nearby.disabled = true;
    nearbyStatus.hidden = false;
    nearbyStatus.textContent = 'Memeriksa posisi perangkat…';
    try {
      const { coords } = await readPosition();
      if (!nearby.closest('dialog')?.open) return;
      if (coords.accuracy > 100)
        throw Error(
          'Aktifkan lokasi presisi agar akurasinya 100 m atau lebih baik.',
        );
      const rad = Math.PI / 180;
      let count = 0;
      for (const option of options) {
        const north = (Number(option.dataset.lat) - coords.latitude) * rad;
        const east =
          (Number(option.dataset.lng) - coords.longitude) *
          rad *
          Math.cos(coords.latitude * rad);
        const distance = Math.hypot(north, east) * 6371000;
        option.hidden = distance > Number(selector.dataset.distance);
        if (!option.hidden) count++;
      }
      if (
        selector.selectedOptions[0]?.hidden ||
        selector.selectedOptions[0]?.dataset.tag
      ) {
        selector.value = '';
        selector.dispatchEvent(new Event('change'));
      }
      nearbyStatus.textContent = count
        ? count + ' tempat terdekat. Pilih dari daftar lokasi.'
        : 'Belum ada tempat di dekatmu. Gunakan posisi saat ini.';
      nearby.dataset.filtered = 'true';
      nearby.textContent = 'Tampilkan seluruh tempat';
    } catch (error) {
      nearbyStatus.textContent =
        error instanceof Error
          ? error.message
          : 'Izinkan lokasi di browser dan aktifkan GPS.';
    } finally {
      nearby.disabled = false;
    }
  });
}
$('#current-spot')?.addEventListener('click', async () => {
  if (!selector || !nearbyStatus) return;
  selector.value = '';
  selector.dispatchEvent(new Event('change'));
  nearbyStatus.hidden = false;
  nearbyStatus.textContent = 'Mencari posisimu…';
  try {
    const { coords } = await readPosition();
    nearbyStatus.textContent =
      coords.accuracy <= 100
        ? 'Posisi ditemukan · akurasi ±' +
          Math.round(coords.accuracy) +
          ' m. Diperiksa lagi saat dikirim.'
        : 'Akurasi belum cukup. Aktifkan GPS presisi.';
  } catch {
    nearbyStatus.textContent =
      'Aktifkan izin lokasi untuk menggunakan posisi sekarang.';
  }
});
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
  // Klik Buat momen di navigasi membuka dialog atau mengarahkan guest untuk login.
  'open-create'(button) {
    if (!userId) {
      location.href =
        '/map?create=1' +
        (button.dataset.venueId ? '&tag=' + button.dataset.venueId : '');
      return;
    }
    const select = $<HTMLSelectElement>('#moment-venue');
    if (select) {
      select.value = button.dataset.venueId || '';
      select.dispatchEvent(new Event('change'));
    }
    updateCircleField();
    openCamera();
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
      document.dispatchEvent(
        new CustomEvent('circle:moment-deleted', { detail: id }),
      );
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
// Setelah login, lanjutkan aksi pembuatan dari tombol tamu satu kali.
const destination = new URL(location.href);
if (
  userId &&
  destination.searchParams.get('create') === '1' &&
  $('#create-moment')
) {
  const tag = destination.searchParams.get('tag');
  const venue = $<HTMLSelectElement>('#moment-venue');
  if (tag && venue && Array.from(venue.options).some((o) => o.value === tag))
    venue.value = tag;
  destination.searchParams.delete('tag');
  destination.searchParams.delete('create');
  history.replaceState(null, '', destination);
  updateCircleField();
  openCamera();
}
