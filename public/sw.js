// NOVA service worker: cache the app shell, serve pages network-first with an offline fallback.
const VERSION = 'nova-v1';
const SHELL = ['/css/app.css', '/js/app.js', '/vendor/chart.umd.min.js', '/icons/icon.svg', '/offline', '/manifest.webmanifest'];

self.addEventListener('install', (event) => {
  event.waitUntil(caches.open(VERSION).then((c) => c.addAll(SHELL)).then(() => self.skipWaiting()));
});

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys().then((keys) => Promise.all(keys.filter((k) => k !== VERSION).map((k) => caches.delete(k))))
      .then(() => self.clients.claim()),
  );
});

self.addEventListener('fetch', (event) => {
  const req = event.request;
  if (req.method !== 'GET' || new URL(req.url).origin !== location.origin) return;

  if (req.mode === 'navigate') {
    // Pages: try the network, keep a copy, fall back to the cached copy or the offline page.
    event.respondWith(
      fetch(req).then((res) => {
        const copy = res.clone();
        if (res.ok) caches.open(VERSION).then((c) => c.put(req, copy));
        return res;
      }).catch(async () => (await caches.match(req)) || caches.match('/offline')),
    );
    return;
  }
  // Static assets: cache first.
  event.respondWith(caches.match(req).then((hit) => hit || fetch(req)));
});
