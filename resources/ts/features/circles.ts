import { api } from '../http';
import { iconify } from '../icons';
import {
  $,
  $$,
  busy,
  closeDialog,
  confirmAction,
  escapeHtml,
  formError,
  onActions,
  openDialog,
  toast,
  userId,
} from '../ui';

// PIC Fijar (FR04). Tombol pada circle-list.blade.php memberi ID lewat data-id.
// ui.ts meneruskan klik ke handler di bawah berdasarkan nama data-action.
type Member = { name: string; state: string };
let inviteCircle = 0;
const badgeForm = $<HTMLFormElement>('#circle-badge-form');

// Nomor ini bertambah tiap refresh agar respons lama tidak menimpa daftar yang lebih baru.
let refreshVersion = 0;
// Ambil potongan Blade yang baru dan isi ulang kartu serta daftar opsi pada dialog.
async function refreshCircleList() {
  const list = $('#circle-list');
  if (!list) return;
  const version = ++refreshVersion;
  try {
    // PageController::circles merender partial Blade. Ambil daftar kartu dan template opsi dari HTML itu.
    const response = await fetch('/circles?fragment=1', { cache: 'no-store' });
    const incoming = new DOMParser().parseFromString(
      await response.text(),
      'text/html',
    );
    const nextList = incoming.querySelector('#circle-list');
    const choices =
      incoming.querySelector<HTMLTemplateElement>('#circle-choices');
    if (!response.ok || !nextList || !choices) throw new Error();
    if (version !== refreshVersion) return;
    // Ganti isi daftar di lokasi yang sama. Dialog berbagi dan momen berada di luar daftar.
    const restoreFocus = list.contains(document.activeElement);
    list.replaceChildren(...nextList.childNodes);
    for (const select of $$<HTMLSelectElement>('[data-circle-select]')) {
      // Pertahankan placeholder dan pilihan lama jika pengguna masih menjadi anggota Circle itu.
      const value = select.value;
      select.replaceChildren(
        select.options[0].cloneNode(true),
        choices.content.cloneNode(true),
      );
      if ([...select.options].some((option) => option.value === value))
        select.value = value;
    }
    iconify();
    if (restoreFocus) $('[data-open="create-circle"]')?.focus();
  } catch {
    // Aksi server sudah berhasil. Jika daftar gagal diperbarui, refresh halaman mengambil hasil terbaru.
    if (version === refreshVersion)
      toast(
        'Perubahan tersimpan. Muat ulang halaman untuk melihat daftar terbaru.',
      );
  }
}

// http.ts mengirim event ini setelah form Buat Circle berhasil disimpan.
document.addEventListener(
  'circle:memberships-changed',
  () => void refreshCircleList(),
);

// Navigasi ke Circle mengganti konten utama saja. Dialog dan sesi lokasi tetap hidup.
const shell = $('.app-shell');
const originalMain = shell && $('#main', shell);
const originalPath = location.pathname;
if (userId && shell && originalMain && originalPath !== '/circles') {
  const navigation = $$<HTMLAnchorElement>('.sidebar nav a, .bottom-nav a');
  const originalSelection = navigation.filter((link) =>
    link.hasAttribute('aria-current'),
  );
  const heading = $('.desktop-breadcrumb strong', shell);
  const originalHeading = heading?.textContent ?? '';
  let pending = false;
  let circleMain: HTMLElement | null = null;
  let originalScroll = 0;

  // Ganti isi main dan penanda navigasi sambil mempertahankan layout serta sesi aktif.
  function show(main: HTMLElement) {
    const onCircle = main !== originalMain;
    const displayed = $('#main', shell!);
    if (displayed === main) return;
    // Simpan elemen utama yang lama agar tombol Kembali bisa memulihkannya beserta state tampilannya.
    displayed?.replaceWith(main);
    shell!.classList.toggle(
      'app-shell-map',
      !onCircle && originalMain!.classList.contains('map-main'),
    );
    const selected = onCircle
      ? navigation.filter((link) => link.pathname === '/circles')
      : originalSelection;
    for (const link of navigation) {
      link.classList.toggle('selected', selected.includes(link));
      if (selected.includes(link)) link.setAttribute('aria-current', 'page');
      else link.removeAttribute('aria-current');
    }
    if (heading) heading.textContent = onCircle ? 'Circle' : originalHeading;
    window.scrollTo({
      top: onCircle ? 0 : originalScroll,
      behavior: 'instant',
    });
    main.tabIndex = -1;
    main.focus({ preventScroll: true });
    if (!matchMedia('(prefers-reduced-motion: reduce)').matches)
      main.animate([{ opacity: 0.55 }, { opacity: 1 }], { duration: 180 });
    document.dispatchEvent(new Event('circle:page-changed'));
    document.dispatchEvent(new Event('circle:location'));
    iconify();
  }

  for (const link of navigation.filter(
    (item) => item.pathname === '/circles',
  )) {
    link.addEventListener('click', async (event) => {
      if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey)
        return;
      event.preventDefault();
      if (location.pathname === '/circles' || pending) return;
      pending = true;
      try {
        // Ambil halaman hasil render Laravel, lalu pasang hanya bagian main pada dokumen aktif.
        const response = await fetch(link.href, { cache: 'no-store' });
        const page = new DOMParser().parseFromString(
          await response.text(),
          'text/html',
        );
        const content = page.querySelector<HTMLElement>(
          'main:has(#circle-list)',
        );
        if (!response.ok || !content) throw new Error();
        originalScroll = window.scrollY;
        // Tambahkan URL ke riwayat browser agar tombol Kembali mengarah ke halaman sebelumnya.
        history.pushState(null, '', link.href);
        circleMain = content;
        show(content);
      } catch {
        // Navigasi biasa tetap tersedia bila server tidak mengembalikan potongan yang diharapkan.
        location.assign(link.href);
      } finally {
        pending = false;
      }
    });
  }
  // Tombol Kembali/Maju browser menampilkan halaman yang sesuai dengan URL.
  window.addEventListener('popstate', () => {
    if (location.pathname === '/circles' && circleMain) show(circleMain);
    else if (location.pathname === originalPath) show(originalMain);
  });
}

