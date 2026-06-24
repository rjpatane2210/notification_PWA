<?php
/**
 * Setup Script
 * Sets up the database, creates tables, generates VAPID keys, and creates the default admin.
 * Run this from the CLI: php setup.php or open it in your browser.
 */

// Basic page structure for HTML output if accessed via browser
$isCli = (php_sapi_name() === 'cli');
if (!$isCli) {
    echo "<!DOCTYPE html><html><head><title>PWA Setup</title><style>body { font-family: sans-serif; max-width: 600px; margin: 50px auto; padding: 20px; line-height: 1.6; background-color: #f9f9f9; } pre { background: #333; color: #fff; padding: 15px; border-radius: 5px; overflow-x: auto; } .success { color: green; font-weight: bold; } .error { color: red; font-weight: bold; }</style></head><body><h1>PWA Web Push Setup</h1>";
}

function output($message, $type = 'info') {
    global $isCli;
    if ($isCli) {
        $prefix = '';
        if ($type === 'success') $prefix = '[SUCCESS] ';
        if ($type === 'error') $prefix = '[ERROR] ';
        echo $prefix . strip_tags($message) . "\n";
    } else {
        if ($type === 'success') {
            echo "<p class='success'>$message</p>";
        } elseif ($type === 'error') {
            echo "<p class='error'>$message</p>";
        } else {
            echo "<p>$message</p>";
        }
    }
}

// 1. Check if Composer dependencies are installed
$autoloadPath = __DIR__ . '/vendor/autoload.php';
if (!file_exists($autoloadPath)) {
    output("Composer dependencies not found. Please run <code>php composer.phar install</code> or <code>composer install</code> in your project directory first.", 'error');
    if (!$isCli) echo "</body></html>";
    exit(1);
}

require_once $autoloadPath;

// 2. Load configurations (Auto-copy template if config.php doesn't exist)
$configFile = __DIR__ . '/includes/config.php';
$exampleFile = __DIR__ . '/includes/config.example.php';
if (!file_exists($configFile)) {
    if (file_exists($exampleFile)) {
        if (copy($exampleFile, $configFile)) {
            output("Created config.php from config.example.php template.", 'success');
        } else {
            output("Failed to create config.php from config.example.php.", 'error');
            exit(1);
        }
    } else {
        output("Configuration template file config.example.php not found.", 'error');
        exit(1);
    }
}

require_once $configFile;

// 3. Connect to MySQL and create Database
try {
    // Connect without database name first to create it
    $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";charset=utf8mb4";
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);
    
    // Create database if not exists
    $dbName = DB_NAME;
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$dbName` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    output("Database <code>$dbName</code> verified/created successfully.", 'success');
    
    // Connect to the specific database
    $pdo->exec("USE `$dbName`");
    
    // Create Tables
    
    // 1. Users table
    $usersTable = "CREATE TABLE IF NOT EXISTS `users` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `name` VARCHAR(255) NOT NULL,
        `email` VARCHAR(255) NULL,
        `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
    $pdo->exec($usersTable);
    output("Table <code>users</code> verified/created.", 'info');
    
    // 2. Push subscriptions table
    $subscriptionsTable = "CREATE TABLE IF NOT EXISTS `push_subscriptions` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `user_id` INT NOT NULL,
        `endpoint` TEXT NOT NULL,
        `p256dh` VARCHAR(255) NOT NULL,
        `auth` VARCHAR(255) NOT NULL,
        `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
        `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
    $pdo->exec($subscriptionsTable);
    output("Table <code>push_subscriptions</code> verified/created.", 'info');
    
    // 3. Admins table
    $adminsTable = "CREATE TABLE IF NOT EXISTS `admins` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `username` VARCHAR(255) NOT NULL UNIQUE,
        `password_hash` VARCHAR(255) NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
    $pdo->exec($adminsTable);
    output("Table <code>admins</code> verified/created.", 'info');
    
    // 4. Notifications log table
    $logTable = "CREATE TABLE IF NOT EXISTS `notifications_log` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `title` VARCHAR(255) NOT NULL,
        `message` TEXT NOT NULL,
        `sent_by` VARCHAR(255) NOT NULL,
        `sent_at` DATETIME DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
    $pdo->exec($logTable);
    output("Table <code>notifications_log</code> verified/created.", 'info');

    // Create default Admin account if empty
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM `admins` WHERE `username` = ?");
    $stmt->execute(['admin']);
    if ($stmt->fetchColumn() == 0) {
        $defaultPassword = 'admin123';
        $hash = password_hash($defaultPassword, PASSWORD_BCRYPT);
        $insertAdmin = $pdo->prepare("INSERT INTO `admins` (`username`, `password_hash`) VALUES (?, ?)");
        $insertAdmin->execute(['admin', $hash]);
        output("Default admin account created: <strong>username: admin</strong>, <strong>password: admin123</strong> (Please change this in production!)", 'success');
    } else {
        output("Admin account <code>admin</code> already exists.", 'info');
    }

} catch (PDOException $e) {
    output("Database Setup Failure: " . $e->getMessage(), 'error');
    if (!$isCli) echo "</body></html>";
    exit(1);
}

