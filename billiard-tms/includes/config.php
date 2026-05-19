<?php
if (!defined('ALLOWED')) {
    http_response_code(403);
    exit('Direct access denied.');
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'billiard_tms');
define('DB_USER', 'root');
define('DB_PASS', '');
define('APP_NAME', 'Billiard TMS');
define('BASE_URL', '/donnie_billiards/billiard-tms');
define('SESSION_TIMEOUT', 1800);

try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (PDOException $e) {
    http_response_code(500);
    exit('Database connection failed. Check includes/config.php.');
}
