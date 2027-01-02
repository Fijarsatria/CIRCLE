import { $$, userId, toast } from '../ui';

const root = document.documentElement;
const colors = $$<HTMLButtonElement>('[data-tone]');
const icons = $$<HTMLButtonElement>('[data-glyph]');

function apply(
  palette = root.dataset.palette || 'circle',
  style = root.dataset.icons || 'line',
  save = false,
) {
  root.dataset.palette = palette;
  root.dataset.icons = style;
  for (const button of colors)
    button.setAttribute(
      'aria-pressed',
      String(button.dataset.tone === palette),
    );
  for (const button of icons)
    button.setAttribute('aria-pressed', String(button.dataset.glyph === style));
  if (save)
    try {
      localStorage.setItem(
        'circle.look.' + userId,
        JSON.stringify({ palette, icons: style }),
      );
    } catch {
      toast('Preferensi tidak dapat disimpan di perangkat ini.');
    }
}
if (colors.length) {
  apply();
  for (const button of colors)
    button.onclick = () => apply(button.dataset.tone, undefined, true);
  for (const button of icons)
    button.onclick = () => apply(undefined, button.dataset.glyph, true);
}
