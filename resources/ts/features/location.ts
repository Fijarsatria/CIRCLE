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

type Share = {
  token: string;
  circle: string;
  circleId?: number;
  automatic?: boolean;
};
type ShareState =
  'private' | 'waiting' | 'live' | 'accuracy' | 'retry' | 'paused' | 'stopping';

const storageKey = `circle.live.${userId}`;
const consentKey = `circle.live-consent.${userId}`;
const deviceKey = `circle.live-session.${userId}`;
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

let share: Share | null = null;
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

try {
  const saved = userId && sessionStorage.getItem(storageKey);
  if (saved)
    share = saved.startsWith('{')
      ? (JSON.parse(saved) as Share)
      : { token: saved, circle: '' };
} catch {}
if (share?.automatic && !consent()) share = null;

function consent(): number {
  try {
    return Number(localStorage.getItem(consentKey)) || 0;
  } catch {
    return 0;
  }
}

function rememberConsent(circleId: number, enabled: boolean) {
  try {
    if (enabled) localStorage.setItem(consentKey, String(circleId));
    else localStorage.removeItem(consentKey);
  } catch {}
}

function deviceShare(): Share | null {
  try {
    const saved = JSON.parse(
      localStorage.getItem(deviceKey) ?? 'null',
    ) as Share | null;
    return saved?.circleId === consent() ? saved : null;
  } catch {
    return null;
  }
}

function rememberSession(value: Share | null, replacedToken?: string) {
  try {
    if (value?.automatic)
      localStorage.setItem(deviceKey, JSON.stringify(value));
    else if (
      !replacedToken ||
      (JSON.parse(localStorage.getItem(deviceKey) ?? 'null') as Share | null)
        ?.token === replacedToken
    )
      localStorage.removeItem(deviceKey);
  } catch {}
}

function setState(next: ShareState) {
  state = next;
  const badge = $('#share-badge');
  const label = $('#share-state');
  const context = $('#share-context');
  if (badge) badge.dataset.state = state;
  if (label && label.textContent !== states[state])
    label.textContent = states[state];
  if (context) {
    context.hidden = !share?.circle;
    context.textContent = share
      ? state === 'accuracy'
        ? 'Posisi muncul setelah akurasi mencapai 100 m atau lebih baik.'
        : share.circle
          ? share.circle
          : 'Hanya circle yang kamu pilih yang bisa melihat posisi.'
      : 'Pilih circle yang boleh melihat posisimu selama tab CIRCLE terlihat.';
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
    button.innerHTML = share
      ? '<i data-lucide="pause" aria-hidden="true"></i><span>Live</span>'
      : '<i data-lucide="navigation" aria-hidden="true"></i><span>Bagikan</span>';
    const label = share
      ? 'Hentikan berbagi lokasi'
      : starting
        ? 'Batalkan aktivasi otomatis'
        : 'Bagikan lokasi';
    button.setAttribute('aria-pressed', String(Boolean(share)));
    button.setAttribute('aria-label', label);
    button.title = label;
    if (starting && !share) $('span', button)!.textContent = 'Menghubungkan…';
    if (stopping) $('span', button)!.textContent = 'Menghentikan…';
    iconify();
  }
  setState(next);
}

function setShare(value: Share | null) {
  share = value;
  lastSent = -Infinity;
  retryAt = 0;
  try {
    if (value) sessionStorage.setItem(storageKey, JSON.stringify(value));
    else sessionStorage.removeItem(storageKey);
  } catch {}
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
    (latest && position.timestamp < latest.timestamp)
  )
    return;
  latest = position;
  queued = position;
  scheduleSend();
}

async function sendLatest() {
  if (!share || document.hidden || !queued || sending) return;
  const token = share.token;
  const current = generation;
  const { coords } = queued;
  queued = undefined;
  sending = true;
  lastSent = Date.now();
  try {
    await api('/api/location/update', 'POST', {
      live_token: token,
      latitude: coords.latitude,
      longitude: coords.longitude,
      accuracy: coords.accuracy,
    });
    if (generation === current && share?.token === token) {
      setState(coords.accuracy <= 100 ? 'live' : 'accuracy');
      notifyMap();
    }
  } catch (error) {
    if (share?.token !== token) return;
    if (
      error instanceof RequestError &&
      [401, 403, 409, 419].includes(error.status)
    ) {
      pauseWatch();
      rememberSession(null, token);
      if (error.status === 403) rememberConsent(0, false);
      setShare(null);
      if (error.status === 409 && consent() && !autoAttempted)
        void startAutomatically();
      else
        toast('Sesi lokasi berakhir. Kamu bisa mulai berbagi lagi dari peta.');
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
) {
  const result = await api<{ live_token: string }>(
    '/api/location/start',
    'POST',
    { mode: 'live', circle_id: circleId },
  );
  if (!stillAllowed()) {
    await api('/api/location/stop', 'POST', { live_token: result.live_token });
    return;
  }
  const next = { token: result.live_token, circle, circleId, automatic };
  rememberSession(next);
  setShare(next);
  watchPosition();
  receivePosition(position);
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
  const option = Array.from(
    $<HTMLSelectElement>('[name="circle_id"]', form)!.options,
  ).find((item) => Number(item.value) === circleId);
  if (!option) {
    rememberConsent(0, false);
    rememberSession(null);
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
      option.textContent?.trim() || '',
      true,
      position,
      () => consent() === circleId && !document.hidden,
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
  const select = $<HTMLSelectElement>('[name="circle_id"]', form)!;
  const circleId = Number(select.value);
  const circleName = select.selectedOptions[0]?.textContent?.trim() ?? '';
  const automatic = $<HTMLInputElement>('[name="auto_share"]', form)!.checked;
  $('.form-error', form)!.hidden = true;
  progress!.hidden = false;
  progress!.textContent = 'Menunggu izin dan lokasi perangkat…';
  select.disabled = true;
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
    await activateShare(
      circleId,
      circleName,
      automatic,
      position,
      () => dialog.open && !dialog.classList.contains('is-closing'),
    );
    if (share) {
      rememberConsent(circleId, automatic);
      closeDialog(dialog);
    }
  } catch (error) {
    if (dialog?.open) formError(form, new Error(locationError(error)));
  } finally {
    busy(form, false);
    select.disabled = false;
    progress!.hidden = true;
  }
});

function updateCircleChoices() {
  if (!form) return;
  const select = $<HTMLSelectElement>('[name="circle_id"]', form)!;
  const choices = select.options.length - 1;
  form.hidden = choices < 1;
  $('#share-no-circle')!.hidden = choices > 0;
  if (choices === 1) select.selectedIndex = 1;
}

onActions({
  share() {
    if (share) return stopSharing();
    if (starting) {
      rememberConsent(0, false);
      rememberSession(null);
      starting = false;
      renderSharing();
      return;
    }
    updateCircleChoices();
    if (form) $('.form-error', form)!.hidden = true;
    openDialog('share-location');
  },
  'stop-share': () => stopSharing(),
  'stop-all-shares': () => stopSharing(true),
});

renderSharing();
document.addEventListener('circle:page-changed', () => renderSharing(state));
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
    if (latest && Date.now() - latest.timestamp < 20000)
      receivePosition(latest);
    else void renewPosition();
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
    if (event.key !== consentKey && event.key !== deviceKey) return;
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
      rememberSession(null);
      setShare(null);
    }
  });
}