// 4. Generate VAPID keys and update config.php
try {
    $configFile = __DIR__ . '/includes/config.php';
    if (!file_exists($configFile)) {
        throw new Exception("Configuration file not found at " . $configFile);
    }
    
    $configContent = file_get_contents($configFile);
    
    // Only generate if keys are placeholder strings
    if (strpos($configContent, '%%VAPID_PUBLIC_KEY%%') !== false || strpos($configContent, '%%VAPID_PRIVATE_KEY%%') !== false) {
        output("Generating VAPID Key Pairs...", 'info');
        
        $keys = null;
        try {
            $keys = Minishlink\WebPush\VAPID::createVapidKeys();
        } catch (Exception $e) {
            output("Default key generation failed: " . $e->getMessage() . ". Attempting local XAMPP OpenSSL fallback...", 'info');
            
            // Try common Windows XAMPP/PHP paths for openssl.cnf
            $possiblePaths = [
                'C:/xampp/apache/conf/openssl.cnf',
                'C:/xampp/php/extras/ssl/openssl.cnf',
                'C:/Program Files/Common Files/SSL/openssl.cnf',
            ];
            
            $opensslPath = null;
            foreach ($possiblePaths as $path) {
                if (file_exists($path)) {
                    $opensslPath = $path;
                    break;
                }
            }
            
            if ($opensslPath) {
                $config = [
                    'private_key_type' => OPENSSL_KEYTYPE_EC,
                    'curve_name' => 'prime256v1',
                    'config' => $opensslPath
                ];
                $res = openssl_pkey_new($config);
                if ($res) {
                    $details = openssl_pkey_get_details($res);
                    if (isset($details['ec'])) {
                        $base64url = function($data) {
                            return str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($data));
                        };
                        $keys = [
                            'privateKey' => $base64url($details['ec']['d']),
                            'publicKey' => $base64url("\x04" . $details['ec']['x'] . $details['ec']['y'])
                        ];
                        output("Fallback key generation succeeded using openssl.cnf at <code>" . htmlspecialchars($opensslPath) . "</code>", 'success');
                    }
                }
            }
            
            if (!$keys) {
                // If still failed, throw the original exception
                throw $e;
            }
        }
        
        $configContent = str_replace('%%VAPID_PUBLIC_KEY%%', $keys['publicKey'], $configContent);
        $configContent = str_replace('%%VAPID_PRIVATE_KEY%%', $keys['privateKey'], $configContent);
        
        if (file_put_contents($configFile, $configContent) === false) {
            throw new Exception("Failed to write updated VAPID keys into config.php. Please verify file permissions.");
        }
        
        output("VAPID Keys generated and saved to configuration successfully.", 'success');
        output("VAPID Public Key: <pre>" . $keys['publicKey'] . "</pre>");
    } else {
        output("VAPID Keys already exist in configuration.", 'info');
    }
    
    output("Setup completed successfully! You can now use the application.", 'success');
} catch (Exception $e) {
    output("Configuration Update Failure: " . $e->getMessage(), 'error');
    if (!$isCli) echo "</body></html>";
    exit(1);
}

if (!$isCli) {
    echo "</body></html>";
}
