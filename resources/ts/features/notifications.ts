import { api, RequestError } from '../http';
import { iconify } from '../icons';
import { $, $$, escapeHtml, onActions, parseDate, toast } from '../ui';
import { chatAlertCursor, showChatAlerts, type ChatAlert } from './chat-alerts';

type Notice = {
  id: number;
  type: string;
  title: string;
  message: string;
  reason: string | null;
  url: string | null;
  read_at: string | null;
  created_at: string;
};

type UnreadCounts = {
  unread: number;
  unread_by_type: Record<'chat' | 'friend', number>;
};

type InboxResponse = UnreadCounts & {
  account_status: string;
  latest_id: number;
  delivery_ids?: number[];
  chat_alerts?: ChatAlert[];
  safety_alerts?: Notice[];
  items?: Notice[];
  next_before?: number | null;
};

const dialog = $('#notifications');
// Halaman notifikasi selalu terlihat. Akun yang dibatasi memakai dialog di halaman status.
function viewingInbox() {
  return !!dialog && (!(dialog instanceof HTMLDialogElement) || dialog.open);
}
const category = new URLSearchParams(location.search).get('category');
const list = $('#inbox-list');
const feedback = $('#inbox-feedback');
const readAll = $<HTMLButtonElement>('[data-action="inbox-read-all"]');
const more = $<HTMLButtonElement>('[data-action="inbox-more"]');
const icons: Record<string, string> = {
  sos: 'shield-alert',
  journey: 'map-pin',
  account: 'shield-alert',
  report: 'flag',
  moderation: 'shield-check',
  circle: 'users-round',
  chat: 'messages-square',
  friend: 'user-round-plus',
  block: 'ban',
  comment: 'message-circle',
};
const formatter = new Intl.DateTimeFormat('id-ID', {
  dateStyle: 'medium',
  timeStyle: 'short',
});
let unread: number | undefined;
let latest = 0;
let nextBefore: number | null = null;
let request = 0;
let pending = false;
const shownSignals = new Set<number>();
const safetyStack = document.createElement('div');
safetyStack.className = 'safety-stack';
document.body.append(safetyStack);
let writing = false;

function showBadge(badge: HTMLElement, count: number) {
  badge.hidden = !count;
  badge.textContent = count > 99 ? '99+' : String(count);
}

function updateCounts({ unread: count, unread_by_type }: UnreadCounts) {
  const label = count ? `${count} belum dibaca` : 'Semua sudah dibaca';
  for (const badge of $$('[data-notification-count]')) {
    showBadge(badge, count);
    const trigger = badge.closest('.dock') ? 'Profil' : 'Notifikasi';
    badge.parentElement!.setAttribute(
      'aria-label',
      count ? `${trigger}, ${label}` : trigger,
    );
  }
  for (const badge of $$('[data-nav-notification]')) {
    const type = badge.dataset
      .navNotification as keyof UnreadCounts['unread_by_type'];
    const count = unread_by_type[type];
    const label = badge.dataset.navNotificationLabel!;
    showBadge(badge, count);
    badge.parentElement!.setAttribute(
      'aria-label',
      count ? `${label}, ${count} belum dibaca` : label,
    );
  }
  const announcement = $('#notification-announcement');
  if (announcement && unread !== count && (count || unread !== undefined))
    announcement.textContent = `Notifikasi. ${label}.`;
  $('#inbox-unread')!.textContent = label;
  unread = count;
  readAll!.disabled = !count || !latest || writing;
}

function drawNotice(item: Notice) {
  const time = parseDate(item.created_at);
  const url =
    item.url?.startsWith('/') && !item.url.startsWith('//') ? item.url : null;
  return `<article class="inbox-item${item.read_at ? '' : ' unread'}" data-notice-id="${item.id}">
    <span class="inbox-icon"><i data-lucide="${icons[item.type] || 'bell'}" aria-hidden="true"></i></span>
    <div>
      <h3 tabindex="-1">${escapeHtml(item.title)}</h3>
      <p>${escapeHtml(item.message)}</p>
      ${item.reason ? `<p class="inbox-reason"><strong>Alasan</strong> ${escapeHtml(item.reason)}</p>` : ''}
      <time datetime="${time.toISOString()}">${formatter.format(time)}</time>
      ${
        url || !item.read_at
          ? `<div class="inbox-item-actions">
        ${url ? `<a class="text-link" href="${escapeHtml(url)}">Buka <i data-lucide="arrow-up-right" aria-hidden="true"></i></a>` : ''}
        ${!item.read_at ? `<button type="button" class="text-link" data-action="inbox-read" data-id="${item.id}" aria-label="Tandai ${escapeHtml(item.title)} dibaca">Tandai dibaca</button>` : ''}
      </div>`
          : ''
      }
    </div>
  </article>`;
}

