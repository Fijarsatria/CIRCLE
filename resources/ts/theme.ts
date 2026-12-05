import { $, $$ } from './ui';

// PIC Abdul (FR11): tema tersimpan untuk semua halaman dan mengikuti sistem sebagai default.
const preference = matchMedia('(prefers-color-scheme: dark)');
const root = document.documentElement;
let theme = root.dataset.theme ?? (preference.matches ? 'dark' : 'light');

// Perbarui data-theme pada elemen html agar aturan mode warna di app.css berlaku.
function setTheme(value: string) {
  theme = value;
  root.dataset.theme = value;
  const dark = value === 'dark';
  for (const button of $$('[data-theme-toggle]')) {
    button.setAttribute('aria-pressed', String(dark));
    button.setAttribute(
      'aria-label',
      dark ? 'Aktifkan mode terang' : 'Aktifkan mode gelap',
    );
  }
}

for (const button of $$('[data-theme-toggle]')) {
  button.addEventListener('click', () => {
    setTheme(theme === 'dark' ? 'light' : 'dark');
    try {
      localStorage.setItem('circle.theme', theme);
    } catch {}
  });
}
// Ikuti tema perangkat jika pengguna belum menyimpan pilihannya sendiri.
preference.addEventListener('change', (event) => {
  try {
    if (localStorage.getItem('circle.theme')) return;
  } catch {}
  setTheme(event.matches ? 'dark' : 'light');
});
setTheme(theme);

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
      new URL(link.href).pathname === location.pathname
    )
      event.preventDefault();
  });
}
