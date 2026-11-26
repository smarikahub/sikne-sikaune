<?php
/**
 * Database connection.
 *
 * Real credentials live in config/db.local.php, which is never committed
 * to Git. If that file is missing, safe placeholders are used instead.
 */

if (file_exists(__DIR__ . '/db.local.php')) {
    require __DIR__ . '/db.local.php';
} else {
    define('DB_USER', 'sikne_app');
    define('DB_PASS', '');
}

define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'sikne_sikaune');

$pdo     = null;
$dbError = null;

try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    // Keep the page usable while you are still setting the database up.
    $dbError = $e->getMessage();
}
