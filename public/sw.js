// Old versions cached authenticated CRM responses across sign-ins. Retire
// those caches and let the browser handle requests without a cache fallback.
self.addEventListener('install', event => event.waitUntil(self.skipWaiting()));
self.addEventListener('activate', event => {
    event.waitUntil((async () => {
        const keys = await caches.keys();
        await Promise.all(keys.filter(key => /^cple-v\d+$/.test(key)).map(key => caches.delete(key)));
        await self.clients.claim();
    })());
});
