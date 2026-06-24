<?php
/**
 * Authentication Helper
 * Manages sessions and route protection for regular users and administrators.
 */

require_once __DIR__ . '/config.php';

/**
 * Checks if a regular user is registered/logged in.
 *
 * @return bool
 */
function isUserLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Ensures user is logged in, otherwise redirects to register.php.
 */
function requireUserLogin() {
    if (!isUserLoggedIn()) {
        header("Location: " . SITE_URL . "/register.php");
        exit;
    }
}

/**
 * Checks if the administrator is logged in.
 *
 * @return bool
 */
function isAdminLoggedIn() {
    return isset($_SESSION['admin_id']) && !empty($_SESSION['admin_id']);
}

/**
 * Ensures administrator is logged in, otherwise redirects to login.php.
 */
function requireAdminLogin() {
    if (!isAdminLoggedIn()) {
        header("Location: " . SITE_URL . "/admin/login.php");
        exit;
    }
}

/**
 * Logs in a regular user by setting session variables.
 */
function loginUser($userId, $name, $email = '') {
    $_SESSION['user_id'] = $userId;
    $_SESSION['user_name'] = $name;
    $_SESSION['user_email'] = $email;
    session_regenerate_id(true);
}

/**
 * Logs in an admin by setting session variables.
 */
function loginAdmin($adminId, $username) {
    $_SESSION['admin_id'] = $adminId;
    $_SESSION['admin_username'] = $username;
    session_regenerate_id(true);
}

/**
 * Log out any active session.
 */
function logoutSession() {
    $_SESSION = [];
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params["path"],
            $params["domain"],
            $params["secure"],
            $params["httponly"]
        );
    }
    session_destroy();
}
