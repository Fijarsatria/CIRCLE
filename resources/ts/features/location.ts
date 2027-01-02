import { api, RequestError } from '../http';
import {
  audience,
  recipients,
  recipientLabel,
  updateRecipientChoices,
} from './location/recipients';
import {
  type Share,
  currentSession,
  consent,
  consentKey,
  deviceKey,
  deviceShare,
  saveTabSession,
  rememberConsent,
  rememberSession,
  savedAudience,
  rememberAudience,
} from './location/session';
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

type ShareState =
  'private' | 'waiting' | 'live' | 'accuracy' | 'retry' | 'paused' | 'stopping';

const form = $<HTMLFormElement>('#share-form');
const dialog = form?.closest('dialog');
const progress = $('#share-progress');
const button = $<HTMLButtonElement>('#share-button');
const positionOptions = {
  enableHighAccuracy: true,
  maximumAge: 0,
  timeout: 12000,
};
const minSendInterval = 2400;
const states: Record<ShareState, string> = {
  private: 'Lokasimu privat',
  waiting: 'Menunggu posisi perangkat',
  live: 'Lokasi sedang dibagikan',
  accuracy: 'Menunggu lokasi lebih akurat',
  retry: 'Mencoba memperbarui lokasi',
  paused: 'Pembaruan lokasi dijeda',
  stopping: 'Menghentikan berbagi',
};

let share: Share | null = currentSession();
let state: ShareState = 'private';
let watchId: number | null = null;
let generation = 0;
let lastSent = -Infinity;
let retryAt = 0;
let sending = false;
let stopping = false;
let starting = false;
let autoAttempted = false;
let refreshing = false;
let latest: GeolocationPosition | undefined;
let queued: GeolocationPosition | undefined;
let sendTimer: number | undefined;

function setState(next: ShareState) {
  state = next;
  const badge = $('#share-badge');
  const label = $('#share-state');
  const context = $('#share-context');
  if (badge) badge.dataset.state = state;
  if (label && label.textContent !== states[state])
    label.textContent = states[state];
  const ownerStatus = $('#owner-status');
  if (ownerStatus) ownerStatus.textContent = states[state];
  if (context && button) {
    context.hidden = !share?.circle;
    context.textContent = share?.circle || '';
    const title = $('strong', button)!;
    title.textContent = stopping
      ? 'Mengakhiri…'
      : starting && !share
        ? 'Menghubungkan…'
        : !share
          ? 'Lokasi live'
          : state === 'live'
            ? 'Live'
            : state === 'waiting'
              ? 'Mencari GPS'
              : state === 'accuracy'
                ? 'GPS lemah'
                : 'Tertunda';
    button.title = share
      ? states[state] + ' · ' + share.circle
      : 'Bagikan lokasi';
    button.setAttribute(
      'aria-label',
      share ? 'Atur lokasi live · ' + button.title : 'Bagikan lokasi',
    );
  }
}

function renderSharing(
  next: ShareState = stopping ? 'stopping' : share ? 'waiting' : 'private',
) {
  const menu = $<HTMLButtonElement>('[data-account-stop]');
  if (menu) menu.hidden = !share;
  if (button) {
    button.disabled = stopping;
    button.classList.toggle('sharing', Boolean(share));
    button.setAttribute('aria-pressed', String(Boolean(share)));
  }
  setState(next);
}

function setShare(value: Share | null) {
  share = value;
  lastSent = -Infinity;
  retryAt = 0;
  saveTabSession(value);
  renderSharing();
}

function locationError(error: unknown): string {
  if (error instanceof Error) return error.message;
  const code = (error as GeolocationPositionError | undefined)?.code;
  if (code === 1)
    return 'Izin lokasi ditolak. Izinkan lokasi untuk CIRCLE dari pengaturan situs browser, lalu coba lagi.';
  if (code === 3)
    return 'Perangkat belum menemukan posisi. Aktifkan layanan lokasi dan coba lagi.';
  return 'Lokasi belum tersedia. Periksa layanan lokasi perangkat dan coba lagi.';
}

