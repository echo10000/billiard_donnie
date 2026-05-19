<?php
if (!defined('ALLOWED')) {
    http_response_code(403);
    exit('Direct access denied.');
}
$user = current_user();
$base = rtrim(BASE_URL, '/');
$currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '';
$navClass = static function (string $path) use ($base, $currentPath): string {
    return str_starts_with($currentPath, $base . $path) ? 'nav-link active' : 'nav-link';
};
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?= e(csrfToken()) ?>">
    <title><?= e(APP_NAME) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= $base ?>/assets/css/style.css" rel="stylesheet">
</head>
<body class="app-shell">
<nav class="navbar navbar-expand-lg navbar-dark app-navbar">
    <div class="container-fluid">
        <a class="navbar-brand" href="<?= $base ?>/dashboard.php"><span class="brand-mark"><i class="bi bi-bullseye"></i></span>Billiard TMS</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-controls="mainNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="mainNav">
            <?php if ($user): ?>
                <ul class="navbar-nav me-auto">
                    <li class="nav-item"><a class="<?= $navClass('/dashboard.php') ?>" href="<?= $base ?>/dashboard.php">Dashboard</a></li>
                    <?php if ($user['role'] === 'admin'): ?>
                        <li class="nav-item"><a class="<?= $navClass('/admin/users.php') ?>" href="<?= $base ?>/admin/users.php">Users</a></li>
                        <li class="nav-item"><a class="<?= $navClass('/admin/tournaments.php') ?>" href="<?= $base ?>/admin/tournaments.php">Tournaments</a></li>
                        <li class="nav-item"><a class="<?= $navClass('/admin/brackets.php') ?>" href="<?= $base ?>/admin/brackets.php">Brackets</a></li>
                    <?php endif; ?>
                    <?php if (in_array($user['role'], ['admin', 'director'], true)): ?>
                        <?php if ($user['role'] === 'director'): ?>
                            <li class="nav-item"><a class="<?= $navClass('/admin/tournaments.php') ?>" href="<?= $base ?>/admin/tournaments.php">Tournaments</a></li>
                        <?php endif; ?>
                        <li class="nav-item"><a class="<?= $navClass('/director/matches.php') ?>" href="<?= $base ?>/director/matches.php">Matches</a></li>
                        <li class="nav-item"><a class="<?= $navClass('/director/schedule.php') ?>" href="<?= $base ?>/director/schedule.php">Schedule</a></li>
                        <li class="nav-item"><a class="<?= $navClass('/director/checkin.php') ?>" href="<?= $base ?>/director/checkin.php">Check-in</a></li>
                    <?php endif; ?>
                    <?php if (in_array($user['role'], ['admin', 'scorekeeper'], true)): ?>
                        <li class="nav-item"><a class="<?= $navClass('/scorekeeper/live-score.php') ?>" href="<?= $base ?>/scorekeeper/live-score.php">Live Score</a></li>
                    <?php endif; ?>
                    <?php if (in_array($user['role'], ['admin', 'player'], true)): ?>
                        <li class="nav-item"><a class="<?= $navClass('/player/my-matches.php') ?>" href="<?= $base ?>/player/my-matches.php">My Matches</a></li>
                    <?php endif; ?>
                    <li class="nav-item"><a class="<?= $navClass('/feedback.php') ?>" href="<?= $base ?>/feedback.php">Feedback</a></li>
                </ul>
                <div class="navbar-user d-flex flex-wrap align-items-center gap-2">
                    <span class="navbar-text"><?= e($user['name']) ?> <span class="badge text-bg-success"><?= e($user['role']) ?></span></span>
                    <a class="btn btn-outline-light btn-sm" href="<?= $base ?>/logout.php">Logout</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</nav>
<?php
$flashMessages = function_exists('getFlash') ? getFlash() : ($_SESSION['flash'] ?? []);
if (!function_exists('getFlash')) {
    unset($_SESSION['flash']);
}
if (isset($flashMessages['message'])) {
    $flashMessages = [$flashMessages];
}
?>
<?php if ($flashMessages): ?>
    <div class="container-fluid container-lg flash-stack">
        <?php foreach ($flashMessages as $message): ?>
            <div class="alert alert-<?= e($message['type'] ?? 'info') ?> alert-dismissible fade show">
                <?= e($message['message'] ?? '') ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
<main class="container-fluid container-lg mb-5">
