<?php
/**
 * Database Connection Helper
 * Establishes a secure PDO connection to the database.
 */

require_once __DIR__ . '/config.php';

function getDBConnection() {
    static $pdo = null;
    
    if ($pdo === null) {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=utf8mb4";
            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ];
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            // Log connection error securely
            error_log("Database connection failure: " . $e->getMessage());
            
            // Output generic message or error code for debugging setup
            http_response_code(500);
            die("Database Connection Error: Could not connect to the database. Ensure database is created and credentials are correct. (Details: " . htmlspecialchars($e->getMessage()) . ")");
        }
    }
    
    return $pdo;
}
