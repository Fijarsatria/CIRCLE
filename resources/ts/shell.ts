import { $, toast } from './ui';

// Status awal sidebar juga dibaca oleh layout Blade sebelum halaman tampil.
// Gunakan kunci penyimpanan dan nama kelas yang sama untuk mencegah pergeseran.
function mountSidebar() {
  const sidebar = $('#circle-sidebar');
  const sidebarToggle = $('#sidebar-toggle');
  const shell = sidebar?.closest('.network');

  if (!sidebar || !sidebarToggle || !shell) return;
  const storageKey = 'circle.sidebarCollapsed';

  const setSidebar = (collapsed: boolean) => {
    document.documentElement.classList.toggle('compact-sidebar', collapsed);
    const label = collapsed ? 'Perluas sidebar' : 'Perkecil sidebar';
    sidebarToggle.setAttribute('aria-expanded', String(!collapsed));
    sidebarToggle.setAttribute('aria-label', label);
    sidebarToggle.title = label;
  };

  try {
    setSidebar(localStorage.getItem(storageKey) === 'true');
  } catch {
    /* Sidebar tetap berfungsi bila penyimpanan dibatasi. */
  }
  sidebarToggle.addEventListener('click', () => {
    const collapsed = sidebarToggle.getAttribute('aria-expanded') === 'true';
    setSidebar(collapsed);
    try {
      localStorage.setItem(storageKey, String(collapsed));
    } catch {
      /* Sidebar tetap berfungsi bila penyimpanan dibatasi. */
    }
  });
}

function finishLaunch() {
  const root = document.documentElement;
  if (root.classList.contains('show-launch')) {
    window.setTimeout(() => {
      root.classList.add('launch-complete');
      root.classList.remove('show-launch');
      try {
        sessionStorage.setItem('circle.entered', '1');
      } catch {
        /* Animasi tetap selesai saat sessionStorage tidak tersedia. */
      }
    }, 650);
  }
}

export function mountShell() {
  mountSidebar();
  // Lembar pintasan ditutup sebelum dialog atau tindakan berikutnya dibuka.
  for (const sheet of document.querySelectorAll<HTMLDialogElement>(
    '#map-more',
  )) {
    sheet.addEventListener('click', (event) => {
      if ((event.target as Element).closest('[data-open],[data-action],a'))
        sheet.close();
    });
  }
  finishLaunch();

  const notice = $('[data-notice]');
  if (notice) toast(notice.dataset.notice!);
  const authError = $<HTMLElement>('.auth-card>.form-error');
  authError?.focus();
  // Tangkap kegagalan gambar sebelum mencapai target. Event error gambar
  // tidak merambat ke atas dan inisial avatar harus tetap terlihat.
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
}
