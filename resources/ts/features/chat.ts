import { api } from '../http';
import { $, $$, busy, escapeHtml, parseDate, toast, userId } from '../ui';

// Muat ulang percakapan yang dipilih setiap lima detik saat tab terlihat.
type Message = {
  id: number;
  sender_id: number;
  body: string;
  created_at: string;
};

let chatUser = 0;
let lastMessageIds = '';
async function loadMessages() {
  const recipient = chatUser;
  const messages = $('#messages');
  if (!recipient || document.hidden || !messages) return;
  try {
    const rows = await api<Message[]>(`/api/messages/${recipient}`);
    if (chatUser !== recipient || document.hidden || !messages.isConnected)
      return;
    const identity = rows.map((x) => x.id).join(',');
    if (identity === lastMessageIds && messages.childElementCount) return;
    lastMessageIds = identity;
    messages.innerHTML = rows.length
      ? rows
          .map(
            (m) =>
              `<div class="message ${m.sender_id === userId ? 'mine' : ''}">${escapeHtml(m.body)}<small>${escapeHtml(parseDate(m.created_at).toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' }))}</small></div>`,
          )
          .join('')
      : '<div class="chat-empty">Belum ada pesan. Mulai dengan satu sapaan.</div>';
    messages.scrollTop = messages.scrollHeight;
  } catch (error) {
    if (chatUser === recipient && !document.hidden && messages.isConnected)
      messages.textContent = (error as Error).message;
  }
}
async function selectChat(button: HTMLElement) {
  $('.chat-layout')?.classList.add('has-conversation');
  chatUser = Number(button.dataset.chatUser);
  lastMessageIds = '';
  $('#chat-name')!.textContent = button.dataset.name!;
  $('#chat-avatar')!.textContent = button.dataset.name!.charAt(0);
  $$('.chat-person').forEach((b) =>
    b.classList.toggle('selected', b === button),
  );
  $$<HTMLInputElement | HTMLButtonElement>(
    '#chat-form input,#chat-form button',
  ).forEach((x) => (x.disabled = false));
  await loadMessages();
}
for (const b of $$('[data-chat-user]'))
  b.addEventListener('click', () => void selectChat(b));
const selected = Number(new URLSearchParams(location.search).get('with'));
const initial = $(`[data-chat-user="${selected}"]`) || $('[data-chat-user]');
if (initial && (selected || matchMedia('(min-width:600px)').matches))
  void selectChat(initial);
$('[data-chat-back]')?.addEventListener('click', () => {
  $('.chat-layout')?.classList.remove('has-conversation');
  chatUser = 0;
});
$<HTMLFormElement>('#chat-form')?.addEventListener('submit', async (e) => {
  e.preventDefault();
  const f = e.currentTarget as HTMLFormElement;
  if (!chatUser) return;
  busy(f, true);
  try {
    await api(`/api/messages/${chatUser}`, 'POST', new FormData(f));
    f.reset();
    await loadMessages();
  } catch (error) {
    toast((error as Error).message);
  } finally {
    busy(f, false);
  }
});
window.setInterval(() => {
  if (!document.hidden && chatUser) void loadMessages();
}, 5000);

document.addEventListener('visibilitychange', () => {
  if (document.hidden) $('#messages')?.replaceChildren();
  else if (chatUser) void loadMessages();
});
