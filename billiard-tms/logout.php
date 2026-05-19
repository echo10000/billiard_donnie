<?php
define('ALLOWED', true);
require_once __DIR__ . '/includes/config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

session_unset();
session_destroy();

header('Location: ' . rtrim(BASE_URL, '/') . '/login.php');
exit;
