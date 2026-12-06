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
  initializeComments();
}

function initializeFeed(viewer: HTMLElement) {
  const slides = $$<HTMLElement>('.moment-slide', viewer);
  const stories = $$<HTMLAnchorElement>('[data-select-moment]', viewer);
  const steps = $$<HTMLButtonElement>('[data-step-moment]', viewer);
  const counter = $('#moment-counter', viewer);
  if (!slides.length || !counter) return;
  let current = slides.findIndex((slide) => !slide.hidden);

  function show(index: number, updateUrl: boolean) {
    if (index < 0 || index >= slides.length) return;
    const previous = slides[current];
    if (previous !== slides[index])
      $<HTMLVideoElement>('video', previous)?.pause();
    previous.hidden = true;
    current = index;
    const slide = slides[index];
    slide.hidden = false;
    const video = $<HTMLVideoElement>('video[data-src]', slide);
    if (video && !video.hasAttribute('src')) video.src = video.dataset.src!;
    stories.forEach((story, position) => {
      if (position === index) story.setAttribute('aria-current', 'true');
      else story.removeAttribute('aria-current');
    });
    steps.forEach((button) => {
      const next = index + Number(button.dataset.stepMoment);
      button.disabled = next < 0 || next >= slides.length;
    });
    counter!.textContent = `${index + 1} / ${slides.length}`;
    const rail = stories[index].parentElement!;
    const railBounds = rail.getBoundingClientRect();
    const storyBounds = stories[index].getBoundingClientRect();
    if (
      storyBounds.left < railBounds.left ||
      storyBounds.right > railBounds.right
    ) {
      rail.scrollLeft += storyBounds.left - railBounds.left;
    }
    if (updateUrl) history.replaceState(null, '', stories[index].href);
  }

  stories.forEach((story, index) =>
    story.addEventListener('click', (event) => {
      if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey)
        return;
      event.preventDefault();
      show(index, true);
    }),
  );
  steps.forEach((button) =>
    button.addEventListener('click', () =>
      show(current + Number(button.dataset.stepMoment), true),
    ),
  );
  viewer.addEventListener('keydown', (event) => {
    if (
      event.target instanceof HTMLVideoElement ||
      !['ArrowLeft', 'ArrowRight'].includes(event.key)
    )
      return;
    event.preventDefault();
    show(current + (event.key === 'ArrowRight' ? 1 : -1), true);
  });
  for (const photo of $$<HTMLImageElement>('.moment-slide-media img', viewer)) {
    let from: { x: number; y: number } | null = null;
    photo.addEventListener('pointerdown', (event) => {
      from =
        event.pointerType === 'touch'
          ? { x: event.clientX, y: event.clientY }
          : null;
    });
    photo.addEventListener('pointerup', (event) => {
      if (!from) return;
      const x = event.clientX - from.x;
      const y = event.clientY - from.y;
      from = null;
      if (Math.abs(x) > 55 && Math.abs(x) > Math.abs(y) * 1.3)
        show(current + (x < 0 ? 1 : -1), true);
    });
    photo.addEventListener('pointercancel', () => {
      from = null;
    });
  }
  const hashIndex = slides.findIndex(
    (slide) => `#${slide.id}` === location.hash,
  );
  show(hashIndex >= 0 ? hashIndex : Math.max(0, current), false);
  document.addEventListener('visibilitychange', () => {
    if (document.hidden) $<HTMLVideoElement>('video', slides[current])?.pause();
  });
}

type Comment = {
  id: number;
  body: string;
  name: string;
  created_at: string;
  avatar_url: string | null;
  can_delete: boolean;
};
type CommentPage = { items: Comment[]; next_before: number | null };

function initializeComments() {
  const dialog = $<HTMLDialogElement>('#moment-comments')!;
  const list = $('#comment-list')!;
  const status = $('#comment-status')!;
  const form = $<HTMLFormElement>('#comment-form');
  const more = $<HTMLButtonElement>('[data-action="comments-more"]', dialog)!;
  const date = new Intl.DateTimeFormat('id-ID', {
    dateStyle: 'medium',
    timeStyle: 'short',
  });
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
        <div><strong>${escapeHtml(comment.name)}</strong><time>${date.format(parseDate(comment.created_at))}</time><p>${escapeHtml(comment.body)}</p></div>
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

  function show(id: number) {
    if (!id) return;
    active = id;
    nextBefore = null;
    more.hidden = true;
    list.replaceChildren();
    form?.reset();
    if (form) $('.form-error', form)!.hidden = true;
    openDialog(dialog.id);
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
      if (moment !== active || !dialog.open) return;
      form.reset();
      await refresh();
    } catch (error) {
      if (moment === active && dialog.open) formError(form, error);
    } finally {
      busy(form, false);
    }
  });
  dialog.addEventListener('close', () => load?.abort());
  onActions({
    comments: (_button, id) => show(id),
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
        if (moment === active && dialog.open) await refresh();
        toast(result.message);
      });
    },
  });
  if (location.hash === '#comments')
    show(Number($('.moment-slide:not([hidden])')?.dataset.moment));
}
