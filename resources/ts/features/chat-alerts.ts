import { iconify } from '../icons';
import { $ } from '../ui';

export type ChatAlert = {
  id: number;
  title: string;
  message: string;
  url: string | null;
};

const host = $('#chat-alerts');
export let chatAlertCursor = Number(host?.dataset.cursor ?? 0);
const banners = new Map<string, { element: HTMLElement; count: number }>();

export function showChatAlerts(items: ChatAlert[], latestId: number) {
  chatAlertCursor = Math.max(chatAlertCursor, latestId);
  // Di ruang utama, badge dan kotak masuk menggantikan pop-up pesan pribadi.
  if (!host || document.hidden || $('.network')) return;

  for (const item of items) {
    // Hanya tautan percakapan internal dari server yang boleh dibuka.
    const peer = item.url?.match(/^\/chat\?with=(\d+)$/)?.[1];
    if (!peer || $('.chat-layout')?.dataset.activeChat === peer) continue;
    const url = item.url!;
    const previous = banners.get(url);
    const count = (previous?.count ?? 0) + 1;
    previous?.element.dispatchEvent(new Event('dismiss'));

    const element = document.createElement('article');
    element.className = 'chat-alert';
    element.innerHTML = `<span class="chat-alert-icon"><i data-lucide="messages-square" aria-hidden="true"></i></span>
      <div class="chat-alert-content">
        <div role="status" aria-atomic="true"><strong></strong><p></p></div>
        <a class="text-link">Buka chat <i data-lucide="arrow-up-right" aria-hidden="true"></i></a>
      </div>
      <button type="button" class="icon-btn" aria-label="Tutup notifikasi chat"><i data-lucide="x" aria-hidden="true"></i></button>`;
    $('strong', element)!.textContent = item.title;
    $('p', element)!.textContent =
      count > 1 ? `Mengirim ${count} pesan baru kepadamu.` : item.message;
    $<HTMLAnchorElement>('a', element)!.href = url;

    let timer: number | undefined;
    const pause = () => clearTimeout(timer);
    const dismiss = () => {
      pause();
      element.remove();
      banners.delete(url);
    };
    const resume = () => {
      pause();
      if (!element.matches(':hover, :focus-within'))
        timer = window.setTimeout(dismiss, 5000);
    };
    element.addEventListener('dismiss', dismiss);
    $('button', element)!.addEventListener('click', dismiss);
    element.addEventListener('mouseenter', pause);
    element.addEventListener('mouseleave', resume);
    element.addEventListener('focusin', pause);
    element.addEventListener('focusout', resume);
    host.append(element);
    banners.set(url, { element, count });
    while (banners.size > 3)
      banners
        .values()
        .next()
        .value!.element.dispatchEvent(new Event('dismiss'));
    resume();
  }
  iconify();
}

document.addEventListener('visibilitychange', () => {
  if (document.hidden)
    for (const { element } of banners.values())
      element.dispatchEvent(new Event('dismiss'));
});
