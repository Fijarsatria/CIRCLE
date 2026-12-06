// Vite memuat kode bersama dan interaksi dari setiap fitur Blade.
import './http';
import './features/admin';
import './features/circles';
import './features/chat';
import './features/friends';
import './features/map';
import './features/location';
import './features/moments';
import './features/moment-feed';
import './features/notifications';
import './features/places';
import './features/profile';
import './theme';
import { iconify } from './icons';
import { $, toast } from './ui';

const sidebar = $('#circle-sidebar');
const sidebarToggle = $('#sidebar-toggle');
const shell = sidebar?.closest('.app-shell');

if (sidebar && sidebarToggle && shell) {
  const storageKey = 'circle.sidebarCollapsed';

  function setSidebar(collapsed: boolean) {
    shell!.classList.toggle('sidebar-collapsed', collapsed);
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

// Browser tanpa transisi antar-dokumen tetap bisa menampilkan animasi masuk.
if (!('onpagereveal' in window))
  document.documentElement.classList.add('page-motion-fallback');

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
      event.target.hasAttribute('data-avatar-image')
    ) {
      event.target.hidden = true;
    }
  },
  true,
);
iconify();
