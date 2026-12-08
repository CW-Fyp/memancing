// Service worker: simpan fail app supaya boleh buka tanpa internet.
// Naikkan VERSI setiap kali fail app berubah.
var VERSI = 'memancing-v3';
var FAIL = ['./', 'index.html', 'style.css', 'app.js', 'data/tempat.json', 'manifest.json',
  'icons/icon.svg', 'icons/icon-192.png', 'icons/icon-512.png'];

self.addEventListener('install', function (e) {
  e.waitUntil(caches.open(VERSI).then(function (c) { return c.addAll(FAIL); }));
  self.skipWaiting();
});

self.addEventListener('activate', function (e) {
  e.waitUntil(caches.keys().then(function (keys) {
    return Promise.all(keys.filter(function (k) { return k !== VERSI; })
      .map(function (k) { return caches.delete(k); }));
  }));
  self.clients.claim();
});

// Rangkaian dahulu, jika gagal guna cache (supaya kemas kini cepat sampai)
self.addEventListener('fetch', function (e) {
  var u = new URL(e.request.url);
  if (e.request.method !== 'GET' || u.origin !== location.origin || u.pathname.indexOf('/api/') !== -1) return;
  e.respondWith(
    fetch(e.request).then(function (res) {
      var salinan = res.clone();
      caches.open(VERSI).then(function (c) { c.put(e.request, salinan); });
      return res;
    }).catch(function () {
      return caches.match(e.request, { ignoreSearch: true });
    })
  );
});
