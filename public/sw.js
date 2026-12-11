/* Service worker — Bibliothèque ENSPD
 * - Coque de l'application (CSS/JS/icônes) mise en cache pour un chargement rapide sur faible débit.
 * - Documents téléchargés « hors ligne » : servis depuis le cache « enspd-docs » (cache-first).
 * - Pages HTML : réseau d'abord ; hors connexion → page /hors-ligne. Les pages connectées ne sont
 *   volontairement PAS mises en cache (données personnelles sur appareils partagés).
 */
var SHELL = 'enspd-shell-v1';
var DOCS = 'enspd-docs';
var SHELL_URLS = ['/hors-ligne.html', '/css/biblio.css', '/js/biblio.js', '/manifest.webmanifest', '/icons/icon-192.png'];

self.addEventListener('install', function (e) {
  e.waitUntil(
    caches.open(SHELL).then(function (c) {
      return Promise.all(SHELL_URLS.map(function (u) { return c.add(u).catch(function () {}); }));
    }).then(function () { return self.skipWaiting(); })
  );
});

self.addEventListener('activate', function (e) {
  e.waitUntil(
    caches.keys().then(function (keys) {
      return Promise.all(keys.filter(function (k) { return k !== SHELL && k !== DOCS; }).map(function (k) { return caches.delete(k); }));
    }).then(function () { return self.clients.claim(); })
  );
});

self.addEventListener('fetch', function (e) {
  var req = e.request;
  if (req.method !== 'GET' || req.cache === 'no-store') { return; }
  var url = new URL(req.url);

  // Documents enregistrés pour la lecture hors ligne
  if (url.origin === location.origin && /^\/documents\/\d+\/fichier/.test(url.pathname)) {
    e.respondWith(
      caches.open(DOCS).then(function (c) { return c.match(url.pathname); }).then(function (hit) { return hit || fetch(req); })
    );
    return;
  }

  // Pages HTML : réseau d'abord, repli sur /hors-ligne
  if (req.mode === 'navigate') {
    e.respondWith(
      fetch(req).catch(function () { return caches.match('/hors-ligne.html'); })
    );
    return;
  }

  // Ressources statiques (locales et CDN Bootstrap/Chart.js) : cache d'abord, mise à jour en arrière-plan
  var isStatic = /\.(css|js|png|jpg|svg|webmanifest|woff2?)$/.test(url.pathname);
  var isCdn = url.hostname === 'cdn.jsdelivr.net';
  if (isStatic || isCdn) {
    e.respondWith(
      caches.open(SHELL).then(function (c) {
        return c.match(req).then(function (hit) {
          var net = fetch(req).then(function (res) {
            if (res && (res.ok || res.type === 'opaque')) { c.put(req, res.clone()); }
            return res;
          }).catch(function () { return hit; });
          return hit || net;
        });
      })
    );
  }
});
