// Vite memuat kode bersama dan interaksi dari setiap fitur Blade.
import './http';
import './features/admin';
import './features/circles';
import './features/chat';
import './features/friends';
import './features/map';
import './features/location';
import './features/moments';
import './features/places';
import './theme';
import { iconify } from './icons';
import { $, toast } from './ui';

// Browser tanpa transisi antar-dokumen tetap bisa menampilkan animasi masuk.
if (!('onpagereveal' in window))
  document.documentElement.classList.add('page-motion-fallback');

const notice = $('[data-notice]');
if (notice) toast(notice.dataset.notice!);
const authError = $<HTMLElement>('.auth-card>.form-error');
authError?.focus();
iconify();
