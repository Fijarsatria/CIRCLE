import {
  $,
  userId,
  openDialog,
  closeDialog,
  toast,
  confirmAction,
} from '../ui';

// Draf lokal menyimpan File asli di IndexedDB. GPS selalu diambil ulang ketika dibagikan.
type Draft = {
  id: string;
  user: number;
  caption: string;
  file: File;
  time: number;
};
function database() {
  return new Promise<IDBDatabase>((resolve, reject) => {
    const request = indexedDB.open('circle-drafts', 1);
    request.onupgradeneeded = () =>
      request.result
        .createObjectStore('drafts', { keyPath: 'id' })
        .createIndex('owner', 'user');
    request.onsuccess = () => resolve(request.result);
    request.onerror = () => reject(request.error);
  });
}
async function run<T>(
  action: (store: IDBObjectStore) => IDBRequest<T>,
): Promise<T> {
  const db = await database();
  try {
    return await new Promise<T>((resolve, reject) => {
      const tx = db.transaction('drafts', 'readwrite');
      const request = action(tx.objectStore('drafts'));
      tx.oncomplete = () => resolve(request.result);
      tx.onabort = () => reject(tx.error);
    });
  } finally {
    db.close();
  }
}
const save = $<HTMLButtonElement>('#draft-save');
const file = $<HTMLInputElement>('#moment-media-input');
const form = file?.form;
const list = $('#my-drafts');
let editing: string | undefined;
if (save && form && file && userId) {
  const caption = $<HTMLTextAreaElement>('textarea[name=caption]', form)!;
  const dialog = $<HTMLDialogElement>('#create-moment')!;
  const feedback = () =>
    toast(
      'Draf tidak dapat disimpan atau dibaca. Periksa ruang penyimpanan browser.',
    );
  async function refresh() {
    if (!list) return;
    const items = await run<Draft[]>((store) =>
      store.index('owner').getAll(userId),
    );
    list.replaceChildren();
    for (const item of items.sort((a, b) => b.time - a.time)) {
      const row = document.createElement('div');
      row.className = 'draft-item';
      row.innerHTML =
        '<button type="button"><strong></strong><small></small></button><button type="button" class="danger-link">Hapus</button>';
      $('strong', row)!.textContent = item.caption || item.file.name;
      $('small', row)!.textContent =
        'Lanjutkan · ' + new Date(item.time).toLocaleString('id-ID');
      $('button', row)!.onclick = () => {
        editing = item.id;
        form!.reset();
        const transfer = new DataTransfer();
        transfer.items.add(item.file);
        file!.files = transfer.files;
        file!.dispatchEvent(new Event('change'));
        caption.value = item.caption;
        const venue = $<HTMLSelectElement>('#moment-venue')!;
        venue.value = '';
        venue.dispatchEvent(new Event('change'));
        // Audiens tidak dipulihkan otomatis agar pilihan lama tidak membocorkan unggahan.
        const audience = $<HTMLSelectElement>('#moment-audience')!;
        audience.value = 'self';
        audience.dispatchEvent(new Event('change', { bubbles: true }));
        openDialog('create-moment');
      };
      $('.danger-link', row)!.onclick = () =>
        confirmAction('Hapus draf dari perangkat ini?', async () => {
          await run((store) => store.delete(item.id));
          await refresh();
        });
      list.append(row);
    }
    if (!items.length)
      list.textContent =
        'Draf foto atau video yang disimpan di perangkat ini akan muncul di sini.';
  }
  save.onclick = async () => {
    const media = file.files?.[0];
    if (!media) {
      toast('Pilih foto atau video terlebih dahulu.');
      return;
    }
    save.disabled = true;
    try {
      await run((store) =>
        store.put({
          id: editing || crypto.randomUUID(),
          user: userId,
          caption: caption.value,
          file: media,
          time: Date.now(),
        }),
      );
      closeDialog(dialog);
      form.reset();
      file.dispatchEvent(new Event('change'));
      toast('Draf disimpan di Profil.');
      await refresh();
    } catch {
      feedback();
    } finally {
      save.disabled = false;
    }
  };
  dialog.addEventListener('close', () => {
    editing = undefined;
  });

  void refresh().catch(feedback);
}
export async function clearPublishedDraft() {
  const id = editing;
  if (id)
    await run((store) => store.delete(id)).catch(() =>
      toast('Momen terkirim, draf masih tersimpan.'),
    );
}
