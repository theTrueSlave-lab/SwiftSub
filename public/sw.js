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

const VERSION = 'swiftsub-v3';
const ASSETS_CACHE = VERSION + '-assets';
const PAGES_CACHE = VERSION + '-pages';

// PUBLIC pages only may ever be stored in PAGES_CACHE. Authenticated
// pages (dashboard, wallet, transactions, admin…) are network-only so a
// shared device can never serve a logged-out user's private pages.
const PUBLIC_PAGES = ['/', '/login', '/register', '/forgot-password', '/terms', '/privacy', '/offline'];

const APP_SHELL = [
    // NOTE: cache.addAll is all-or-nothing — every URL here must exist, or
    // the whole service worker fails to install.
    // No HTML app pages beyond the offline shell; Vite hashed assets are
    // runtime-cached from /build/ (their names change every deploy).
    '/offline',
    '/manifest.webmanifest',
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

    // ── Page navigations: network-first. ONLY public pages are cached;
    //    authenticated pages always come from the network (or /offline). ──
    if (request.mode === 'navigate') {
        const isPublicPage = PUBLIC_PAGES.includes(url.pathname);

        event.respondWith(
            fetch(request)
                .then((response) => {
                    if (isPublicPage && response.ok) {
                        const copy = response.clone();
                        caches.open(PAGES_CACHE).then((cache) => cache.put(request, copy)).catch(() => {});
                    }
                    return response;
                })
                .catch(() =>
                    (isPublicPage ? caches.match(request) : Promise.resolve(undefined))
                        .then((cached) =>
                            cached ||
                            caches.match('/offline').then((off) => off || Response.error())
                        )
                )
        );
        return;
    }

    // ── Static assets: stale-while-revalidate ──
    const isStatic =
        url.pathname.startsWith('/build/') ||   // hashed Vite assets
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

// ── Logout privacy hook: purge every SwiftSub cache ─────────────────
// Posted by resources/js/app.js when a form with [data-clear-caches] is
// submitted, so a shared device keeps no pages after logout.
self.addEventListener('message', (event) => {
    if (event.data !== 'clear-caches') return;

    event.waitUntil(
        caches.keys()
            .then((keys) => Promise.all(
                keys.filter((key) => key.startsWith('swiftsub-')).map((key) => caches.delete(key))
            ))
    );
});
