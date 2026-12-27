// Worker hanya menangani pemberitahuan. Jangan cache foto pribadi, peta atau respons login.
self.addEventListener('push', (event) => {
  const notice = event.data?.json() || {};
  event.waitUntil(
    self.registration.showNotification('CIRCLE', {
      body: notice.text || 'Buka kotak masuk untuk melihat pembaruan.',
      icon: '/media/logo.svg',
      tag: 'circle-' + notice.id,
    }),
  );
});

self.addEventListener('notificationclick', (event) => {
  event.notification.close();
  event.waitUntil(clients.openWindow('/profile?inbox=1'));
});
