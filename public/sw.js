/*
 * Dedy Jaya Farm — minimal dashboard service worker (scope /dashboard).
 * - Hashed build assets (/build/*) and icons: cache-first (immutable).
 * - Dashboard page navigations: network only; when offline show /offline.html.
 * - NEVER caches /api, /sanctum, HTML pages or any non-GET request (auth data stays fresh & private).
 */
const VERSION = 'djf-v1';
const ASSET_CACHE = `${VERSION}-assets`;
const OFFLINE_URL = '/offline.html';
const PRECACHE = [OFFLINE_URL, '/icons/icon.svg', '/icons/icon-192.png'];
const MAX_ASSETS = 80;

self.addEventListener('install', (event) => {
    event.waitUntil(caches.open(ASSET_CACHE).then((cache) => cache.addAll(PRECACHE)).then(() => self.skipWaiting()));
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches
            .keys()
            .then((keys) => Promise.all(keys.filter((key) => !key.startsWith(VERSION)).map((key) => caches.delete(key))))
            .then(() => self.clients.claim()),
    );
});

async function trimCache() {
    const cache = await caches.open(ASSET_CACHE);
    const keys = await cache.keys();

    for (let index = 0; index < keys.length - MAX_ASSETS; index++) {
        if (!PRECACHE.includes(new URL(keys[index].url).pathname)) {
            await cache.delete(keys[index]);
        }
    }
}

async function cacheFirst(request) {
    const cached = await caches.match(request);

    if (cached) {
        return cached;
    }

    const response = await fetch(request);

    if (response.ok && response.type === 'basic') {
        const cache = await caches.open(ASSET_CACHE);
        await cache.put(request, response.clone());
        trimCache();
    }

    return response;
}

self.addEventListener('fetch', (event) => {
    const { request } = event;

    if (request.method !== 'GET') {
        return;
    }

    const url = new URL(request.url);

    if (url.origin !== self.location.origin) {
        return;
    }

    if (url.pathname.startsWith('/api') || url.pathname.startsWith('/sanctum')) {
        return;
    }

    if (url.pathname.startsWith('/build/') || url.pathname.startsWith('/icons/')) {
        event.respondWith(cacheFirst(request));

        return;
    }

    if (request.mode === 'navigate' && url.pathname.startsWith('/dashboard')) {
        event.respondWith(fetch(request).catch(() => caches.match(OFFLINE_URL)));
    }
});
