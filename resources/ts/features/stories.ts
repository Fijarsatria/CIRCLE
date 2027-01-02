import { postedAgo } from './moment-time';
import { $, $$, openDialog, closeDialog, onActions, toast } from '../ui';
import { iconify } from '../icons';

export type MapMoment = {
  id: number;
  user_id: number;
  name: string;
  latitude: number;
  longitude: number;
  venue_id: number | null;
  expires_at: number;
  posted_at: number;
  is_mine: boolean;
  has_avatar: number;
  audience: string;
  audience_label: string;
  audience_icon: string;
  media_type: string;
  media_url: string;
  place_name: string | null;
  caption: string | null;
};
type Story = {
  story: HTMLElement | null;
  hidden: boolean;
  m: MapMoment;
  open: () => void;
};

export function mountStories(entries: Story[]) {
  const dialog = $<HTMLDialogElement>('#story-viewer')!;
  const visual = $('.story-visual', dialog)!;
  const actions = $('.story-interactions', dialog)!;
  const bars = $('.story-bars', dialog)!;
  const play = $('#story-play')!,
    sound = $('#story-sound')!;
  const point = $('#story-point')!;
  let current: Story | undefined;
  let elapsed = 0,
    previous = 0,
    frame = 0;
  let paused = false,
    ready = false,
    muted = true;
  let fromRail = false;
  // Urutan profil mengikuti strip, lalu momen tiap orang dari lama ke baru.
  const groups = new Map<number, Story[]>();
  for (const entry of entries) {
    if (!groups.has(entry.m.user_id)) groups.set(entry.m.user_id, []);
    groups.get(entry.m.user_id)!.push(entry);
  }
  const sequence = [...groups.values()].flatMap((group) =>
    group.sort((a, b) => a.m.posted_at - b.m.posted_at || a.m.id - b.m.id),
  );
  const visible = () =>
    sequence.filter(
      (e) => !e.hidden && (!fromRail || e.story) && e.m.expires_at > Date.now(),
    );
  const video = () => $<HTMLVideoElement>('video', visual);
  const blocked = () =>
    document.hidden || !!$('dialog[open]:not(#story-viewer)') || paused;
  function pause(value: boolean) {
    paused = value;
    play.setAttribute('aria-label', value ? 'Putar' : 'Jeda');
    play.innerHTML = '<i data-lucide="' + (value ? 'play' : 'pause') + '"></i>';
    iconify();
    if (value) video()?.pause();
    else if (!blocked())
      void video()
        ?.play()
        .catch(() => pause(true));
  }
  function move(by: number) {
    const list = visible();
    const index = list.findIndex((item) => item === current);
    const next = list[index + by];
    if (next) open(next);
    else if (by > 0) closeDialog(dialog);
  }
  function tick(t: number) {
    if (!dialog.open || !current || dialog.classList.contains('is-closing'))
      return;
    const delta = Math.max(0, Math.min(120, t - previous));
    previous = t;
    if (current.m.expires_at <= Date.now()) {
      dialog.close();
      toast('Momen sudah berakhir.');
      return;
    }
    const clip = video();
    if (blocked()) clip?.pause();
    else if (ready) {
      if (clip && clip.paused && !clip.ended)
        void clip.play().catch(() => {
          if (!blocked() && clip === video()) pause(true);
        });
      if (!clip) elapsed += delta;
      const ratio = clip
        ? clip.ended
          ? 1
          : clip.currentTime / (clip.duration || 1)
        : elapsed / 8000;
      bars.style.setProperty('--progress', String(Math.min(1, ratio)));
      if (ratio >= 1) {
        move(1);
        return;
      }
    }
    frame = requestAnimationFrame(tick);
  }
  function clear() {
    cancelAnimationFrame(frame);
    const clip = video();
    if (clip) {
      clip.onerror = null;
      clip.pause();
      clip.removeAttribute('src');
      clip.load();
    }
    visual.replaceChildren();
  }
  function open(entry: Story) {
    if (!visible().includes(entry)) {
      toast('Momen tidak tersedia.');
      return;
    }
    clear();
    current = entry;
    elapsed = 0;
    ready = false;
    const { m } = entry;
    const list = visible(),
      index = list.indexOf(entry);
    const card = $<HTMLTemplateElement>('#pin-card-' + m.id)!.content;
    const avatar = $('.avatar', card)!;
    $('#story-avatar')!.replaceChildren(avatar.cloneNode(true));
    $('.story-who strong', dialog)!.textContent = m.name;
    const byline = $('.story-who small', dialog)!;
    const age = document.createElement('time');
    age.dataset.posted = String(m.posted_at);
    age.textContent = postedAgo(m.posted_at);
    byline.replaceChildren(
      (m.is_mine ? 'Anda' : m.audience_label) + ' · ',
      age,
    );
    const profile = list.filter((item) => item.m.user_id === m.user_id);
    const position = profile.indexOf(entry);
    bars.setAttribute(
      'aria-label',
      m.name + ' · Momen ' + (position + 1) + ' dari ' + profile.length,
    );
    bars.innerHTML = profile
      .map(
        (_, i) =>
          '<span class="' +
          (i === position ? 'now' : i < position ? 'seen' : '') +
          '"></span>',
      )
      .join('');
    bars.style.setProperty('--progress', '0');
    $('#story-back')!.hidden = index === 0;
    $('#story-next')!.hidden = index === list.length - 1;
    $('#story-copy')!.textContent = m.caption || '';
    $('span', point)!.textContent = m.place_name || 'Lihat di peta';
    point.onclick = () => {
      dialog.close();
      entry.open();
    };
    actions.innerHTML =
      '<button class="story-comment" data-action="comments" data-id="' +
      m.id +
      '"><i data-lucide="message-circle"></i>Komentar</button>';
    for (const el of $$('footer [href^="/chat"],footer .save-moment', card))
      actions.append(el.cloneNode(true));
    const fail = () => {
      if (current === entry) {
        visual.textContent = 'Media tidak tersedia.';
        sound.hidden = true;
        ready = true;
      }
    };
    sound.hidden = m.media_type !== 'video';
    if (m.media_type === 'video') {
      const clip = document.createElement('video');
      clip.playsInline = true;
      clip.muted = muted;
      clip.onloadeddata = () => {
        if (video() === clip) ready = true;
      };
      clip.onerror = fail;
      visual.append(clip);
      clip.src = m.media_url;
    } else {
      const image = new Image();
      image.alt = m.caption || 'Momen ' + m.name;
      image.onload = () => {
        if (current === entry) ready = true;
      };
      image.onerror = fail;
      const glow = new Image();
      glow.className = 'story-glow';
      glow.alt = '';
      glow.src = m.media_url;
      visual.append(glow, image);
      image.src = m.media_url;
    }
    $<HTMLVideoElement>('#detail-body video')?.pause();
    if (!dialog.open) openDialog(dialog.id);
    pause(matchMedia('(prefers-reduced-motion: reduce)').matches);
    previous = performance.now();
    frame = requestAnimationFrame(tick);
  }
  for (const [user, group] of groups) {
    const button = group[0].story;
    if (!button) continue;
    button.onclick = () => {
      fromRail = true;
      const first = visible().find((item) => item.m.user_id === user);
      if (first) open(first);
      else toast('Momen tidak tersedia.');
    };
  }
  onActions({
    'view-story'(_, id) {
      fromRail = false;
      const item = entries.find((e) => e.m.id === id);
      if (item) open(item);
    },
  });
  $('#story-next')!.onclick = () => move(1);
  $('#story-back')!.onclick = () => move(-1);
  play.onclick = () => pause(!paused);
  sound.onclick = () => {
    const clip = video();
    if (!clip) return;
    clip.muted = muted = !muted;
    sound.innerHTML =
      '<i data-lucide="' + (muted ? 'volume-x' : 'volume-2') + '"></i>';
    sound.setAttribute(
      'aria-label',
      muted ? 'Nyalakan suara' : 'Matikan suara',
    );
    iconify();
  };
  dialog.addEventListener('keydown', (e) => {
    if (e.key === 'ArrowRight') move(1);
    if (e.key === 'ArrowLeft') move(-1);
    if (e.code === 'Space' && !(e.target as HTMLElement).closest('button,a')) {
      e.preventDefault();
      pause(!paused);
    }
  });
  let startX = 0,
    startY = 0;
  visual.ontouchstart = (e) => {
    startX = e.touches[0].clientX;
    startY = e.touches[0].clientY;
  };
  visual.ontouchend = (e) => {
    const dx = e.changedTouches[0].clientX - startX,
      dy = e.changedTouches[0].clientY - startY;
    if (Math.abs(dx) > 55 && Math.abs(dx) > Math.abs(dy)) move(dx < 0 ? 1 : -1);
    else if (dy > 80) closeDialog(dialog);
  };
  visual.onclick = () => pause(!paused);
  dialog.addEventListener('close', () => {
    clear();
    current = undefined;
  });
  document.addEventListener('visibilitychange', () => {
    if (document.hidden) video()?.pause();
  });
  for (const button of $$('[data-peer]')) {
    button.onclick = () => {
      $('#peer-avatar')!.replaceChildren($('.avatar', button)!.cloneNode(true));
      $('#peer-name')!.textContent = button.dataset.person!;
      const chat = $<HTMLAnchorElement>('#peer-card a')!;
      chat.hidden = button.dataset.friend !== '1';
      chat.href = '/chat?with=' + button.dataset.peer;
      const live = $('#peer-live')!;
      live.hidden = !button.classList.contains('online');
      live.onclick = () => {
        $<HTMLDialogElement>('#peer-card')!.close();
        document.dispatchEvent(
          new CustomEvent('circle:show-person', {
            detail: button.dataset.peer,
          }),
        );
      };
      openDialog('peer-card');
    };
  }
}
