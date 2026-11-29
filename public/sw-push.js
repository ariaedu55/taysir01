/* Service worker des notifications push Taysir (Firebase Cloud Messaging, messages « data »).
   Affiche la notification, même site fermé, et ouvre la bonne page au clic. Aucun cache, aucune autre fonction. */
self.addEventListener('install', () => self.skipWaiting());
self.addEventListener('activate', (event) => event.waitUntil(self.clients.claim()));

self.addEventListener('push', (event) => {
    let payload = {};
    try { payload = event.data ? event.data.json() : {}; } catch { payload = {}; }
    const data = payload.data || payload.notification || payload;
    const title = data.title || 'Taysir Orientation Voyage';
    event.waitUntil(self.registration.showNotification(title, {
        body: data.body || '',
        icon: '/assets/images/brand/logo-navy.webp',
        badge: '/assets/images/brand/logo-navy.webp',
        tag: data.tag || undefined,
        renotify: Boolean(data.tag),
        requireInteraction: data.level === 'alerte',
        data: { url: data.url || '/' },
    }));
});

self.addEventListener('notificationclick', (event) => {
    event.notification.close();
    const target = new URL(event.notification.data?.url || '/', self.location.origin);
    if (target.origin !== self.location.origin) return;
    event.waitUntil((async () => {
        const windows = await self.clients.matchAll({ type: 'window', includeUncontrolled: true });
        for (const client of windows) {
            if (new URL(client.url).origin === target.origin && 'focus' in client) {
                await client.focus();
                if ('navigate' in client) return client.navigate(target.href);
                return undefined;
            }
        }
        return self.clients.openWindow(target.href);
    })());
});
