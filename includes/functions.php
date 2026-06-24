<?php
/**
 * Utility Functions
 * Helper methods for XSS protection, CSRF validation, and API JSON communication.
 */

require_once __DIR__ . '/config.php';

/**
 * Escape output html to prevent XSS.
 *
 * @param string $data
 * @return string
 */
function escape($data) {
    if ($data === null) {
        return '';
    }
    return htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
}

/**
 * Generate a CSRF token and store it in session.
 *
 * @return string
 */
function generateCSRFToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Validate a given CSRF token against the session token.
 *
 * @param string $token
 * @return bool
 */
function validateCSRFToken($token) {
    if (!isset($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Return a standardized JSON response.
 *
 * @param bool $success
 * @param string $message
 * @param array $data
 */
function sendJSONResponse($success, $message, $data = []) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(array_merge([
        'success' => $success,
        'message' => $message
    ], $data));
    exit;
}

/**
 * Validate username formats.
 *
 * @param string $username
 * @return bool
 */
function isValidUsername($username) {
    return preg_match('/^[a-zA-Z0-9_\-\s]{3,50}$/', $username);
}

/**
 * Validate email address.
 *
 * @param string $email
 * @return bool
 */
function isValidEmail($email) {
    if (empty($email)) {
        return true; // Optional field
    }
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}
