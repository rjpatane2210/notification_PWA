/**
 * Service Worker (sw.js)
 * Listens for push events, shows native notifications, and handles click navigation.
 */

// Cache name definition
const CACHE_NAME = 'pwa-notification-v1';
const ASSETS_TO_CACHE = [
    'index.php',
    'register.php',
    'install.php',
    'css/style.css',
    'js/app.js',
    'manifest.json',
    'assets/icon-192.png',
    'assets/icon-512.png',
    'assets/badge.png'
];

// Install Service Worker and cache essential shell resources
self.addEventListener('install', function(event) {
    event.waitUntil(
        caches.open(CACHE_NAME).then(function(cache) {
            // Note: Since index.php/register.php are PHP files, we use network-first strategy.
            // We can pre-cache static assets.
            return cache.addAll([
                'css/style.css',
                'js/app.js',
                'manifest.json',
                'assets/icon-192.png',
                'assets/icon-512.png',
                'assets/badge.png'
            ]);
        }).then(function() {
            return self.skipWaiting();
        })
    );
});

// Activate Service Worker and clean up old caches
self.addEventListener('activate', function(event) {
    event.waitUntil(
        caches.keys().then(function(cacheNames) {
            return Promise.all(
                cacheNames.map(function(cache) {
                    if (cache !== CACHE_NAME) {
                        return caches.delete(cache);
                    }
                })
            );
        }).then(function() {
            return self.clients.claim();
        })
    );
});

// Fetch handler - network first with cache fallback
self.addEventListener('fetch', function(event) {
    // Only intercept local GET requests, bypass API endpoints and admin routes
    if (event.request.method !== 'GET' || event.request.url.includes('/api/') || event.request.url.includes('/admin/')) {
        return;
    }
    
    event.respondWith(
        fetch(event.request)
            .then(function(response) {
                // If it is a successful response, clone and update the cache for static files
                if (response && response.status === 200 && response.type === 'basic') {
                    const responseClone = response.clone();
                    caches.open(CACHE_NAME).then(function(cache) {
                        cache.put(event.request, responseClone);
                    });
                }
                return response;
            })
            .catch(function() {
                // Fallback to cache if network is down
                return caches.match(event.request);
            })
    );
});

// Push Event: Triggers when the browser receives a web push notification from the server
self.addEventListener('push', function(event) {
    console.log('[Service Worker] Push Received.');
    
    let title = 'New Notification';
    let options = {
        body: 'You have a new update.',
        icon: 'assets/icon-192.png',
        badge: 'assets/badge.png',
        data: {
            url: 'index.php'
        }
    };
    
    if (event.data) {
        try {
            const data = event.data.json();
            title = data.title || title;
            options.body = data.body || options.body;
            options.icon = data.icon || options.icon;
            options.badge = data.badge || options.badge;
            if (data.data) {
                options.data = Object.assign(options.data, data.data);
            }
        } catch (e) {
            // Fallback to text payload if not JSON
            options.body = event.data.text();
        }
    }
    
    event.waitUntil(
        self.registration.showNotification(title, options)
    );
});

// Notification Click Event: Focus or open the PWA when notification is clicked
self.addEventListener('notificationclick', function(event) {
    console.log('[Service Worker] Notification click Received.');
    
    event.notification.close(); // Close the notification popup
    
    // 1. Resolve and normalize the target URL to match the service worker's origin
    let targetUrl = new URL('index.php', self.location.origin).href;
    if (event.notification.data && event.notification.data.url) {
        try {
            const parsedUrl = new URL(event.notification.data.url);
            // Replace the payload origin with the active service worker origin (fixes localhost vs IP network mismatch)
            targetUrl = new URL(parsedUrl.pathname + parsedUrl.search + parsedUrl.hash, self.location.origin).href;
        } catch (e) {
            targetUrl = new URL(event.notification.data.url, self.location.origin).href;
        }
    }
    
    event.waitUntil(
        clients.matchAll({
            type: 'window',
            includeUncontrolled: true
        }).then(function(windowClients) {
            // 2. Normalize and check if a PWA window is already open
            for (let i = 0; i < windowClients.length; i++) {
                let client = windowClients[i];
                try {
                    let clientUrlObj = new URL(client.url);
                    let targetUrlObj = new URL(targetUrl);
                    
                    let clientPath = clientUrlObj.pathname.replace(/\/index\.php$/, '/').replace(/\/$/, '');
                    let targetPath = targetUrlObj.pathname.replace(/\/index\.php$/, '/').replace(/\/$/, '');
                    
                    if (clientPath === targetPath && 'focus' in client) {
                        return client.focus();
                    }
                } catch (err) {
                    // Fallback comparison if URL parsing fails
                    if (client.url.includes(targetUrl) && 'focus' in client) {
                        return client.focus();
                    }
                }
            }
            
            // 3. If no window is open, open a new window in the PWA scope
            if (clients.openWindow) {
                return clients.openWindow(targetUrl);
            }
        })
    );
});
