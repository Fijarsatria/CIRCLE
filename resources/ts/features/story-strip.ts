import { $, $$ } from '../ui';

// Sama untuk peta dan feed. Panah hanya muncul jika masih ada konten di sisinya.
for (const strip of $$('[data-story-strip]')) {
  const track = $('[data-scroll-track]', strip)!;
  const arrows = $$<HTMLButtonElement>('[data-scroll]', strip);
  function sync() {
    for (const arrow of arrows) {
      arrow.hidden =
        Number(arrow.dataset.scroll) < 0
          ? track.scrollLeft < 1
          : track.scrollLeft + track.clientWidth >= track.scrollWidth - 1;
    }
  }
  for (const arrow of arrows) {
    arrow.addEventListener('click', () => {
      track.scrollBy({
        left: Number(arrow.dataset.scroll) * track.clientWidth * 0.82,
        behavior: matchMedia('(prefers-reduced-motion:reduce)').matches
          ? 'instant'
          : 'smooth',
      });
    });
  }
  track.addEventListener('scroll', sync, { passive: true });
  new ResizeObserver(sync).observe(track);
  new MutationObserver(sync).observe(track, {
    childList: true,
    subtree: true,
    attributes: true,
    attributeFilter: ['hidden'],
  });
  sync();
}
