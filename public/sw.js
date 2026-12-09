/* ═══════════════════════════════════════════════════════════════════
   SwiftSub service worker — v1
   ─────────────────────────────────────────────────────────────────
   Money-app rules, deliberately conservative:
   • ONLY GET requests are handled. POST/PUT/DELETE (purchases,
     wallet funding, logins, webhooks) always go to the network —
     the worker NEVER intercepts, queues or replays money calls.
   • Page navigations: network-first. A cached copy is only an
     emergency fallback when offline, and the /offline page is the
     last resort — no stale dashboard is ever presented as fresh.
   • Static assets (css/js/images/fonts): stale-while-revalidate.
   • Cross-origin requests: ignored (the app is fully self-hosted).
   Bump VERSION when changing the pre-cached shell to invalidate.
   ═══════════════════════════════════════════════════════════════════ */

const VERSION = 'swiftsub-v1';
const ASSETS_CACHE = VERSION + '-assets';
const PAGES_CACHE = VERSION + '-pages';

const APP_SHELL = [
    // NOTE: cache.addAll is all-or-nothing — every URL here must exist,
    // or the whole service worker fails to install.
    '/',              // (guests: 302 → /login, fetch follows, stores login HTML)
    '/login',
    '/register',
    '/forgot-password',
    '/offline',
    '/terms',
    '/privacy',
    '/manifest.webmanifest',
    '/css/tailwind.css',
    '/css/app.css',
    '/js/app.js',
    '/js/alpine.min.js',
    '/images/logo.jpeg',
    '/images/favicon-64.png',
    '/icons/icon-192.png',
    '/icons/icon-512.png',
    '/icons/maskable-512.png',
    '/icons/apple-touch-icon.png',
];

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(ASSETS_CACHE)
            .then((cache) => cache.addAll(APP_SHELL))
            .then(() => self.skipWaiting())
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys()
            .then((keys) => Promise.all(
                keys
                    .filter((key) => key.startsWith('swiftsub-') && key !== ASSETS_CACHE && key !== PAGES_CACHE)
                    .map((key) => caches.delete(key))
            ))
            .then(() => self.clients.claim())
    );
});

self.addEventListener('fetch', (event) => {
    const { request } = event;

    // Money rail + everything non-GET: hands off, always live.
    if (request.method !== 'GET' || !request.url.startsWith(self.location.origin)) {
        return;
    }

    const url = new URL(request.url);

    // ── Page navigations: network-first, cached copy, then /offline ──
    if (request.mode === 'navigate') {
        event.respondWith(
            fetch(request)
                .then((response) => {
                    const copy = response.clone();
                    caches.open(PAGES_CACHE).then((cache) => cache.put(request, copy)).catch(() => {});
                    return response;
                })
                .catch(() =>
                    caches.match(request).then((cached) =>
                        cached ||
                        caches.match('/offline').then((off) => off || Response.error())
                    )
                )
        );
        return;
    }

    // ── Static assets: stale-while-revalidate ──
    const isStatic =
        url.pathname.startsWith('/css/') ||
        url.pathname.startsWith('/js/') ||
        url.pathname.startsWith('/images/') ||
        url.pathname.startsWith('/icons/') ||
        url.pathname.endsWith('.webmanifest') ||
        /\.(?:css|js|png|jpe?g|svg|webp|woff2?|ico)$/i.test(url.pathname);

    if (isStatic) {
        event.respondWith(
            caches.open(ASSETS_CACHE).then((cache) =>
                cache.match(request).then((cached) => {
                    const network = fetch(request)
                        .then((response) => {
                            if (response && response.ok) {
                                cache.put(request, response.clone()).catch(() => {});
                            }
                            return response;
                        })
                        .catch(() => cached || Response.error());
                    return cached || network;
                })
            )
        );
        return;
    }

    // Everything else (API, webhooks, dynamic HTML): network only.
});
