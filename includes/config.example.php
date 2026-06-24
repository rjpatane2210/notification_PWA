<?php
/**
 * Application Configuration Template
 * Copy this file to config.php and fill in your details, or run setup.php to automate it.
 */

// Enable error reporting for debugging (Disable in production)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Security session settings
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_only_cookies', 1);
    ini_set('session.cookie_samesite', 'Lax');
    // If running on HTTPS, set secure cookie
    if (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') {
        ini_set('session.cookie_secure', 1);
    }
    session_start();
}

// Database Credentials
define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_USER', 'root');
define('DB_PASS', 'root'); // Enter your local database password here
define('DB_NAME', 'notification');

// Application URL configuration (automatically detected)
$protocol = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? 'https://' : 'http://';
$host = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'localhost';
define('SITE_URL', $protocol . $host . '/Notification');

// VAPID Keys for Web Push Notifications (Run setup.php to auto-generate these)
define('VAPID_PUBLIC_KEY', '%%VAPID_PUBLIC_KEY%%');
define('VAPID_PRIVATE_KEY', '%%VAPID_PRIVATE_KEY%%');
define('VAPID_SUBJECT', 'mailto:pwa-notifications@gmail.com');
