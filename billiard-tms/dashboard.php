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

$renderActionCard = static function (string $icon, string $title, string $body, string $href, string $label, string $variant = 'primary') use ($baseUrl): void {
    ?>
    <div class="col">
        <article class="card h-100">
            <div class="card-body d-flex flex-column">
                <div class="feature-icon mb-3"><i class="bi <?= e($icon) ?>"></i></div>
                <h2 class="h5 mb-2"><?= e($title) ?></h2>
                <p class="text-muted flex-grow-1"><?= e($body) ?></p>
                <a class="btn btn-<?= e($variant) ?> align-self-start" href="<?= e($baseUrl . $href) ?>">
                    <?= e($label) ?>
                </a>
            </div>
        </article>
    </div>
    <?php
};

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
    <div class="mt-4 mb-2">
        <h2 class="h5 mb-1">Start Here</h2>
        <p class="text-muted mb-0">Set up the event first, then keep brackets and live scoring moving.</p>
    </div>
    <div class="row row-cols-1 row-cols-md-2 row-cols-xl-4 g-3 mb-4">
        <?php $renderActionCard('bi-trophy', 'Create or Update Events', 'Add tournaments, assign a director, register players, and keep tournament details current.', '/admin/tournaments.php', 'Manage Tournaments'); ?>
        <?php $renderActionCard('bi-people', 'Prepare User Access', 'Invite or update Admin, Director, Scorekeeper, and Player accounts before the room gets busy.', '/admin/users.php', 'Manage Users', 'outline-primary'); ?>
        <?php $renderActionCard('bi-diagram-3', 'Review Brackets', 'Check bracket progress and correct match results when the tournament is already underway.', '/admin/brackets.php', 'View Brackets', 'outline-secondary'); ?>
        <?php $renderActionCard('bi-broadcast', 'Open Live Scoring', 'Jump into the scorekeeper view when a table needs immediate score entry support.', '/scorekeeper/live-score.php', 'Score a Match', 'outline-secondary'); ?>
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
                <i class="bi bi-clock-history"></i>
                <strong>No recent activity</strong>
                <span>Once users create tournaments, generate brackets, or score matches, the latest actions will appear here.</span>
            </div>
        <?php endif; ?>
    </section>
<?php elseif ($role === 'director'): ?>
    <div class="mt-2 mb-2">
        <h2 class="h5 mb-1">Run Your Tournament</h2>
        <p class="text-muted mb-0">Work left to right: confirm arrivals, build matches, then publish table assignments.</p>
    </div>
    <div class="row row-cols-1 row-cols-md-3 g-3 mb-4">
        <?php $renderActionCard('bi-person-check', 'Check Players In', 'Mark arrivals so only ready players move into the bracket and match flow.', '/director/checkin.php', 'Open Check-in', 'outline-primary'); ?>
        <?php $renderActionCard('bi-list-check', 'Build Matches', 'Generate brackets, create matches, and update match status as tables become ready.', '/director/matches.php', 'Manage Matches'); ?>
        <?php $renderActionCard('bi-calendar2-week', 'Set the Schedule', 'Assign tables and times so players and scorekeepers know what is next.', '/director/schedule.php', 'Open Schedule', 'outline-secondary'); ?>
    </div>
    <?php if ($directorTournaments): ?>
        <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
            <h2 class="h5 mb-0">Your Tournaments</h2>
            <span class="text-muted small"><?= count($directorTournaments) ?> available</span>
        </div>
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
            <i class="bi bi-trophy"></i>
            <strong>No tournaments available</strong>
            <span>Ask an admin to assign you to a tournament. When one is active, use this dashboard to open check-in, matches, and scheduling.</span>
        </div>
    <?php endif; ?>
