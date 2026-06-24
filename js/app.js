/**
 * Frontend PWA & Web Push Subscription Logic
 * Vanilla JavaScript
 */

document.addEventListener('DOMContentLoaded', () => {
    initPWA();
});

// Helper function to convert VAPID public key in Base64Url format to Uint8Array
function urlBase64ToUint8Array(base64String) {
    const padding = '='.repeat((4 - base64String.length % 4) % 4);
    const base64 = (base64String + padding)
        .replace(/\-/g, '+')
        .replace(/_/g, '/');

    const rawData = window.atob(base64);
    const outputArray = new Uint8Array(rawData.length);

    for (let i = 0; i < rawData.length; ++i) {
        outputArray[i] = rawData.charCodeAt(i);
    }
    return outputArray;
}

// Main PWA Init Function
function initPWA() {
    // 1. Register Service Worker
    if ('serviceWorker' in navigator && 'PushManager' in window) {
        navigator.serviceWorker.register('sw.js')
            .then(reg => {
                console.log('Service Worker registered successfully:', reg);
                checkInstallationAndSubscriptionState();
            })
            .catch(err => {
                console.error('Service Worker registration failed:', err);
            });
    } else {
        console.warn('Push Notifications are not supported in this browser.');
        const statusEl = document.getElementById('subscription-status');
        if (statusEl) {
            statusEl.innerHTML = '<div class="alert alert-error">Web Push notifications are not supported by this browser.</div>';
        }
    }
}

// Detect Installation Status and Manage Permission/Subscription Prompt Flow
function checkInstallationAndSubscriptionState() {
    // Detect if running in standalone display mode (installed PWA)
    const isStandalone = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
    
    const pwaStatusEl = document.getElementById('pwa-status-text');
    const installBannerEl = document.getElementById('install-banner');
    const mainSectionEl = document.getElementById('main-pwa-section');
    
    if (isStandalone) {
        if (pwaStatusEl) pwaStatusEl.innerHTML = '<span class="status-badge status-active">PWA Installed</span>';
        if (installBannerEl) installBannerEl.style.display = 'none';
        if (mainSectionEl) mainSectionEl.style.display = 'block';
        
        // App is installed! Prompt notifications only in standalone mode.
        handleNotificationPermissionPrompt();
    } else {
        if (pwaStatusEl) pwaStatusEl.innerHTML = '<span class="status-badge status-inactive">Running in Web Browser</span>';
        if (installBannerEl) installBannerEl.style.display = 'block';
        if (mainSectionEl) mainSectionEl.style.display = 'none';
        console.log('App is not running in standalone PWA mode. Hiding notification prompt.');
    }
}

// Prompt Notification Permission Modal if appropriate
function handleNotificationPermissionPrompt() {
    if (Notification.permission === 'default') {
        // Show custom modal overlay
        const modal = document.getElementById('notification-modal');
        if (modal) {
            modal.classList.add('active');
        }
    } else if (Notification.permission === 'granted') {
        // Automatically verify/sync push subscription with the backend
        syncPushSubscription();
    } else if (Notification.permission === 'denied') {
        showStatusMessage('Notifications are disabled in your browser settings. Please enable them to receive updates.', 'error');
    }
}

// Bind Modal Action Buttons
function setupModalListeners() {
    const modal = document.getElementById('notification-modal');
    const btnAccept = document.getElementById('modal-accept');
    const btnDecline = document.getElementById('modal-decline');
    
    if (btnAccept) {
        btnAccept.addEventListener('click', () => {
            if (modal) modal.classList.remove('active');
            requestNotificationPermission();
        });
    }
    
    if (btnDecline) {
        btnDecline.addEventListener('click', () => {
            if (modal) modal.classList.remove('active');
            showStatusMessage('Notification permission was declined.', 'info');
        });
    }
}

// Trigger browser permission request
function requestNotificationPermission() {
    Notification.requestPermission().then(permission => {
        if (permission === 'granted') {
            console.log('Notification permission granted.');
            subscribeToPushNotifications();
        } else {
            console.warn('Notification permission denied or dismissed.');
            showStatusMessage('Notification permission denied. You can enable them later in browser settings.', 'error');
        }
    });
}

