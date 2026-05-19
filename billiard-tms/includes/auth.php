<?php
if (!defined('ALLOWED')) {
    http_response_code(403);
    exit('Direct access denied.');
}

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/functions.php';

if (isset($_SESSION['last_active']) && time() - $_SESSION['last_active'] > SESSION_TIMEOUT) {
    session_unset();
    session_destroy();
    header('Location: ' . BASE_URL . '/login.php?expired=1');
    exit;
}
$_SESSION['last_active'] = time();

function require_login(): void
{
    if (empty($_SESSION['user'])) {
        header('Location: ' . BASE_URL . '/login.php');
        exit;
    }
}

function guard_role(array $roles): void
{
    require_login();
    $role = $_SESSION['user']['role'] ?? '';
    if ($role !== 'admin' && !in_array($role, $roles, true)) {
        header('Location: ' . BASE_URL . '/dashboard.php');
        exit;
    }
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}
