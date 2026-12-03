// Vite memuat kode bersama dan interaksi dari setiap fitur Blade.
import './http';
import './features/admin';
import './features/circles';
import './features/chat';
import './features/friends';
import './features/map';
import './features/moments';
import './features/places';
import { iconify } from './icons';
import { $, toast } from './ui';

const notice = $('[data-notice]');
if (notice) toast(notice.dataset.notice!);
const authError = $<HTMLElement>('.auth-card>.form-error');
authError?.focus();
iconify();
