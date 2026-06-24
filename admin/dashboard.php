<?php
/**
 * Admin Dashboard
 * Manages notification dispatches, displays subscriber stats, and lists notifications logs.
 */

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

// Protect Admin Route
requireAdminLogin();

$csrfToken = generateCSRFToken();

$pdo = getDBConnection();
$totalUsers = 0;
$totalSubscriptions = 0;
$lastNotification = null;
$usersList = [];
$logs = [];

try {
    // 1. Fetch Stats
    $totalUsers = $pdo->query("SELECT COUNT(*) FROM `users`")->fetchColumn();
    $totalSubscriptions = $pdo->query("SELECT COUNT(*) FROM `push_subscriptions`")->fetchColumn();
    
    $lastStmt = $pdo->query("SELECT * FROM `notifications_log` ORDER BY `sent_at` DESC LIMIT 1");
    $lastNotification = $lastStmt->fetch();
    
    // 2. Fetch Users for Dropdown
    $usersStmt = $pdo->query("SELECT `id`, `name`, `email` FROM `users` ORDER BY `name` ASC");
    $usersList = $usersStmt->fetchAll();
    
    // 3. Fetch Notification Logs
    $logsStmt = $pdo->query("SELECT * FROM `notifications_log` ORDER BY `sent_at` DESC LIMIT 10");
    $logs = $logsStmt->fetchAll();
    
} catch (PDOException $e) {
    error_log("Admin dashboard query failure: " . $e->getMessage());
}

