import { api } from '../http';
import { iconify } from '../icons';
import {
  $,
  $$,
  busy,
  confirmAction,
  escapeHtml,
  formError,
  onActions,
  openDialog,
  parseDate,
  toast,
} from '../ui';

const viewer = $('#moment-viewer');
if (viewer) {
  initializeFeed(viewer);
}
if ($('#moment-comments')) initializeComments();

function initializeFeed(viewer: HTMLElement) {
  const videos = new IntersectionObserver((entries) => {
    for (const entry of entries) {
      const video = entry.target as HTMLVideoElement;
      if (!entry.isIntersecting) video.pause();
      else if (!video.hasAttribute('src')) video.src = video.dataset.src!;
    }
  });
  const slides = () => $$<HTMLElement>('.moment-slide', viewer);
  function removeMoments(matches: (slide: HTMLElement) => boolean) {
    for (const slide of slides().filter(matches)) {
      const video = $<HTMLVideoElement>('video', slide);
      if (video) {
        video.pause();
        videos.unobserve(video);
      }
      for (const dialog of $$<HTMLDialogElement>(
        'dialog[open][data-source-moment]',
      )) {
        if (dialog.dataset.sourceMoment === slide.dataset.moment)
          dialog.close();
      }
      slide.remove();
    }
    $('#moment-feed-empty', viewer)!.hidden = Boolean(slides().length);
  }
  const expire = () =>
    removeMoments((slide) => Number(slide.dataset.expires) <= Date.now());
  const timers: number[] = [];
  function observe() {
    document.dispatchEvent(new Event('circle:feed-updated'));
    timers.splice(0).forEach((handle) => clearTimeout(handle));
    videos.disconnect();
    for (const slide of slides()) {
      const video = $<HTMLVideoElement>('video', slide);
      if (video) videos.observe(video);
      timers.push(
        window.setTimeout(
          expire,
          Math.max(0, Number(slide.dataset.expires) - Date.now() + 20),
        ),
      );
    }
    expire();
  }
  observe();
  window.addEventListener('pageshow', expire);
  document.addEventListener('visibilitychange', () => {
    if (document.hidden)
      $$<HTMLVideoElement>('video', viewer).forEach((video) => video.pause());
    else expire();
  });
  const focus = Number(new URLSearchParams(location.search).get('moment'));
  const target = slides().find(
    (slide) => Number(slide.dataset.moment) === focus,
  );
  if (target)
    requestAnimationFrame(() => target.scrollIntoView({ block: 'start' }));
  const tabs = $('.feed-tabs', viewer);
  if (tabs) {
    let activeRequest: AbortController | undefined;
    const anchors = $$<HTMLAnchorElement>('a', tabs);
    function highlight(link: HTMLAnchorElement) {
      for (const a of anchors) {
        if (a === link) a.setAttribute('aria-current', 'page');
        else a.removeAttribute('aria-current');
      }
      const rail = tabs!.getBoundingClientRect(),
        box = link.getBoundingClientRect();
      const dx =
        box.left < rail.left
          ? box.left - rail.left
          : Math.max(0, box.right - rail.right);
      if (dx)
        tabs!.scrollBy({
          left: dx,
          behavior: matchMedia('(prefers-reduced-motion: reduce)').matches
            ? 'instant'
            : 'smooth',
        });
    }
    async function change(link: HTMLAnchorElement, push: boolean) {
      activeRequest?.abort();
      const request = new AbortController();
      activeRequest = request;
      viewer.setAttribute('aria-busy', 'true');
      highlight(link);
      try {
        const response = await fetch(link.href, { signal: request.signal });
        if (!response.ok || response.redirected) throw Error();
        const doc = new DOMParser().parseFromString(
          await response.text(),
          'text/html',
        );
        const next = doc.getElementById('moment-viewer');
        if (
          !next?.querySelector('.feed-tabs') ||
          !next.querySelector('.moment-stage')
        )
          throw Error();
        if (request.signal.aborted) return;
        $$<HTMLVideoElement>('video', viewer).forEach((video) => video.pause());
        const title = $('.moment-screen-title', viewer)!;
        $('.feed-description', title)!.textContent =
          next.querySelector('.feed-description')?.textContent || '';
        viewer.replaceChildren(
          title,
          ...Array.from(next.children).filter((el) => !el.matches('header')),
        );
        viewer.dataset.feed = next.dataset.feed;
        if (push) history.pushState({}, '', link.href);
        observe();
        iconify();
        $('.workspace')!.scrollTop = 0;
        if (!matchMedia('(prefers-reduced-motion: reduce)').matches)
          for (const section of $$('.moment-stage,#moment-feed-empty', viewer))
            section.animate([{ opacity: 0.58 }, { opacity: 1 }], {
              duration: 240,
              easing: 'ease-out',
            });
      } catch {
        if (!request.signal.aborted) location.assign(link.href);
      } finally {
        if (!request.signal.aborted) viewer.removeAttribute('aria-busy');
      }
    }
    for (const a of anchors) {
      if (a.hasAttribute('aria-current')) highlight(a);
      a.addEventListener('click', (event) => {
        if (
          event.button ||
          event.ctrlKey ||
          event.metaKey ||
          event.shiftKey ||
          event.altKey
        )
          return;
        event.preventDefault();
        if (a.href !== location.href || viewer.hasAttribute('aria-busy'))
          void change(a, true);
      });
    }
    window.addEventListener('popstate', () => {
      const link = anchors.find((a) => a.href === location.href);
      if (link) void change(link, false);
      else location.reload();
    });
  }
  onActions({
    'expand-photo'(button) {
      $('#photo-viewer')!.dataset.sourceMoment =
        button.closest<HTMLElement>('.moment-slide')!.dataset.moment;
      const source = $<HTMLImageElement>('img', button)!;
      const output = $<HTMLImageElement>('#photo-viewer img')!;
      output.src = source.src;
      output.alt = source.alt;
      openDialog('photo-viewer');
    },
    async 'follow-author'(button, id) {
      const controls = $$<HTMLButtonElement>(
        `[data-action="follow-author"][data-id="${id}"]`,
        viewer,
      );
      controls.forEach((control) => {
        control.disabled = true;
      });
      try {
        const method =
          button.getAttribute('aria-pressed') === 'true' ? 'DELETE' : 'PUT';
        const result = await api<{ following: boolean; message: string }>(
          `/api/follows/${id}`,
          method,
        );
        for (const control of controls) {
          control.setAttribute('aria-pressed', String(result.following));
          control.innerHTML = result.following
            ? '<i data-lucide="user-round-check" aria-hidden="true"></i><span>Mengikuti</span>'
            : '<i data-lucide="user-round-plus" aria-hidden="true"></i><span>Ikuti</span>';
        }
        if (!result.following && viewer.dataset.feed === 'following')
          removeMoments((slide) => Number(slide.dataset.author) === id);
        iconify();
        toast(result.message);
      } finally {
        controls.forEach((control) => {
          control.disabled = false;
        });
      }
    },
  });
  document.addEventListener('circle:moment-unsaved', (event) => {
    const id = (event as CustomEvent<number>).detail;
    removeMoments((slide) => Number(slide.dataset.moment) === id);
  });
  document.addEventListener('circle:moment-deleted', (event) => {
    const id = (event as CustomEvent<number>).detail;
    removeMoments((slide) => Number(slide.dataset.moment) === id);
  });
}

