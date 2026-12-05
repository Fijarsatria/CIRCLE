import { api } from '../http';
import { iconify } from '../icons';
import { $, confirmAction, escapeHtml, onActions, toast } from '../ui';

// Daftar hasil pencarian dan permintaan pertemanan berasal dari server.
// PIC Abdul (FR03). Person dan People menjelaskan bentuk respons dari FriendController.
type Person = { id: number; name: string; bio: string };
type People = { users: Person[]; requests: Pick<Person, 'id' | 'name'>[] };

// Ambil hasil pencarian sekaligus permintaan masuk, lalu gambar kartu untuk keduanya.
async function loadPeople() {
  if (!$('#people-results')) return;
  try {
    const q = $<HTMLInputElement>('#people-q')!.value;
    const data = await api<People>('/api/people?q=' + encodeURIComponent(q));
    $('#people-results')!.innerHTML = data.users.length
      ? data.users
          .map(
            (u) =>
              `<article class="people-card"><span class="avatar">${escapeHtml(u.name.charAt(0))}</span><span><strong>${escapeHtml(u.name)}</strong><small>${escapeHtml(u.bio)}</small></span><button class="icon-btn" data-action="add-friend" data-id="${u.id}" aria-label="Tambahkan ${escapeHtml(u.name)}"><i data-lucide="user-round-plus"></i></button><button class="icon-btn" data-action="block" data-id="${u.id}" aria-label="Blokir ${escapeHtml(u.name)}"><i data-lucide="ban"></i></button></article>`,
          )
          .join('')
      : '<p class="muted">Belum ada pengguna yang cocok.</p>';
    $('#friend-requests')!.innerHTML = data.requests.length
      ? data.requests
          .map(
            (r) =>
              `<article class="people-card"><span><strong>${escapeHtml(r.name)}</strong></span><button class="btn-primary small-btn" data-action="friend-respond" data-id="${r.id}" data-accept="1">Terima</button><button class="btn-light small-btn" data-action="friend-respond" data-id="${r.id}" data-accept="0">Tolak</button></article>`,
          )
          .join('')
      : '<p class="muted">Belum ada permintaan masuk.</p>';
    iconify();
  } catch (error) {
    $('#people-results')!.textContent = (error as Error).message;
  }
}
// Kirim kata kunci dari Blade tanpa membuka halaman baru.
$<HTMLFormElement>('#people-search')?.addEventListener('submit', (e) => {
  e.preventDefault();
  void loadPeople();
});
void loadPeople();

onActions({
  // Kirim permintaan. Nonaktifkan tombol setelah disimpan server.
  async 'add-friend'(button, id) {
    await api('/api/friends', 'POST', { user_id: id });
    button.textContent = 'Terkirim';
    (button as HTMLButtonElement).disabled = true;
    toast('Permintaan pertemanan terkirim.');
  },
  // Terima atau tolak permintaan bawaan data-accept, lalu segarkan daftar.
  async 'friend-respond'(button, id) {
    await api(`/api/friends/${id}/respond`, 'POST', {
      accept: button.dataset.accept === '1',
    });
    await loadPeople();
    toast('Permintaan diperbarui.');
  },
  // Tanyakan konfirmasi sebelum mengirim perubahan blokir.
  block(_button, id) {
    confirmAction(
      'Blokir pengguna ini? Akses chat, lokasi, dan momen akan dibatasi dua arah.',
      async () => {
        await api(`/api/block/${id}`, 'POST', {});
        await loadPeople();
        toast('Pengguna diblokir.');
      },
    );
  },
});
