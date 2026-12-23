/* Service worker Ekié-e : coque hors-ligne + cache des ressources statiques. Les pages privées ne sont jamais mises en cache. */
const V = 'ekiee-v8';
const BASE = new URL(self.registration.scope).pathname;
const SHELL = [BASE + 'offline', BASE + 'assets/css/app.css', BASE + 'assets/css/rtl.css', BASE + 'assets/js/sound.js', BASE + 'assets/js/emoji.js', BASE + 'assets/js/app.js', BASE + 'assets/js/extra.js', BASE + 'assets/img/logo-t.png', BASE + 'assets/img/icon-192.png'];
self.addEventListener('install', e => { e.waitUntil(caches.open(V).then(c => Promise.all(SHELL.map(u => c.add(u).catch(() => null)))).then(() => self.skipWaiting())); });
self.addEventListener('activate', e => { e.waitUntil(caches.keys().then(k => Promise.all(k.filter(x => x !== V).map(x => caches.delete(x)))).then(() => self.clients.claim())); });
self.addEventListener('fetch', e => {
  const r = e.request, u = new URL(r.url);
  if (r.method !== 'GET' || u.origin !== location.origin) return;
  if (r.mode === 'navigate') {
    e.respondWith(fetch(r).catch(() => caches.match(BASE + 'offline')));
    return;
  }
  if (u.pathname.startsWith(BASE + 'assets/') || u.pathname.startsWith(BASE + 'uploads/')) {
    e.respondWith(caches.match(r).then(hit => {
      const net = fetch(r).then(res => { if (res.ok) { const copy = res.clone(); caches.open(V).then(c => c.put(r, copy)); } return res; }).catch(() => hit);
      return hit || net;
    }));
  }
});

/* Notifications push : le téléphone sonne et vibre, même application fermée.
   Si une page Ekié-e est déjà à l'écran, elle affiche elle-même la notification (toast + son + vibration). */
self.addEventListener('push', e => {
  let d = {};
  try { d = e.data ? e.data.json() : {}; } catch (err) { d = { t: e.data ? e.data.text() : '' }; }
  e.waitUntil(self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then(list => {
    const shown = list.find(c => c.visibilityState === 'visible');
    list.forEach(c => c.postMessage({ ek: 'push' }));
    if (shown) return null;
    return self.registration.showNotification(d.t || 'Ekié-e', {
      body: d.b || '', icon: BASE + 'assets/img/icon-192.png', badge: BASE + 'assets/img/icon-192.png',
      tag: d.tag || 'ek', renotify: true, silent: false, requireInteraction: !!d.sec,
      vibrate: d.sec ? [250, 100, 250, 100, 250] : [200, 100, 200, 100, 300],
      data: { url: d.u || BASE + 'notifications' }
    });
  }));
});
self.addEventListener('notificationclick', e => {
  e.notification.close();
  const url = (e.notification.data && e.notification.data.url) || BASE;
  e.waitUntil(self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then(list => {
    const c = list.find(w => new URL(w.url).origin === location.origin);
    if (c) return c.focus().then(w => (w && 'navigate' in w ? w.navigate(url) : null)).catch(() => self.clients.openWindow(url));
    return self.clients.openWindow(url);
  }));
});
