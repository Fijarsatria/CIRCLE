import { $, onActions, openDialog, toast, userId } from '../ui';

// Buka form momen atau laporan dan tampilkan pratinjau foto sebelum dikirim.
const photo = $<HTMLInputElement>('#photo-input');
let previewUrl: string | undefined;
photo?.addEventListener('change', () => {
  if (previewUrl) URL.revokeObjectURL(previewUrl);
  const img = $<HTMLImageElement>('#photo-preview')!;
  const file = photo.files?.[0];
  if (!file) {
    img.hidden = true;
    return;
  }
  if (file.size > 5 * 1024 * 1024) {
    photo.value = '';
    img.hidden = true;
    toast('Pilih foto berukuran maksimal 5 MB.');
    return;
  }
  previewUrl = URL.createObjectURL(file);
  img.src = previewUrl;
  img.hidden = false;
});
    
onActions({
  'open-create'() {
    if (!userId) {
      location.href = '/login';
      return;
    }
    openDialog('create-moment');
  },
  report(_button, id) {
    $<HTMLInputElement>('#report-dialog [name="moment_id"]')!.value = String(id);
    openDialog('report-dialog');
  },
});
