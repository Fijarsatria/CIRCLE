import { api, RequestError } from '../http';
import { $, $$, escapeHtml, parseDate, toast, userId } from '../ui';

type Message = {
  id: number;
  sender_id: number;
  body: string;
  created_at: string;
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
  const drafts = new Map<number, string>();
  const sending = new Set<number>();
  let recipient = 0;
  let unavailable = false;
  let read: AbortController | undefined;
  let rendered: number[] = [];
  const clock = new Intl.DateTimeFormat('id-ID', {
    hour: '2-digit',
    minute: '2-digit',
  });

  function composer() {
    const pending = sending.has(recipient);
    input.disabled = !recipient || unavailable;
    send.disabled = input.disabled || pending || !input.value.trim();
    form.setAttribute('aria-busy', String(pending));
  }

  function showFeedback(message: string) {
    feedback.textContent = message;
    feedback.hidden = !message;
  }

  function renderRows(rows: Message[], stickToBottom: boolean) {
    if (
      rows.length === rendered.length &&
      rows.every((row, i) => row.id === rendered[i]) &&
      messages.childElementCount
    ) {
      if (stickToBottom) messages.scrollTop = messages.scrollHeight;
      return;
    }

    const atBottom =
      messages.scrollHeight - messages.scrollTop - messages.clientHeight < 48;
    const append =
      rendered.length > 0 && rendered.every((id, i) => rows[i]?.id === id);
    const markup = (append ? rows.slice(rendered.length) : rows)
      .map((row) => {
        const bubble = row.sender_id === userId ? 'message mine' : 'message';
        return `<div class="${bubble}">${escapeHtml(row.body)}<small>${clock.format(parseDate(row.created_at))}</small></div>`;
      })
      .join('');

    if (append) messages.insertAdjacentHTML('beforeend', markup);
    else
      messages.innerHTML =
        markup || '<div class="chat-empty">Belum ada pesan.</div>';
    rendered = rows.map((row) => row.id);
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
        `/api/messages/${peer}?with_notification_ids=1`,
        'GET',
        undefined,
        controller.signal,
      );
      if (read !== controller || recipient !== peer || document.hidden) return;
      unavailable = false;
      showFeedback('');
      renderRows(result.messages, force);
      await markConversationRead(result.unread_notification_ids, controller.signal);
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
    if (recipient) drafts.set(recipient, input.value);
    recipient = Number(button.dataset.chatUser);
    layout.dataset.activeChat = String(recipient);
    unavailable = false;
    rendered = [];
    input.value = drafts.get(recipient) ?? '';
    layout.classList.add('has-conversation');
    name.textContent = button.dataset.name ?? '';
    const sourceAvatar = $('.avatar', button);
    if (sourceAvatar)
      $('#chat-avatar')!.replaceChildren(
        ...[...sourceAvatar.childNodes].map((node) => node.cloneNode(true)),
      );
    const report = $('#chat-report')!;
    report.dataset.id = String(recipient);
    report.dataset.name = button.dataset.name;
    report.hidden = false;
    for (const person of people) {
      person.classList.toggle('selected', person === button);
      person.setAttribute('aria-pressed', String(person === button));
    }
    messages.replaceChildren();
    showFeedback('Memuat percakapan…');
    composer();
    if (focusHeading) name.focus({ preventScroll: true });
    void loadMessages(true);
  }

  for (const person of people)
    person.addEventListener('click', () => selectChat(person, compact.matches));
  const preferred = Number(new URLSearchParams(location.search).get('with'));
  const initial = people.find(
    (person) => Number(person.dataset.chatUser) === preferred,
  );
  if (initial) selectChat(initial);
  else if (!compact.matches && people[0]) selectChat(people[0]);
  compact.addEventListener('change', (state) => {
    if (!state.matches && !recipient && people[0]) selectChat(people[0]);
  });

  $('[data-chat-back]')?.addEventListener('click', () => {
    drafts.set(recipient, input.value);
    const previous = people.find(
      (person) => Number(person.dataset.chatUser) === recipient,
    );
    previous?.setAttribute('aria-pressed', 'false');
    previous?.classList.remove('selected');
    recipient = 0;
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
    if (!peer || !body || unavailable || sending.has(peer)) return;
    sending.add(peer);
    composer();
    try {
      await api(`/api/messages/${peer}`, 'POST', { body });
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
