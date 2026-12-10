/**
 * CurtissPOS - Progressive Web App Service Worker
 * Version: 1.0.0
 * Provides offline caching, network-first dynamic proxy, and instant app installability.
 */

const CACHE_NAME = 'curtisspos-shell-v2';
const STATIC_ASSETS = [
    './manifest.json',
    './assets/css/style.css',
    './assets/css/components.css',
    './assets/css/nav.css',
    './assets/css/curtiss_select.css',
    './assets/js/nav.js',
    './assets/js/curtiss_select.js',
    './assets/js/pwa.js',
    './assets/icons/icon-192x192.png',
    './assets/icons/icon-512x512.png',
    './assets/icons/icon-maskable-192x192.png',
    './assets/icons/icon-maskable-512x512.png',
    './assets/icons/favicon-32x32.png',
    './assets/icons/favicon.png',
    './offline.html'
];

// Install Event: Pre-cache core shell assets
self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE_NAME).then((cache) => {
            return cache.addAll(STATIC_ASSETS).catch((err) => {
                console.warn('[CurtissPOS SW] Pre-caching non-fatal warning:', err);
            });
        }).then(() => self.skipWaiting())
    );
});

// Activate Event: Clean up stale caches and claim clients immediately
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

// Fetch Event: Safe Network-First with strict scheme check
self.addEventListener('fetch', (event) => {
    const request = event.request;
    
    // Only intercept GET requests
    if (request.method !== 'GET') {
        return;
    }

    let url;
    try {
        url = new URL(request.url);
    } catch (e) {
        return;
    }

    // Ignore unsupported schemes (chrome-extension://, moz-extension://, data:, blob:)
    if (url.protocol !== 'http:' && url.protocol !== 'https:') {
        return;
    }

    // Never intercept API endpoints or dynamic action queries - let browser network handle directly
    if (url.pathname.includes('/api/') || url.searchParams.has('action') || url.pathname.endsWith('.php')) {
        return;
    }

    // Static Assets (CSS, JS, Fonts, Images) from same origin -> Cache First / Stale While Revalidate
    if (
        url.origin === self.location.origin &&
        (
            url.pathname.includes('/assets/') ||
            url.pathname.endsWith('.css') ||
            url.pathname.endsWith('.js') ||
            url.pathname.endsWith('.png') ||
            url.pathname.endsWith('.jpg') ||
            url.pathname.endsWith('.jpeg') ||
            url.pathname.endsWith('.svg') ||
            url.pathname.endsWith('.woff2') ||
            url.pathname.endsWith('.json')
        )
    ) {
        event.respondWith(
            caches.match(request).then((cachedResponse) => {
                if (cachedResponse) {
                    // Update cache in background
                    fetch(request).then((networkResponse) => {
                        if (networkResponse && networkResponse.status === 200 && networkResponse.type === 'basic') {
                            const clone = networkResponse.clone();
                            caches.open(CACHE_NAME).then((cache) => cache.put(request, clone));
                        }
                    }).catch(() => {});
                    return cachedResponse;
                }
                return fetch(request).then((networkResponse) => {
                    if (networkResponse && networkResponse.status === 200 && networkResponse.type === 'basic') {
                        const responseClone = networkResponse.clone();
                        caches.open(CACHE_NAME).then((cache) => cache.put(request, responseClone));
                    }
                    return networkResponse;
                }).catch(() => {
                    return new Response('', { status: 408, statusText: 'Request Timeout' });
                });
            })
        );
        return;
    }

    // Navigation requests (HTML pages) -> Network First with guaranteed fallback Response
    if (request.mode === 'navigate' || (request.headers.get('accept') && request.headers.get('accept').includes('text/html'))) {
        event.respondWith(
            fetch(request)
                .then((networkResponse) => {
                    return networkResponse;
                })
                .catch(async () => {
                    try {
                        const cached = await caches.match('./offline.html');
                        if (cached) {
                            return cached;
                        }
                    } catch (e) {}

                    return new Response(
                        '<!DOCTYPE html><html><head><meta charset="UTF-8"><title>Offline - Curtiss POS</title><style>body{font-family:sans-serif;text-align:center;padding:50px;background:#f8fafc;color:#1e293b;}button{margin-top:15px;padding:10px 22px;border-radius:999px;background:#0f172a;color:#fff;border:none;cursor:pointer;font-weight:700;}</style></head><body><h2>Connection Problem</h2><p>Unable to connect to Curtiss POS server. Please check your internet connection.</p><button onclick="window.location.reload()">Retry Connection</button></body></html>',
                        {
                            status: 503,
                            statusText: 'Service Unavailable',
                            headers: { 'Content-Type': 'text/html; charset=utf-8' }
                        }
                    );
                })
        );
    }
});
