import { api } from '../http';
import { $, confirmAction, onActions, toast } from '../ui';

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
}

onActions({
  'avatar-remove'() {
    confirmAction('Hapus foto profil ini?', async () => {
      const result = await api('/api/profile/avatar', 'DELETE');
      toast(result.message);
      location.reload();
    });
  },
});
