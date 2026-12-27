import { api } from '../http';
import { iconify } from '../icons';
import {
  $,
  busy,
  closeDialog,
  confirmAction,
  escapeHtml,
  formError,
  onActions,
  openDialog,
  toast,
} from '../ui';

type Person = {
  id: number;
  name: string;
  bio: string;
  relationship: 'friends' | 'incoming' | 'outgoing' | 'none';
  avatar_url: string | null;
};
type People = {
  users: Person[];
  requests: Pick<Person, 'id' | 'name'>[];
  blocked: (Pick<Person, 'id' | 'name'> & { reason: string | null })[];
};

const searchForm = $<HTMLFormElement>('#people-search');
const blockForm = $<HTMLFormElement>('#block-form');
let request = 0;

function personDetails(
  name: string,
  description?: string | null,
  avatar?: string | null,
) {
  return `<span class="avatar" aria-hidden="true">${escapeHtml([...name][0])}${avatar ? `<img src="${escapeHtml(avatar)}" alt="" data-avatar-image>` : ''}</span><div class="person-details"><strong>${escapeHtml(name)}</strong>${description ? `<small>${escapeHtml(description)}</small>` : ''}</div>`;
}

function relationshipAction(person: Person) {
  const id = person.id;
  const name = escapeHtml(person.name);
  switch (person.relationship) {
    case 'friends':
      return `<a class="btn-light small-btn" href="/chat?with=${id}" aria-label="Chat dengan ${name}"><i data-lucide="message-circle" aria-hidden="true"></i>Chat</a>`;
    case 'incoming':
      return '<a class="btn-light small-btn" href="#requests-heading">Lihat permintaan</a>';
    case 'outgoing':
      return '<span class="person-pending">Menunggu jawaban</span>';
    default:
      return `<button type="button" class="btn-light small-btn" data-action="add-friend" data-id="${id}" aria-label="Tambahkan ${name}"><i data-lucide="user-round-plus" aria-hidden="true"></i>Tambah</button>`;
  }
}

async function loadPeople() {
  if (!searchForm) return;
  const current = ++request;
  const results = $('#people-results')!;
  busy(searchForm, true);
  try {
    const q = $<HTMLInputElement>('#people-q')!.value;
    const data = await api<People>('/api/people?q=' + encodeURIComponent(q));
    if (current !== request) return;
    results.innerHTML = data.users.length
      ? data.users
          .map(
            (person) => `<article class="people-card">
          ${personDetails(person.name, person.bio, person.avatar_url)}
          <div class="person-actions">
            ${relationshipAction(person)}
            <details class="person-menu" name="person-menu">
              <summary class="icon-btn" aria-label="Pilihan untuk ${escapeHtml(person.name)}"><i data-lucide="ellipsis"></i></summary>
              <div>
            <button type="button" data-action="report-user" data-id="${person.id}" data-name="${escapeHtml(person.name)}" aria-label="Laporkan ${escapeHtml(person.name)}" title="Laporkan"><i data-lucide="flag"></i>Laporkan</button>
            <button type="button" data-action="block" data-id="${person.id}" data-name="${escapeHtml(person.name)}" aria-label="Blokir ${escapeHtml(person.name)}" title="Blokir"><i data-lucide="ban"></i>Blokir</button>
              </div>
            </details>
          </div></article>`,
          )
          .join('')
      : '<p class="muted">Belum ada pengguna yang cocok.</p>';
    $('#friend-requests')!.innerHTML = data.requests.length
      ? data.requests
          .map(
            (invite) => `<article class="people-card">
          ${personDetails(invite.name)}
          <div class="person-actions">
            <button type="button" class="btn-primary small-btn" data-action="friend-respond" data-id="${invite.id}" data-accept="1">Terima</button>
            <button type="button" class="btn-light small-btn" data-action="friend-respond" data-id="${invite.id}" data-accept="0">Tolak</button>
          </div></article>`,
          )
          .join('')
      : '<p class="muted">Belum ada permintaan masuk.</p>';
    $('#blocked-people')!.innerHTML = data.blocked.length
      ? data.blocked
          .map(
            (person) => `<article class="people-card">
          ${personDetails(person.name, person.reason)}
          <button type="button" class="btn-light small-btn" data-action="unblock" data-id="${person.id}" data-name="${escapeHtml(person.name)}">Buka blokir</button>
        </article>`,
          )
          .join('')
      : '<p class="muted">Kamu belum memblokir akun apa pun.</p>';
    iconify();
  } catch (error) {
    if (current === request) results.textContent = (error as Error).message;
  } finally {
    if (current === request) busy(searchForm, false);
  }
}

searchForm?.addEventListener('submit', (event) => {
  event.preventDefault();
  void loadPeople();
});
void loadPeople();

blockForm?.addEventListener('submit', async (event) => {
  event.preventDefault();
  if (blockForm.getAttribute('aria-busy') === 'true') return;
  const id = blockForm.dataset.user;
  const reason = new FormData(blockForm).get('reason');
  $('.form-error', blockForm)!.hidden = true;
  busy(blockForm, true);
  try {
    const result = await api(`/api/block/${id}`, 'POST', { reason });
    closeDialog(blockForm.closest('dialog')!);
    toast(result.message);
    await loadPeople();
    document.dispatchEvent(new Event('circle:notifications-changed'));
  } catch (error) {
    formError(blockForm, error);
  } finally {
    busy(blockForm, false);
  }
});

onActions({
  async 'add-friend'(el, id) {
    const button = el as HTMLButtonElement;
    button.disabled = true;
    try {
      const result = await api('/api/friends', 'POST', { user_id: id });
      button.textContent = 'Menunggu jawaban';
      button.setAttribute('aria-label', 'Menunggu jawaban');
      toast(result.message);
    } catch (error) {
      button.disabled = false;
      throw error;
    }
  },
  async 'friend-respond'(el, id) {
    const button = el as HTMLButtonElement;
    button.disabled = true;
    try {
      const result = await api(`/api/friends/${id}/respond`, 'POST', {
        accept: button.dataset.accept === '1',
      });
      document.dispatchEvent(new Event('circle:notifications-changed'));
      await loadPeople();
      toast(result.message);
    } finally {
      button.disabled = false;
    }
  },
  block(button, id) {
    if (!blockForm || blockForm.getAttribute('aria-busy') === 'true') return;
    blockForm.reset();
    blockForm.dataset.user = String(id);
    $('.form-error', blockForm)!.hidden = true;
    $('#block-title')!.textContent =
      `Blokir ${button.dataset.name || 'pengguna'}?`;
    openDialog('block-dialog');
  },
  unblock(button, id) {
    confirmAction(
      `Buka blokir untuk ${button.dataset.name}? Kamu bisa mengirim permintaan pertemanan baru setelahnya.`,
      async () => {
        const result = await api(`/api/block/${id}`, 'DELETE');
        toast(result.message);
        await loadPeople();
        document.dispatchEvent(new Event('circle:notifications-changed'));
      },
    );
  },
});
function dismissOptions() {
  const menu = $<HTMLDetailsElement>('.person-menu[open]');
  if (menu) menu.open = false;
}
document.addEventListener('click', (event) => {
  if (!(event.target as Element).closest('.person-menu summary'))
    dismissOptions();
});
document.addEventListener('keydown', (event) => {
  if (event.key === 'Escape') dismissOptions();
});
