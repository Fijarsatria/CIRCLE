import { api } from '../http';
import { $, $$, escapeHtml as esc, parseDate, openDialog } from '../ui';
import { iconify } from '../icons';

type Member = { id: number; name: string; state: string };
type Position = {
  circle_id: number | null;
  user_id: number;
  name: string;
  latitude: number;
  longitude: number;
  distance: number;
  average_speed: number | null;
  duration_seconds: number;
  speed: number | null;
  stationary: number | null;
  observed_at: string;
  expires_at: string;
};
const dialog = $<HTMLDialogElement>('#members-dialog');
const host = $('#members-list');
let selected = 0;
let current: AbortController | undefined;

// Cari patokan dari direktori publik yang sudah dimuat, tanpa mengirim posisi anggota ke luar.
function nearby(row: Position) {
  let meters = 300,
    name = '';
  for (const option of $$<HTMLOptionElement>(
    '#moment-venue option[data-lat]',
  )) {
    const lat = Number(option.dataset.lat);
    const gap =
      Math.hypot(
        lat - row.latitude,
        (Number(option.dataset.lng) - row.longitude) *
          Math.cos((lat * Math.PI) / 180),
      ) * 111195;
    if (gap < meters) {
      name = option.text;
      meters = gap;
    }
  }
  return name
    ? 'Dekat ' + esc(name)
    : Number(row.latitude).toFixed(4) + ', ' + Number(row.longitude).toFixed(4);
}
function stats(row: Position) {
  const km = (row.distance / 1000).toLocaleString('id-ID', {
    maximumFractionDigits: 2,
  });
  const speed = row.speed === null ? '—' : row.speed.toLocaleString('id-ID');
  const minutes = row.stationary
    ? Math.floor((Date.now() / 1000 - row.stationary) / 60)
    : 0;
  const status =
    minutes > 0
      ? 'Diam ' + minutes + ' mnt'
      : row.speed !== null && row.speed > 2
        ? 'Bergerak'
        : 'Live';
  return `<span class="active-label">${status}</span>
 <a class="activity-spot" href="/map?person=${row.user_id}"><i data-lucide="map-pin"></i>${nearby(row)}<i data-lucide="arrow-up-right"></i></a>
 <div class="travel-stats"><span>Jarak sesi<b>${km} km</b></span><span>Kecepatan<b>${speed} km/jam</b></span><span>Rata-rata sesi<b>${row.average_speed?.toLocaleString('id-ID') ?? '—'} km/jam</b></span><span>Diperbarui<b>${parseDate(row.observed_at).toLocaleTimeString('id-ID')}</b></span></div>`;
}
async function refresh() {
  if (document.hidden || current || !document.getElementById('circle-list'))
    return;
  const request = new AbortController();
  current = request;
  const group = dialog?.open ? selected : 0;
  try {
    const [rows, members] = await Promise.all([
      api<Position[]>('/api/locations', 'GET', undefined, request.signal),
      group
        ? api<Member[]>(
            '/api/circles/' + group,
            'GET',
            undefined,
            request.signal,
          )
        : Promise.resolve([]),
    ]);
    if (request.signal.aborted) return;
    // Hanya tampilkan posisi yang dibagikan ke Circle ini. Abaikan sesi pesan pribadi.
    const live = rows.filter(
      (x) => x.circle_id && parseDate(x.expires_at).getTime() > Date.now(),
    );
    for (const badge of $$('[data-live-group]')) {
      const matches = live.filter(
        (row) => row.circle_id === Number(badge.dataset.liveGroup),
      );
      badge.textContent = matches.length
        ? matches.length +
          ' live · ' +
          matches.map((x) => x.name.split(' ')[0]).join(', ')
        : 'Belum ada lokasi live';
      badge.classList.toggle('is-live', !!matches.length);
    }
    if (!group || !dialog?.open || !host) return;
    host.innerHTML = members
      .map((person) => {
        const row = live.find(
          (x) => x.circle_id === group && x.user_id === person.id,
        );
        return `<article class="activity-person"><strong>${esc(person.name)}</strong>${row ? stats(row) : '<small>' + (person.state === 'accepted' ? 'Tidak berbagi lokasi' : 'Menunggu undangan') + '</small>'}</article>`;
      })
      .join('');
    iconify();
  } catch {
    if (request.signal.aborted) return;
    if (host) host.textContent = 'Aktivitas belum tersedia.';
    for (const badge of $$('[data-live-group]'))
      badge.textContent = 'Status belum tersedia';
  } finally {
    if (current === request) current = undefined;
  }
}
function clear() {
  current?.abort();
  current = undefined;
  if (host) host.replaceChildren();
}
export function showActivity(button: HTMLElement, id: number) {
  if (!host) return;
  clear();
  selected = id;
  $('#members-title')!.textContent = button.dataset.name || 'Aktivitas anggota';
  host.textContent = 'Memuat anggota…';
  openDialog('members-dialog');
  void refresh();
}
if ($('#circle-list')) {
  void refresh();
  dialog?.addEventListener('close', clear);
  document.addEventListener('visibilitychange', () => {
    clear();
    if (!document.hidden) void refresh();
  });
  window.setInterval(() => void refresh(), 5000);
}
