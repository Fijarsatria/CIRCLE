import { $, $$ } from './ui';

export function applyStyleTheme(style: string) {
  const design = document.documentElement.dataset.design;
  const dark = design === 'night' || style === 'dark' || style === 'satellite';
  document.documentElement.dataset.theme = dark ? 'dark' : 'light';
  $('meta[name=theme-color]')?.setAttribute(
    'content',
    dark ? '#101917' : design === 'lime' ? '#f5f6f3' : '#fffbf3',
  );
}
function syncStyle() {
  try {
    const style = localStorage.getItem('circle.style') || 'light';
    applyStyleTheme(style);
    document.dispatchEvent(
      new CustomEvent('circle:map-style', { detail: style }),
    );
  } catch {}
}
window.addEventListener('pageshow', syncStyle);
window.addEventListener('storage', (event) => {
  if (event.key === 'circle.style') syncStyle();
});

const account = $<HTMLDetailsElement>('[data-account-menu]');
if (account) {
  document.addEventListener('click', (event) => {
    if (event.target instanceof Node && !account.contains(event.target))
      account.open = false;
  });
  document.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape' || !account.open) return;
    account.open = false;
    $('summary', account)?.focus();
  });
}

// Menekan tab yang sudah terbuka tidak perlu meminta ulang halaman yang sama.
for (const link of $$<HTMLAnchorElement>('nav a[aria-current="page"]')) {
  link.addEventListener('click', (event) => {
    if (
      !event.ctrlKey &&
      !event.metaKey &&
      !event.shiftKey &&
      !event.altKey &&
      link.href === location.href
    ) {
      event.preventDefault();
      link.closest('dialog')?.close();
    }
  });
}
