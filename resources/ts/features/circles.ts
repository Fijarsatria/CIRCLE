import { api } from '../http';
import { iconify } from '../icons';
import {
  $,
  $$,
  busy,
  closeDialog,
  confirmAction,
  escapeHtml,
  formError,
  onActions,
  openDialog,
  toast,
} from '../ui';

// PIC Fijar (FR04). Tombol pada circle-list.blade.php memberi ID lewat data-id.
// ui.ts meneruskan klik ke handler di bawah berdasarkan nama data-action.
type Member = { name: string; state: string };
let inviteCircle = 0;
const badgeForm = $<HTMLFormElement>('#circle-badge-form');
const photoForm = $<HTMLFormElement>('#circle-photo-form');

// Nomor ini bertambah tiap refresh agar respons lama tidak menimpa daftar yang lebih baru.
let refreshVersion = 0;
// Ambil potongan Blade yang baru dan isi ulang kartu serta daftar opsi pada dialog.
async function refreshCircleList() {
  const list = $('#circle-list');
  if (!list) return;
  const version = ++refreshVersion;
  try {
    // PageController::circles merender partial Blade. Ambil daftar kartu dan template opsi dari HTML itu.
    const response = await fetch('/circles?fragment=1', { cache: 'no-store' });
    const incoming = new DOMParser().parseFromString(
      await response.text(),
      'text/html',
    );
    const nextList = incoming.querySelector('#circle-list');
    const choices =
      incoming.querySelector<HTMLTemplateElement>('#circle-choices');
    if (!response.ok || !nextList || !choices) throw new Error();
    if (version !== refreshVersion) return;
    // Ganti isi daftar di lokasi yang sama. Dialog berbagi dan momen berada di luar daftar.
    const restoreFocus = list.contains(document.activeElement);
    list.replaceChildren(...nextList.childNodes);
    for (const select of $$<HTMLSelectElement>('[data-circle-select]')) {
      // Pertahankan placeholder dan pilihan lama jika pengguna masih menjadi anggota Circle itu.
      const value = select.value;
      select.replaceChildren(
        select.options[0].cloneNode(true),
        choices.content.cloneNode(true),
      );
      if ([...select.options].some((option) => option.value === value))
        select.value = value;
    }
    iconify();
    if (restoreFocus) $('[data-open="create-circle"]')?.focus();
  } catch {
    // Aksi server sudah berhasil. Jika daftar gagal diperbarui, refresh halaman mengambil hasil terbaru.
    if (version === refreshVersion)
      toast(
        'Perubahan tersimpan. Muat ulang halaman untuk melihat daftar terbaru.',
      );
  }
}

// http.ts mengirim event ini setelah form Buat Circle berhasil disimpan.
document.addEventListener(
  'circle:memberships-changed',
  () => void refreshCircleList(),
);

onActions({
  // Terima atau tolak undangan. Gunakan data-accept dari tombol pada kartu.
  async 'respond-circle'(button, id) {
    const result = await api(`/api/circles/${id}/respond`, 'POST', {
      accept: button.dataset.accept === '1',
    });
    await refreshCircleList();
    document.dispatchEvent(new Event('circle:notifications-changed'));
    toast(result.message);
  },
  // Ingat ID circle yang dipilih sebelum membuka formulir undangan.
  invite(_button, id) {
    inviteCircle = id;
    openDialog('invite-dialog');
  },
  'edit-circle-photo'(button, id) {
    if (!photoForm) return;
    photoForm.reset();
    photoForm.dataset.circle = String(id);
    $('.form-error', photoForm)!.hidden = true;
    $('[data-action="remove-circle-photo"]', photoForm)!.hidden =
      button.dataset.hasPhoto !== '1';
    $('#circle-photo-title')!.textContent = `Foto ${button.dataset.name}`;
    openDialog('circle-photo-dialog');
  },
  async 'remove-circle-photo'() {
    if (photoForm) await savePhoto(photoForm, 'DELETE');
  },
  'edit-circle-badge'(button, id) {
    if (!badgeForm) return;
    badgeForm.dataset.circle = String(id);
    $<HTMLSelectElement>('[name="accent"]', badgeForm)!.value =
      button.dataset.accent || '';
    $('.form-error', badgeForm)!.hidden = true;
    $('#circle-badge-title')!.textContent =
      `Badge ${button.dataset.name || 'circle'}`;
    openDialog('circle-badge-dialog');
  },
  // Muat anggota circle dari server sebelum mengisi dialog anggota.
  async members(button, id) {
    // Nama anggota berasal dari data pengguna, jadi escape sebelum memasukkannya ke HTML.
    const members = await api<Member[]>(`/api/circles/${id}`);
    $('#members-title')!.textContent = button.dataset.name || 'Anggota circle';
    $('#members-list')!.innerHTML = members
      .map(
        (member) =>
          `<div class="person-row"><span class="avatar">${escapeHtml(member.name.charAt(0))}</span><span><strong>${escapeHtml(member.name)}</strong><small>${member.state === 'accepted' ? 'Sudah bergabung' : 'Menunggu undangan'}</small></span></div>`,
      )
      .join('');
    openDialog('members-dialog');
  },
  // Minta konfirmasi, panggil controller, lalu ambil daftar circle yang baru.
  leave(_button, id) {
    confirmAction(
      'Keluar dari circle ini? Akses konten dan berbagi lokasi ke circle akan dihentikan.',
      async () => {
        const result = await api(`/api/circles/${id}/leave`, 'POST', {});
        await refreshCircleList();
        toast(result.message);
      },
    );
  },
});

photoForm?.addEventListener('submit', (event) => {
  event.preventDefault();
  void savePhoto(photoForm, 'POST');
});

async function savePhoto(form: HTMLFormElement, method: 'POST' | 'DELETE') {
  if (form.getAttribute('aria-busy') === 'true') return;
  const data = method === 'POST' ? new FormData(form) : undefined;
  busy(form, true);
  $('.form-error', form)!.hidden = true;
  try {
    const result = await api(
      `/api/circles/${form.dataset.circle}/photo`,
      method,
      data,
    );
    closeDialog(form.closest('dialog')!);
    await refreshCircleList();
    toast(result.message);
  } catch (error) {
    formError(form, error);
  } finally {
    busy(form, false);
  }
}

badgeForm?.addEventListener('submit', async (event) => {
  event.preventDefault();
  if (badgeForm.getAttribute('aria-busy') === 'true') return;
  const accent = new FormData(badgeForm).get('accent');
  busy(badgeForm, true);
  try {
    const result = await api(
      `/api/circles/${badgeForm.dataset.circle}/badge`,
      'PATCH',
      { accent },
    );
    closeDialog(badgeForm.closest('dialog')!);
    await refreshCircleList();
    toast(result.message);
  } catch (error) {
    formError(badgeForm, error);
  } finally {
    busy(badgeForm, false);
  }
});

// Form mengirim email dan ID circle ke endpoint undangan.
$<HTMLFormElement>('#invite-form')?.addEventListener('submit', async (e) => {
  e.preventDefault();
  const f = e.currentTarget as HTMLFormElement;
  busy(f, true);
  try {
    // ID grup berasal dari tombol Undang. Email berasal dari input pada dialog.
    const r = await api(
      `/api/circles/${inviteCircle}/invite`,
      'POST',
      new FormData(f),
    );
    toast(r.message);
    closeDialog(f.closest('dialog')!);
  } catch (error) {
    formError(f, error);
  } finally {
    busy(f, false);
  }
});
