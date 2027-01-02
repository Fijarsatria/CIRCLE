import { iconify } from '../icons';
import { api, RequestError } from '../http';
import {
  $,
  $$,
  confirmAction,
  escapeHtml,
  parseDate,
  toast,
  userId,
} from '../ui';

type Receipt = 'sent' | 'delivered' | 'read';

type Message = {
  id: number;
  sender_id: number;
  sender_name?: string;
  moment_id: number | null;
  moment_available: boolean;
  quote: string | null;
  body: string;
  image: string | null;
  created_at: string;
  withdrawn_at: string | null;
  receipt?: Receipt | null;
  unread?: boolean;
};

type Conversation = {
  messages: Message[];
  unread_notification_ids: number[];
};

const form = $<HTMLFormElement>('#chat-form');
if (form) initializeChat(form);

function initializeChat(form: HTMLFormElement) {
  const layout = $('.chat-layout')!;
  const input = $<HTMLInputElement>('#message-body')!;
  const send = $<HTMLButtonElement>('button[type="submit"]', form)!;
  const messages = $('#messages')!;
  const feedback = $('#chat-feedback')!;
  const name = $('#chat-name')!;
  const people = $$<HTMLButtonElement>('[data-chat-user]');
  const compact = matchMedia(
    '(max-width: 767px), (max-height: 540px) and (max-width: 1023px)',
  );
  const drafts = new Map<string, string>();
  const sending = new Set<string>();
  let recipient = '';
  // Angka saja menunjuk teman. Awalan c menunjuk Circle dan g menunjuk komunitas.
  const isRoom = (key: string) => /^[cg]\d+$/.test(key);
  const endpoint = (key: string) =>
    isRoom(key) ? '/api/rooms/' + key : '/api/messages/' + key;
  let unavailable = false;
  let read: AbortController | undefined;
  let rendered: string[] = [];
  const context = $('#chat-reply')!;
  let reply: { reply_to?: number; moment_id?: number } = {};
  function quote(label = '', next: typeof reply = {}) {
    reply = next;
    context.textContent = label ? '×  ' + label : '';
    context.hidden = !label;
    context.title = 'Batalkan balasan';
  }
  context.addEventListener('click', () => {
    quote();
    input.focus();
  });
  messages.addEventListener('click', (event) => {
    const withdraw = (event.target as Element).closest<HTMLElement>(
      '[data-withdraw]',
    );
    if (withdraw) {
      const peer = recipient;
      const id = Number(withdraw.dataset.withdraw);
      confirmAction(
        'Tarik pesan untuk semua orang? Isi pesan dan lampirannya akan dihapus dari percakapan ini.',
        async () => {
          const result = await api(endpoint(peer) + '/' + id, 'DELETE');
          if (recipient === peer) await loadMessages(true);
          toast(result.message);
        },
      );
      return;
    }
    if ((event.target as Element).closest('[data-greeting]')) {
      if (!input.value) input.value = 'Halo! ';
      composer();
      input.focus();
      return;
    }
    const button = (event.target as Element).closest<HTMLElement>(
      '[data-reply]',
    );
    if (!button) return;
    const body =
      button.parentElement!.querySelector('.bubble-body')!.textContent!;
    quote('Balas · ' + body.slice(0, 80), {
      reply_to: Number(button.dataset.reply),
    });
    input.focus();
  });
  const calendar = new Intl.DateTimeFormat('id-ID', {
    weekday: 'long',
    day: 'numeric',
    month: 'short',
  });
  // Hak membaca kutipan bisa berubah walaupun ID dan jumlah pesan masih sama.
  const key = (row: Message) =>
    JSON.stringify([
      row.id,
      row.moment_available,
      row.quote,
      row.sender_name,
      row.withdrawn_at,
    ]);
  const clock = new Intl.DateTimeFormat('id-ID', {
    hour: '2-digit',
    minute: '2-digit',
  });

  const photo = $<HTMLInputElement>('#chat-photo')!;
  const preview = $('.attachment-preview')!;
  const thumb = $<HTMLImageElement>('img', preview)!;
  function clearPhoto() {
    photo.value = '';
    if (thumb.src) URL.revokeObjectURL(thumb.src);
    thumb.removeAttribute('src');
    preview.hidden = true;
  }
  $('button', preview)!.onclick = () => {
    clearPhoto();
    composer();
  };
  photo.onchange = () => {
    const file = photo.files?.[0];
    clearPhotoPreview();
    if (file && file.size > 5242880) {
      clearPhoto();
      toast('Foto maksimal 5 MB.');
    } else if (file) {
      thumb.src = URL.createObjectURL(file);
      preview.hidden = false;
    }
    composer();
  };
  function clearPhotoPreview() {
    if (thumb.src) URL.revokeObjectURL(thumb.src);
    preview.hidden = true;
  }
  function composer() {
    const pending = sending.has(recipient);
    input.disabled = !recipient || unavailable;
    photo.disabled = input.disabled || pending;
    send.disabled =
      input.disabled ||
      pending ||
      (!input.value.trim() && !photo.files?.length);
    form.setAttribute('aria-busy', String(pending));
  }

  let switching = false;
  let loadingTimer = 0;
  function fade(element: Element) {
    if (matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    for (const animation of element.getAnimations()) animation.cancel();
    element.animate([{ opacity: 0.64 }, { opacity: 1 }], {
      duration: 225,
      easing: 'ease-out',
    });
  }
  function showFeedback(message: string) {
    clearTimeout(loadingTimer);
    messages.removeAttribute('aria-busy');
    feedback.textContent = message;
    feedback.hidden = !message;
  }

  const receiptLabels: Record<Receipt, string> = {
    sent: 'Terkirim',
    delivered: 'Diterima',
    read: 'Dibaca',
  };

  function updateReceipts(rows: Message[]) {
    const byId = new Map(rows.map((row) => [row.id, row]));
    let iconsChanged = false;
    for (const badge of $$('[data-receipt]', messages)) {
      const status = byId.get(Number(badge.dataset.receipt))?.receipt;
      if (!status || badge.dataset.status === status) continue;
      badge.dataset.status = status;
      badge.title = receiptLabels[status];
      badge.setAttribute('aria-label', receiptLabels[status]);
      const icon = document.createElement('i');
      icon.dataset.lucide = status === 'sent' ? 'check' : 'check-check';
      icon.setAttribute('aria-hidden', 'true');
      badge.replaceChildren(icon);
      iconsChanged = true;
    }
    if (iconsChanged) iconify();
  }

  let incomingUnread = new Set<number>();
  let sendingRead = false;

  async function acknowledgeVisibleMessages() {
    if (
      sendingRead ||
      document.hidden ||
      $('dialog[open]') ||
      !recipient ||
      isRoom(recipient)
    )
      return;
    const view = messages.getBoundingClientRect();
    if (!view.height || !view.width) return;
    const ids = $$('[data-message-id]', messages)
      .filter((bubble) => {
        if (!incomingUnread.has(Number(bubble.dataset.messageId))) return false;
        const rect = bubble.getBoundingClientRect();
        return rect.bottom > view.top && rect.top < view.bottom;
      })
      .map((bubble) => Number(bubble.dataset.messageId));
    if (!ids.length) return;

    sendingRead = true;
    const currentPeer = recipient;
    try {
      await api('/api/chat/receipts', 'POST', { ids, state: 'read' });
      if (recipient === currentPeer)
        ids.forEach((id) => incomingUnread.delete(id));
    } catch {
      // Polling berikutnya kembali mencoba selama pesan masih tampak.
    } finally {
      sendingRead = false;
    }
  }

  messages.addEventListener('scroll', () => void acknowledgeVisibleMessages(), {
    passive: true,
  });

  function renderRows(rows: Message[], stickToBottom: boolean) {
    if (
      reply.reply_to &&
      rows.some((row) => row.id === reply.reply_to && row.withdrawn_at)
    ) {
      quote();
      toast('Pesan yang kamu balas sudah ditarik.');
    }
    if (
      rows.length === rendered.length &&
      rows.every((row, i) => key(row) === rendered[i]) &&
      messages.childElementCount
    ) {
      updateReceipts(rows);
      if (stickToBottom) messages.scrollTop = messages.scrollHeight;
      return;
    }

    const atBottom =
      messages.scrollHeight - messages.scrollTop - messages.clientHeight < 48;
    const append =
      rendered.length > 0 &&
      rendered.every((id, i) => rows[i] && key(rows[i]) === id);
    const markup = (append ? rows.slice(rendered.length) : rows)
      .map((row, i) => {
        const previous = rows[(append ? rendered.length : 0) + i - 1];
        const date = calendar.format(parseDate(row.created_at));
        const stamp =
          !previous || calendar.format(parseDate(previous.created_at)) !== date
            ? `<span class="chat-day">${date}</span>`
            : '';
        const reference = row.moment_id
          ? row.moment_available
            ? `<a class="quote" href="/moments?moment=${row.moment_id}">Balasan momen ↗</a>`
            : '<span class="quote">Momen tidak tersedia</span>'
          : row.quote
            ? `<span class="quote">${escapeHtml(row.quote)}</span>`
            : '';
        const mine = row.sender_id === userId;
        const bubble = mine ? 'message mine' : 'message';
        const grouped = previous?.sender_id === row.sender_id && !stamp;
        const receipt =
          mine && row.receipt
            ? '<span class="chat-receipt" role="img" data-receipt="' +
              row.id +
              '"></span>'
            : '';
        const sender =
          row.sender_name && row.sender_id !== userId
            ? '<strong class="room-author">' +
              escapeHtml(row.sender_name) +
              '</strong>'
            : '';
        if (row.withdrawn_at) {
          return `${stamp}<div class="${bubble} withdrawn" data-message-id="${row.id}">${sender}<em>${mine ? 'Kamu menarik pesan ini' : 'Pesan ditarik'}</em><span class="bubble-meta"><time>${clock.format(parseDate(row.created_at))}</time></span></div>`;
        }
        const withdraw = mine
          ? `<button type="button" data-withdraw="${row.id}" aria-label="Tarik pesan" title="Tarik pesan"><i data-lucide="trash-2"></i></button>`
          : '';
        return `${stamp}<div class="${bubble}${grouped ? ' grouped' : ''}" data-message-id="${row.id}">${sender}${reference}${row.image ? `<a href="${escapeHtml(row.image)}" target="_blank" rel="noopener"><img class="chat-picture" src="${escapeHtml(row.image)}" alt="Foto dalam percakapan"></a>` : ''}<span class="bubble-body">${escapeHtml(row.body)}</span><span class="bubble-meta"><time>${clock.format(parseDate(row.created_at))}</time>${receipt}</span>${withdraw}<button type="button" data-reply="${row.id}" aria-label="Balas pesan" title="Balas"><i data-lucide="reply"></i></button></div>`;
      })
      .join('');

    if (append) messages.insertAdjacentHTML('beforeend', markup);
    else
      messages.innerHTML =
        markup ||
        `<div class="chat-empty greeting">
          <div><i data-lucide="messages-square"></i></div>
          <h3>Mulai obrolan</h3><p>Sapa ${escapeHtml(name.textContent || 'temanmu')} atau bagikan foto pertama.</p>
          <button class="btn-light" data-greeting type="button"><i data-lucide="send"></i>Tulis sapaan</button>
        </div>`;
    rendered = rows.map(key);
    updateReceipts(rows);
    iconify();
    const last = rows[rows.length - 1];
    const person = people.find((el) => el.dataset.chatUser! === recipient);
    if (person)
      $('.last-message', person)!.textContent = last
        ? (last.sender_id === userId ? 'Kamu · ' : '') + last.body
        : 'Mulai percakapan';
    person?.querySelector('.unread-chat')?.remove();
    if (atBottom || stickToBottom) messages.scrollTop = messages.scrollHeight;
  }

  async function markConversationRead(ids: number[], signal: AbortSignal) {
    if (!ids.length) return;
    try {
      await api('/api/notifications/read', 'POST', { ids }, signal);
      document.dispatchEvent(new Event('circle:notifications-changed'));
    } catch {
      // Poll berikutnya mencoba lagi jika notifikasi masih belum dibaca.
    }
  }

  async function loadMessages(force = false) {
    if (!recipient || document.hidden || (read && !force)) return;
    read?.abort();
    const controller = new AbortController();
    const peer = recipient;
    read = controller;
    try {
      const result = await api<Conversation>(
        endpoint(peer) + '?with_notification_ids=1',
        'GET',
        undefined,
        controller.signal,
      );
      if (read !== controller || recipient !== peer || document.hidden) return;
      unavailable = false;
      showFeedback('');
      incomingUnread = new Set(
        result.messages.filter((row) => row.unread).map((row) => row.id),
      );
      renderRows(result.messages, force);
      void acknowledgeVisibleMessages();
      if (switching) {
        fade(messages);
        switching = false;
      }
      await markConversationRead(
        result.unread_notification_ids,
        controller.signal,
      );
    } catch (error) {
      if (
        read !== controller ||
        controller.signal.aborted ||
        recipient !== peer
      )
        return;
      if (
        error instanceof RequestError &&
        [401, 403, 404].includes(error.status)
      ) {
        unavailable = true;
        // Jangan tinggalkan kutipan atau pratinjau setelah akses ruang dicabut.
        quote();
        clearPhoto();
        const entry = people.find((el) => el.dataset.chatUser === peer);
        if (entry) {
          $('.last-message', entry)!.textContent = 'Percakapan tidak tersedia';
          entry.querySelector('.unread-chat')?.remove();
        }
        rendered = [];
        messages.replaceChildren();
      }
      showFeedback((error as Error).message);
    } finally {
      if (read === controller) {
        read = undefined;
        composer();
      }
    }
  }

  function selectChat(button: HTMLButtonElement, focusHeading = false) {
    if (recipient === button.dataset.chatUser!) return;
    if (recipient) drafts.set(recipient, input.value);
    quote();
    clearPhoto();
    incomingUnread.clear();
    recipient = button.dataset.chatUser!;
    layout.dataset.activeChat = String(recipient);
    unavailable = false;
    rendered = [];
    input.value = drafts.get(recipient) ?? '';
    layout.classList.add('has-conversation');
    name.textContent = button.dataset.name ?? '';
    const sourceAvatar = $('.avatar', button);
    if (sourceAvatar) {
      $('#chat-avatar')!.className = sourceAvatar.className;
      $('#chat-avatar')!.replaceChildren(
        ...[...sourceAvatar.childNodes].map((node) => node.cloneNode(true)),
      );
    }
    const report = $('#chat-report')!;
    report.dataset.id = String(recipient);
    report.dataset.name = button.dataset.name;
    report.hidden = isRoom(recipient);
    $('#chat-scope')!.textContent =
      button.dataset.scope || 'Hanya kamu dan temanmu';
    for (const person of people) {
      person.classList.toggle('selected', person === button);
      person.setAttribute('aria-pressed', String(person === button));
    }
    messages.replaceChildren();
    showFeedback('');
    switching = true;
    messages.setAttribute('aria-busy', 'true');
    loadingTimer = window.setTimeout(() => {
      if (switching) showFeedback('Memuat percakapan…');
    }, 420);
    fade($('.chat-window header')!);
    composer();
    if (focusHeading) name.focus({ preventScroll: true });
    void loadMessages(true);
  }

  for (const person of people)
    person.addEventListener('click', () => {
      selectChat(person, compact.matches);
      history.replaceState(null, '', '/chat?with=' + recipient);
    });
  const preferred = new URLSearchParams(location.search).get('with');
  const initial = people.find(
    (person) => person.dataset.chatUser! === preferred,
  );
  if (initial) {
    selectChat(initial);
    const id = Number(new URLSearchParams(location.search).get('moment'));
    if (id && !isRoom(recipient)) {
      quote('Balas momen ' + initial.dataset.name, { moment_id: id });
      history.replaceState(null, '', '/chat?with=' + preferred);
    }
  } else if (preferred)
    toast('Percakapan tidak tersedia atau kamu bukan anggota.');
  else if (!compact.matches && people[0]) selectChat(people[0]);
  compact.addEventListener('change', (state) => {
    if (!state.matches && !recipient && people[0]) selectChat(people[0]);
  });

  $('[data-chat-back]')?.addEventListener('click', () => {
    drafts.set(recipient, input.value);
    const previous = people.find(
      (person) => person.dataset.chatUser! === recipient,
    );
    previous?.setAttribute('aria-pressed', 'false');
    previous?.classList.remove('selected');
    showFeedback('');
    switching = false;
    history.replaceState(null, '', '/chat');
    recipient = '';
    delete layout.dataset.activeChat;
    unavailable = false;
    read?.abort();
    read = undefined;
    messages.replaceChildren();
    layout.classList.remove('has-conversation');
    composer();
    previous?.focus();
  });

  input.addEventListener('input', composer);
  form.addEventListener('submit', async (event) => {
    event.preventDefault();
    const peer = recipient;
    const draft = input.value;
    const body = draft.trim();
    const file = photo.files?.[0];
    if (!peer || (!body && !file) || unavailable || sending.has(peer)) return;
    sending.add(peer);
    composer();
    try {
      const reference = reply;
      const data = new FormData();
      data.set('body', body);
      if (file) data.set('photo', file);
      for (const [key, value] of Object.entries(reference))
        data.set(key, String(value));
      await api(endpoint(peer), 'POST', data);
      if (recipient === peer && photo.files?.[0] === file) clearPhoto();
      if (recipient === peer && reply === reference) quote();
      if (drafts.get(peer) === draft) drafts.delete(peer);
      if (recipient === peer) {
        if (input.value === draft) input.value = '';
        await loadMessages(true);
      }
    } catch (error) {
      toast((error as Error).message);
    } finally {
      sending.delete(peer);
      composer();
    }
  });

  window.setInterval(() => void loadMessages(), 5000);
  document.addEventListener('visibilitychange', () => {
    if (document.hidden) {
      read?.abort();
      read = undefined;
      rendered = [];
      messages.replaceChildren();
    } else void loadMessages();
  });
}

let group = 'all';
for (const tab of $$('[data-conversations]'))
  tab.onclick = () => {
    group = tab.dataset.conversations!;
    for (const button of $$('[data-conversations]'))
      button.setAttribute('aria-pressed', String(tab === button));
    chatFilter?.dispatchEvent(new Event('input'));
  };
const chatFilter = $<HTMLInputElement>('#chat-filter');
chatFilter?.addEventListener('input', () => {
  const term = chatFilter.value.trim().toLocaleLowerCase('id');
  let found = false;
  for (const item of document.querySelectorAll<HTMLElement>(
    '[data-chat-user]',
  )) {
    const isGroup = /^[cg]/.test(item.dataset.chatUser!);
    item.hidden =
      (group !== 'all' && (group === 'rooms') !== isGroup) ||
      !item.dataset.name?.toLocaleLowerCase('id').includes(term);
    if (!item.hidden) found = true;
  }
  for (const header of document.querySelectorAll<HTMLElement>(
    '.room-section',
  )) {
    let row = header.nextElementSibling;
    let visible = false;
    while (row?.hasAttribute('data-chat-user')) {
      if (!row.hasAttribute('hidden')) visible = true;
      row = row.nextElementSibling;
    }
    header.hidden = !visible;
  }
  $('#chat-no-result')!.hidden = found || (!term && group === 'all');
});
