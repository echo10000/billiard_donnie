<?php
define('ALLOWED', true);
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/functions.php';

if (!function_exists('e')) {
    function e(?string $value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}

function auth_flash(string $type, string $message): void
{
    if (function_exists('setFlash')) {
        setFlash($type, $message);
        return;
    }

    if (function_exists('flash')) {
        flash($type, $message);
        return;
    }

    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function auth_is_list_array(array $value): bool
{
    return $value === [] || array_keys($value) === range(0, count($value) - 1);
}

function auth_take_flash(): array
{
    $messages = [];

    if (function_exists('getFlash')) {
        $flash = getFlash();
        if ($flash) {
            return is_array($flash) && auth_is_list_array($flash) ? $flash : [$flash];
        }
    }

    if (!empty($_SESSION['flash']) && is_array($_SESSION['flash'])) {
        $messages = $_SESSION['flash'];
        unset($_SESSION['flash']);
    }

    return $messages;
}

$baseUrl = rtrim(BASE_URL, '/');

if (!empty($_SESSION['user'])) {
    header('Location: ' . $baseUrl . '/dashboard.php');
    exit;
}

$email = $_COOKIE['remembered_email'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember = isset($_POST['remember']);
    $csrfToken = $_POST['csrf_token'] ?? null;
    $csrfValid = !empty($_SESSION['csrf_token'])
        && is_string($csrfToken)
        && hash_equals($_SESSION['csrf_token'], $csrfToken);

    if (!$csrfValid) {
        auth_flash('danger', 'Your session token expired. Please try again.');
    } elseif ($email === '' || $password === '') {
        auth_flash('danger', 'Email and password are required.');
    } else {
        $stmt = $pdo->prepare('SELECT id, name, email, password_hash, role FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['user'] = [
                'id' => (int)$user['id'],
                'name' => $user['name'],
                'email' => $user['email'],
                'role' => $user['role'],
            ];
            $_SESSION['last_active'] = time();

            if ($remember) {
                setcookie('remembered_email', $user['email'], [
                    'expires' => time() + (60 * 60 * 24 * 30),
                    'path' => $baseUrl ?: '/',
                    'httponly' => true,
                    'samesite' => 'Lax',
                ]);
            } else {
                setcookie('remembered_email', '', [
                    'expires' => time() - 3600,
                    'path' => $baseUrl ?: '/',
                    'httponly' => true,
                    'samesite' => 'Lax',
                ]);
            }

            if (function_exists('logAction')) {
                logAction($pdo, (int)$user['id'], 'Logged in');
            }

            $destination = function_exists('redirectByRole')
                ? redirectByRole($user['role'])
                : 'dashboard.php';

            header('Location: ' . $baseUrl . '/' . ltrim($destination, '/'));
            exit;
        }

        auth_flash('danger', 'Invalid email or password.');
    }
}

if (isset($_GET['expired'])) {
    auth_flash('warning', 'Session expired. Please log in again.');
}

$flashMessages = auth_take_flash();
$csrfToken = function_exists('csrfToken')
    ? csrfToken()
    : ($_SESSION['csrf_token'] ??= bin2hex(random_bytes(32)));
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login | <?= e(defined('APP_NAME') ? APP_NAME : 'Billiard TMS') ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= e($baseUrl) ?>/assets/css/style.css" rel="stylesheet">
</head>
<body class="login-bg">
<main class="auth-shell">
    <div class="auth-layout">
        <section class="auth-copy">
            <p class="hero-kicker">Welcome back</p>
            <h1><?= e(defined('APP_NAME') ? APP_NAME : 'Billiard TMS') ?></h1>
            <p>Sign in to manage tournaments, update match progress, score live games, or view your upcoming assignments.</p>
        </section>

        <div class="card auth-card border-0">
            <div class="card-body">
                <div class="text-center mb-4">
                    <div class="auth-mark mx-auto">
                        <i class="bi bi-circle-fill fs-4"></i>
                    </div>
                    <h2 class="h3 mb-1">Login</h2>
                    <p class="text-muted mb-0">Access your tournament workspace.</p>
                </div>

                <?php foreach ($flashMessages as $message): ?>
                    <div class="alert alert-<?= e($message['type'] ?? 'info') ?> alert-dismissible fade show" role="alert">
                        <?= e($message['message'] ?? (string)$message) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endforeach; ?>

                <form method="post" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

                    <div class="mb-3">
                        <label class="form-label" for="email">Email address</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                            <input class="form-control" id="email" name="email" type="email" value="<?= e($email) ?>" autocomplete="email" required autofocus>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="password">Password</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-lock"></i></span>
                            <input class="form-control" id="password" name="password" type="password" autocomplete="current-password" required>
                        </div>
                    </div>

                    <div class="d-flex align-items-center justify-content-between gap-3 mb-4">
                        <div class="form-check">
                            <input class="form-check-input" id="remember" name="remember" type="checkbox" <?= $email !== '' ? 'checked' : '' ?>>
                            <label class="form-check-label" for="remember">Remember me</label>
                        </div>
                        <a class="small auth-link" href="<?= e($baseUrl) ?>/register.php">Register</a>
                    </div>

                    <button class="btn btn-dark w-100" type="submit">
                        <i class="bi bi-box-arrow-in-right me-1"></i> Login
                    </button>
                </form>
                <p class="text-center mt-4 mb-0">
                    Don't have an account? <a class="auth-link" href="<?= e($baseUrl) ?>/register.php">Register</a>
                </p>
            </div>
        </div>
    </div>
</main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
