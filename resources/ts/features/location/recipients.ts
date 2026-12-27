import { $ } from '../../ui';
import type { Share } from './session';

// Kunci negatif menandai teman di formulir saja. API menerima dua daftar ID positif.
export function audience(ids: number[]) {
  const circles = ids.filter((id) => id > 0);
  const friends = ids.filter((id) => id < 0).map(Math.abs);
  return {
    ...(circles.length ? { circle_ids: circles } : {}),
    ...(friends.length ? { friend_ids: friends } : {}),
  };
}

export function recipients() {
  return Array.from(
    document.querySelectorAll<HTMLOptionElement>('#share-form select option'),
  ).filter((item) => Number(item.value));
}
export function recipientLabel(ids: number[]) {
  return ids.length > 1
    ? ids.length + ' penerima'
    : recipients()
        .find((o) => Number(o.value) === ids[0])
        ?.textContent?.trim() || 'Penerima';
}

export function updateRecipientChoices(
  form: HTMLFormElement | null,
  share: Share | null,
) {
  if (!form) return;
  const options = recipients();
  form.hidden = !options.length;
  $('#share-no-circle')!.hidden = !!options.length;
  const list = $('#live-options')!;
  list.replaceChildren();
  list.scrollTop = 0;
  const search = $<HTMLInputElement>('#live-search')!;
  search.value = '';
  search.hidden = options.length < 6;
  const missing = document.createElement('p');
  missing.id = 'live-missing';
  missing.textContent = 'Tidak ada penerima yang cocok.';
  missing.hidden = true;
  search.oninput = () => {
    const term = search.value.trim().toLocaleLowerCase('id');
    for (const item of list.querySelectorAll('label')) {
      item.hidden = !item.textContent?.toLocaleLowerCase('id').includes(term);
    }
    for (const section of list.querySelectorAll('section'))
      section.hidden = !section.querySelector('label:not([hidden])');
    missing.hidden = !!list.querySelector('label:not([hidden])');
    list.scrollTop = 0;
  };
  const count = () => {
    $('#live-total')!.textContent =
      list.querySelectorAll('input:checked').length + ' dipilih';
  };
  for (const isFriend of [true, false]) {
    const group = options.filter((o) => Number(o.value) < 0 === isFriend);
    if (!group.length) continue;
    const heading = document.createElement('h3');
    heading.textContent = isFriend ? 'Teman' : 'Circle';
    const section = document.createElement('section');
    section.append(heading);
    list.append(section);
    for (const option of group) {
      const label = document.createElement('label');
      const avatar = document.createElement('span');
      avatar.className = isFriend ? 'live-monogram' : 'live-monogram group';
      avatar.textContent =
        option.textContent?.trim().charAt(0).toUpperCase() || '';
      const name = document.createElement('strong');
      name.textContent = option.textContent?.trim() || '';
      const check = document.createElement('input');
      check.type = 'checkbox';
      check.value = option.value;
      check.checked =
        !!share &&
        (share.ids ?? [share.circleId]).includes(Number(option.value));
      check.onchange = count;
      label.append(avatar, name, check);
      section.append(label);
    }
  }
  list.append(missing);
  count();
  $<HTMLInputElement>('[name=auto_share]', form)!.checked = !!share?.automatic;
  $<HTMLInputElement>('[name=notify_stop]', form)!.checked = !!share?.notify;
  $('#stop-live')!.hidden = !share;
  $('.btn-primary', form)!.textContent = share
    ? 'Perbarui penerima'
    : 'Mulai berbagi';
}
