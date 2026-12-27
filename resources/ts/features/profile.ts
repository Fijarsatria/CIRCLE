import { api } from '../http';
import { $, $$, confirmAction, onActions, toast, userId } from '../ui';

const input = $<HTMLInputElement>('#avatar-input');
if (input) {
  const avatar = $('#profile-avatar')!;
  const preview = document.createElement('img');
  const feedback = $('#avatar-help')!;
  preview.alt = '';
  preview.hidden = true;
  avatar.append(preview);
  let objectUrl: string | undefined;

  input.addEventListener('change', () => {
    if (objectUrl) URL.revokeObjectURL(objectUrl);
    objectUrl = undefined;
    preview.hidden = true;
    const file = input.files?.[0];
    if (!file) return;
    if (file.size > Number(input.dataset.maxBytes)) {
      input.value = '';
      feedback.textContent = 'Pilih foto berukuran 4 MB atau kurang.';
      return;
    }
    objectUrl = URL.createObjectURL(file);
    preview.src = objectUrl;
    preview.hidden = false;
    feedback.textContent = 'Pratinjau siap. Simpan foto untuk menerapkannya.';
  });
  input.form!.addEventListener('circle:saved', () => {
    input.value = '';
    input.dispatchEvent(new Event('change'));
    setAvatar(true);
  });
}

const avatarTargets = '#profile-avatar, [data-account-avatar]';
$<HTMLFormElement>('form[data-api="/api/profile"]')?.addEventListener(
  'circle:saved',
  (event) => {
    const name = String(
      new FormData(event.currentTarget as HTMLFormElement).get('name'),
    ).trim();
    for (const element of $$('[data-profile-name], .account-name'))
      element.textContent = name;
    const bio = $('[data-profile-bio]');
    if (bio)
      bio.textContent = String(
        new FormData(event.currentTarget as HTMLFormElement).get('bio') || '',
      ).trim();
    for (const avatar of $$(avatarTargets))
      $('span', avatar)!.textContent = [...name][0] ?? '';
    $('.account-trigger')?.setAttribute('aria-label', `Menu akun ${name}`);
  },
);

function setAvatar(saved: boolean) {
  const url = `/avatar/${userId}?v=${Date.now()}`;
  for (const avatar of $$(avatarTargets)) {
    $('img[data-avatar-image]', avatar)?.remove();
    if (!saved) continue;
    const image = document.createElement('img');
    image.alt = '';
    image.setAttribute('data-avatar-image', '');
    image.src = url;
    avatar.append(image);
  }
  $('[data-action="avatar-remove"]')!.hidden = !saved;
  $('#avatar-help')!.textContent = 'JPG, PNG, atau WebP, maksimal 4 MB.';
}

onActions({
  'avatar-remove'() {
    confirmAction('Hapus foto profil ini?', async () => {
      const result = await api('/api/profile/avatar', 'DELETE');
      toast(result.message);
      if (input) {
        input.value = '';
        input.dispatchEvent(new Event('change'));
      }
      setAvatar(false);
    });
  },
});
const editor = $<HTMLDetailsElement>('#edit-profile');
if (editor) {
  const openEditor = () => {
    editor.open = true;
    editor.scrollIntoView({
      block: 'start',
      behavior: matchMedia('(prefers-reduced-motion: reduce)').matches
        ? 'instant'
        : 'smooth',
    });
  };
  $('#edit-account')!.onclick = openEditor;
  function checkLink() {
    if (location.hash === '#edit-profile') openEditor();
  }
  checkLink();
  window.addEventListener('hashchange', checkLink);
  for (const tab of $$('[data-library]'))
    tab.onclick = () => {
      for (const other of $$('[data-library]')) {
        other.setAttribute('aria-pressed', String(tab === other));
        document.getElementById(other.dataset.library!)!.hidden = tab !== other;
      }
    };
}
