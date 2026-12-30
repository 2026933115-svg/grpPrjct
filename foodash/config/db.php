<?php
/**
 * Database Connection Configuration (PDO)
 * ---------------------------------------------------------
 * Localhost (XAMPP/Laragon): keep default settings below.
 * Online Hosting (InfinityFree / cPanel): replace DB_HOST,
 * DB_NAME, DB_USER, and DB_PASS with your hosting details.
 */

define('DB_HOST', 'localhost');
define('DB_NAME', 'foodash_db');
define('DB_USER', 'root');
define('DB_PASS', '');

try {
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
} catch (PDOException $e) {
    die(
        "<div style='font-family:Arial,sans-serif;max-width:600px;margin:40px auto;padding:20px;border:1px solid #f5c2c7;background:#f8d7da;color:#842029;border-radius:8px;'>"
        . "<h3>Database Connection Failed</h3>"
        . "<p>Please ensure MySQL is running and <code>database/foodash_db.sql</code> has been imported.</p>"
        . "<p><small>Error details: " . htmlspecialchars($e->getMessage()) . "</small></p>"
        . "</div>"
    );
}
