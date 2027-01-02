import { api } from '../http';
import { $, openDialog, userId } from '../ui';

if (
  userId &&
  new URLSearchParams(location.search).has('inbox') &&
  $('#notifications')
) {
  if (document.body.dataset.accountStatus === 'active') {
    if (location.pathname !== '/notifications')
      location.replace('/notifications');
  } else {
    openDialog('notifications');
  }
  const clean = new URL(location.href);
  clean.searchParams.delete('inbox');
  history.replaceState(history.state, '', clean);
}
// Jika layanan push browser tidak dapat dihubungi, notifikasi masih berfungsi di tab aktif.
const fallbackKey = 'circle.notice-local.' + userId;
function localOnly() {
  try {
    return (
      localStorage.getItem(fallbackKey) === 'on' &&
      'Notification' in window &&
      Notification.permission === 'granted'
    );
  } catch {
    return false;
  }
}
function useLocal(enabled: boolean) {
  try {
    if (enabled) localStorage.setItem(fallbackKey, 'on');
    else localStorage.removeItem(fallbackKey);
  } catch {}
}
document.addEventListener('circle:device-notice', async (event) => {
  if (!localOnly() || !('serviceWorker' in navigator)) return;
  try {
    const reg = await navigator.serviceWorker.ready;
    await reg.showNotification('CIRCLE', {
      body: 'Ada pemberitahuan baru di kotak masuk.',
      icon: '/media/logo.svg',
      tag: 'circle-' + (event as CustomEvent).detail,
    });
  } catch {
    useLocal(false);
  }
});
for (const form of document.querySelectorAll('form[action="/logout"]'))
  form.addEventListener('submit', () => useLocal(false));
const toggle = $<HTMLButtonElement>('#push-toggle');
const info = $('#push-info');
const key = toggle?.dataset.key;
if (toggle && info && userId) setup(toggle, info);
async function setup(button: HTMLButtonElement, label: HTMLElement) {
  const unsupported = (message: string) => {
    button.disabled = true;
    button.textContent = 'Tidak tersedia';
    label.textContent = message;
  };
  if (
    !key ||
    !isSecureContext ||
    !('serviceWorker' in navigator) ||
    !('PushManager' in window) ||
    !('Notification' in window)
  ) {
    unsupported(
      !key
        ? 'Server belum mengaktifkan Web Push.'
        : 'Gunakan HTTPS dan browser yang mendukung Web Push. Di iPhone, tambahkan CIRCLE ke Layar Utama lalu buka dari sana.',
    );
    return;
  }
  const update = (active: boolean) => {
    button.setAttribute('aria-pressed', String(active));
    button.disabled = false;
    button.textContent = active ? 'Matikan' : 'Aktifkan';
    label.textContent = active
      ? localOnly()
        ? 'Aktif saat tab CIRCLE terlihat. Layanan push latar belakang belum tersedia.'
        : 'Aktif di perangkat ini, termasuk saat tab ditutup.'
      : 'Tampilkan pemberitahuan sistem tanpa isi pesan atau koordinat.';
  };
  try {
    await navigator.serviceWorker.register('/circle-worker.js');
    const registration = await navigator.serviceWorker.ready;
    let current = await registration.pushManager.getSubscription();
    update(localOnly() || (!!current && button.dataset.linked === '1'));
    button.onclick = async () => {
      button.disabled = true;
      try {
        if (button.getAttribute('aria-pressed') === 'true') {
          await api('/api/push-device', 'DELETE');
          if (current) await current.unsubscribe();
          current = null;
          useLocal(false);
          update(false);
          return;
        }
        if ((await Notification.requestPermission()) !== 'granted')
          throw Error(
            'Izin belum diberikan. Periksa izin notifikasi situs di browser.',
          );
        const raw = Uint8Array.from(
          atob(
            key
              .replace(/-/g, '+')
              .replace(/_/g, '/')
              .padEnd(Math.ceil(key.length / 4) * 4, '='),
          ),
          (x) => x.charCodeAt(0),
        );
        if (
          current &&
          String(
            new Uint8Array(
              current.options.applicationServerKey || new ArrayBuffer(0),
            ),
          ) !== String(raw)
        ) {
          await current.unsubscribe();
          current = null;
        }
        try {
          current ??= await registration.pushManager.subscribe({
            userVisibleOnly: true,
            applicationServerKey: raw,
          });
        } catch (error) {
          if (Notification.permission !== 'granted') throw error;
          await registration.showNotification('CIRCLE', {
            body: 'Notifikasi aktif selama tab terlihat.',
            icon: '/media/logo.svg',
            tag: 'circle-setup',
          });
          useLocal(true);
          update(localOnly());
          return;
        }
        await api('/api/push-device', 'POST', { ...current.toJSON() });
        useLocal(false);
        update(true);
        await registration.showNotification('CIRCLE', {
          body: 'Notifikasi perangkat berhasil diaktifkan.',
          icon: '/media/logo.svg',
        });
      } catch (error) {
        label.textContent =
          error instanceof DOMException
            ? 'Periksa izin notifikasi dan koneksi perangkat.'
            : (error as Error).message;
      } finally {
        button.disabled = false;
      }
    };
  } catch {
    unsupported('Notifikasi belum dapat disiapkan di browser ini.');
  }
}
