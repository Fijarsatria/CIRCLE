// Titik masuk Vite. Modul fitur memasang interaksi untuk elemen Blade yang
// tersedia di halaman ini. Urutan impor juga menentukan urutan pendaftaran event.
import './features/communities';
import { mountMomentTimes } from './features/moment-time';
import './http';
import './features/safety';
import './features/choices';
import './features/admin';
import './features/auth';
import './features/circles';
import './features/chat';
import './features/friends';
import './features/location';
import './features/moments';
import './features/moment-feed';
import './features/notifications';
import './features/places';
import './features/profile';
import './features/personalization';
import './features/push-device';
import './features/route-session';
import './features/discovery';
import './features/story-strip';
import './theme';
import { iconify } from './icons';
import { mountShell } from './shell';

// MapLibre hanya diperlukan di halaman peta. Halaman lain cukup memuat UI bersama.
if (document.getElementById('social-map')) void import('./features/map');

mountShell();
iconify();
mountMomentTimes();
