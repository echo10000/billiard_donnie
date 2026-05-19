<?php
define('ALLOWED', true);
require_once __DIR__ . '/includes/auth.php';
require_login();

$user = current_user();
$role = $user['role'];
$baseUrl = rtrim(BASE_URL, '/');

if ($role === 'admin') {
    $totalPlayers = (int)$pdo->query('SELECT COUNT(*) FROM players')->fetchColumn();
    $activeTournaments = (int)$pdo->query("SELECT COUNT(*) FROM tournaments WHERE status = 'active'")->fetchColumn();
    $todayMatchesStmt = $pdo->prepare('SELECT COUNT(*) FROM matches WHERE DATE(scheduled_time) = CURDATE()');
    $todayMatchesStmt->execute();
    $matchesToday = (int)$todayMatchesStmt->fetchColumn();
    $recentActivity = $pdo->query('SELECT l.action, l.created_at, u.name
        FROM logs l
        LEFT JOIN users u ON u.id = l.user_id
        ORDER BY l.created_at DESC
        LIMIT 5')->fetchAll();
} elseif ($role === 'director') {
    $stmt = $pdo->prepare('SELECT id, name, start_date, end_date, status FROM tournaments WHERE created_by = ? OR status = "active" ORDER BY start_date DESC');
    $stmt->execute([$user['id']]);
    $directorTournaments = $stmt->fetchAll();
} elseif ($role === 'scorekeeper') {
    $activeMatch = $pdo->query("SELECT m.id, m.table_number, m.scheduled_time, t.name AS tournament_name FROM matches m JOIN tournaments t ON t.id = m.tournament_id WHERE m.status IN ('pending','active') ORDER BY m.scheduled_time IS NULL, m.scheduled_time LIMIT 1")->fetch();
} else {
    $matches = getPlayerMatches($pdo, (int)$user['id']);
    $playerStmt = $pdo->prepare('SELECT p.checked_in, t.name AS tournament_name FROM players p JOIN tournaments t ON t.id = p.tournament_id WHERE p.user_id = ? ORDER BY p.registered_at DESC LIMIT 1');
    $playerStmt->execute([$user['id']]);
    $playerInfo = $playerStmt->fetch();
}

require_once __DIR__ . '/includes/header.php';
?>
<div class="page-header d-flex align-items-center justify-content-between gap-3 mb-3">
    <div>
        <h1 class="h3 mb-0">Dashboard</h1>
        <p class="text-muted mb-0">Tournament operations at a glance.</p>
    </div>
    <span class="badge text-bg-secondary"><?= e(ucfirst($role)) ?></span>
</div>

<?php if ($role === 'admin'): ?>
    <div class="dashboard-grid">
        <div class="stat-card stat-card-players">
            <div class="stat-label">Total Players</div>
            <div class="stat-number"><?= $totalPlayers ?></div>
        </div>
        <div class="stat-card stat-card-tournaments">
            <div class="stat-label">Active Tournaments</div>
            <div class="stat-number"><?= $activeTournaments ?></div>
        </div>
        <div class="stat-card stat-card-matches">
            <div class="stat-label">Matches Today</div>
            <div class="stat-number"><?= $matchesToday ?></div>
        </div>
    </div>
    <div class="action-stack justify-content-start mt-4">
        <a class="btn btn-primary" href="<?= $baseUrl ?>/admin/users.php">Manage Users</a>
        <a class="btn btn-primary" href="<?= $baseUrl ?>/admin/tournaments.php">Manage Tournaments</a>
        <a class="btn btn-outline-secondary" href="<?= $baseUrl ?>/admin/brackets.php">View Brackets</a>
        <a class="btn btn-outline-secondary" href="<?= $baseUrl ?>/scorekeeper/live-score.php">Score a Match</a>
    </div>
    <section class="activity-panel mt-4">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <h2 class="h5 mb-0">Recent Activity</h2>
            <span class="text-muted small">Latest 5</span>
        </div>
        <?php if ($recentActivity): ?>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0">
                    <thead><tr><th>Action</th><th>User</th><th>Time</th></tr></thead>
                    <tbody>
                    <?php foreach ($recentActivity as $item): ?>
                        <tr>
                            <td><?= e($item['action']) ?></td>
                            <td><?= e($item['name'] ?: 'System') ?></td>
                            <td><time datetime="<?= e($item['created_at']) ?>"><?= e($item['created_at']) ?></time></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <strong>No recent activity</strong>
                <span>System actions will appear here as users manage tournaments and matches.</span>
            </div>
        <?php endif; ?>
    </section>
<?php elseif ($role === 'director'): ?>
    <?php if ($directorTournaments): ?>
        <div class="table-responsive">
            <table class="table table-striped align-middle">
                <thead><tr><th>Tournament</th><th>Dates</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
                <tbody>
                <?php foreach ($directorTournaments as $t): ?>
                    <tr>
                        <td><strong><?= e($t['name']) ?></strong></td>
                        <td><?= e($t['start_date']) ?> to <?= e($t['end_date']) ?></td>
                        <td><span class="badge text-bg-info"><?= e($t['status']) ?></span></td>
                        <td>
                            <div class="action-stack">
                                <a class="btn btn-sm btn-outline-primary" href="<?= $baseUrl ?>/director/matches.php?tournament_id=<?= (int)$t['id'] ?>">Matches</a>
                                <a class="btn btn-sm btn-outline-secondary" href="<?= $baseUrl ?>/director/schedule.php?tournament_id=<?= (int)$t['id'] ?>">Schedule</a>
                                <a class="btn btn-sm btn-outline-success" href="<?= $baseUrl ?>/director/checkin.php?tournament_id=<?= (int)$t['id'] ?>">Check-in</a>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="empty-state">
            <strong>No tournaments available</strong>
            <span>Active or assigned tournaments will appear here.</span>
        </div>
    <?php endif; ?>
<?php elseif ($role === 'scorekeeper'): ?>
    <div class="card"><div class="card-body">
        <h2 class="h5">Assigned Active Match</h2>
        <?php if ($activeMatch): ?>
            <p class="mb-3"><?= e($activeMatch['tournament_name']) ?>, table <?= e((string)($activeMatch['table_number'] ?? 'TBD')) ?></p>
            <a class="btn btn-lg btn-success" href="<?= $baseUrl ?>/scorekeeper/live-score.php?match_id=<?= (int)$activeMatch['id'] ?>">Open Score Entry</a>
        <?php else: ?>
            <div class="empty-state">
                <strong>No active match</strong>
                <span>Pending or active assignments will appear here when they are ready.</span>
            </div>
        <?php endif; ?>
    </div></div>
<?php else: ?>
    <div class="card mb-3"><div class="card-body">
        <h2 class="h5">Check-in</h2>
        <p class="mb-0"><?= $playerInfo ? e($playerInfo['tournament_name']) . ': ' . ($playerInfo['checked_in'] ? 'Checked in' : 'Not checked in') : 'No tournament registration found.' ?></p>
    </div></div>
    <?php if ($matches): ?>
        <div class="table-responsive">
            <table class="table table-striped align-middle">
                <thead><tr><th>Tournament</th><th>Opponent</th><th>Table</th><th>Time</th><th>Status</th></tr></thead>
                <tbody>
                <?php foreach ($matches as $m): ?>
                    <tr>
                        <td><strong><?= e($m['tournament_name']) ?></strong></td>
                        <td><?= e($m['opponent_name'] ?: 'TBD') ?></td>
                        <td><?= e((string)($m['table_number'] ?? 'TBD')) ?></td>
                        <td><?= e($m['scheduled_time'] ?: 'TBD') ?></td>
                        <td><span class="badge text-bg-secondary"><?= e($m['status']) ?></span></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="empty-state">
            <strong>No matches scheduled</strong>
            <span>Your tournament matches will appear here once they are assigned.</span>
        </div>
    <?php endif; ?>
<?php endif; ?>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
