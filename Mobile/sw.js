/**
 * Curtiss POS Mobile - Service Worker
 * Caches static UI shell assets only for fast loading.
 * Strictly bypasses caching for all API endpoints, financial records, and dynamic routes.
 */

const CACHE_NAME = 'curtiss-mobile-v1.3.7';
const STATIC_ASSETS = [
    './',
    './manifest.json',
    './assets/images/curtisspos-logo.png',
    './assets/css/mobile.css',
    './assets/css/dashboard.css',
    './assets/js/mobile_app.js',
    './assets/js/day_end_pdf.js',
    './assets/js/curtiss_dashboard.js',
    './assets/js/scanner.js',
    './assets/js/pwa_install.js',
    './assets/js/html5-qrcode.min.js',
    './assets/js/lottie.min.js',
    './assets/js/CurtissPOS_animation.json',
    './assets/icons/icon-192x192.png',
    './assets/icons/icon-512x512.png',
    './assets/icons/apple-touch-icon.png',
    './assets/icons/favicon-32x32.png'
];

self.addEventListener('message', (event) => {
    if (!event.data) return;
    if (event.data.type === 'SKIP_WAITING') {
        self.skipWaiting();
    } else if (event.data.type === 'PURGE_CACHES') {
        event.waitUntil(
            caches.keys().then((keys) => Promise.all(keys.map((k) => caches.delete(k))))
        );
    }
});

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE_NAME).then((cache) => {
            return cache.addAll(STATIC_ASSETS).catch((err) => {
                console.warn('[SW] Cache addAll skipped missing asset:', err);
            });
        }).then(() => self.skipWaiting())
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((keys) => {
            return Promise.all(
                keys.map((key) => {
                    if (key !== CACHE_NAME) {
                        return caches.delete(key);
                    }
                })
            );
        }).then(() => self.clients.claim())
    );
});

self.addEventListener('fetch', (event) => {
    const request = event.request;
    const url = new URL(request.url);

    // 1. NEVER cache POST/PUT/DELETE mutations
    if (request.method !== 'GET') {
        return;
    }

    // 2. STRICTLY BYPASS CACHE for all API, dynamic and transactional endpoints
    if (
        url.pathname.includes('mobile_api.php') ||
        url.pathname.includes('dashboard_api.php') ||
        url.pathname.includes('cash_drawer_api.php') ||
        url.pathname.includes('api/') ||
        url.pathname.includes('_api.php') ||
        url.search.includes('action=') ||
        url.search.includes('ajax=') ||
        url.search.includes('logout')
    ) {
        event.respondWith(fetch(request, { cache: 'no-store' }));
        return;
    }

    // 3. Always fetch fresh HTML/PHP navigations with cache: 'no-store' (offline fallback only)
    if (request.mode === 'navigate' || url.pathname.endsWith('.php') || url.pathname.endsWith('/')) {
        event.respondWith(
            fetch(request, { cache: 'no-store' }).catch(() => {
                return caches.match(request).then((cached) => cached || caches.match('./'));
            })
        );
        return;
    }

    // 4. Revalidate static assets on network first (cache: 'no-cache') so code updates reach installed PWAs immediately
    event.respondWith(
        fetch(request, { cache: 'no-cache' })
            .then((response) => {
                if (response && response.status === 200 && response.type === 'basic') {
                    const responseClone = response.clone();
                    caches.open(CACHE_NAME).then((cache) => {
                        const path = url.pathname;
                        if (path.match(/\.(css|js|json|png|jpg|jpeg|svg|woff2?)$/i)) {
                            cache.put(request, responseClone);
                        }
                    });
                }
                return response;
            })
            .catch(() => {
                return caches.match(request).then((cachedResponse) => {
                    if (cachedResponse) {
                        return cachedResponse;
                    }
                    return new Response('Network unavailable', { status: 503, statusText: 'Service Unavailable' });
                });
            })
    );
});

