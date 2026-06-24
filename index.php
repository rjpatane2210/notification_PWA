<?php
/**
 * User Dashboard Page (index.php)
 * Authenticates user, displays PWA installation instructions if not installed,
 * and hosts the "Enable Notifications" modal for installed PWAs.
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

// Force user login/registration
requireUserLogin();

$userName = $_SESSION['user_name'];
$userEmail = isset($_SESSION['user_email']) ? $_SESSION['user_email'] : '';
$userId = $_SESSION['user_id'];

// Get subscription status in DB
$isSubscribedInDB = false;
try {
    $pdo = getDBConnection();
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM `push_subscriptions` WHERE `user_id` = ?");
    $stmt->execute([$userId]);
    $isSubscribedInDB = ($stmt->fetchColumn() > 0);
} catch (PDOException $e) {
    error_log("Failed to fetch user subscription details: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PWA Push - Dashboard</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="manifest" href="manifest.json">
    <meta name="theme-color" content="#6366f1">
    <link rel="icon" type="image/png" href="assets/icon-192.png">
</head>
<body>
    <header>
        <div class="nav-container">
            <a href="index.php" class="logo">
                <img src="assets/icon-192.png" alt="Logo">
                <span>PWA Push</span>
            </a>
            <div class="nav-links">
                <span style="color: var(--text-secondary); margin-right: 1rem; font-size: 0.9rem;">
                    Hello, <strong><?php echo escape($userName); ?></strong>
                </span>
                <a href="register.php?logout=1" onclick="event.preventDefault(); document.getElementById('logout-form').submit();">Logout</a>
                <form id="logout-form" action="register.php" method="GET" style="display: none;">
                    <input type="hidden" name="action" value="logout">
                </form>
            </div>
        </div>
    </header>

    <!-- Handle Logout request in PHP (embedded logic in register.php or logout action) -->
    <?php
    if (isset($_GET['action']) && $_GET['action'] === 'logout') {
        logoutSession();
        header("Location: " . SITE_URL . "/register.php");
        exit;
    }
    ?>

    <main>
        <!-- Status Notification Box -->
        <div id="subscription-status"></div>

        <!-- Card 1: PWA Installation Guide (Visible when running in standard browser) -->
        <div id="install-banner" class="card" style="display: none;">
            <div class="card-title">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color: var(--warning);"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
                Install App to Enable Notifications
            </div>
            <p style="color: var(--text-secondary); margin-bottom: 1.5rem;">
                Web Push notifications require this application to be installed as a Progressive Web App (PWA) on your device.
            </p>
            <div style="display: flex; gap: 1rem;">
                <a href="install.php" class="btn btn-primary" style="flex: 1;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="7 10 12 15 17 10"></polyline><line x1="12" y1="15" x2="12" y2="3"></line></svg>
                    View Installation Guide
                </a>
            </div>
        </div>

        <!-- Card 2: Main Dashboard (Visible when running in Standalone PWA) -->
        <div id="main-pwa-section" class="card" style="display: none;">
            <div class="card-title">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color: var(--primary);"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect><line x1="9" y1="3" x2="9" y2="21"></line></svg>
                Device Subscription Panel
            </div>
            
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 2rem;">
                <div class="stat-card" style="padding: 1rem;">
                    <div class="stat-label">Device Mode</div>
                    <div id="pwa-status-text" class="stat-value" style="font-size: 1.15rem; margin-top: 0.5rem;">
                        Checking...
                    </div>
                </div>
                <div class="stat-card" style="padding: 1rem;">
                    <div class="stat-label">Push Status</div>
                    <div id="subscription-state-text" class="stat-value" style="font-size: 1.15rem; margin-top: 0.5rem;">
                        <?php if ($isSubscribedInDB): ?>
                            <span class="status-badge status-active">Active</span>
                        <?php else: ?>
                            <span class="status-badge status-inactive">Not Configured</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div style="background-color: rgba(255,255,255,0.02); padding: 1.25rem; border-radius: 10px; border: 1px solid var(--card-border); margin-bottom: 1.5rem;">
                <h4 style="margin-bottom: 0.5rem; font-weight: 600;">Registered Profile</h4>
                <p style="font-size: 0.9rem; color: var(--text-secondary);">
                    <strong>Name:</strong> <?php echo escape($userName); ?><br>
                    <strong>Email:</strong> <?php echo !empty($userEmail) ? escape($userEmail) : '<em>Not provided</em>'; ?><br>
                    <strong>Account Created:</strong> <?php
                        try {
                            $stmt = $pdo->prepare("SELECT `created_at` FROM `users` WHERE `id` = ?");
                            $stmt->execute([$userId]);
                            echo escape($stmt->fetchColumn());
                        } catch (PDOException $e) {
                            echo "Unknown";
                        }
                    ?>
                </p>
            </div>

            <button onclick="subscribeToPushNotifications()" class="btn btn-outline">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path><path d="M13.73 21a2 2 0 0 1-3.46 0"></path></svg>
                Sync / Resubscribe Notifications
            </button>
        </div>
    </main>

    <!-- Glassmorphic Modal asking for Notification Permission -->
    <div id="notification-modal" class="modal-overlay">
        <div class="modal-content">
            <div class="modal-icon">
                <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path><path d="M13.73 21a2 2 0 0 1-3.46 0"></path></svg>
            </div>
            <h3 class="modal-title">Enable Notifications?</h3>
            <p class="modal-text">
                Would you like to enable push notifications? We will send you custom alerts even when the app is minimized or closed.
            </p>
            <div class="modal-buttons">
                <button id="modal-decline" class="btn btn-secondary">Maybe Later</button>
                <button id="modal-accept" class="btn btn-primary">Enable</button>
            </div>
        </div>
    </div>

    <footer>
        &copy; <?php echo date('Y'); ?> PWA Notification System. All rights reserved.
    </footer>

    <!-- Bind backend VAPID Public Key into JavaScript context -->
    <script>
        const VAPID_PUBLIC_KEY = "<?php echo VAPID_PUBLIC_KEY; ?>";
    </script>
    <script src="js/app.js"></script>
</body>
</html>
