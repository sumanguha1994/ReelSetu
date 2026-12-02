const CACHE = 'reelsetu-v32';
const ASSETS = [
  '/reelsetu-asset/manifest.json',
  '/reelsetu-asset/assets/style.css',
  '/reelsetu-asset/assets/studio.css',
  '/reelsetu-asset/assets/app.js',
  '/reelsetu-asset/assets/icon.svg'
];

self.addEventListener('install', event => {
  event.waitUntil(
    caches.open(CACHE).then(c => c.addAll(ASSETS)).catch(() => {})
  );
  self.skipWaiting();
});

self.addEventListener('activate', event => {
  event.waitUntil(
    caches.keys().then(keys =>
      Promise.all(keys.filter(k => k !== CACHE).map(k => caches.delete(k)))
    )
  );
  self.clients.claim();
});

self.addEventListener('fetch', event => {
  const req = event.request;
  if (req.method !== 'GET') return;

  const url = new URL(req.url);
  if (url.origin !== self.location.origin) return;

  // Only cache app shell assets, never cache HTML pages (login/dashboard)
  if (url.pathname.startsWith('/reelsetu-asset/')) {
    event.respondWith(
      caches.match(req).then(cached => cached || fetch(req).then(res => {
        if (res.ok) {
          const copy = res.clone();
          caches.open(CACHE).then(c => c.put(req, copy));
        }
        return res;
      }).catch(() => cached))
    );
  }
});
