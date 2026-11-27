const offlineCache = 'tuton-offline-v2';
self.addEventListener('install', event => {
    event.waitUntil(caches.open(offlineCache).then(cache => cache.add('/offline.html')));
});
self.addEventListener('activate', event => {
    event.waitUntil(caches.keys().then(keys => Promise.all(
        keys.filter(key => key.startsWith('tuton-offline-') && key !== offlineCache).map(key => caches.delete(key))
    )).then(() => self.clients.claim()));
});
self.addEventListener('message', event => {
    if (event.data === 'activate-update') self.skipWaiting();
});
self.addEventListener('fetch', event => {
    const request = event.request;
    if (request.method !== 'GET' || new URL(request.url).origin !== self.location.origin) return;
    if (request.mode === 'navigate') {
        event.respondWith(fetch(request, {cache: 'no-store'}).catch(async () =>
            (await (await caches.open(offlineCache)).match('/offline.html')) || Response.error()
        ));
    }
});