onActions({
  // Terima atau tolak undangan. Gunakan data-accept dari tombol pada kartu.
  async 'respond-circle'(button, id) {
    const result = await api(`/api/circles/${id}/respond`, 'POST', {
      accept: button.dataset.accept === '1',
    });
    await refreshCircleList();
    toast(result.message);
  },
  // Ingat ID circle yang dipilih sebelum membuka formulir undangan.
  invite(_button, id) {
    inviteCircle = id;
    openDialog('invite-dialog');
  },
  'edit-circle-badge'(button, id) {
    if (!badgeForm) return;
    badgeForm.dataset.circle = String(id);
    $<HTMLSelectElement>('[name="accent"]', badgeForm)!.value =
      button.dataset.accent || '';
    $('.form-error', badgeForm)!.hidden = true;
    $('#circle-badge-title')!.textContent =
      `Badge ${button.dataset.name || 'circle'}`;
    openDialog('circle-badge-dialog');
  },
  // Muat anggota circle dari server sebelum mengisi dialog anggota.
  async members(button, id) {
    // Nama anggota berasal dari data pengguna, jadi escape sebelum memasukkannya ke HTML.
    const members = await api<Member[]>(`/api/circles/${id}`);
    $('#members-title')!.textContent = button.dataset.name || 'Anggota circle';
    $('#members-list')!.innerHTML = members
      .map(
        (member) =>
          `<div class="person-row"><span class="avatar">${escapeHtml(member.name.charAt(0))}</span><span><strong>${escapeHtml(member.name)}</strong><small>${member.state === 'accepted' ? 'Sudah bergabung' : 'Menunggu undangan'}</small></span></div>`,
      )
      .join('');
    openDialog('members-dialog');
  },
  // Minta konfirmasi, panggil controller, lalu ambil daftar circle yang baru.
  leave(_button, id) {
    confirmAction(
      'Keluar dari circle ini? Akses konten dan berbagi lokasi ke circle akan dihentikan.',
      async () => {
        const result = await api(`/api/circles/${id}/leave`, 'POST', {});
        await refreshCircleList();
        toast(result.message);
      },
    );
  },
});

badgeForm?.addEventListener('submit', async (event) => {
  event.preventDefault();
  if (badgeForm.getAttribute('aria-busy') === 'true') return;
  const accent = new FormData(badgeForm).get('accent');
  busy(badgeForm, true);
  try {
    const result = await api(
      `/api/circles/${badgeForm.dataset.circle}/badge`,
      'PATCH',
      { accent },
    );
    closeDialog(badgeForm.closest('dialog')!);
    await refreshCircleList();
    toast(result.message);
  } catch (error) {
    formError(badgeForm, error);
  } finally {
    busy(badgeForm, false);
  }
});

// Form mengirim email dan ID circle ke endpoint undangan.
$<HTMLFormElement>('#invite-form')?.addEventListener('submit', async (e) => {
  e.preventDefault();
  const f = e.currentTarget as HTMLFormElement;
  busy(f, true);
  try {
    // ID grup berasal dari tombol Undang. Email berasal dari input pada dialog.
    const r = await api(
      `/api/circles/${inviteCircle}/invite`,
      'POST',
      new FormData(f),
    );
    toast(r.message);
    closeDialog(f.closest('dialog')!);
  } catch (error) {
    formError(f, error);
  } finally {
    busy(f, false);
  }
});
