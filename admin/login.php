<?php
/**
 * Admin Login Page
 * Authenticates the administrator against hashes stored in the database.
 */

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

// Redirect if already logged in
if (isAdminLoggedIn()) {
    header("Location: " . SITE_URL . "/admin/dashboard.php");
    exit;
}

$error = '';
$csrfToken = generateCSRFToken();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = isset($_POST['username']) ? trim($_POST['username']) : '';
    $password = isset($_POST['password']) ? $_POST['password'] : '';
    $postedCsrf = isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '';
    
    // 1. Verify CSRF Token
    if (!validateCSRFToken($postedCsrf)) {
        $error = 'Invalid CSRF token. Please refresh the page.';
    }
    // 2. Validate Inputs
    elseif (empty($username) || empty($password)) {
        $error = 'Please enter both username and password.';
    } else {
        try {
            $pdo = getDBConnection();
            
            // 3. Retrieve admin credentials
            $stmt = $pdo->prepare("SELECT * FROM `admins` WHERE `username` = ?");
            $stmt->execute([$username]);
            $admin = $stmt->fetch();
            
            // 4. Verify password hash
            if ($admin && password_verify($password, $admin['password_hash'])) {
                // Log in Admin
                loginAdmin($admin['id'], $admin['username']);
                
                // Redirect to dashboard
                header("Location: " . SITE_URL . "/admin/dashboard.php");
                exit;
            } else {
                $error = 'Invalid admin username or password.';
            }
        } catch (PDOException $e) {
            error_log("Admin authentication database error: " . $e->getMessage());
            $error = 'A database error occurred. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - PWA Notification System</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="icon" type="image/png" href="../assets/icon-192.png">
</head>
<body>
    <header>
        <div class="nav-container">
            <a href="../index.php" class="logo">
                <img src="../assets/icon-192.png" alt="Logo">
                <span>PWA Push</span>
            </a>
            <div class="nav-links">
                <a href="../index.php">User App</a>
            </div>
        </div>
    </header>

    <main>
        <div class="card" style="max-width: 450px; margin: 3rem auto;">
            <div class="card-title" style="justify-content: center;">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color: var(--primary);"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
                Admin Access
            </div>
            
            <?php if (!empty($error)): ?>
                <div class="alert alert-error">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
                    <?php echo escape($error); ?>
                </div>
            <?php endif; ?>

            <form action="login.php" method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo escape($csrfToken); ?>">
                
                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" class="form-control" placeholder="e.g. admin" required autofocus value="<?php echo isset($_POST['username']) ? escape($_POST['username']) : ''; ?>">
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" class="form-control" placeholder="••••••••" required>
                </div>

                <div class="form-group" style="margin-top: 2rem;">
                    <button type="submit" class="btn btn-primary">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
                        Log In
                    </button>
                </div>
            </form>
        </div>
    </main>

    <footer style="margin-top: auto;">
        &copy; <?php echo date('Y'); ?> PWA Notification System. All rights reserved.
    </footer>
</body>
</html>
