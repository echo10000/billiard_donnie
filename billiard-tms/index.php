<?php
define('ALLOWED', true);
require_once __DIR__ . '/includes/config.php';

$baseUrl = rtrim(BASE_URL, '/');
$destination = !empty($_SESSION['user']) ? '/dashboard.php' : '/landing/';

header('Location: ' . $baseUrl . $destination);
exit;
