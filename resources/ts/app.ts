// Vite memuat kode bersama dan interaksi dari setiap fitur Blade.
import './http';
import './features/admin';
import './features/circles';
import './features/chat';
import './features/friends';
import './features/map';
import './features/location';
import './features/moments';
import './features/places';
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
    sidebar!.inert = collapsed;
    const label = collapsed ? 'Buka sidebar' : 'Tutup sidebar';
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

const notice = $('[data-notice]');
if (notice) toast(notice.dataset.notice!);
const authError = $<HTMLElement>('.auth-card>.form-error');
authError?.focus();
iconify();
