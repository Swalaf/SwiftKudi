/**
 * SwiftKudi Service Worker — Web Push notifications
 * Registered at the root scope so it covers all pages.
 */

// ─── Push event ──────────────────────────────────────────────────────────────
self.addEventListener('push', function (event) {
    
    let data = {};
    if (event.data) {
        try {
            data = event.data.json();
        } catch (_) {
            data = { title: 'SwiftKudi', body: event.data.text() };
        }
    }

    const title   = data.title  || 'SwiftKudi';
    const options = {
        body:    data.body    || 'You have a new notification.',
        icon:    data.icon    || '/icons/icon-192.png',
        tag:     data.tag     || 'swiftkudi-' + Date.now(),
        requireInteraction: false,
        data: {
            url: data.url || '/dashboard',
        },
    };

    event.waitUntil(
        (async () => {
            try {
                const notif = await self.registration.showNotification(title, options);
                return notif;
            } catch (err) {
                console.error('[SW] ✗ showNotification error:', err.name, err.message, err);
                throw err;
            }
        })()
    );
});

// ─── Notification click ──────────────────────────────────────────────────────
self.addEventListener('notificationclick', function (event) {
    event.notification.close();

    const targetUrl = (event.notification.data && event.notification.data.url)
        ? event.notification.data.url
        : '/';

    event.waitUntil(
        clients.matchAll({ type: 'window', includeUncontrolled: true }).then(function (clientList) {
            // Focus existing tab if already open
            for (const client of clientList) {
                if (client.url.includes(self.location.origin) && 'focus' in client) {
                    client.navigate(targetUrl);
                    return client.focus();
                }
            }
            // Otherwise open a new tab
            if (clients.openWindow) {
                return clients.openWindow(targetUrl);
            }
        })
    );
});

// ─── Install & Activate (minimal caching) ────────────────────────────────────
const OFFLINE_CACHE = 'swiftkudi-offline-v2';
self.addEventListener('install', function (event) {
    event.waitUntil(caches.open(OFFLINE_CACHE).then((cache) => cache.addAll(['/offline.html', '/icons/icon-192.png'])));
    self.skipWaiting();
});

// Pages always come from the network; a friendly page shows only when there is no connection.
// Only plain page loads (GET) are handled. Form submissions (payments, saves, logins) go straight
// to the browser: routing them through the worker made redirects to Paystack hang on some phones.
self.addEventListener('fetch', function (event) {
    if (event.request.mode !== 'navigate' || event.request.method !== 'GET') return;
    event.respondWith(fetch(event.request).catch(() => caches.match('/offline.html')));
});

self.addEventListener('activate', function (event) {
    event.waitUntil(caches.keys()
        .then((keys) => Promise.all(keys.filter((key) => key.startsWith('swiftkudi-offline-') && key !== OFFLINE_CACHE).map((key) => caches.delete(key))))
        .then(() => clients.claim()));
});
