const CACHE = 'auto-suzie-myat-v1';
const OFFLINE_URL = '/offline.html';
const ASSETS = [OFFLINE_URL, '/icons/icon-192.png?v=auto-suzie-myat-v1'];

self.addEventListener('install', (event) => {
    event.waitUntil(caches.open(CACHE).then((cache) => cache.addAll(ASSETS)));
    self.skipWaiting();
});

self.addEventListener('activate', (event) => {
    event.waitUntil(caches.keys().then((keys) => Promise.all(keys
        .filter((key) => key !== CACHE && /^(auto-suzie-myat|vehicle-pos|smartwear)/.test(key))
        .map((key) => caches.delete(key)))));
    self.clients.claim();
});

self.addEventListener('fetch', (event) => {
    const url = new URL(event.request.url);
    if (url.origin === self.location.origin && ASSETS.includes(url.pathname + url.search)) {
        event.respondWith(caches.match(event.request).then((cached) => cached || fetch(event.request)));
        return;
    }
    if (event.request.mode === 'navigate') {
        event.respondWith(fetch(event.request).catch(() => caches.match(OFFLINE_URL)));
    }
});
