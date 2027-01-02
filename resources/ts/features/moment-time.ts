// Waktu publikasi dan masa berlaku sengaja terpisah.
export function postedAgo(posted: number, now = Date.now()) {
  const minutes = Math.floor((now - posted) / 60000);
  if (minutes < 1) return 'Baru saja';
  return minutes < 60
    ? minutes + ' menit lalu'
    : Math.floor(minutes / 60) + ' jam lalu';
}

// Periksa ulang saat kartu dibuka atau isi feed diganti tanpa memuat ulang halaman.
function updateMomentTimes() {
  for (const link of document.querySelectorAll<HTMLElement>(
    '[data-active-expiry]',
  )) {
    if (Number(link.dataset.activeExpiry) <= Date.now()) link.remove();
  }
  for (const label of document.querySelectorAll<HTMLElement>('[data-posted]')) {
    label.textContent = postedAgo(Number(label.dataset.posted));
  }
}
export function mountMomentTimes() {
  if (!document.querySelector('#moment-viewer, #social-map')) return;
  updateMomentTimes();
  window.setInterval(updateMomentTimes, 15000);
  document.addEventListener('circle:pin-open', updateMomentTimes);
  document.addEventListener('circle:feed-updated', updateMomentTimes);
}