// Create push subscription on the browser
function subscribeToPushNotifications() {
    if (typeof VAPID_PUBLIC_KEY === 'undefined' || !VAPID_PUBLIC_KEY || VAPID_PUBLIC_KEY.includes('%%VAPID')) {
        showStatusMessage('VAPID public key is missing or not configured on the server. Please run setup.php.', 'error');
        return;
    }
    
    showStatusMessage('Subscribing to Push Service...', 'info');
    
    navigator.serviceWorker.ready.then(reg => {
        const subscribeOptions = {
            userVisibleOnly: true,
            applicationServerKey: urlBase64ToUint8Array(VAPID_PUBLIC_KEY)
        };
        
        return reg.pushManager.subscribe(subscribeOptions)
            .catch(err => {
                console.warn('Subscription failed, attempting to unsubscribe existing mismatching subscription and retry...', err);
                // If it fails (common when VAPID keys are rotated on the server), unsubscribe old subscription and retry
                return reg.pushManager.getSubscription().then(sub => {
                    if (sub) {
                        return sub.unsubscribe().then(unsubscribed => {
                            if (unsubscribed) {
                                console.log('Successfully unsubscribed from old VAPID subscription. Retrying...');
                                return reg.pushManager.subscribe(subscribeOptions);
                            }
                            throw err;
                        });
                    }
                    throw err; // Re-throw original error if no active subscription was found
                });
            });
    })
    .then(subscription => {
        console.log('Successfully subscribed to push service:', subscription);
        return saveSubscriptionOnServer(subscription);
    })
    .catch(err => {
        console.error('Failed to subscribe the user to push service:', err);
        showStatusMessage('Failed to subscribe: ' + err.message, 'error');
    });
}

// Synchronize/verify existing push subscription on startup
function syncPushSubscription() {
    navigator.serviceWorker.ready.then(reg => {
        return reg.pushManager.getSubscription();
    })
    .then(subscription => {
        if (subscription) {
            // Already have subscription, update/sync it with server
            saveSubscriptionOnServer(subscription);
        } else {
            // Permission was granted, but no active subscription found. Let's subscribe.
            subscribeToPushNotifications();
        }
    })
    .catch(err => {
        console.error('Error checking push subscription status:', err);
    });
}

// Send push subscription endpoints and keys to API
function saveSubscriptionOnServer(subscription) {
    const key = subscription.getKey ? subscription.getKey('p256dh') : null;
    const token = subscription.getKey ? subscription.getKey('auth') : null;
    
    // Convert array buffers to base64url strings
    const p256dh = key ? btoa(String.fromCharCode.apply(null, new Uint8Array(key)))
        .replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '') : null;
        
    const auth = token ? btoa(String.fromCharCode.apply(null, new Uint8Array(token)))
        .replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '') : null;
        
    const subscriptionData = {
        endpoint: subscription.endpoint,
        p256dh: p256dh,
        auth: auth
    };
    
    return fetch('api/save-subscription.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify(subscriptionData)
    })
    .then(response => response.json())
    .then(res => {
        if (res.success) {
            console.log('Subscription saved on server successfully.');
            showStatusMessage('Push Notifications enabled successfully!', 'success');
            
            // Dispatch UI updates if element exists
            const stateText = document.getElementById('subscription-state-text');
            if (stateText) {
                stateText.innerHTML = '<span class="status-badge status-active">Active</span>';
            }
        } else {
            console.error('Server failed to save subscription:', res.message);
            showStatusMessage('Failed to sync subscription: ' + res.message, 'error');
        }
    })
    .catch(err => {
        console.error('Error saving subscription on server:', err);
        showStatusMessage('Failed to communicate with server: ' + err.message, 'error');
    });
}

// Helper to show alert status messages
function showStatusMessage(message, type) {
    const statusEl = document.getElementById('subscription-status');
    if (!statusEl) return;
    
    let alertClass = 'alert-info';
    if (type === 'success') alertClass = 'alert-success';
    if (type === 'error') alertClass = 'alert-error';
    
    statusEl.innerHTML = `<div class="alert ${alertClass}">${message}</div>`;
}

// Bind modal triggers on load
window.addEventListener('load', () => {
    setupModalListeners();
});
