import { api, RequestError } from '../http';
import { iconify } from '../icons';
import {
  $,
  busy,
  closeDialog,
  formError,
  onActions,
  openDialog,
  toast,
  userId,
} from '../ui';

// PIC Fijar (FR06). Token terakhir disimpan per akun dalam sessionStorage tab ini.
// Koordinat dikirim ke Laravel setelah pengguna memilih Circle dan mengizinkan lokasi perangkat.
const storageKey = `circle.live.${userId}`;
let liveToken = userId ? sessionStorage.getItem(storageKey) : null;
let updating = false;

// Simpan token sesi pada tab agar berbagi bisa berjalan ketika pengguna pindah halaman.
function setLiveToken(token: string | null) {
  liveToken = token;
  if (token) sessionStorage.setItem(storageKey, token);
  else sessionStorage.removeItem(storageKey);
  renderSharing();
}

// Sesuaikan tombol peta, status berbagi, dan aksi pada menu profil.
function renderSharing() {
  const button = $<HTMLButtonElement>('#share-button');
  const status = $('#share-state');
  const menuStop = $<HTMLButtonElement>('[data-account-stop]');
  // Menu akun bisa menghentikan sesi dari halaman lain. Tombol utama hanya ada di halaman peta.
  if (menuStop) menuStop.hidden = !liveToken;
  if (!button || !status) return;
  button.innerHTML = liveToken
    ? '<i data-lucide="pause" aria-hidden="true"></i>Hentikan berbagi'
    : '<i data-lucide="navigation" aria-hidden="true"></i>Bagikan lokasi';
  status.textContent = liveToken
    ? 'Menunggu posisi perangkat'
    : 'Lokasi kamu privat';
  iconify();
}

// Minta posisi perangkat melalui API browser. Browser menampilkan dialog izin jika diperlukan.
export function readPosition(): Promise<GeolocationPosition> {
  if (!window.isSecureContext || !navigator.geolocation) {
    return Promise.reject(
      new Error('Lokasi perangkat memerlukan HTTPS atau localhost.'),
    );
  }
  return new Promise((resolve, reject) => {
    // maximumAge 0 meminta bacaan baru. timeout membatasi waktu tunggu satu kali pembacaan.
    navigator.geolocation.getCurrentPosition(resolve, reject, {
      enableHighAccuracy: true,
      maximumAge: 0,
      timeout: 12000,
    });
  });
}

// POST token, latitude, longitude, dan akurasi ke LocationController::updateLocation.
async function sendPosition(token: string, { coords }: GeolocationPosition) {
  // Izin atau sesi bisa berubah selama browser mencari lokasi. Cek ulang sebelum mengirim.
  if (document.hidden || liveToken !== token) return;
  await api('/api/location/update', 'POST', {
    live_token: token,
    latitude: coords.latitude,
    longitude: coords.longitude,
    accuracy: coords.accuracy,
  });
  const status = $('#share-state');
  if (status)
    status.textContent =
      coords.accuracy <= 100
        ? 'Berbagi lokasi aktif'
        : 'Menunggu lokasi lebih akurat';
  // Peta bisa langsung meminta data terbaru jika lapisan Lokasi Circle sedang terbuka.
  document.dispatchEvent(new Event('circle:location'));
}

// Coba ambil posisi baru ketika tab terlihat. Cegah dua permintaan lokasi berjalan bersama.
async function refreshPosition() {
  const token = liveToken;
  if (!token || document.hidden || updating) return;
  updating = true;
  try {
    await sendPosition(token, await readPosition());
  } catch (error) {
    if (liveToken !== token) return;
    // Respons sesi atau akses yang sudah tidak valid mengakhiri berbagi dari tab ini.
    // Gangguan sementara meninggalkan token agar percobaan berikutnya dapat berjalan.
    if (
      error instanceof RequestError &&
      [401, 403, 409, 419].includes(error.status)
    ) {
      setLiveToken(null);
      toast('Sesi lokasi berakhir. Mulai berbagi lagi dari peta.');
    } else if (
      typeof GeolocationPositionError !== 'undefined' &&
      error instanceof GeolocationPositionError &&
      error.code === 1
    ) {
      await stopSharing();
    } else {
      const status = $('#share-state');
      if (status) status.textContent = 'Menunggu pembaruan lokasi';
    }
  } finally {
    updating = false;
  }
}

