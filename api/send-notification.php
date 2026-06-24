<?php
/**
 * Send Notification API Endpoint
 * Authenticates admin sessions and dispatches notifications via a JSON payload.
 */

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

// 1. Enforce Admin Authentication
if (!isAdminLoggedIn()) {
    sendJSONResponse(false, 'Unauthorized admin session. Please log in.');
}

// 2. Load composer autoloader
$autoloadPath = __DIR__ . '/../vendor/autoload.php';
if (!file_exists($autoloadPath)) {
    sendJSONResponse(false, 'Composer dependencies are missing. Please run composer install.');
}
require_once $autoloadPath;

use Minishlink\WebPush\WebPush;
use Minishlink\WebPush\Subscription;

// 3. Decode incoming payload (accepts JSON or standard POST)
$title = '';
$message = '';
$sendTo = 'all';
$userId = null;

$inputJSON = file_get_contents('php://input');
$input = json_decode($inputJSON, true);

if ($input) {
    $title = isset($input['title']) ? trim($input['title']) : '';
    $message = isset($input['message']) ? trim($input['message']) : '';
    $sendTo = isset($input['send_to']) ? $input['send_to'] : 'all';
    $userId = isset($input['user_id']) ? (int)$input['user_id'] : null;
} else {
    $title = isset($_POST['title']) ? trim($_POST['title']) : '';
    $message = isset($_POST['message']) ? trim($_POST['message']) : '';
    $sendTo = isset($_POST['send_to']) ? $_POST['send_to'] : 'all';
    $userId = isset($_POST['user_id']) ? (int)$_POST['user_id'] : null;
}

// 4. Validate payload
if (empty($title) || empty($message)) {
    sendJSONResponse(false, 'Title and Message fields are required.');
}

if ($sendTo === 'specific' && empty($userId)) {
    sendJSONResponse(false, 'A recipient user ID must be specified for individual notifications.');
}

if (VAPID_PUBLIC_KEY === '%%VAPID_PUBLIC_KEY%%' || VAPID_PRIVATE_KEY === '%%VAPID_PRIVATE_KEY%%') {
    sendJSONResponse(false, 'VAPID keys are not generated. Please run setup.php.');
}

$pdo = getDBConnection();
$subscriptions = [];

try {
    // 5. Gather subscribers
    if ($sendTo === 'all') {
        $query = "SELECT s.endpoint, s.p256dh, s.auth, u.name 
                  FROM `push_subscriptions` s 
                  INNER JOIN `users` u ON s.user_id = u.id";
        $stmt = $pdo->query($query);
        $subscriptions = $stmt->fetchAll();
    } else {
        $query = "SELECT s.endpoint, s.p256dh, s.auth, u.name 
                  FROM `push_subscriptions` s 
                  INNER JOIN `users` u ON s.user_id = u.id 
                  WHERE s.user_id = ?";
        $stmt = $pdo->prepare($query);
        $stmt->execute([$userId]);
        $subscriptions = $stmt->fetchAll();
    }
} catch (PDOException $e) {
    sendJSONResponse(false, 'Database error while gathering subscription targets: ' . $e->getMessage());
}

if (empty($subscriptions)) {
    sendJSONResponse(false, 'No active browser device subscriptions found for recipient(s).');
}

// 6. Send push notifications
try {
    $auth = [
        'VAPID' => [
            'subject' => VAPID_SUBJECT,
            'publicKey' => VAPID_PUBLIC_KEY,
            'privateKey' => VAPID_PRIVATE_KEY
        ]
    ];
    $webPush = new WebPush($auth);
    
    foreach ($subscriptions as $sub) {
        // Replace username dynamically
        $bodyText = str_replace('{username}', $sub['name'], $message);
        
        $subscription = Subscription::create([
            'endpoint' => $sub['endpoint'],
            'publicKey' => $sub['p256dh'],
            'authToken' => $sub['auth']
        ]);
        
        $payload = json_encode([
            'title' => $title,
            'body' => $bodyText,
            'icon' => SITE_URL . '/assets/icon-192.png',
            'badge' => SITE_URL . '/assets/badge.png',
            'data' => [
                'url' => SITE_URL . '/index.php'
            ]
        ]);
        
        $webPush->queueNotification($subscription, $payload);
    }
    
    $sentCount = 0;
    $failCount = 0;
    
    foreach ($webPush->flush() as $report) {
        $endpoint = $report->getEndpoint();
        if ($report->isSuccess()) {
            $sentCount++;
        } else {
            $failCount++;
            if ($report->isSubscriptionExpired()) {
                $deleteStmt = $pdo->prepare("DELETE FROM `push_subscriptions` WHERE `endpoint` = ?");
                $deleteStmt->execute([$endpoint]);
            }
        }
    }
    
    // 7. Log to database
    $logStmt = $pdo->prepare("INSERT INTO `notifications_log` (`title`, `message`, `sent_by`) VALUES (?, ?, ?)");
    $logStmt->execute([
        $title,
        $message,
        $_SESSION['admin_username']
    ]);
    
    sendJSONResponse(true, 'Notifications dispatched successfully.', [
        'sent' => $sentCount,
        'failed' => $failCount
    ]);
    
} catch (Exception $e) {
    sendJSONResponse(false, 'Critical failure sending notifications: ' . $e->getMessage());
}
