/*
 * Service worker de GAPI.
 * Estrategia conservadora para una app dinámica con sesión y CSRF:
 *  - Solo se cachean recursos ESTÁTICOS (css, js, imágenes, fuentes).
 *  - Las páginas HTML y todo lo dinámico van SIEMPRE a la red (nunca se
 *    sirve una página autenticada desde caché).
 *  - Las peticiones POST (login, formularios con CSRF) nunca se tocan.
 *
 * Para forzar una actualización del service worker en los clientes,
 * incrementá el número de versión de CACHE (v1 -> v2 ...).
 */
const CACHE = 'gapi-static-v2';
const ASSETS = [
    '/css/gapi.css',
    '/js/gapi.js',
    '/img/Logo.png',
    '/img/pwa/icon-192.png',
    '/img/pwa/icon-512.png',
    '/img/pwa/apple-touch-icon.png'
];

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE).then((cache) => cache.addAll(ASSETS)).catch(() => {})
    );
    self.skipWaiting();
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys()
            .then((keys) => Promise.all(
                keys.filter((k) => k !== CACHE).map((k) => caches.delete(k))
            ))
            .then(() => self.clients.claim())
    );
});

self.addEventListener('fetch', (event) => {
    const req = event.request;

    // Nunca interferir con métodos no-GET (POST de login, CSRF, etc.)
    if (req.method !== 'GET') return;

    const url = new URL(req.url);

    // Solo mismo origen
    if (url.origin !== self.location.origin) return;

    // Solo recursos estáticos; lo dinámico siempre a la red.
    if (/\.(?:css|js|png|jpe?g|svg|webp|gif|ico|woff2?|ttf)$/i.test(url.pathname)) {
        event.respondWith(
            caches.open(CACHE).then(async (cache) => {
                const cached = await cache.match(req);
                const fromNetwork = fetch(req)
                    .then((res) => {
                        if (res && res.status === 200) cache.put(req, res.clone());
                        return res;
                    })
                    .catch(() => cached);
                // stale-while-revalidate: responde ya con la caché si existe,
                // y actualiza en segundo plano.
                return cached || fromNetwork;
            })
        );
    }
    // El resto (HTML, /aplazados, /registros, APIs JSON…) usa la red normal.
});
