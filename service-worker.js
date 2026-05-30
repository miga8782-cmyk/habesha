/* ============================================================
   Habesha Jobs – PWA Service Worker
   Caches app shell for offline support
   ============================================================ */

const CACHE_NAME   = 'habesha-jobs-v2';
const SHELL_ASSETS = [
  '/',
  '/assets/css/styles.css',
  '/assets/js/theme.js',
  '/assets/js/app.js',
  '/assets/images/logo.svg',
  '/offline.html',
];

self.addEventListener('install', event => {
  event.waitUntil(
    caches.open(CACHE_NAME)
      .then(cache => cache.addAll(SHELL_ASSETS))
      .then(() => self.skipWaiting())
  );
});

self.addEventListener('activate', event => {
  event.waitUntil(
    caches.keys().then(keys =>
      Promise.all(keys.filter(k => k !== CACHE_NAME).map(k => caches.delete(k)))
    ).then(() => self.clients.claim())
  );
});

self.addEventListener('fetch', event => {
  if (event.request.method !== 'GET') return;
  const url = new URL(event.request.url);
  // Cache CSS/JS/images; network-first for HTML
  if (url.pathname.startsWith('/assets/')) {
    event.respondWith(
      caches.match(event.request).then(cached => cached || fetch(event.request))
    );
    return;
  }
  event.respondWith(
    fetch(event.request)
      .catch(() => caches.match('/offline.html'))
  );
});
