<?php
/**
 * Save Subscription API
 * Accepts POST request containing client subscription keys and saves/updates them in database.
 */

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

// 1. Check Session Authentication
if (!isUserLoggedIn()) {
    sendJSONResponse(false, 'Unauthorized. Please register or log in.');
}

// 2. Enforce POST request method
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendJSONResponse(false, 'Invalid request method. Only POST is accepted.');
}

// 3. Read and decode JSON input
$inputJSON = file_get_contents('php://input');
$input = json_decode($inputJSON, true);

if (!$input) {
    sendJSONResponse(false, 'Invalid payload. Could not decode JSON.');
}

$endpoint = isset($input['endpoint']) ? trim($input['endpoint']) : '';
$p256dh = isset($input['p256dh']) ? trim($input['p256dh']) : '';
$auth = isset($input['auth']) ? trim($input['auth']) : '';
$userId = $_SESSION['user_id'];

// 4. Validate Inputs
if (empty($endpoint) || empty($p256dh) || empty($auth)) {
    sendJSONResponse(false, 'Missing required subscription components (endpoint, p256dh, or auth).');
}

try {
    $pdo = getDBConnection();
    
    // Check if this subscription already exists for the user
    $checkStmt = $pdo->prepare("SELECT `id` FROM `push_subscriptions` WHERE `user_id` = ? AND `endpoint` = ?");
    $checkStmt->execute([$userId, $endpoint]);
    $existingId = $checkStmt->fetchColumn();
    
    if ($existingId) {
        // Update subscription keys
        $updateStmt = $pdo->prepare("UPDATE `push_subscriptions` SET `p256dh` = ?, `auth` = ?, `updated_at` = CURRENT_TIMESTAMP WHERE `id` = ?");
        $updateStmt->execute([$p256dh, $auth, $existingId]);
        sendJSONResponse(true, 'Subscription updated successfully.');
    } else {
        // Create new subscription record
        $insertStmt = $pdo->prepare("INSERT INTO `push_subscriptions` (`user_id`, `endpoint`, `p256dh`, `auth`) VALUES (?, ?, ?, ?)");
        $insertStmt->execute([$userId, $endpoint, $p256dh, $auth]);
        sendJSONResponse(true, 'Subscription registered successfully.');
    }
} catch (PDOException $e) {
    error_log("Database error saving subscription: " . $e->getMessage());
    sendJSONResponse(false, 'A database error occurred while saving the subscription: ' . $e->getMessage());
}