// Check for status messages in Session
$alertSuccess = isset($_SESSION['success_msg']) ? $_SESSION['success_msg'] : '';
$alertError = isset($_SESSION['error_msg']) ? $_SESSION['error_msg'] : '';
unset($_SESSION['success_msg']);
unset($_SESSION['error_msg']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - PWA Notification System</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="icon" type="image/png" href="../assets/icon-192.png">
    <style>
        .target-user-group {
            display: none;
        }
    </style>
</head>
<body>
    <header>
        <div class="nav-container">
            <a href="dashboard.php" class="logo">
                <img src="../assets/icon-192.png" alt="Logo">
                <span>PWA Admin</span>
            </a>
            <div class="nav-links">
                <a href="../index.php" target="_blank">View App</a>
                <a href="logout.php" class="active">Logout</a>
            </div>
        </div>
    </header>

    <main style="max-width: 1000px;">
        <h2 style="margin-bottom: 2rem; display: flex; align-items: center; gap: 0.75rem;">
            <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color: var(--primary);"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect><line x1="9" y1="3" x2="9" y2="21"></line></svg>
            System Administrator Control
        </h2>

        <!-- Alert Messaging -->
        <?php if (!empty($alertSuccess)): ?>
            <div class="alert alert-success">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
                <?php echo escape($alertSuccess); ?>
            </div>
        <?php endif; ?>
        <?php if (!empty($alertError)): ?>
            <div class="alert alert-error">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
                <?php echo escape($alertError); ?>
            </div>
        <?php endif; ?>

        <!-- Statistics Grid -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-label">Total Users</div>
                <div class="stat-value"><?php echo (int)$totalUsers; ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Active Subscriptions</div>
                <div class="stat-value" style="color: var(--success);"><?php echo (int)$totalSubscriptions; ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Last Sent Notification</div>
                <div class="stat-value" style="font-size: 0.95rem; font-weight: 500; margin-top: 0.5rem; word-break: break-all;">
                    <?php if ($lastNotification): ?>
                        <strong><?php echo escape($lastNotification['title']); ?></strong><br>
                        <span style="color: var(--text-secondary);"><?php echo escape(substr($lastNotification['message'], 0, 50)) . (strlen($lastNotification['message']) > 50 ? '...' : ''); ?></span><br>
                        <small style="color: var(--primary); font-size: 0.75rem;"><?php echo escape($lastNotification['sent_at']); ?></small>
                    <?php else: ?>
                        <em>No logs found</em>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 2rem; margin-bottom: 2rem;">
            
            <!-- Send Custom Notification Card -->
            <div class="card" style="margin-bottom: 0;">
                <div class="card-title">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color: var(--primary);"><path d="M22 2L11 13M22 2l-7 20-4-9-9-4 20-7z"></path></svg>
                    Send Custom Push Alert
                </div>
                
                <form action="send-notification.php" method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo escape($csrfToken); ?>">
                    <input type="hidden" name="type" value="custom">

                    <div class="form-group">
                        <label for="title">Notification Title</label>
                        <input type="text" id="title" name="title" class="form-control" placeholder="Enter title" required value="<?php echo isset($_SESSION['form_values']['title']) ? escape($_SESSION['form_values']['title']) : ''; ?>">
                    </div>

                    <div class="form-group">
                        <label for="message">Notification Message</label>
                        <textarea id="message" name="message" class="form-control" placeholder="Enter message body" required><?php echo isset($_SESSION['form_values']['message']) ? escape($_SESSION['form_values']['message']) : ''; ?></textarea>
                    </div>

                    <div class="form-group">
                        <label for="send_to">Send To</label>
                        <select id="send_to" name="send_to" class="form-control" onchange="toggleUserDropdown()" required>
                            <option value="all">All Users</option>
                            <option value="specific">Specific User</option>
                        </select>
                    </div>

                    <div class="form-group target-user-group" id="target-user-wrapper">
                        <label for="user_id">Select Recipient</label>
                        <select id="user_id" name="user_id" class="form-control">
                            <option value="">-- Select Registered User --</option>
                            <?php foreach ($usersList as $usr): ?>
                                <option value="<?php echo (int)$usr['id']; ?>"><?php echo escape($usr['name']); ?> (<?php echo escape($usr['email'] ?: 'No Email'); ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <button type="submit" class="btn btn-primary" style="margin-top: 1rem;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="22" y1="2" x2="11" y2="13"></line><polygon points="22 2 15 22 11 13 2 9 22 2"></polygon></svg>
                        Dispatch Notification
                    </button>
                </form>
                <?php unset($_SESSION['form_values']); ?>
            </div>

            <!-- Quick Trigger Card -->
            <div class="card" style="margin-bottom: 0; display: flex; flex-direction: column; justify-content: space-between;">
                <div>
                    <div class="card-title">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color: var(--success);"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"></polygon></svg>
                        Quick Push Trigger
                    </div>
                    <p style="color: var(--text-secondary); margin-bottom: 1.5rem; font-size: 0.95rem; line-height: 1.6;">
                        Instantly sends a customized welcome message to all registered active device subscriptions.
                    </p>
                    <div style="background-color: rgba(255,255,255,0.02); padding: 1rem; border-radius: 8px; border: 1px dashed var(--card-border); margin-bottom: 1.5rem; font-size: 0.85rem; color: var(--text-secondary);">
                        <strong>Preview:</strong><br>
                        Title: <em>Welcome</em><br>
                        Body: <em>Hey {username}, welcome</em>
                    </div>
                </div>

                <form action="send-notification.php" method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo escape($csrfToken); ?>">
                    <input type="hidden" name="type" value="welcome">
                    <button type="submit" class="btn btn-success">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"></polygon></svg>
                        Send Welcome Notification
                    </button>
                </form>
            </div>

        </div>

        <!-- Notification Logs Section -->
        <div class="card">
            <div class="card-title">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color: var(--text-secondary);"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line><polyline points="10 9 9 9 8 9"></polyline></svg>
                Recent Push Dispatch Logs
            </div>
            
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th style="width: 10%;">ID</th>
                            <th style="width: 25%;">Title</th>
                            <th style="width: 40%;">Message</th>
                            <th style="width: 10%;">Sender</th>
                            <th style="width: 15%;">Dispatched At</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($logs)): ?>
                            <tr>
                                <td colspan="5" style="text-align: center; color: var(--text-secondary); padding: 2rem;">No logs found. Try sending a notification!</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($logs as $log): ?>
                                <tr>
                                    <td><?php echo (int)$log['id']; ?></td>
                                    <td><strong><?php echo escape($log['title']); ?></strong></td>
                                    <td style="color: var(--text-secondary);"><?php echo escape($log['message']); ?></td>
                                    <td><span class="status-badge status-active" style="padding: 0.1rem 0.5rem; font-size: 0.75rem;"><?php echo escape($log['sent_by']); ?></span></td>
                                    <td style="font-size: 0.8rem; color: var(--text-secondary);"><?php echo escape($log['sent_at']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <footer>
        &copy; <?php echo date('Y'); ?> PWA Notification System. All rights reserved.
    </footer>

    <script>
        function toggleUserDropdown() {
            const sendTo = document.getElementById('send_to').value;
            const wrapper = document.getElementById('target-user-wrapper');
            const select = document.getElementById('user_id');
            
            if (sendTo === 'specific') {
                wrapper.style.display = 'block';
                select.setAttribute('required', 'required');
            } else {
                wrapper.style.display = 'none';
                select.removeAttribute('required');
            }
        }
        
        // Run on load to secure proper initial status
        document.addEventListener('DOMContentLoaded', toggleUserDropdown);
    </script>
</body>
</html>
