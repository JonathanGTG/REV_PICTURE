/*
 * REVPICTURES Lightweight Service Worker (Browser-Only Progressive Web)
 * - Network-First untuk navigasi HTML (stok, harga, transaksi selalu real-time)
 * - Stale-While-Revalidate untuk aset statis (gambar, CSS, JS, font)
 * - Fallback halaman /offline.html saat koneksi terputus
 * - Tidak pernah men-cache request mutasi (POST/PUT/DELETE) atau endpoint sensitif
 */

const CACHE_NAME = 'revpictures-static-v1';
const OFFLINE_URL = '/offline.html';

const STATIC_EXT_REGEX = /\.(?:png|jpe?g|webp|gif|svg|ico|css|js|woff2?|ttf)$/i;
const NO_CACHE_PREFIXES = [
    '/login',
    '/register',
    '/logout',
    '/keranjang',
    '/checkout',
    '/pesanan',
    '/profil',
    '/admin',
    '/crew',
    '/owner',
];

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE_NAME).then((cache) => cache.add(new Request(OFFLINE_URL, { cache: 'reload' })))
    );
    self.skipWaiting();
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((keys) =>
            Promise.all(
                keys
                    .filter((key) => key !== CACHE_NAME)
                    .map((key) => caches.delete(key))
            )
        )
    );
    self.clients.claim();
});

self.addEventListener('fetch', (event) => {
    const { request } = event;

    // Hanya tangani GET
    if (request.method !== 'GET') {
        return;
    }

    const url = new URL(request.url);

    // 1. Navigasi halaman (HTML): selalu Network-First agar data stok & sesi akurat
    if (request.mode === 'navigate') {
        event.respondWith(
            fetch(request).catch(async () => {
                const cachedOffline = await caches.match(OFFLINE_URL);
                return cachedOffline || new Response('Koneksi internet terputus.', {
                    status: 503,
                    headers: { 'Content-Type': 'text/plain; charset=utf-8' },
                });
            })
        );
        return;
    }

    // Jangan cache rute dinamis/sensitif atau cek ketersediaan real-time
    if (
        url.origin === self.location.origin &&
        (NO_CACHE_PREFIXES.some((prefix) => url.pathname.startsWith(prefix)) ||
            url.pathname.endsWith('/ketersediaan'))
    ) {
        return;
    }

    // 2. Aset statis same-origin: Stale-While-Revalidate untuk loading lebih cepat
    if (url.origin === self.location.origin && STATIC_EXT_REGEX.test(url.pathname)) {
        event.respondWith(
            caches.open(CACHE_NAME).then(async (cache) => {
                const cached = await cache.match(request);
                const networkFetch = fetch(request)
                    .then((response) => {
                        if (response && response.ok && response.type === 'basic') {
                            cache.put(request, response.clone());
                        }
                        return response;
                    })
                    .catch(() => cached);

                return cached || networkFetch;
            })
        );
    }
});
