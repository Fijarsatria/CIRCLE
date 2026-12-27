import { $, $$, openDialog } from '../ui';

// PIC Azizah (FR16). Pakai dialog keputusan untuk laporan, akun, dan momen publik.
function openModeration(
  path: string,
  title: string,
  status?: string,
  reportAction?: string,
) {
  const form = $<HTMLFormElement>('#admin-action-form')!;
  form.reset();
  form.action = path;
  $('#admin-action-title')!.textContent = title;
  const isReport = path.startsWith('/admin/reports/');
  $('#admin-decision')!.hidden = !isReport;
  for (const option of $$<HTMLOptionElement>('#admin-decision option')) {
    option.hidden = option.disabled =
      option.value !== 'dismiss' && option.value !== reportAction;
  }
  const statusField = $<HTMLInputElement>('#admin-status')!;
  statusField.disabled = !status;
  statusField.value = status ?? '';
  openDialog('admin-action');
}

for (const b of $$('[data-admin-report]'))
  b.addEventListener('click', () => {
    openModeration(
      '/admin/reports/' + b.dataset.adminReport,
      'Tinjau laporan #' + b.dataset.adminReport,
      undefined,
      b.dataset.reportAction,
    );
  });

const accountActions: Record<string, string> = {
  active: 'Aktifkan kembali',
  suspended: 'Batasi',
  deleted: 'Hapus akses akun',
};
for (const b of $$('[data-admin-user]'))
  b.addEventListener('click', () => {
    const status = b.dataset.status!;
    openModeration(
      '/admin/users/' + b.dataset.adminUser,
      `${accountActions[status]} ${b.dataset.name}`,
      status,
    );
  });

for (const b of $$('[data-admin-moment]'))
  b.addEventListener('click', () => {
    const id = b.dataset.adminMoment;
    openModeration(`/admin/moments/${id}/hide`, `Sembunyikan momen #${id}`);
  });

// Blade menyediakan method PATCH. Isi dialog dengan profil pengguna yang dipilih.
for (const b of $$('[data-admin-edit]'))
  b.addEventListener('click', () => {
    const form = $<HTMLFormElement>('#admin-edit-form')!;
    form.reset();
    form.action = '/admin/users/' + b.dataset.adminEdit;
    $<HTMLInputElement>('[name="name"]', form)!.value = b.dataset.name ?? '';
    $<HTMLTextAreaElement>('[name="bio"]', form)!.value = b.dataset.bio ?? '';
    openDialog('admin-user-edit');
  });

// Pencarian ini menyaring baris yang sudah dirender oleh Blade langsung di browser.
$<HTMLInputElement>('#admin-search')?.addEventListener('input', (e) => {
  const q = (e.target as HTMLInputElement).value.toLocaleLowerCase();
  for (const row of $$('[data-user-row]'))
    row.hidden = !row.dataset.userRow!.includes(q);
});

const adminLinks = $$<HTMLAnchorElement>('.admin-sidebar a[href^="#"]');
function markSection() {
  const next =
    adminLinks.find((link) => link.hash === location.hash) ?? adminLinks[0];
  for (const link of adminLinks) {
    if (link === next) link.setAttribute('aria-current', 'location');
    else link.removeAttribute('aria-current');
  }
}
if (adminLinks.length) {
  markSection();
  window.addEventListener('hashchange', markSection);
}
for (const button of $$('[data-review-venue]'))
  button.addEventListener('click', () =>
    openModeration(
      '/admin/venues/' + button.dataset.reviewVenue,
      button.title,
      button.dataset.status,
    ),
  );
