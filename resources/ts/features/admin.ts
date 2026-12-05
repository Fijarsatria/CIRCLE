import { $, $$, openDialog } from '../ui';

// Dialog admin mengarahkan form Blade ke laporan atau akun yang dipilih.
// PIC Azizah (FR16). Klik laporan mengisi action form ke AdminController::resolve.
for (const b of $$('[data-admin-report]'))
  b.addEventListener('click', () => {
    const f = $<HTMLFormElement>('#admin-action-form')!;
    f.action = '/admin/reports/' + b.dataset.adminReport;
    $('#admin-decision')!.hidden = false;
    $<HTMLInputElement>('#admin-status')!.disabled = true;
    $('#admin-action-title')!.textContent =
      'Tinjau laporan #' + b.dataset.adminReport;
    openDialog('admin-action');
  });
// Klik akun mengarahkan form yang sama ke AdminController::status.
for (const b of $$('[data-admin-user]'))
  b.addEventListener('click', () => {
    const f = $<HTMLFormElement>('#admin-action-form')!;
    f.action = '/admin/users/' + b.dataset.adminUser;
    $('#admin-decision')!.hidden = true;
    const s = $<HTMLInputElement>('#admin-status')!;
    s.disabled = false;
    s.value = b.dataset.status!;
    $('#admin-action-title')!.textContent =
      (b.dataset.status === 'suspended' ? 'Batasi ' : 'Aktifkan ') +
      b.dataset.name;
    openDialog('admin-action');
  });
// Pencarian ini menyaring baris yang sudah dirender oleh Blade langsung di browser.
$<HTMLInputElement>('#admin-search')?.addEventListener('input', (e) => {
  const q = (e.target as HTMLInputElement).value.toLocaleLowerCase();
  for (const row of $$('[data-user-row]'))
    row.hidden = !row.dataset.userRow!.includes(q);
});
