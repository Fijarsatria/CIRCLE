import { $, $$, confirmAction, onActions } from '../ui';
import { api } from '../http';

const spaces = $('#communities');
if (spaces) {
  const intro = $('.page-intro')!;
  const trigger = $('button', intro)!;
  function switchSection() {
    const community = location.hash === '#communities';
    $('#private-circles')!.hidden = community;
    spaces!.hidden = !community;
    $('h1', intro)!.textContent = community ? 'Komunitas' : 'Circle kamu';
    $('p', intro)!.textContent = community
      ? 'Grup terbuka yang bisa tumbuh melampaui 10 anggota.'
      : 'Grup privat hingga 10 orang, termasuk kamu.';
    trigger.dataset.open = community ? 'create-community' : 'create-circle';
    trigger.lastChild!.textContent = community
      ? 'Buat komunitas'
      : 'Buat circle';
    for (const link of $$<HTMLAnchorElement>('.space-tabs a')) {
      if ((link.hash === '#communities') === community)
        link.setAttribute('aria-current', 'page');
      else link.removeAttribute('aria-current');
    }
    // Tautan notifikasi membawa ID Circle supaya pengguna langsung melihat undangan yang dimaksud.
    const invitation = /^#circle-\d+$/.test(location.hash)
      ? document.getElementById(location.hash.slice(1))
      : null;
    if (invitation) invitation.scrollIntoView({ block: 'nearest' });
    else $('.workspace')!.scrollTop = 0;
  }
  switchSection();
  window.addEventListener('hashchange', switchSection);
  const search = $<HTMLInputElement>('.community-search input')!;
  search.oninput = () => {
    const term = search.value.trim().toLowerCase();
    for (const el of $$('[data-community]'))
      el.hidden = !el.textContent?.toLowerCase().includes(term);
    const empty = $('#no-community')!;
    empty.hidden = !!$('[data-community]:not([hidden])');
    $('h2', empty)!.textContent = term
      ? 'Komunitas tidak ditemukan'
      : 'Belum ada komunitas di sini';
    $('p', empty)!.textContent = term
      ? 'Coba nama atau topik lain.'
      : 'Mulai ruang diskusi untuk kampus, hobi, atau warga sekitar.';
  };
  $('#create-community form')!.addEventListener('circle:saved', () =>
    location.reload(),
  );
  onActions({
    async 'join-community'(button, id) {
      const target = button as HTMLButtonElement;
      target.disabled = true;
      try {
        await api('/api/communities/' + id + '/membership', 'POST');
        location.assign('/chat?with=g' + id);
      } finally {
        target.disabled = false;
      }
    },
    'leave-community'(_, id) {
      confirmAction(
        'Keluar dari komunitas ini? Akses chat akan berhenti.',
        async () => {
          await api('/api/communities/' + id + '/membership', 'DELETE');
          location.reload();
        },
      );
    },
  });
}
