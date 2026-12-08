import { iconify } from './icons';

// $ mencari satu elemen HTML berdasarkan selector seperti #chat-form.
export const $ = <T extends Element = HTMLElement>(
  s: string,
  root: ParentNode = document,
) => root.querySelector<T>(s);
// $$ mengambil semua elemen yang cocok, misalnya semua tombol teman.
export const $$ = <T extends Element = HTMLElement>(
  s: string,
  root: ParentNode = document,
) => [...root.querySelectorAll<T>(s)];
// layouts/base.blade.php mengisi data-user dari sesi. Nilai 0 berarti guest.
export const userId = Number(document.body.dataset.user || 0);
export const parseDate = (s: string) =>
  new Date(s.includes('T') ? s : s.replace(' ', 'T') + 'Z');
export const escapeHtml = (value: unknown) =>
  String(value ?? '').replace(
    /[&<>"']/g,
    (c) =>
      ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#39;',
      })[c]!,
  );

let toastTimer: number | undefined;
// Tampilkan pesan singkat yang ditulis ke #toast pada layout dasar.
export function toast(message: string) {
  const t = $('#toast')!;
  t.textContent = message;
  t.classList.add('visible');
  clearTimeout(toastTimer);
  toastTimer = window.setTimeout(() => t.classList.remove('visible'), 5000);
}

const dialogTriggers = new WeakMap<HTMLDialogElement, HTMLElement>();

// Temukan dialog lewat ID, catat pemicu, lalu buka dialog modal HTML.
export function openDialog(id: string) {
  const d = $<HTMLDialogElement>('#' + id);
  if (!d || d.open) return;
  if (document.activeElement instanceof HTMLElement)
    dialogTriggers.set(d, document.activeElement);
  d.showModal();
  iconify();
  d.dispatchEvent(new Event('circle:dialog-opened'));
}

// Jalankan animasi sebelum dialog ditutup dan pengelolaan fokus dipulihkan.
export function closeDialog(d: HTMLDialogElement) {
  if (!d.open || d.classList.contains('is-closing')) return;
  d.classList.add('is-closing');

  // Biarkan dialog tetap modal selama animasi keluar agar fokus tidak jatuh ke halaman.
  const animation = d
    .getAnimations()
    .find(
      (effect) =>
        effect instanceof CSSAnimation &&
        effect.animationName.startsWith('sheet-out'),
    );
  const finish = () => {
    d.close();
    d.classList.remove('is-closing');
  };
  if (animation) void animation.finished.then(finish, finish);
  else finish();
}
for (const d of $$<HTMLDialogElement>('dialog')) {
  d.addEventListener('cancel', (event) => {
    event.preventDefault();
    closeDialog(d);
  });
  d.addEventListener('click', (e) => {
    if (e.target === d) {
      const b = d.getBoundingClientRect();
      const m = e as MouseEvent;
      if (
        m.clientX < b.left ||
        m.clientX > b.right ||
        m.clientY < b.top ||
        m.clientY > b.bottom
      )
        closeDialog(d);
    }
  });
  d.addEventListener('close', () => {
    dialogTriggers.get(d)?.focus({ preventScroll: true });
    dialogTriggers.delete(d);
  });
}
document.addEventListener('click', (e) => {
  const el = (e.target as Element).closest<HTMLElement>(
    '[data-open],[data-close]',
  );
  if (!el) return;
  if (el.dataset.open) openDialog(el.dataset.open);
  else closeDialog(el.closest('dialog')!);
});
// Tampilkan kegagalan validasi pada elemen .form-error di dalam form.
export function formError(form: HTMLFormElement, error: unknown) {
  const el = $<HTMLElement>('.form-error', form);
  if (!el) return toast((error as Error).message);
  el.textContent = (error as Error).message;
  el.hidden = false;
  el.tabIndex = -1;
  el.focus();
}
// Tandai form sedang mengirim request dan atur ulang tombol setelah selesai.
export function busy(form: HTMLFormElement, value: boolean) {
  $$<HTMLButtonElement>(
    'button[type="submit"],button:not([type])',
    form,
  ).forEach((b) => {
    b.disabled = value;
  });
  form.setAttribute('aria-busy', String(value));
}

// Buka dialog konfirmasi bersama dan jalankan aksi hanya setelah tombol Lanjutkan.
export function confirmAction(copy: string, action: () => Promise<void>) {
  $('#confirm-copy')!.textContent = copy;
  const error = $('#confirm-error')!;
  error.hidden = true;
  openDialog('confirm-dialog');
  const yes = $<HTMLButtonElement>('#confirm-yes')!;
  yes.onclick = async () => {
    yes.disabled = true;
    error.hidden = true;
    try {
      await action();
      closeDialog($<HTMLDialogElement>('#confirm-dialog')!);
    } catch (e) {
      error.textContent = (e as Error).message;
      error.hidden = false;
      error.focus();
    } finally {
      yes.disabled = false;
    }
  };
}

// data-action menghubungkan tombol Blade dan kartu dinamis ke modul yang memilikinya.
type ActionHandler = (button: HTMLElement, id: number) => void | Promise<void>;
const actions = new Map<string, ActionHandler>();

// Fitur mendaftarkan nama aksi di sini. Klik data-action memilih fungsi yang sesuai.
export function onActions(handlers: Record<string, ActionHandler>) {
  for (const [name, handler] of Object.entries(handlers))
    actions.set(name, handler);
}

document.addEventListener('click', async (event) => {
  const button = (event.target as Element).closest<HTMLElement>(
    '[data-action]',
  );
  if (!button) return;

  try {
    await actions.get(button.dataset.action!)?.(
      button,
      Number(button.dataset.id),
    );
  } catch (error) {
    toast((error as Error).message);
  }
});
