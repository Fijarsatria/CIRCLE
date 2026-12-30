// Waktu publikasi dan masa berlaku sengaja terpisah.
export function postedAgo(posted: number, now = Date.now()) {
  const minutes = Math.floor((now - posted) / 60000);
  if (minutes < 1) return 'Baru saja';
  return minutes < 60
    ? minutes + ' menit lalu'
    : Math.floor(minutes / 60) + ' jam lalu';
}
