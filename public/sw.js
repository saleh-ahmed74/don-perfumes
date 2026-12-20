const CACHE_NAME = 'don-public-shell-v1';

self.addEventListener('install', (event) => {
    event.waitUntil(self.skipWaiting());
});

self.addEventListener('activate', (event) => {
    event.waitUntil((async () => {
        const names = await caches.keys();
        await Promise.all(names.filter((name) => name.startsWith('don-public-shell-') && name !== CACHE_NAME).map((name) => caches.delete(name)));
        await self.clients.claim();
    })());
});

self.addEventListener('fetch', (event) => {
    const request = event.request;
    const url = new URL(request.url);
    if (request.method !== 'GET' || url.origin !== self.location.origin) return;

    if (request.mode === 'navigate') {
        event.respondWith(fetch(request).catch(() => {
            const offline = self.navigator.onLine === false;
            return new Response(offline ? '<!doctype html><html lang="ar" dir="rtl"><meta charset="utf-8"><title>غير متصل</title><body><main><h1>أنت غير متصل بالإنترنت</h1><p>تحقق من الاتصال ثم أعد المحاولة.</p></main></body></html>' : '<!doctype html><html lang="ar" dir="rtl"><meta charset="utf-8"><title>تعذر الاتصال بالخادم</title><body><main><h1>تعذر الاتصال بالخادم</h1><p>الخادم لم يستجب. حاول مرة أخرى بعد قليل.</p></main></body></html>', {
                status: 503,
                headers: { 'Content-Type': 'text/html; charset=utf-8', 'Cache-Control': 'no-store' },
            });
        }));
        return;
    }

    const isPublicAsset = url.pathname.startsWith('/build/') || url.pathname === '/favicon.ico';
    if (!isPublicAsset) return;

    event.respondWith((async () => {
        const cache = await caches.open(CACHE_NAME);
        const cached = await cache.match(request);
        if (cached) return cached;
        const response = await fetch(request);
        if (response.ok && response.type === 'basic') await cache.put(request, response.clone());
        return response;
    })());
});
