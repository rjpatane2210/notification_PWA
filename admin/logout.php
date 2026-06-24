<?php
/**
 * Admin Logout Page
 * Destroys the active administrator session.
 */

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';

// Log out active session
logoutSession();

// Redirect back to login
header("Location: " . SITE_URL . "/admin/login.php");
exit;