// Hentikan pembaruan pada tab dan cabut sesi yang cocok di server.
async function stopSharing() {
  const token = liveToken;
  if (!token) return;
  // Putuskan pembaruan lokal sebelum meminta server mencabut sesi.
  setLiveToken(null);
  try {
    await api('/api/location/stop', 'POST', { live_token: token });
    toast('Berbagi lokasi dihentikan.');
  } catch {
    // Saat server belum mengonfirmasi penghentian, batas kesegaran tetap menyembunyikan pin.
    toast(
      'Perangkat berhenti mengirim. Posisi terakhir akan segera disembunyikan.',
    );
  }
  document.dispatchEvent(new Event('circle:location'));
}

// Pilihan circle dari dialog dipakai untuk POST /api/location/start setelah posisi tersedia.
$<HTMLFormElement>('#share-form')?.addEventListener('submit', async (event) => {
  event.preventDefault();
  const form = event.currentTarget as HTMLFormElement;
  if (form.getAttribute('aria-busy') === 'true') return;
  busy(form, true);
  try {
    if (!window.isSecureContext || !navigator.geolocation)
      throw new Error(
        'Buka CIRCLE melalui HTTPS atau localhost untuk berbagi lokasi.',
      );
    let position: GeolocationPosition;
    // Minta posisi lebih dulu. Server mencatat sesi aktif setelah perangkat memberi respons.
    try {
      position = await readPosition();
    } catch {
      throw new Error(
        'Posisi belum ditemukan. Pastikan izin lokasi browser dan perangkat sudah aktif, lalu coba lagi.',
      );
    }
    const circleId = Number(new FormData(form).get('circle_id'));
    const result = await api<{ live_token: string }>(
      '/api/location/start',
      'POST',
      {
        mode: 'live',
        circle_id: circleId,
      },
    );
    // Token dari start dipakai dalam request update dan stop. Kirim bacaan pertama langsung.
    setLiveToken(result.live_token);
    closeDialog(form.closest('dialog')!);
    document
      .querySelector<HTMLButtonElement>('[data-map-filter="locations"]')
      ?.click();
    if (document.hidden) return;
    try {
      await sendPosition(result.live_token, position);
    } catch {
      toast('Menunggu pembaruan lokasi. CIRCLE akan mencoba lagi.');
    }
  } catch (error) {
    formError(form, error);
  } finally {
    busy(form, false);
  }
});

// data-action pada peta dan menu profil diarahkan ke fungsi di modul ini.
onActions({
  async share() {
    if (liveToken) await stopSharing();
    else openDialog('share-location');
  },
  'stop-share': stopSharing,
});

// Ambil posisi baru juga ketika pengguna diam. Server menyembunyikan titik jika tab berhenti mengirim.
renderSharing();
document.addEventListener('circle:page-changed', renderSharing);
if (userId) {
  void refreshPosition();
  window.setInterval(() => void refreshPosition(), 15000);
  // Tombol Kembali dapat memulihkan dokumen dari cache browser. Baca ulang token yang tersimpan.
  window.addEventListener('pageshow', (event) => {
    if (!event.persisted) return;
    liveToken = sessionStorage.getItem(storageKey);
    renderSharing();
    void refreshPosition();
  });
  document.addEventListener('visibilitychange', () => void refreshPosition());
  document.addEventListener('submit', (event) => {
    const form = event.target;
    if (
      form instanceof HTMLFormElement &&
      new URL(form.action).pathname === '/logout'
    )
      setLiveToken(null);
  });
}
