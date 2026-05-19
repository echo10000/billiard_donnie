<?php
if (!defined('ALLOWED')) {
    http_response_code(403);
    exit('Direct access denied.');
}
$user = current_user();
$base = rtrim(BASE_URL, '/');
$currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '';
$isActive = static function (string $path) use ($base, $currentPath): bool {
    return str_starts_with($currentPath, $base . $path);
};
$navClass = static function (string $path) use ($isActive): string {
    return $isActive($path) ? 'nav-link active' : 'nav-link';
};
$dropdownClass = static function (array $paths) use ($isActive): string {
    foreach ($paths as $path) {
        if ($isActive($path)) {
            return 'nav-link dropdown-toggle active';
        }
    }
    return 'nav-link dropdown-toggle';
};
$dropdownItemClass = static function (string $path) use ($isActive): string {
    return $isActive($path) ? 'dropdown-item active' : 'dropdown-item';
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
                        <li class="nav-item dropdown">
                            <a class="<?= $dropdownClass(['/admin/users.php', '/admin/tournaments.php', '/admin/brackets.php']) ?>" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                Manage
                            </a>
                            <ul class="dropdown-menu app-dropdown">
                                <li><a class="<?= $dropdownItemClass('/admin/users.php') ?>" href="<?= $base ?>/admin/users.php"><i class="bi bi-people"></i> Users</a></li>
                                <li><a class="<?= $dropdownItemClass('/admin/tournaments.php') ?>" href="<?= $base ?>/admin/tournaments.php"><i class="bi bi-trophy"></i> Tournaments</a></li>
                                <li><a class="<?= $dropdownItemClass('/admin/brackets.php') ?>" href="<?= $base ?>/admin/brackets.php"><i class="bi bi-diagram-3"></i> Brackets</a></li>
                            </ul>
                        </li>
                    <?php elseif ($user['role'] === 'director'): ?>
                        <li class="nav-item dropdown">
                            <a class="<?= $dropdownClass(['/admin/tournaments.php']) ?>" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                Manage
                            </a>
                            <ul class="dropdown-menu app-dropdown">
                                <li><a class="<?= $dropdownItemClass('/admin/tournaments.php') ?>" href="<?= $base ?>/admin/tournaments.php"><i class="bi bi-trophy"></i> Tournaments</a></li>
                            </ul>
                        </li>
                    <?php endif; ?>
                    <?php if (in_array($user['role'], ['admin', 'director'], true)): ?>
                        <li class="nav-item dropdown">
                            <a class="<?= $dropdownClass(['/director/overview.php', '/director/matches.php', '/director/schedule.php', '/director/checkin.php']) ?>" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                Operations
                            </a>
                            <ul class="dropdown-menu app-dropdown">
                                <li><a class="<?= $dropdownItemClass('/director/overview.php') ?>" href="<?= $base ?>/director/overview.php"><i class="bi bi-speedometer2"></i> Overview</a></li>
                                <li><a class="<?= $dropdownItemClass('/director/matches.php') ?>" href="<?= $base ?>/director/matches.php"><i class="bi bi-list-check"></i> Matches</a></li>
                                <li><a class="<?= $dropdownItemClass('/director/schedule.php') ?>" href="<?= $base ?>/director/schedule.php"><i class="bi bi-calendar2-week"></i> Schedule</a></li>
                                <li><a class="<?= $dropdownItemClass('/director/checkin.php') ?>" href="<?= $base ?>/director/checkin.php"><i class="bi bi-person-check"></i> Check-in</a></li>
                            </ul>
                        </li>
                    <?php endif; ?>
                    <?php if (in_array($user['role'], ['admin', 'director', 'scorekeeper'], true)): ?>
                        <li class="nav-item dropdown">
                            <a class="<?= $dropdownClass(['/scorekeeper/live-score.php']) ?>" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                Scoring
                            </a>
                            <ul class="dropdown-menu app-dropdown">
                                <li><a class="<?= $dropdownItemClass('/scorekeeper/live-score.php') ?>" href="<?= $base ?>/scorekeeper/live-score.php"><i class="bi bi-broadcast"></i> Live Score</a></li>
                            </ul>
                        </li>
                    <?php endif; ?>
                    <?php if ($user['role'] === 'player'): ?>
                        <li class="nav-item dropdown">
                            <a class="<?= $dropdownClass(['/player/my-matches.php']) ?>" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                Player
                            </a>
                            <ul class="dropdown-menu app-dropdown">
                                <li><a class="<?= $dropdownItemClass('/player/my-matches.php') ?>" href="<?= $base ?>/player/my-matches.php"><i class="bi bi-person-lines-fill"></i> My Matches</a></li>
                            </ul>
                        </li>
                    <?php endif; ?>
                </ul>
                <ul class="navbar-nav navbar-user">
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle user-menu-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <span class="user-name"><?= e($user['name']) ?></span>
                            <span class="badge text-bg-success"><?= e($user['role']) ?></span>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end app-dropdown user-dropdown">
                            <li class="dropdown-header">
                                <strong><?= e($user['name']) ?></strong>
                                <span><?= e(ucfirst($user['role'])) ?></span>
                            </li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="<?= $dropdownItemClass('/feedback.php') ?>" href="<?= $base ?>/feedback.php"><i class="bi bi-chat-square-text"></i> Feedback</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item text-danger" href="<?= $base ?>/logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a></li>
                        </ul>
                    </li>
                </ul>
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