// Gunakan hanya sampel dari sesi aktif di tab ini dan hanya atas permintaan pengirim SOS.
export function recentLiveFix() {
  if (!share || document.hidden || !latest || latest.coords.accuracy > 100)
    return null;
  const age = Date.now() - latest.timestamp;
  return age >= 0 && age <= 15000 ? latest : null;
}

export function readPosition(): Promise<GeolocationPosition> {
  if (!window.isSecureContext || !navigator.geolocation) {
    return Promise.reject(
      new Error(
        'Buka CIRCLE melalui HTTPS atau localhost untuk mengakses lokasi.',
      ),
    );
  }
  return new Promise((resolve, reject) =>
    navigator.geolocation.getCurrentPosition(resolve, reject, positionOptions),
  );
}

function notifyMap() {
  document.dispatchEvent(new Event('circle:location'));
}

function scheduleSend() {
  if (
    !share ||
    document.hidden ||
    sending ||
    !queued ||
    sendTimer !== undefined
  )
    return;
  const delay = Math.max(lastSent + minSendInterval, retryAt) - Date.now();
  if (delay <= 0) void sendLatest();
  else
    sendTimer = window.setTimeout(() => {
      sendTimer = undefined;
      void sendLatest();
    }, delay);
}

function receivePosition(position: GeolocationPosition) {
  if (
    !share ||
    document.hidden ||
    (latest && position.timestamp <= latest.timestamp)
  )
    return;
  if (Date.now() - position.timestamp > 20000) {
    setState('waiting');
    return;
  }
  latest = position;
  queued = position;
  scheduleSend();
}

async function sendLatest() {
  if (!share || document.hidden || !queued || sending) return;
  const token = share.token;
  const current = generation;
  const { coords, timestamp } = queued;
  queued = undefined;
  sending = true;
  lastSent = Date.now();
  try {
    const response = await api<{ check_in: boolean }>(
      '/api/location/update',
      'POST',
      {
        live_token: token,
        latitude: coords.latitude,
        longitude: coords.longitude,
        accuracy: coords.accuracy,
        speed:
          coords.speed != null && coords.speed >= 0 && coords.speed <= 90
            ? coords.speed
            : null,
        captured_at: Math.round(timestamp),
      },
    );
    if (generation === current && share?.token === token) {
      if (response.check_in && !document.hidden) openDialog('check-in');
      setState(coords.accuracy <= 100 ? 'live' : 'accuracy');
      notifyMap();
    }
  } catch (error) {
    if (share?.token !== token || generation !== current) return;
    if (
      error instanceof RequestError &&
      [401, 403, 409, 419].includes(error.status)
    ) {
      pauseWatch();
      // Sesi yang dihentikan perangkat lain tidak boleh diaktifkan lagi oleh tab lama.
      const synced = deviceShare();
      if (synced && synced.token !== token) {
        setShare(synced);
        watchPosition();
      } else {
        rememberSession(null, token);
        rememberConsent(0, false);
        setShare(null);
        toast('Sesi lokasi berakhir. Mulai lagi dari peta jika ingin berbagi.');
      }
      notifyMap();
    } else if (generation === current) {
      setState('retry');
      retryAt =
        Date.now() +
        (error instanceof RequestError && error.status === 429 ? 12000 : 3500);
      if (latest && Date.now() - latest.timestamp < 20000) queued = latest;
    }
  } finally {
    sending = false;
    scheduleSend();
  }
}

function pauseWatch() {
  generation++;
  if (watchId !== null) navigator.geolocation.clearWatch(watchId);
  watchId = null;
  window.clearTimeout(sendTimer);
  sendTimer = undefined;
  latest = queued = undefined;
}

function onPositionError(error: GeolocationPositionError) {
  if (error.code === 1) {
    void stopSharing(false, 'Izin lokasi dicabut. Berbagi dihentikan.');
  } else {
    setState('retry');
  }
}