type Comment = {
  reply_to: number | null;
  quote: string | null;
  id: number;
  body: string;
  name: string;
  created_at: string;
  avatar_url: string | null;
  can_delete: boolean;
};
type CommentPage = { items: Comment[]; next_before: number | null };

function initializeComments() {
  const panel = $('#moment-comments')!;
  const anchor = document.createComment('Tempat panel komentar saat ditutup');
  panel.before(anchor);
  let trigger: HTMLButtonElement | undefined;
  const list = $('#comment-list', panel)!;
  const status = $('#comment-status')!;
  const form = $<HTMLFormElement>('#comment-form');
  const more = $<HTMLButtonElement>('[data-action="comments-more"]', panel)!;
  const date = new Intl.DateTimeFormat('id-ID', {
    dateStyle: 'medium',
    timeStyle: 'short',
  });
  const reply = $('#comment-reply');
  function setReply(id?: number, name?: string) {
    if (!reply || !form) return;
    $<HTMLInputElement>('[name="reply_to"]', form)!.value = id
      ? String(id)
      : '';
    reply.hidden = !id;
    reply.textContent = id ? 'Membalas ' + name + ' · Batalkan ×' : '';
  }
  reply?.addEventListener('click', () => setReply());
  let active = 0;
  let nextBefore: number | null = null;
  let load: AbortController | undefined;

  async function refresh(before?: number) {
    load?.abort();
    const controller = new AbortController();
    load = controller;
    more.disabled = true;
    status.textContent = 'Memuat komentar…';
    try {
      const result = await api<CommentPage>(
        `/api/moments/${active}/comments${before ? `?before=${before}` : ''}`,
        'GET',
        undefined,
        controller.signal,
      );
      if (controller.signal.aborted) return;
      const items = result.items
        .map(
          (
            comment,
          ) => `<article class="comment-item" data-comment="${comment.id}">
        <span class="avatar small" aria-hidden="true"><span>${escapeHtml([...comment.name][0])}</span>
          ${comment.avatar_url ? `<img data-avatar-image src="${escapeHtml(comment.avatar_url)}" width="34" height="34" alt="">` : ''}
        </span>
        <div><strong>${escapeHtml(comment.name)}</strong><time>${date.format(parseDate(comment.created_at))}</time>${comment.quote ? `<blockquote class="comment-quote">${escapeHtml(comment.quote)}</blockquote>` : ''}<p>${escapeHtml(comment.body)}</p>
        ${form ? `<button type="button" class="text-link" data-action="reply-comment" data-id="${comment.id}">Balas</button>` : ''}</div>
        ${comment.can_delete ? `<button type="button" class="icon-btn" data-action="delete-comment" data-id="${comment.id}" aria-label="Hapus komentar"><i data-lucide="trash-2" aria-hidden="true"></i></button>` : ''}
      </article>`,
        )
        .join('');
      if (before) list.insertAdjacentHTML('beforeend', items);
      else list.innerHTML = items;
      nextBefore = result.next_before;
      more.hidden = !nextBefore;
      status.textContent = list.childElementCount ? '' : 'Belum ada komentar.';
      iconify();
    } catch (error) {
      if (!controller.signal.aborted)
        status.textContent = (error as Error).message;
    } finally {
      if (!controller.signal.aborted) more.disabled = false;
    }
  }

  function close(restoreFocus = false) {
    load?.abort();
    active = 0;
    panel.hidden = true;
    anchor.after(panel);
    trigger?.setAttribute('aria-expanded', 'false');
    if (restoreFocus) trigger?.focus();
    trigger = undefined;
  }

  function show(button: HTMLButtonElement, id: number) {
    const card = button.closest('.moment-slide, .pin-card');
    if (!id || !card) return;
    if (trigger === button && !panel.hidden) {
      close(true);
      return;
    }

    close();
    active = id;
    trigger = button;
    button.setAttribute('aria-expanded', 'true');
    setReply();
    nextBefore = null;
    more.hidden = true;
    list.replaceChildren();
    form?.reset();
    if (form) $('.form-error', form)!.hidden = true;

    // Pakai panel yang sama di kartu feed dan panel detail yang dibuka dari peta.
    card.append(panel);
    panel.hidden = false;
    panel.focus({ preventScroll: true });
    panel.scrollIntoView({ block: 'nearest' });
    void refresh();
  }

  form?.addEventListener('submit', async (event) => {
    event.preventDefault();
    if (form.getAttribute('aria-busy') === 'true') return;
    $('.form-error', form)!.hidden = true;
    busy(form, true);
    const moment = active;
    try {
      await api(`/api/moments/${moment}/comments`, 'POST', new FormData(form));
      if (moment !== active || panel.hidden || !panel.isConnected) return;
      form.reset();
      setReply();
      await refresh();
    } catch (error) {
      if (moment === active && !panel.hidden && panel.isConnected)
        formError(form, error);
    } finally {
      busy(form, false);
    }
  });
  for (const event of [
    'circle:feed-updated',
    'circle:pin-open',
    'circle:pin-closed',
  ]) {
    document.addEventListener(event, () => {
      if (!panel.isConnected) close();
    });
  }
  onActions({
    comments: (button, id) => show(button as HTMLButtonElement, id),
    'close-comments': () => close(true),
    'reply-comment'(button, id) {
      setReply(
        id,
        button.parentElement?.querySelector('strong')?.textContent ??
          'komentar',
      );
      form?.querySelector('textarea')?.focus();
    },
    'comments-more'() {
      if (nextBefore) return refresh(nextBefore);
    },
    'delete-comment'(_button, id) {
      const moment = active;
      confirmAction('Hapus komentarmu?', async () => {
        const result = await api(
          `/api/moments/${moment}/comments/${id}`,
          'DELETE',
        );
        if (moment === active && !panel.hidden && panel.isConnected)
          await refresh();
        toast(result.message);
      });
    },
  });
  const requested = Number(new URLSearchParams(location.search).get('moment'));
  if (location.hash === '#comments' && requested) {
    const button = $<HTMLButtonElement>(
      '#moment-' + requested + ' [data-action="comments"]',
    );
    if (button) requestAnimationFrame(() => show(button, requested));
  }
}
