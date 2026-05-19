<?php
define('ALLOWED', true);
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

if (!function_exists('e')) {
    function e(?string $value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}

$baseUrl = rtrim(BASE_URL, '/');
$appName = defined('APP_NAME') ? APP_NAME : 'Billiard TMS';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($appName) ?> | Tournament Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= e($baseUrl) ?>/assets/css/style.css" rel="stylesheet">
</head>
<body class="landing-page">
<nav class="navbar navbar-expand-lg navbar-dark landing-navbar sticky-top">
    <div class="container">
        <a class="navbar-brand fw-bold" href="<?= e($baseUrl) ?>/landing/">
            <span class="brand-mark"><i class="bi bi-circle-fill"></i></span>
            <?= e($appName) ?>
        </a>
        <div class="d-flex flex-wrap gap-2 ms-auto">
            <a class="nav-link" href="<?= e($baseUrl) ?>/login.php">Login</a>
            <a class="btn btn-outline-light btn-sm" href="<?= e($baseUrl) ?>/register.php">Register</a>
        </div>
    </div>
</nav>

<section class="landing-hero">
    <div class="container">
        <div class="hero-content">
            <p class="hero-kicker">Tournament operations for billiard clubs</p>
            <h1><?= e($appName) ?></h1>
            <p class="lead">Run tournaments with cleaner registration, live scoring, bracket progress, check-ins, and match schedules from one coordinated system.</p>
            <div class="hero-actions">
                <a class="btn btn-light btn-lg" href="<?= e($baseUrl) ?>/login.php">
                    <i class="bi bi-box-arrow-in-right me-1"></i> Login
                </a>
                <a class="btn btn-outline-light btn-lg" href="<?= e($baseUrl) ?>/register.php">
                    <i class="bi bi-person-plus me-1"></i> Register
                </a>
            </div>
        </div>
    </div>
</section>

<main>
    <section class="landing-section">
        <div class="container">
            <div class="section-heading">
                <h2 class="h1 mb-2">Built for match day control</h2>
                <p class="text-muted mb-0">Billiard TMS keeps directors, scorekeepers, and players aligned before the first break and through the final rack.</p>
            </div>

            <div class="feature-grid">
                <article class="feature-card">
                    <div class="feature-icon">
                        <i class="bi bi-trophy"></i>
                    </div>
                    <h3 class="h5">Tournament Management</h3>
                    <p class="text-muted mb-0">Create events, manage participants, and keep every role focused on the right tournament tasks.</p>
                </article>

                <article class="feature-card">
                    <div class="feature-icon">
                        <i class="bi bi-broadcast"></i>
                    </div>
                    <h3 class="h5">Live Scoring</h3>
                    <p class="text-muted mb-0">Give scorekeepers a fast scoring screen for active matches and table assignments.</p>
                </article>

                <article class="feature-card">
                    <div class="feature-icon">
                        <i class="bi bi-diagram-3"></i>
                    </div>
                    <h3 class="h5">Bracket Tracking</h3>
                    <p class="text-muted mb-0">Track bracket status clearly as players advance and tournament rounds progress.</p>
                </article>

                <article class="feature-card">
                    <div class="feature-icon">
                        <i class="bi bi-person-check"></i>
                    </div>
                    <h3 class="h5">Player Check-in</h3>
                    <p class="text-muted mb-0">Confirm arrivals quickly so directors can prepare matches with fewer delays.</p>
                </article>

                <article class="feature-card">
                    <div class="feature-icon">
                        <i class="bi bi-calendar2-week"></i>
                    </div>
                    <h3 class="h5">Match Scheduling</h3>
                    <p class="text-muted mb-0">Organize tables, opponents, and match times in a format that is easy to scan.</p>
                </article>
            </div>
        </div>
    </section>
</main>

<footer class="landing-footer">
    <div class="container d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2">
        <span>&copy; <?= date('Y') ?> <?= e($appName) ?>. Tournament management made cleaner.</span>
        <div class="d-flex gap-3">
            <a class="auth-link text-white" href="<?= e($baseUrl) ?>/login.php">Login</a>
            <a class="auth-link text-white" href="<?= e($baseUrl) ?>/register.php">Register</a>
        </div>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