function watchPosition() {
  if (!share || document.hidden || watchId !== null) return;
  if (!window.isSecureContext || !navigator.geolocation) {
    setState('paused');
    return;
  }
  const current = generation;
  setState('waiting');
  watchId = navigator.geolocation.watchPosition(
    (position) => {
      if (generation === current) receivePosition(position);
    },
    (error) => {
      if (generation === current) onPositionError(error);
    },
    positionOptions,
  );
}

// Ambil bacaan baru ketika pengguna diam dan browser tidak memberikan pembaruan dari watchPosition.
async function renewPosition() {
  if (
    !share ||
    document.hidden ||
    refreshing ||
    sending ||
    Date.now() - lastSent < 14000
  )
    return;
  const current = generation;
  refreshing = true;
  try {
    const position = await readPosition();
    if (current === generation) receivePosition(position);
  } catch (error) {
    if (current !== generation) return;
    if (!(error instanceof Error))
      onPositionError(error as GeolocationPositionError);
    else setState('paused');
  } finally {
    refreshing = false;
  }
}

async function stopSharing(all = false, message?: string) {
  const token = share?.token;
  rememberConsent(0, false);
  rememberSession(null);
  if ((!token && !all) || stopping) return;
  stopping = true;
  pauseWatch();
  setShare(null);
  try {
    const result = await api(
      '/api/location/stop',
      'POST',
      all ? {} : { live_token: token },
    );
    toast(message || result.message);
  } catch {
    toast(
      'Perangkat berhenti mengirim. Posisi terakhir akan hilang dalam satu menit.',
    );
  } finally {
    stopping = false;
    renderSharing();
    notifyMap();
  }
}

async function activateShare(
  circleId: number,
  circle: string,
  automatic: boolean,
  position: GeolocationPosition,
  stillAllowed: () => boolean,
  ids: number[] = [circleId],
  notify = false,
) {
  const result = await api<{ live_token: string }>(
    '/api/location/start',
    'POST',
    {
      mode: 'live',
      ...audience(ids),
      notify_stop: notify,
    },
  );
  if (!stillAllowed() || document.hidden) {
    // Server sudah mengganti daftar penerima. Dialog yang dibatalkan tidak boleh memulihkan sesi lama.
    if (share) {
      pauseWatch();
      setShare(null);
    }
    rememberSession(null);
    rememberConsent(0, false);
    await api('/api/location/stop', 'POST', { live_token: result.live_token });
    return false;
  }
  pauseWatch();
  const next = {
    token: result.live_token,
    circle,
    circleId,
    automatic,
    ids,
    notify,
  };
  rememberAudience(ids, notify, automatic);
  rememberSession(next);
  setShare(next);
  watchPosition();
  receivePosition(position);
  return true;
}

async function startAutomatically() {
  const circleId = consent();
  if (
    !circleId ||
    share ||
    starting ||
    autoAttempted ||
    document.hidden ||
    !form
  )
    return;
  const option = recipients().find((item) => Number(item.value) === circleId);
  if (!option) {
    rememberConsent(0, false);
    rememberSession(null);
    return;
  }
  const { ids, notify } = savedAudience(circleId);
  const options = recipients();
  if (ids.some((id) => !options.some((o) => Number(o.value) === id))) {
    rememberConsent(0, false);
    return;
  }
  const saved = deviceShare();
  if (saved) {
    setShare(saved);
    watchPosition();
    return;
  }
  autoAttempted = true;
  starting = true;
  renderSharing('waiting');
  try {
    const position = await readPosition();
    if (consent() !== circleId || document.hidden || share) return;
    await activateShare(
      circleId,
      recipientLabel(ids),
      true,
      position,
      () => consent() === circleId && !document.hidden,
      ids,
      notify,
    );
  } catch (error) {
    if (consent() !== circleId) return;
    if (
      (error as GeolocationPositionError)?.code === 1 ||
      (error instanceof RequestError &&
        [401, 403, 409, 419].includes(error.status))
    ) {
      rememberConsent(0, false);
      rememberSession(null);
    }
    toast(locationError(error));
  } finally {
    starting = false;
    renderSharing(share ? state : 'private');
  }
}