async function refresh(inbox = false, before?: number, force = false) {
  if (document.hidden || writing || (pending && !inbox && !force)) return;
  const current = ++request;
  pending = true;
  try {
    const query = new URLSearchParams({ after: String(chatAlertCursor) });
    if (
      inbox &&
      category &&
      ['social', 'journey', 'account'].includes(category)
    ) {
      query.set('category', category);
    }
    if (!inbox) query.set('summary', '1');
    if (before) query.set('before', String(before));
    const result = await api<InboxResponse>(`/api/notifications?${query}`);
    if (current !== request) return;
    if (result.account_status !== document.body.dataset.accountStatus) {
      location.assign(
        result.account_status === 'active' ? '/map' : '/account-status',
      );
      return;
    }
    if (!document.hidden && result.delivery_ids?.length) {
      void api('/api/chat/receipts', 'POST', {
        ids: result.delivery_ids,
        state: 'delivered',
      }).catch(() => {
        // Jika koneksi terputus, polling berikutnya masih menerima ID yang sama.
      });
    }
    if (!document.hidden)
      for (const notice of result.safety_alerts ?? []) {
        if (shownSignals.has(notice.id)) continue;
        const dismissal =
          'circle.closed.' + document.body.dataset.user + '.' + notice.id;
        if (notice.type === 'sos') {
          try {
            if (sessionStorage.getItem(dismissal)) continue;
          } catch {}
        }
        shownSignals.add(notice.id);
        const banner = document.createElement('article');
        banner.dataset.id = String(notice.id);
        banner.className = 'safety-banner ' + notice.type;
        banner.setAttribute('role', 'alert');
        const link = document.createElement('a');
        link.textContent = notice.title + ' · ' + notice.message;
        link.href = notice.url?.startsWith('/map?') ? notice.url : '/map';
        const close = document.createElement('button');
        close.textContent = '×';
        close.setAttribute('aria-label', 'Tutup pemberitahuan');
        const dismiss = () => {
          banner.remove();
          if (notice.type === 'sos')
            try {
              sessionStorage.setItem(dismissal, '1');
            } catch {}
        };
        link.onclick = (event) => {
          event.preventDefault();
          dismiss();
          location.assign(link.href);
        };
        close.onclick = dismiss;
        banner.append(link, close);
        safetyStack.append(banner);
        if (notice.type !== 'sos') setTimeout(() => banner.remove(), 8500);
      }
    const changed = result.unread !== unread;
    if (result.items && viewingInbox()) {
      if (before)
        list!.insertAdjacentHTML(
          'beforeend',
          result.items.map(drawNotice).join(''),
        );
      else {
        latest = result.latest_id;
        list!.innerHTML = result.items.map(drawNotice).join('');
      }
      nextBefore = result.next_before ?? null;
      more!.hidden = nextBefore === null;
      feedback!.textContent = list!.childElementCount
        ? ''
        : 'Belum ada notifikasi di sini.';
      iconify();
    }
    if (
      !document.hidden &&
      result.latest_id > chatAlertCursor &&
      result.unread > 0
    )
      document.dispatchEvent(
        new CustomEvent('circle:device-notice', { detail: result.latest_id }),
      );
    updateCounts(result);
    // Jangan majukan cursor saat tab tersembunyi; tampilkan saat pengguna kembali.
    if (!document.hidden)
      showChatAlerts(result.chat_alerts ?? [], result.latest_id);
    if (
      changed &&
      !inbox &&
      viewingInbox() &&
      !document.activeElement?.closest('#inbox-list .inbox-item')
    ) {
      await refresh(true);
    }
  } catch (error) {
    if (current !== request) return;
    if (error instanceof RequestError && error.status === 401) {
      location.replace('/login');
      return;
    }
    if (inbox && viewingInbox()) {
      feedback!.textContent =
        'Notifikasi belum dapat dimuat. Tutup dan buka kembali untuk mencoba lagi.';
    }
  } finally {
    if (current === request) pending = false;
  }
}

async function markRead(id?: number) {
  if (writing || !latest) return;
  writing = true;
  request++;
  pending = false;
  readAll!.disabled = true;
  try {
    const result = await api<UnreadCounts>(
      '/api/notifications/read',
      'POST',
      id ? { id } : { through: latest },
    );
    for (const item of $$('.inbox-item.unread', list!)) {
      if (id && Number(item.dataset.noticeId) !== id) continue;
      safetyStack
        .querySelector('[data-id="' + item.dataset.noticeId + '"]')
        ?.remove();
      item.classList.remove('unread');
      const button = $('[data-action="inbox-read"]', item);
      if (button === document.activeElement)
        $('h3', item)?.focus({ preventScroll: true });
      button?.remove();
    }
    updateCounts(result);
  } catch (error) {
    toast((error as Error).message);
  } finally {
    writing = false;
    readAll!.disabled = !unread;
  }
}

if (dialog) {
  dialog.addEventListener('circle:dialog-opened', () => {
    feedback!.textContent = list!.hasChildNodes() ? '' : 'Memuat notifikasi…';
    void refresh(true);
  });
  onActions({
    'inbox-read-all': () => markRead(),
    'inbox-read': (_button, id) => markRead(id),
    async 'inbox-more'() {
      if (!nextBefore || more!.disabled) return;
      more!.disabled = true;
      await refresh(true, nextBefore);
      more!.disabled = false;
    },
  });
  void refresh(viewingInbox());
  window.setInterval(() => void refresh(), 2500);
  window.addEventListener('online', () => void refresh(viewingInbox()));
  document.addEventListener('visibilitychange', () => {
    if (!document.hidden) void refresh(viewingInbox());
  });
  document.addEventListener(
    'circle:notifications-changed',
    () => void refresh(viewingInbox(), undefined, true),
  );
}
