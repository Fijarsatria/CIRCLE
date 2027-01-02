import { api } from '../http';
import {
  $,
  $$,
  busy,
  closeDialog,
  formError,
  onActions,
  openDialog,
  toast,
} from '../ui';

type Friend = {
  id: number;
  name: string;
  state: 'accepted' | 'invited' | null;
};
const MAX_INVITEES = 9;

export function mountCircleInvites() {
  const dialog = $<HTMLDialogElement>('#invite-dialog');
  if (!dialog) return;
  const sheet = dialog;
  const form = $<HTMLFormElement>('#invite-form', sheet)!;
  const email = $<HTMLFormElement>('#invite-email-form', sheet)!;
  const search = $<HTMLInputElement>('#invite-search', form)!;
  const list = $<HTMLFieldSetElement>('#invite-friends', form)!;
  const status = $('#invite-status', form)!;
  const count = $('#invite-count', form)!;
  const submit = $<HTMLButtonElement>('button[type=submit]', form)!;
  let circle = 0;
  let loading: AbortController | undefined;
  let sending = false;

  function selected() {
    // Pencarian menyembunyikan pilihan tanpa membuang centang yang sudah dipilih.
    return $$<HTMLInputElement>('input:checked', list);
  }

  function syncSelection() {
    const size = selected().length;
    submit.disabled = sending || size === 0 || size > MAX_INVITEES;
    count.hidden = size === 0;
    count.textContent =
      size > MAX_INVITEES ? 'Pilih maksimal 9 teman.' : size + ' teman dipilih';
  }

  function filter() {
    const term = search.value.trim().toLocaleLowerCase('id');
    const rows = $$<HTMLLabelElement>('label', list);
    let visible = 0;
    for (const row of rows) {
      row.hidden = !row.dataset.name!.includes(term);
      if (!row.hidden) visible++;
    }
    list.hidden = visible === 0;
    status.textContent = visible
      ? ''
      : rows.length
        ? 'Teman tidak ditemukan.'
        : 'Daftar teman masih kosong.';
  }

  function render(friends: Friend[]) {
    list.replaceChildren(
      ...friends.map((friend) => {
        const label = document.createElement('label');
        label.dataset.name = friend.name.toLocaleLowerCase('id');
        const checkbox = document.createElement('input');
        checkbox.type = 'checkbox';
        checkbox.value = String(friend.id);
        checkbox.disabled = friend.state !== null;
        const name = document.createElement('span');
        name.textContent = friend.name;
        label.append(checkbox, name);
        if (friend.state) {
          const state = document.createElement('small');
          state.textContent =
            friend.state === 'accepted'
              ? 'Sudah bergabung'
              : 'Menunggu jawaban';
          label.append(state);
        }
        return label;
      }),
    );
    filter();
    syncSelection();
  }

  onActions({
    async invite(button, id) {
      if (sending) return;
      loading?.abort();
      const request = new AbortController();
      loading = request;
      circle = Number(id);
      $('#invite-heading', sheet)!.textContent =
        'Undang ke ' + button.dataset.name;
      for (const current of [form, email]) {
        current.reset();
        $('.form-error', current)!.hidden = true;
      }
      $('details', sheet)!.removeAttribute('open');
      list.replaceChildren();
      list.hidden = true;
      search.disabled = true;
      status.textContent = 'Memuat teman…';
      syncSelection();
      openDialog('invite-dialog');
      try {
        const result = await api<{ friends: Friend[] }>(
          '/api/circles/' + circle + '/invitees',
          'GET',
          undefined,
          request.signal,
        );
        if (!request.signal.aborted) {
          search.disabled = result.friends.length === 0;
          render(result.friends);
        }
      } catch (error) {
        if (!request.signal.aborted) {
          status.textContent =
            (error as Error).message + ' Buka ulang dialog untuk mencoba lagi.';
        }
      }
    },
  });

  sheet.addEventListener('close', () => loading?.abort());
  search.addEventListener('input', filter);
  list.addEventListener('change', syncSelection);

  for (const current of [form, email]) {
    current.addEventListener('submit', async (event) => {
      event.preventDefault();
      if (sending) return;
      const ids = selected().map((input) => Number(input.value));
      if (current === form && (!ids.length || ids.length > MAX_INVITEES))
        return;
      const data = current === form ? { friend_ids: ids } : new FormData(email);
      sending = true;
      list.disabled = true;
      for (const entry of [form, email]) {
        busy(entry, true);
        $('.form-error', entry)!.hidden = true;
      }
      try {
        const result = await api(
          '/api/circles/' + circle + '/invite',
          'POST',
          data,
        );
        closeDialog(sheet);
        toast(result.message);
      } catch (error) {
        formError(current, error);
      } finally {
        sending = false;
        list.disabled = false;
        busy(email, false);
        busy(form, false);
        syncSelection();
      }
    });
  }
}
