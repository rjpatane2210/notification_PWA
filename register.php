<?php
/**
 * User Registration Page
 * Collects name and optional email, creates a user profile in MySQL, and sets up session.
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

// Redirect if already logged in
if (isUserLoggedIn()) {
    header("Location: " . SITE_URL . "/index.php");
    exit;
}

$error = '';
$success = '';

// Generate CSRF Token for security
$csrfToken = generateCSRFToken();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = isset($_POST['name']) ? trim($_POST['name']) : '';
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';
    $postedCsrf = isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '';
    
    // 1. Validate CSRF Token
    if (!validateCSRFToken($postedCsrf)) {
        $error = 'Invalid CSRF token. Please refresh the page and try again.';
    }
    // 2. Validate Inputs
    elseif (empty($name)) {
        $error = 'Full Name is required.';
    } elseif (!isValidUsername($name)) {
        $error = 'Name must be between 3 and 50 characters, containing only letters, numbers, spaces, or hyphens/underscores.';
    } elseif (!empty($email) && !isValidEmail($email)) {
        $error = 'Please enter a valid email address.';
    } else {
        // 3. Register user
        try {
            $pdo = getDBConnection();
            
            // Insert user into DB
            $stmt = $pdo->prepare("INSERT INTO `users` (`name`, `email`) VALUES (?, ?)");
            $stmt->execute([$name, !empty($email) ? $email : null]);
            $userId = $pdo->lastInsertId();
            
            // Set session variables and log user in
            loginUser($userId, $name, $email);
            
            // Redirect to index.php
            header("Location: " . SITE_URL . "/index.php");
            exit;
        } catch (PDOException $e) {
            error_log("User registration query failed: " . $e->getMessage());
            $error = 'A database error occurred. Please try again later.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - PWA Notification System</title>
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
                <a href="admin/login.php">Admin Login</a>
            </div>
        </div>
    </header>

    <main>
        <div class="card" style="max-width: 500px; margin: 2rem auto;">
            <div class="card-title">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color: var(--primary);"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><line x1="19" y1="8" x2="19" y2="14"></line><line x1="22" y1="11" x2="16" y2="11"></line></svg>
                Create Account
            </div>
            
            <p style="color: var(--text-secondary); margin-bottom: 1.5rem; font-size: 0.95rem;">
                Register to join the PWA Notification network and start receiving Web Push updates on your device.
            </p>

            <?php if (!empty($error)): ?>
                <div class="alert alert-error">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
                    <?php echo escape($error); ?>
                </div>
            <?php endif; ?>

            <form action="register.php" method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo escape($csrfToken); ?>">
                
                <div class="form-group">
                    <label for="name">Full Name <span style="color: var(--danger);">*</span></label>
                    <input type="text" id="name" name="name" class="form-control" placeholder="e.g. John Doe" required autofocus value="<?php echo isset($_POST['name']) ? escape($_POST['name']) : ''; ?>">
                </div>

                <div class="form-group">
                    <label for="email">Email Address <span style="color: var(--text-secondary); font-size: 0.8rem;">(Optional)</span></label>
                    <input type="email" id="email" name="email" class="form-control" placeholder="e.g. john@example.com" value="<?php echo isset($_POST['email']) ? escape($_POST['email']) : ''; ?>">
                </div>

                <div class="form-group" style="margin-top: 2rem;">
                    <button type="submit" class="btn btn-primary">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><line x1="19" y1="8" x2="19" y2="14"></line><line x1="22" y1="11" x2="16" y2="11"></line></svg>
                        Register Device & Account
                    </button>
                </div>
            </form>
        </div>
    </main>

    <footer>
        &copy; <?php echo date('Y'); ?> PWA Notification System. All rights reserved.
    </footer>
</body>
</html>