form?.addEventListener('submit', async (event) => {
  event.preventDefault();
  if (form.getAttribute('aria-busy') === 'true') return;
  const ids = Array.from(
    form.querySelectorAll<HTMLInputElement>('#live-options input:checked'),
  ).map((el) => Number(el.value));
  if (!ids.length) {
    formError(form, new Error('Pilih setidaknya satu teman atau Circle.'));
    return;
  }
  const circleId = ids[0];
  const circleName = recipientLabel(ids);
  const notify = $<HTMLInputElement>('[name=notify_stop]', form)!.checked;
  const automatic = $<HTMLInputElement>('[name="auto_share"]', form)!.checked;
  $('.form-error', form)!.hidden = true;
  progress!.hidden = false;
  progress!.textContent = 'Menunggu izin dan lokasi perangkat…';
  const inputs = form.querySelectorAll<HTMLInputElement>('input');
  inputs.forEach((input) => (input.disabled = true));
  busy(form, true);
  try {
    const position = await readPosition();
    if (
      !dialog?.open ||
      dialog.classList.contains('is-closing') ||
      document.hidden
    )
      return;
    progress!.textContent = 'Mengaktifkan sesi berbagi…';
    const started = await activateShare(
      circleId,
      circleName,
      automatic,
      position,
      () => dialog.open && !dialog.classList.contains('is-closing'),
      ids,
      notify,
    );
    if (started) closeDialog(dialog);
  } catch (error) {
    if (dialog?.open) formError(form, new Error(locationError(error)));
  } finally {
    busy(form, false);
    inputs.forEach((input) => (input.disabled = false));
    progress!.hidden = true;
  }
});

onActions({
  share() {
    if (starting) {
      rememberConsent(0, false);
      rememberSession(null);
      starting = false;
      renderSharing();
      return;
    }
    updateRecipientChoices(form, share);
    if (form) $('.form-error', form)!.hidden = true;
    openDialog('share-location');
  },
  'stop-share': () => {
    if (dialog?.open) closeDialog(dialog);
    return stopSharing();
  },
  'stop-all-shares': () => stopSharing(true),
});

renderSharing();
if (userId && document.body.dataset.accountStatus === 'active') {
  watchPosition();
  void startAutomatically();
  window.setInterval(() => void renewPosition(), 5000);
  window.addEventListener('online', () => {
    if (!share) {
      autoAttempted = false;
      void startAutomatically();
    }
    retryAt = 0;
    if (sendTimer !== undefined) {
      clearTimeout(sendTimer);
      sendTimer = undefined;
    }
    // receivePosition menolak timestamp yang sama. Jadwalkan ulang antrean yang gagal tanpa membuat sampel palsu.
    if (queued && Date.now() - queued.timestamp < 20000) scheduleSend();
    else {
      queued = undefined;
      void renewPosition();
    }
  });
  window.addEventListener('pagehide', pauseWatch);
  window.addEventListener('pageshow', () => {
    watchPosition();
    void startAutomatically();
  });
  document.addEventListener('visibilitychange', () => {
    if (document.hidden) {
      pauseWatch();
      if (share) setState('paused');
    } else {
      watchPosition();
      void startAutomatically();
    }
  });
  window.addEventListener('storage', (event) => {
    if (
      event.key !== null &&
      event.key !== consentKey &&
      event.key !== deviceKey
    )
      return;
    if (share?.automatic && !consent()) {
      pauseWatch();
      setShare(null);
    }
    const synced = deviceShare();
    if (
      synced &&
      share?.token !== synced.token &&
      (!share || share.automatic)
    ) {
      pauseWatch();
      setShare(synced);
      watchPosition();
    }
  });
  document.addEventListener('submit', (event) => {
    const target = event.target;
    if (
      target instanceof HTMLFormElement &&
      target.getAttribute('action') === '/logout'
    ) {
      pauseWatch();
      rememberConsent(0, false);
      rememberSession(null);
      setShare(null);
    }
  });
}
