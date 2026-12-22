/* Service worker de Jésus Sauve RH : reçoit les notifications push et ouvre la bonne page au clic. */
self.addEventListener('install', () => self.skipWaiting());
self.addEventListener('activate', (event) => event.waitUntil(self.clients.claim()));

self.addEventListener('push', (event) => {
    let data = {};
    try { data = event.data ? event.data.json() : {}; } catch (e) { data = { title: 'Jésus Sauve', body: event.data?.text() }; }

    event.waitUntil(self.registration.showNotification(data.title || 'Jésus Sauve', {
        body: data.body || '',
        icon: '/icon-192.png',
        badge: '/favicon-48x48.png',
        tag: data.tag,
        data: { url: data.url || '/notifications' },
    }));
});

self.addEventListener('notificationclick', (event) => {
    event.notification.close();
    const url = new URL(event.notification.data?.url || '/notifications', self.location.origin).href;

    event.waitUntil(self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then((windows) => {
        const open = windows.find((w) => w.url.startsWith(self.location.origin));
        if (open) {
            open.focus();
            return open.navigate(url);
        }
        return self.clients.openWindow(url);
    }));
});
