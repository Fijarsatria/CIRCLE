import { api } from '../http';
import { $, busy, closeDialog, confirmAction, escapeHtml, formError, onActions, openDialog, toast } from '../ui';

// Undangan, daftar anggota, dan konfirmasi keluar circle.
type Member = { name: string; state: string };
let inviteCircle = 0;

onActions({
  async 'respond-circle'(button, id) {
    await api(`/api/circles/${id}/respond`, 'POST', { accept: button.dataset.accept === '1' });
    location.reload();
  },
  invite(_button, id) {
    inviteCircle = id;
    openDialog('invite-dialog');
  },
  async members(button, id) {
    const members = await api<Member[]>(`/api/circles/${id}`);
    $('#members-title')!.textContent = button.dataset.name || 'Anggota circle';
    $('#members-list')!.innerHTML = members.map((member) =>
      `<div class="person-row"><span class="avatar">${escapeHtml(member.name.charAt(0))}</span><span><strong>${escapeHtml(member.name)}</strong><small>${member.state === 'accepted' ? 'Sudah bergabung' : 'Menunggu undangan'}</small></span></div>`
    ).join('');
    openDialog('members-dialog');
  },
  leave(_button, id) {
    confirmAction(
      'Keluar dari circle ini? Akses konten dan berbagi lokasi ke circle akan dihentikan.',
      async () => {
        await api(`/api/circles/${id}/leave`, 'POST', {});
        location.reload();
      },
    );
  },
});

$<HTMLFormElement>('#invite-form')?.addEventListener('submit', async (e) => {
  e.preventDefault();
  const f = e.currentTarget as HTMLFormElement;
  busy(f, true);
  try {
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
