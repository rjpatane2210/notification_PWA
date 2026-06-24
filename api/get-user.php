<?php
/**
 * Get User API
 * Retrieves and returns profile details and active device subscription list for the authenticated user.
 */

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

// 1. Enforce user authentication
if (!isUserLoggedIn()) {
    sendJSONResponse(false, 'Unauthorized. Please register first.');
}

$userId = $_SESSION['user_id'];

try {
    $pdo = getDBConnection();
    
    // 2. Fetch User profile
    $userStmt = $pdo->prepare("SELECT `id`, `name`, `email`, `created_at` FROM `users` WHERE `id` = ?");
    $userStmt->execute([$userId]);
    $user = $userStmt->fetch();
    
    if (!$user) {
        sendJSONResponse(false, 'User profile not found in database.');
    }
    
    // 3. Fetch user's registered device subscriptions
    $subStmt = $pdo->prepare("SELECT `id`, `endpoint`, `created_at`, `updated_at` FROM `push_subscriptions` WHERE `user_id` = ?");
    $subStmt->execute([$userId]);
    $subscriptions = $subStmt->fetchAll();
    
    sendJSONResponse(true, 'User data retrieved successfully.', [
        'user' => $user,
        'subscriptions' => $subscriptions
    ]);
    
} catch (PDOException $e) {
    error_log("Failed to retrieve user data in api/get-user.php: " . $e->getMessage());
    sendJSONResponse(false, 'Database error retrieving user details: ' . $e->getMessage());
}
