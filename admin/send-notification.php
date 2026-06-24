<?php
/**
 * Send Notification Controller
 * Processes push notification requests, handles placeholders, interacts with WebPush,
 * cleans up expired subscriptions, and logs the actions.
 */

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

// Enforce admin access
requireAdminLogin();

// Include Composer autoloader
$autoloadPath = __DIR__ . '/../vendor/autoload.php';
if (!file_exists($autoloadPath)) {
    $_SESSION['error_msg'] = 'Composer packages are missing. Please run "composer install" first.';
    header("Location: dashboard.php");
    exit;
}
require_once $autoloadPath;

use Minishlink\WebPush\WebPush;
use Minishlink\WebPush\Subscription;

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: dashboard.php");
    exit;
}

// 1. Verify CSRF Token
$postedCsrf = isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '';
if (!validateCSRFToken($postedCsrf)) {
    $_SESSION['error_msg'] = 'Invalid CSRF token protection. Request rejected.';
    header("Location: dashboard.php");
    exit;
}

// 2. Validate VAPID Configurations
if (VAPID_PUBLIC_KEY === '%%VAPID_PUBLIC_KEY%%' || VAPID_PRIVATE_KEY === '%%VAPID_PRIVATE_KEY%%') {
    $_SESSION['error_msg'] = 'VAPID keys are not configured. Run setup.php to initialize them.';
    header("Location: dashboard.php");
    exit;
}

$type = isset($_POST['type']) ? $_POST['type'] : '';
$pdo = getDBConnection();

$title = '';
$message = '';
$sendTo = 'all';
$userId = null;

if ($type === 'welcome') {
    $title = 'Welcome';
    $message = 'Hey {username}, welcome';
    $sendTo = 'all';
} elseif ($type === 'custom') {
    $title = isset($_POST['title']) ? trim($_POST['title']) : '';
    $message = isset($_POST['message']) ? trim($_POST['message']) : '';
    $sendTo = isset($_POST['send_to']) ? $_POST['send_to'] : 'all';
    $userId = isset($_POST['user_id']) ? (int)$_POST['user_id'] : null;
    
    // Save form values in case of error
    $_SESSION['form_values'] = [
        'title' => $title,
        'message' => $message,
        'send_to' => $sendTo,
        'user_id' => $userId
    ];
    
    if (empty($title) || empty($message)) {
        $_SESSION['error_msg'] = 'Title and Message fields are required.';
        header("Location: dashboard.php");
        exit;
    }
    
    if ($sendTo === 'specific' && empty($userId)) {
        $_SESSION['error_msg'] = 'A specific user recipient must be selected.';
        header("Location: dashboard.php");
        exit;
    }
} else {
    $_SESSION['error_msg'] = 'Invalid dispatch request type.';
    header("Location: dashboard.php");
    exit;
}

// 3. Fetch Subscriber Subscriptions
$subscriptions = [];
try {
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
    error_log("Database error fetching subscribers: " . $e->getMessage());
    $_SESSION['error_msg'] = 'Database error fetching subscription records.';
    header("Location: dashboard.php");
    exit;
}

if (empty($subscriptions)) {
    $_SESSION['error_msg'] = 'No active push subscriptions found for target recipient.';
    header("Location: dashboard.php");
    exit;
}

// 4. Initialize WebPush library
try {
    $auth = [
        'VAPID' => [
            'subject' => VAPID_SUBJECT,
            'publicKey' => VAPID_PUBLIC_KEY,
            'privateKey' => VAPID_PRIVATE_KEY
        ]
    ];
    $webPush = new WebPush($auth);
    
    // 5. Queue and personalize notifications
    foreach ($subscriptions as $sub) {
        // Personalize body message by replacing {username}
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
    
    // 6. Flush notifications and process delivery reports
    $sentCount = 0;
    $failCount = 0;
    
    foreach ($webPush->flush() as $report) {
        $endpoint = $report->getEndpoint();
        if ($report->isSuccess()) {
            $sentCount++;
        } else {
            $failCount++;
            error_log("Push notification failed for endpoint {$endpoint}: " . $report->getReason());
            
            // If subscription is expired/invalidated, remove from database
            if ($report->isSubscriptionExpired()) {
                $deleteStmt = $pdo->prepare("DELETE FROM `push_subscriptions` WHERE `endpoint` = ?");
                $deleteStmt->execute([$endpoint]);
            }
        }
    }
    
    // 7. Log Action in Database
    $logStmt = $pdo->prepare("INSERT INTO `notifications_log` (`title`, `message`, `sent_by`) VALUES (?, ?, ?)");
    $logStmt->execute([
        $title,
        $message,
        $_SESSION['admin_username']
    ]);
    
    // Clean up temporary form values on success
    unset($_SESSION['form_values']);
    
    $_SESSION['success_msg'] = "Dispatch complete. Successfully sent: {$sentCount} | Failed: {$failCount}";
    
} catch (Exception $e) {
    error_log("Web Push dispatch crash: " . $e->getMessage());
    $_SESSION['error_msg'] = "Critical error sending notifications: " . $e->getMessage();
}

header("Location: dashboard.php");
exit;
