import './features/communities';
// Vite memuat kode bersama dan interaksi dari setiap fitur Blade.
import './http';
import './features/safety';
import './features/choices';
import './features/admin';
import './features/auth';
import './features/circles';
import './features/chat';
import './features/friends';
if (document.getElementById('social-map')) void import('./features/map');
import './features/location';
import './features/moments';
import './features/moment-feed';
import './features/notifications';
import './features/places';
import './features/profile';
import './features/personalization';
import './features/push-device';
import './features/route-session';
import './features/discovery';
import './features/story-strip';
import './theme';
import { iconify } from './icons';
import { $, toast } from './ui';

const sidebar = $('#circle-sidebar');
const sidebarToggle = $('#sidebar-toggle');
const shell = sidebar?.closest('.network');

if (sidebar && sidebarToggle && shell) {
  const storageKey = 'circle.sidebarCollapsed';

  function setSidebar(collapsed: boolean) {
    document.documentElement.classList.toggle('compact-sidebar', collapsed);
    const label = collapsed ? 'Perluas sidebar' : 'Perkecil sidebar';
    sidebarToggle!.setAttribute('aria-expanded', String(!collapsed));
    sidebarToggle!.setAttribute('aria-label', label);
    sidebarToggle!.title = label;
  }

  try {
    setSidebar(localStorage.getItem(storageKey) === 'true');
  } catch {}
  sidebarToggle.addEventListener('click', () => {
    const collapsed = sidebarToggle.getAttribute('aria-expanded') === 'true';
    setSidebar(collapsed);
    try {
      localStorage.setItem(storageKey, String(collapsed));
    } catch {}
  });
}

// Lembar pintasan ditutup sebelum dialog atau tindakan berikutnya dibuka.
for (const sheet of document.querySelectorAll<HTMLDialogElement>('#map-more')) {
  sheet.addEventListener('click', (event) => {
    if ((event.target as Element).closest('[data-open],[data-action],a'))
      sheet.close();
  });
}
const root = document.documentElement;
if (root.classList.contains('show-launch')) {
  window.setTimeout(() => {
    root.classList.add('launch-complete');
    root.classList.remove('show-launch');
    try {
      sessionStorage.setItem('circle.entered', '1');
    } catch {}
  }, 650);
}

const notice = $('[data-notice]');
if (notice) toast(notice.dataset.notice!);
const authError = $<HTMLElement>('.auth-card>.form-error');
authError?.focus();
document.addEventListener(
  'error',
  (event) => {
    if (
      event.target instanceof HTMLImageElement &&
      event.target.matches('[data-avatar-image],[data-venue-image]')
    ) {
      event.target.hidden = true;
    }
  },
  true,
);
iconify();

function updateRemainingTime() {
  for (const link of document.querySelectorAll<HTMLElement>(
    '[data-active-expiry]',
  )) {
    if (Number(link.dataset.activeExpiry) <= Date.now()) link.remove();
  }
  for (const label of document.querySelectorAll<HTMLElement>('[data-until]')) {
    const minutes = Math.ceil(
      (Number(label.dataset.until) - Date.now()) / 60000,
    );
    label.textContent =
      minutes <= 0
        ? 'Berakhir'
        : minutes >= 60
          ? 'Sisa ' +
            Math.floor(minutes / 60) +
            ' jam ' +
            (minutes % 60 || '') +
            (minutes % 60 ? ' menit' : '')
          : 'Sisa ' + minutes + ' menit';
  }
}
if ($('#moment-viewer') || $('#social-map')) {
  updateRemainingTime();
  window.setInterval(updateRemainingTime, 15000);
  document.addEventListener('circle:pin-open', updateRemainingTime);
}
