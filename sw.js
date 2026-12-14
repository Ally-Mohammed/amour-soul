// Minimal service worker: caches static assets, always asks the network for pages and API.
const V = 'as-v8', STATIC = ['assets/css/style.css', 'assets/js/app.js', 'assets/js/modern.js', 'assets/img/logo.svg'];
self.addEventListener('install', e => e.waitUntil(caches.open(V).then(c => c.addAll(STATIC)).then(() => self.skipWaiting())));
self.addEventListener('activate', e => e.waitUntil(caches.keys().then(k => Promise.all(k.filter(x => x !== V).map(x => caches.delete(x)))).then(() => self.clients.claim())));
self.addEventListener('fetch', e => {
  const u = new URL(e.request.url);
  if (e.request.method !== 'GET' || u.origin !== location.origin) return;
  if (/\/assets\//.test(u.pathname)) e.respondWith(caches.match(e.request).then(r => r || fetch(e.request).then(res => { const cp = res.clone(); caches.open(V).then(c => c.put(e.request, cp)); return res; })));
  else if (e.request.mode === 'navigate') e.respondWith(fetch(e.request).catch(() => new Response('<meta name=viewport content="width=device-width"><body style="font-family:system-ui;text-align:center;padding:4rem;color:#781232"><h1>You are offline</h1><p>Amour &amp; Soul needs a connection to bring you new sparks.</p>', { headers: { 'Content-Type': 'text/html' } })));
});
