import { setupPlaceSearch } from './moment-tag';
import { $, $$, escapeHtml, openDialog } from '../ui';
import { iconify } from '../icons';

// Pertahankan nilai dan validasi form native, gunakan lembar pilihan yang sama di semua layar.
const picker = document.createElement('dialog');
picker.id = 'picker';
picker.className = 'sheet choice-sheet';
picker.setAttribute('aria-labelledby', 'choice-title');
picker.innerHTML =
  '<div class="dialog-heading"><h2 id="choice-title"></h2><button class="icon-btn" data-close aria-label="Tutup"><i data-lucide="x"></i></button></div><input type="search" placeholder="Cari pilihan" aria-label="Cari pilihan"><div class="choices"></div>';
document.body.append(picker);
const options = $('.choices', picker)!;
const search = $<HTMLInputElement>('input', picker)!;
const placeSearch = setupPlaceSearch(picker, search, options);
search.oninput = () => {
  for (const el of $$('button:not([data-map-result])', options))
    el.hidden = !el.textContent
      ?.toLowerCase()
      .includes(search.value.toLowerCase());
};
const symbols: Record<string, string> = {
  public: 'globe',
  circle: 'orbit',
  self: 'lock-keyhole',
  friends: 'users-round',
};
const labels = new Map<HTMLSelectElement, () => void>();
for (const select of $$<HTMLSelectElement>('select:not([multiple])')) {
  const trigger = document.createElement('button');
  trigger.type = 'button';
  trigger.className = 'select-control';
  trigger.setAttribute('aria-haspopup', 'dialog');
  const title =
    select.labels?.[0]?.firstChild?.textContent?.trim().replace(/\s+/g, ' ') ||
    select.getAttribute('aria-label') ||
    'Pilih opsi';
  const sync = () => {
    trigger.disabled = select.disabled;
    trigger.hidden = select.hidden;
    const label = select.selectedOptions[0]?.textContent?.trim() || 'Pilih';
    trigger.setAttribute('aria-label', title + ' · ' + label);
    trigger.innerHTML =
      '<i data-lucide="' +
      (symbols[select.value] ||
        (select.id === 'moment-venue' ? 'map-pin' : 'chevrons-up-down')) +
      '"></i><span>' +
      escapeHtml(label) +
      '</span><i data-lucide="chevron-down"></i>';
  };
  select.classList.add('enhanced-select');
  select.tabIndex = -1;
  select.after(trigger);
  sync();
  labels.set(select, sync);
  const render = () => {
    sync();
    iconify();
  };
  new MutationObserver(render).observe(select, {
    attributes: true,
    attributeFilter: ['disabled', 'hidden'],
    childList: true,
    subtree: true,
  });
  select.addEventListener('change', render);
  select.form?.addEventListener('reset', () => setTimeout(render));
  select.addEventListener('invalid', (event) => {
    event.preventDefault();
    trigger.focus();
    trigger.classList.add('invalid-select');
  });
  trigger.onclick = () => {
    $('#choice-title')!.textContent = title;
    search.value = '';
    options.replaceChildren();
    const items = Array.from(select.options).filter(
      (o) => !o.hidden && !o.disabled && (!select.required || o.value),
    );
    const tagging = select.id === 'moment-venue';
    placeSearch(tagging ? select : null);
    search.hidden = !tagging && items.length < 8;
    for (const item of items) {
      const row = document.createElement('button');
      row.type = 'button';
      row.setAttribute('aria-pressed', String(item.selected));
      row.innerHTML =
        '<i data-lucide="' +
        (symbols[item.value] ||
          (select.id === 'moment-venue' ? 'map-pin' : 'circle-check')) +
        '"></i><span>' +
        escapeHtml(item.textContent) +
        '</span>' +
        (item.selected ? '<i data-lucide="check-check"></i>' : '');
      row.onclick = () => {
        select.value = item.value;
        trigger.classList.remove('invalid-select');
        select.dispatchEvent(new Event('change', { bubbles: true }));
        picker.close();
        trigger.focus();
      };
      options.append(row);
    }
    if (!items.length) options.textContent = 'Belum ada pilihan tersedia.';
    openDialog('picker');
    if (!search.hidden) search.focus();
    else $('button[aria-pressed=true]', options)?.focus();
  };
}
document.addEventListener(
  'circle:dialog-opened',
  (e) => {
    if (e.target === picker) return;
    for (const [control, sync] of labels)
      if ((e.target as Element).contains(control)) sync();
    iconify();
  },
  true,
);
window.addEventListener('pageshow', () => {
  for (const sync of labels.values()) sync();
  iconify();
});
