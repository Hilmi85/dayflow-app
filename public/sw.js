/* Dayflow service worker: shows Web Push notifications and focuses the app on tap. */
const DAYFLOW_SW_VERSION = 'dayflow-sw-v1';
const DEFAULT_ICON = '/icons/icon-192.png';
const DEFAULT_BADGE = '/icons/badge-72.png';
const DEFAULT_URL = '/dashboard';

self.addEventListener('install', () => {
    self.skipWaiting();
});

self.addEventListener('activate', (event) => {
    event.waitUntil(self.clients.claim());
});

self.addEventListener('push', (event) => {
    let payload = {};

    try {
        payload = event.data ? event.data.json() : {};
    } catch {
        payload = { body: event.data ? event.data.text() : '' };
    }

    const title = payload.title || 'Dayflow reminder';
    const options = {
        body: payload.body || '',
        icon: payload.icon || DEFAULT_ICON,
        badge: payload.badge || DEFAULT_BADGE,
        tag: payload.tag || 'dayflow-reminder',
        lang: 'en',
        data: {
            url: payload.url || DEFAULT_URL,
            type: payload.type || null,
            group: payload.group || null,
        },
    };

    event.waitUntil((async () => {
        await self.registration.showNotification(title, options);

        // Let open Dayflow tabs refresh their reminder bell immediately.
        const clients = await self.clients.matchAll({ type: 'window', includeUncontrolled: true });
        clients.forEach((client) => client.postMessage({ type: 'dayflow:reminders-changed' }));
    })());
});

const resolveTarget = (url) => {
    try {
        const parsed = new URL(url || DEFAULT_URL, self.location.origin);

        // Always stay on the origin serving this worker, even if the app's APP_URL differs.
        if (parsed.origin === self.location.origin) {
            return parsed.href;
        }

        return new URL(parsed.pathname + parsed.search + parsed.hash, self.location.origin).href;
    } catch {
        return new URL(DEFAULT_URL, self.location.origin).href;
    }
};

self.addEventListener('notificationclick', (event) => {
    event.notification.close();

    const target = resolveTarget(event.notification.data?.url);

    event.waitUntil((async () => {
        const windows = await self.clients.matchAll({ type: 'window', includeUncontrolled: true });

        for (const client of windows) {
            if ('focus' in client) {
                await client.focus();

                if ('navigate' in client) {
                    try {
                        await client.navigate(target);
                    } catch {
                        // Navigation can fail if the window is closing; fall through to opening a new one.
                    }
                }

                return;
            }
        }

        if (self.clients.openWindow) {
            await self.clients.openWindow(target);
        }
    })());
});

self.addEventListener('pushsubscriptionchange', (event) => {
    // Ask open tabs to re-sync when the browser rotates a push subscription.
    event.waitUntil((async () => {
        const clients = await self.clients.matchAll({ type: 'window', includeUncontrolled: true });
        clients.forEach((client) => client.postMessage({ type: 'dayflow:push-subscription-changed' }));
    })());
});
