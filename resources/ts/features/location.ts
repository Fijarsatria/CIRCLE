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
  ids?: number[];
  notify?: boolean;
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
  ids: number[] = [circleId],
  notify = false,
) {
  const result = await api<{ live_token: string }>(
    '/api/location/start',
    'POST',
    {
      mode: 'live',
      ...(ids.some((n) => n > 0)
        ? { circle_ids: ids.filter((n) => n > 0) }
        : {}),
      ...(ids.some((n) => n < 0)
        ? { friend_ids: ids.filter((n) => n < 0).map(Math.abs) }
        : {}),
      notify_stop: notify,
    },
  );
  if (!stillAllowed()) {
    await api('/api/location/stop', 'POST', { live_token: result.live_token });
    return;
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
  rememberSession(next);
  setShare(next);
  watchPosition();
  receivePosition(position);
}

// Positive keys are Circles. Negative keys identify individual friends, only in this device's preferences.
function recipients() {
  return Array.from(
    document.querySelectorAll<HTMLOptionElement>('#share-form select option'),
  ).filter((item) => Number(item.value));
}
function recipientLabel(ids: number[]) {
  return ids.length > 1
    ? ids.length + ' penerima'
    : recipients()
        .find((o) => Number(o.value) === ids[0])
        ?.textContent?.trim() || 'Penerima';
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
  let ids = [circleId],
    notify = false;
  try {
    const pref = JSON.parse(
      localStorage.getItem(consentKey + '.groups') || 'null',
    );
    if (pref?.ids?.[0] === circleId) {
      ids = pref.ids;
      notify = pref.notify;
    }
  } catch {}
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
    await activateShare(
      circleId,
      circleName,
      automatic,
      position,
      () => dialog.open && !dialog.classList.contains('is-closing'),
      ids,
      notify,
    );
    if (share) {
      try {
        localStorage.setItem(
          consentKey + '.groups',
          JSON.stringify({ ids, notify }),
        );
      } catch {}
      rememberConsent(circleId, automatic);
      closeDialog(dialog);
    }
  } catch (error) {
    if (dialog?.open) formError(form, new Error(locationError(error)));
  } finally {
    busy(form, false);
    inputs.forEach((input) => (input.disabled = false));
    progress!.hidden = true;
  }
});

function updateRecipientChoices() {
  if (!form) return;
  const options = recipients();
  form.hidden = !options.length;
  $('#share-no-circle')!.hidden = !!options.length;
  const list = $('#live-options')!;
  list.replaceChildren();
  list.scrollTop = 0;
  const search = $<HTMLInputElement>('#live-search')!;
  search.value = '';
  search.hidden = options.length < 6;
  const missing = document.createElement('p');
  missing.id = 'live-missing';
  missing.textContent = 'Tidak ada penerima yang cocok.';
  missing.hidden = true;
  search.oninput = () => {
    const term = search.value.trim().toLocaleLowerCase('id');
    for (const item of list.querySelectorAll('label')) {
      item.hidden = !item.textContent?.toLocaleLowerCase('id').includes(term);
    }
    for (const section of list.querySelectorAll('section'))
      section.hidden = !section.querySelector('label:not([hidden])');
    missing.hidden = !!list.querySelector('label:not([hidden])');
    list.scrollTop = 0;
  };
  const count = () => {
    $('#live-total')!.textContent =
      list.querySelectorAll('input:checked').length + ' dipilih';
  };
  for (const isFriend of [true, false]) {
    const group = options.filter((o) => Number(o.value) < 0 === isFriend);
    if (!group.length) continue;
    const heading = document.createElement('h3');
    heading.textContent = isFriend ? 'Teman' : 'Circle';
    const section = document.createElement('section');
    section.append(heading);
    list.append(section);
    for (const option of group) {
      const label = document.createElement('label');
      const avatar = document.createElement('span');
      avatar.className = isFriend ? 'live-monogram' : 'live-monogram group';
      avatar.textContent =
        option.textContent?.trim().charAt(0).toUpperCase() || '';
      const name = document.createElement('strong');
      name.textContent = option.textContent?.trim() || '';
      const check = document.createElement('input');
      check.type = 'checkbox';
      check.value = option.value;
      check.checked =
        !!share &&
        (share.ids ?? [share.circleId]).includes(Number(option.value));
      check.onchange = count;
      label.append(avatar, name, check);
      section.append(label);
    }
  }
  list.append(missing);
  count();
  $<HTMLInputElement>('[name=auto_share]', form)!.checked = !!share?.automatic;
  $<HTMLInputElement>('[name=notify_stop]', form)!.checked = !!share?.notify;
  $('#stop-live')!.hidden = !share;
  $('.btn-primary', form)!.textContent = share
    ? 'Perbarui penerima'
    : 'Mulai berbagi';
}

onActions({
  share() {
    if (starting) {
      rememberConsent(0, false);
      rememberSession(null);
      starting = false;
      renderSharing();
      return;
    }
    updateRecipientChoices();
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
