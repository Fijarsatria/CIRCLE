import { api } from '../http';
import { $, $$, busy, escapeHtml, parseDate, toast, userId } from '../ui';

// PIC Roby (FR10). Menghubungkan panel Blade dengan endpoint ChatController.
// Bentuk satu baris pesan yang dikembalikan ChatController::messages.
type Message = {
  id: number;
  sender_id: number;
  body: string;
  created_at: string;
};

let chatUser = 0;
let lastMessageIds = '';
// GET pesan lawan bicara aktif. Isi panel #messages dengan respons JSON.
async function loadMessages() {
  const recipient = chatUser;
  const messages = $('#messages');
  if (!recipient || document.hidden || !messages) return;
  try {
    const rows = await api<Message[]>(`/api/messages/${recipient}`);
    // Abaikan respons lama bila pengguna beralih chat atau meninggalkan panel.
    if (chatUser !== recipient || document.hidden || !messages.isConnected)
      return;
    // Bandingkan ID pesan supaya panel tidak terus digambar ulang saat isinya sama.
    const identity = rows.map((message) => message.id).join(',');
    if (identity === lastMessageIds && messages.childElementCount) return;
    lastMessageIds = identity;
    messages.innerHTML = rows.length
      ? rows
          .map((message) => {
            // Pesan sendiri memakai kelas mine. Escape isi pesan sebelum masuk ke HTML.
            const bubbleClass =
              message.sender_id === userId ? 'message mine' : 'message';
            const messageTime = parseDate(
              message.created_at,
            ).toLocaleTimeString('id-ID', {
              hour: '2-digit',
              minute: '2-digit',
            });
            return `<div class="${bubbleClass}">${escapeHtml(message.body)}<small>${escapeHtml(messageTime)}</small></div>`;
          })
          .join('')
      : '<div class="chat-empty">Belum ada pesan. Mulai dengan satu sapaan.</div>';
    messages.scrollTop = messages.scrollHeight;
  } catch (error) {
    if (chatUser === recipient && !document.hidden && messages.isConnected)
      messages.textContent = (error as Error).message;
  }
}
// Baca ID dan nama dari tombol teman di pages/chat.blade.php, lalu aktifkan form.
async function selectChat(button: HTMLElement) {
  $('.chat-layout')?.classList.add('has-conversation');
  chatUser = Number(button.dataset.chatUser);
  lastMessageIds = '';
  // Saat pindah teman, bersihkan pesan dari percakapan sebelumnya sebelum respons tiba.
  $('#messages')?.replaceChildren();
  $('#chat-name')!.textContent = button.dataset.name!;
  const sourceAvatar = $('.avatar', button);
  const chatAvatar = $('#chat-avatar')!;
  if (sourceAvatar)
    chatAvatar.replaceChildren(
      ...[...sourceAvatar.childNodes].map((node) => node.cloneNode(true)),
    );
  else chatAvatar.textContent = button.dataset.name!.charAt(0);
  const report = $('#chat-report')!;
  report.dataset.id = String(chatUser);
  report.dataset.name = button.dataset.name;
  report.hidden = false;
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
// Tautan /chat?with=ID bisa membuka teman tertentu. Desktop memilih teman pertama sebagai awal.
const selected = Number(new URLSearchParams(location.search).get('with'));
const initial = $(`[data-chat-user="${selected}"]`) || $('[data-chat-user]');
if (initial && (selected || matchMedia('(min-width:600px)').matches))
  void selectChat(initial);
// Di layar kecil, tombol kembali menutup percakapan dan menghentikan polling.
$('[data-chat-back]')?.addEventListener('click', () => {
  $('.chat-layout')?.classList.remove('has-conversation');
  chatUser = 0;
});
// Form mengirim body ke ChatController::sendMessage, lalu mengambil percakapan terbaru.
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
// Penerima mengambil pesan baru tiap lima detik saat membuka percakapan.
window.setInterval(() => {
  if (!document.hidden && chatUser) void loadMessages();
}, 5000);

// Bersihkan panel saat tab tersembunyi, lalu muat ulang ketika pengguna kembali.
document.addEventListener('visibilitychange', () => {
  if (document.hidden) $('#messages')?.replaceChildren();
  else if (chatUser) void loadMessages();
});
