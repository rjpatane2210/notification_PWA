# PWA Web Push Notification System

A simple, production-ready Progressive Web App (PWA) with background Web Push Notification capabilities. Built from scratch using native **PHP, MySQL, HTML, CSS, and Vanilla JavaScript**, it uses standard VAPID key signing and handles push events even when the PWA is minimized or closed.

---

## 🚀 Key Features

* **Progressive Web App (PWA):** Installs natively on Android, iOS, and Desktop. Runs in a standalone window with a custom launcher icon.
* **Web Push Notifications:** Receives push alerts in the background (using a Service Worker) when the app is closed.
* **Secure Admin Control Panel:** Allows sending custom notifications (individually or to all users) and features a quick **"Send Welcome Notification"** button with dynamic placeholder replacement (e.g. `{username}`).
* **Secure Code Design:** Integrates CSRF protection, XSS sanitization, prepared SQL queries, and bcrypt password hashing.

---

## 🛠 Technology Stack

1. **Backend:** Native PHP (PDO for database queries, session-based login controls).
2. **Database:** MySQL (stores user profiles, active subscription endpoints, and admin logs).
3. **Frontend:** Vanilla HTML5 / Vanilla CSS3 (modern glassmorphic, mobile-first interface).
4. **PWA Shell:** Vanilla JS, Service Workers (`sw.js`), and Web App Manifest (`manifest.json`).
5. **Encryption Library:** `minishlink/web-push` (PHP library used to encrypt the payload before dispatching it to Google/Apple servers).

---

## 📦 How to Install and Run Locally

### 1. Prerequisites
* **XAMPP / WAMP** (running PHP 8.0+ and MySQL).
* **Composer** installed on your system.

### 2. Setup Repository
1. Copy or clone this folder into your local web root directory (e.g., `C:\xampp\htdocs\Notification`).
2. Open your terminal in this directory and install dependencies:
   ```bash
   composer install
   ```
   *(If you have `composer.phar` in your folder, run `php composer.phar install` instead).*

### 3. Automatic Initialization
1. Ensure your Apache and MySQL servers are running in XAMPP.
2. In your browser, go to:
   `http://localhost/Notification/setup.php` (or run `php setup.php` in your command line).
3. **What this does:**
   * Automatically copies `includes/config.example.php` to a ignored `includes/config.php` (keeping your credentials safe!).
   * Creates the `notification` database and its tables (`users`, `push_subscriptions`, `admins`, `notifications_log`).
   * Generates a unique cryptographic **VAPID Public/Private Key Pair** and saves it to your config file.
   * Seeds a default admin account (Username: `admin`, Password: `admin123`).

---

## 💻 Local Network Testing (Mobile Devices)
Browsers strictly block Service Workers and Push Notification APIs on unencrypted connections (`http://`) unless you are testing on `localhost`. To test on a physical Android or iOS device:

1. Download and open **ngrok**.
2. Start an HTTPS tunnel to your local server:
   ```bash
   ngrok http 80
   ```
3. Copy the secure `https://...ngrok-free.dev` forwarding address.
4. Open that URL on your phone's browser (e.g. `https://a1b2-xx.ngrok-free.dev/Notification/`).
5. Install the PWA to your Home Screen.
6. Open the installed PWA and click **"Enable Notifications"**.

---

## ⚠️ Lessons Learned & Real-World Obstacles
During the development and testing of this application, we encountered and resolved several common platform-specific hurdles:

### Obstacle 1: Windows XAMPP OpenSSL Path Error
* **The Failure:** When running the setup script on Windows, VAPID key generation crashed with the error: `Configuration Update Failure: Unable to create the key`.
* **Root Cause:** PHP's OpenSSL extension on Windows often cannot find the `openssl.cnf` configuration file path by default, causing EC (Elliptic Curve) key generation to fail.
* **The Solution:** We updated `setup.php` to auto-detect common Windows XAMPP paths for `openssl.cnf` (e.g., `C:/xampp/apache/conf/openssl.cnf`) and pass it explicitly to the key generation options.

### Obstacle 2: iOS Apple APNs `BadJwtToken` (403 Forbidden)
* **The Failure:** Notifications worked perfectly on Android but failed to deliver to iOS devices. The server logs returned a `403 Forbidden` response from `web.push.apple.com` with the reason `BadJwtToken`.
* **Root Cause:** Apple’s Push Notification service (APNs) has extremely strict validation rules for VAPID. It checks the VAPID subject (e.g. `VAPID_SUBJECT` in configs). If the subject is an email without a Top-Level Domain (such as `mailto:admin@localhost` or `mailto:admin@192.168.1.15` which commonly happens during local testing), Apple rejects the security token.
* **The Solution:** We modified the VAPID subject setting in our configurations to use a globally valid-looking email format with a TLD (like `mailto:pwa-notifications@gmail.com`), resolving the verification failure.

### Obstacle 3: Android Notification Redirections (Chrome vs Standalone)
* **The Failure:** Clicking a push notification on Android launched a new web page inside standard Google Chrome instead of opening/focusing the installed standalone PWA app window.
* **Root Cause:** The payload URL sent by the server was hardcoded to `localhost/Notification`. Because the mobile device accessed the site via an IP address or ngrok tunnel, the phone treated the incoming link as a different website context, breaking PWA isolation rules.
* **The Solution:** We updated the click event handler inside `sw.js` to dynamically parse target URLs and reconstruct them using the service worker's running origin (`self.location.origin`). Now, notification clicks successfully focus or open the PWA window on all devices.
