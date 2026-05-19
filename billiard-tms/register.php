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

function register_flash(string $type, string $message): void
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

function register_is_list_array(array $value): bool
{
    return $value === [] || array_keys($value) === range(0, count($value) - 1);
}

function register_take_flash(): array
{
    if (function_exists('getFlash')) {
        $flash = getFlash();
        if ($flash) {
            return is_array($flash) && register_is_list_array($flash) ? $flash : [$flash];
        }
    }

    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);

    return is_array($messages) ? $messages : [];
}

$baseUrl = rtrim(BASE_URL, '/');

if (!empty($_SESSION['user'])) {
    header('Location: ' . $baseUrl . '/dashboard.php');
    exit;
}

$name = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    $csrfToken = $_POST['csrf_token'] ?? null;
    $csrfValid = !empty($_SESSION['csrf_token'])
        && is_string($csrfToken)
        && hash_equals($_SESSION['csrf_token'], $csrfToken);

    if (!$csrfValid) {
        register_flash('danger', 'Your session token expired. Please try again.');
    } elseif ($name === '' || $email === '' || $password === '' || $confirmPassword === '') {
        register_flash('danger', 'All fields are required.');
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        register_flash('danger', 'Enter a valid email address.');
    } elseif (strlen($password) < 8) {
        register_flash('danger', 'Password must be at least 8 characters.');
    } elseif ($password !== $confirmPassword) {
        register_flash('danger', 'Password confirmation does not match.');
    } else {
        $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);

        if ($stmt->fetch()) {
            register_flash('danger', 'An account already exists for that email address.');
        } else {
            try {
                $stmt = $pdo->prepare('INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, ?)');
                $stmt->execute([
                    $name,
                    $email,
                    password_hash($password, PASSWORD_BCRYPT),
                    'player',
                ]);

                register_flash('success', 'Account created. Please log in.');
                header('Location: ' . $baseUrl . '/login.php');
                exit;
            } catch (PDOException $e) {
                register_flash('danger', 'Registration could not be completed. Please try again.');
            }
        }
    }
}

$flashMessages = register_take_flash();
$csrfToken = function_exists('csrfToken')
    ? csrfToken()
    : ($_SESSION['csrf_token'] ??= bin2hex(random_bytes(32)));
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Register | <?= e(defined('APP_NAME') ? APP_NAME : 'Billiard TMS') ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= e($baseUrl) ?>/assets/css/style.css" rel="stylesheet">
</head>
<body class="login-bg">
<main class="auth-shell">
    <div class="auth-layout">
        <section class="auth-copy">
            <p class="hero-kicker">Join the tournament</p>
            <h1>Create your player access</h1>
            <p>Register once, then check in, follow schedules, and stay connected to your tournament matches.</p>
        </section>

        <div class="card auth-card border-0">
            <div class="card-body">
                <div class="text-center mb-4">
                    <div class="auth-mark mx-auto">
                        <i class="bi bi-person-plus-fill fs-4"></i>
                    </div>
                    <h2 class="h3 mb-1">Create player account</h2>
                    <p class="text-muted mb-0">Register as a player for tournament access.</p>
                </div>

                <?php foreach ($flashMessages as $message): ?>
                    <div class="alert alert-<?= e($message['type'] ?? 'info') ?> alert-dismissible fade show" role="alert">
                        <?= e($message['message'] ?? (string)$message) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endforeach; ?>

                <form method="post" class="needs-validation" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

                    <div class="mb-3">
                        <label class="form-label" for="name">Full name</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-person"></i></span>
                            <input class="form-control" id="name" name="name" type="text" value="<?= e($name) ?>" autocomplete="name" required>
                            <div class="invalid-feedback">Enter your name.</div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="email">Email address</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                            <input class="form-control" id="email" name="email" type="email" value="<?= e($email) ?>" autocomplete="email" required>
                            <div class="invalid-feedback">Enter a valid email address.</div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="password">Password</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-lock"></i></span>
                            <input class="form-control" id="password" name="password" type="password" autocomplete="new-password" minlength="8" required>
                            <div class="invalid-feedback">Use at least 8 characters.</div>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label" for="confirm_password">Confirm password</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-shield-lock"></i></span>
                            <input class="form-control" id="confirm_password" name="confirm_password" type="password" autocomplete="new-password" minlength="8" required>
                            <div class="invalid-feedback">Passwords must match.</div>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label" for="role">Role</label>
                        <select class="form-select" id="role" name="role" required>
                            <option value="player" selected>Player</option>
                        </select>
                        <div class="form-text">Admin and director roles are assigned by an administrator.</div>
                    </div>

                    <button class="btn btn-dark w-100" type="submit">
                        <i class="bi bi-check2-circle me-1"></i> Create account
                    </button>
                </form>

                <p class="text-center mt-4 mb-0">
                    <a class="auth-link" href="<?= e($baseUrl) ?>/login.php">Already have an account? Login</a>
                </p>
            </div>
        </div>
    </div>
</main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
(() => {
    const form = document.querySelector('.needs-validation');
    const password = document.getElementById('password');
    const confirmPassword = document.getElementById('confirm_password');

    const validateMatch = () => {
        confirmPassword.setCustomValidity(
            password.value && confirmPassword.value && password.value !== confirmPassword.value
                ? 'Passwords do not match'
                : ''
        );
    };

    password.addEventListener('input', validateMatch);
    confirmPassword.addEventListener('input', validateMatch);

    form.addEventListener('submit', (event) => {
        validateMatch();

        if (!form.checkValidity()) {
            event.preventDefault();
            event.stopPropagation();
        }

        form.classList.add('was-validated');
    });
})();
</script>
</body>
</html>