<?php elseif ($role === 'scorekeeper'): ?>
    <div class="mt-2 mb-2">
        <h2 class="h5 mb-1">Scorekeeper Flow</h2>
        <p class="text-muted mb-0">Open the live score screen, confirm the table, then submit rack results as play progresses.</p>
    </div>
    <div class="row row-cols-1 row-cols-md-3 g-3 mb-4">
        <?php $renderActionCard('bi-broadcast', 'Enter Live Scores', 'Use the live scoring screen for rack-by-rack updates on pending and active matches.', '/scorekeeper/live-score.php', 'Open Live Score'); ?>
        <?php $renderActionCard('bi-search', 'Find a Match', 'If the next match is not listed below, open live scoring and choose the match from the selector.', '/scorekeeper/live-score.php', 'Choose Match', 'outline-primary'); ?>
        <?php $renderActionCard('bi-chat-square-text', 'Report an Issue', 'Send feedback if a player name, table, or match assignment looks wrong.', '/feedback.php', 'Send Feedback', 'outline-secondary'); ?>
    </div>
    <div class="card"><div class="card-body">
        <h2 class="h5">Next Match to Score</h2>
        <?php if ($activeMatch): ?>
            <p class="mb-3">
                <strong><?= e($activeMatch['tournament_name']) ?></strong><br>
                Table <?= e((string)($activeMatch['table_number'] ?? 'TBD')) ?>
                <?php if ($activeMatch['scheduled_time']): ?>
                    <span class="text-muted">at <?= e($activeMatch['scheduled_time']) ?></span>
                <?php endif; ?>
            </p>
            <a class="btn btn-lg btn-success" href="<?= $baseUrl ?>/scorekeeper/live-score.php?match_id=<?= (int)$activeMatch['id'] ?>"><i class="bi bi-play-circle me-1"></i> Open Score Entry</a>
        <?php else: ?>
            <div class="empty-state">
                <i class="bi bi-hourglass-split"></i>
                <strong>No active match</strong>
                <span>Pending or active matches will appear here when a director creates them. You can still open Live Score to check the full match list.</span>
                <a class="btn btn-outline-primary" href="<?= $baseUrl ?>/scorekeeper/live-score.php">Check Live Score</a>
            </div>
        <?php endif; ?>
    </div></div>
<?php else: ?>
    <div class="mt-2 mb-2">
        <h2 class="h5 mb-1">Player Next Steps</h2>
        <p class="text-muted mb-0">Check in when your event is active, watch your table assignment, and review results after each match.</p>
    </div>
    <div class="row row-cols-1 row-cols-md-3 g-3 mb-4">
        <?php $renderActionCard('bi-person-check', 'Check In', 'Open My Matches to check in for an active tournament and confirm you are ready to play.', '/player/my-matches.php', 'Open My Matches'); ?>
        <?php $renderActionCard('bi-table', 'Find Your Table', 'Review your next opponent, table number, scheduled time, and match status.', '/player/my-matches.php', 'View Schedule', 'outline-primary'); ?>
        <?php $renderActionCard('bi-chat-square-text', 'Ask for Help', 'Send feedback if your registration, opponent, or match result needs attention.', '/feedback.php', 'Send Feedback', 'outline-secondary'); ?>
    </div>
    <div class="card mb-3"><div class="card-body">
        <h2 class="h5">Check-in</h2>
        <?php if ($playerInfo): ?>
            <p class="mb-3">
                <strong><?= e($playerInfo['tournament_name']) ?></strong>:
                <span class="badge text-bg-<?= $playerInfo['checked_in'] ? 'success' : 'warning' ?>"><?= $playerInfo['checked_in'] ? 'Checked in' : 'Not checked in' ?></span>
            </p>
            <?php if (!$playerInfo['checked_in']): ?>
                <a class="btn btn-primary" href="<?= $baseUrl ?>/player/my-matches.php"><i class="bi bi-person-check me-1"></i> Go to Check-in</a>
            <?php endif; ?>
        <?php else: ?>
            <div class="empty-state">
                <i class="bi bi-person-plus"></i>
                <strong>No tournament registration found</strong>
                <span>Ask an admin or director to register you for a tournament. Once registered, your check-in status and matches will appear here.</span>
            </div>
        <?php endif; ?>
    </div></div>
    <?php if ($matches): ?>
        <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
            <h2 class="h5 mb-0">My Matches</h2>
            <a class="btn btn-sm btn-outline-primary" href="<?= $baseUrl ?>/player/my-matches.php">View All</a>
        </div>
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
            <i class="bi bi-calendar-event"></i>
            <strong>No matches scheduled</strong>
            <span>Your tournament matches will appear here once a director generates the bracket or creates your table assignment.</span>
            <a class="btn btn-outline-primary" href="<?= $baseUrl ?>/player/my-matches.php">Refresh My Matches</a>
        </div>
    <?php endif; ?>
<?php endif; ?>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
