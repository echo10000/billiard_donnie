<?php
define('ALLOWED', true);
require_once __DIR__ . '/../includes/auth.php';
guard_role(['admin', 'director']);
$baseUrl = rtrim(BASE_URL, '/');

$tournamentStmt = $pdo->prepare('SELECT id, name, status, format, start_date FROM tournaments ORDER BY status = "active" DESC, start_date DESC, id DESC');
$tournamentStmt->execute();
$tournaments = $tournamentStmt->fetchAll();
$tournamentId = (int)($_GET['tournament_id'] ?? ($tournaments[0]['id'] ?? 0));

$selectedTournament = null;
if ($tournamentId > 0) {
    $selectedStmt = $pdo->prepare('SELECT id, name, start_date, end_date, venue, status, format, max_players FROM tournaments WHERE id = ?');
    $selectedStmt->execute([$tournamentId]);
    $selectedTournament = $selectedStmt->fetch();
}

if (!$selectedTournament && $tournaments) {
    $tournamentId = (int)$tournaments[0]['id'];
    $selectedStmt = $pdo->prepare('SELECT id, name, start_date, end_date, venue, status, format, max_players FROM tournaments WHERE id = ?');
    $selectedStmt->execute([$tournamentId]);
    $selectedTournament = $selectedStmt->fetch();
}

$counts = [
    'registered_players' => 0,
    'checked_in_players' => 0,
    'pending_matches' => 0,
    'active_matches' => 0,
    'completed_matches' => 0,
];

if ($selectedTournament) {
    $countsStmt = $pdo->prepare('SELECT
            (SELECT COUNT(*) FROM players p WHERE p.tournament_id = ?) AS registered_players,
            (SELECT COUNT(*) FROM players p WHERE p.tournament_id = ? AND p.checked_in = 1) AS checked_in_players,
            (SELECT COUNT(*) FROM matches m WHERE m.tournament_id = ? AND m.status = "pending") AS pending_matches,
            (SELECT COUNT(*) FROM matches m WHERE m.tournament_id = ? AND m.status = "active") AS active_matches,
            (SELECT COUNT(*) FROM matches m WHERE m.tournament_id = ? AND m.status = "completed") AS completed_matches');
    $countsStmt->execute(array_fill(0, 5, $tournamentId));
    foreach (($countsStmt->fetch() ?: []) as $key => $value) {
        $counts[$key] = (int)$value;
    }
}

$formatLabel = static function (?string $format): string {
    return ucwords(str_replace('_', ' ', (string)$format));
};
$statusBadge = static function (?string $status): string {
    return match ($status) {
        'active' => 'success',
        'completed' => 'secondary',
        default => 'warning',
    };
};
$query = $selectedTournament ? '?' . http_build_query(['tournament_id' => $tournamentId]) : '';
$registrationQuery = $selectedTournament ? '?' . http_build_query(['selected_tournament_id' => $tournamentId]) : '';
$liveScoreQuery = $selectedTournament ? '?' . http_build_query(['tournament_id' => $tournamentId]) : '';

require_once __DIR__ . '/../includes/header.php';
?>
<div class="page-header d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
    <div>
        <h1 class="h3 mb-0">Tournament Control Center</h1>
        <p class="text-muted mb-0">Pick an event, scan the match-day totals, and jump straight into the next task.</p>
    </div>
    <?php if ($tournaments): ?>
        <form method="get" class="overview-selector">
            <select class="form-select" name="tournament_id" aria-label="Tournament" onchange="this.form.submit()">
                <?php foreach ($tournaments as $t): ?>
                    <option value="<?= (int)$t['id'] ?>" <?= $tournamentId === (int)$t['id'] ? 'selected' : '' ?>>
                        <?= e($t['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <button class="btn btn-primary">Load</button>
        </form>
    <?php endif; ?>
</div>

<?php if (!$selectedTournament): ?>
    <div class="empty-state">
        <i class="bi bi-trophy"></i>
        <strong>No tournaments yet</strong>
        <span>Create a tournament before using the control center.</span>
        <a class="btn btn-primary mt-2" href="<?= $baseUrl ?>/admin/tournaments.php">Create Tournament</a>
    </div>
<?php else: ?>
    <section class="overview-hero mb-4">
        <div>
            <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                <h2 class="h5 mb-0"><?= e($selectedTournament['name']) ?></h2>
                <span class="badge text-bg-<?= $statusBadge($selectedTournament['status']) ?>"><?= e($selectedTournament['status']) ?></span>
                <span class="badge text-bg-info"><?= e($formatLabel($selectedTournament['format'])) ?></span>
            </div>
            <div class="overview-meta">
                <span><i class="bi bi-geo-alt"></i> <?= e($selectedTournament['venue'] ?: 'Venue TBD') ?></span>
                <span><i class="bi bi-calendar-event"></i> <?= e($selectedTournament['start_date'] ?: 'Start date TBD') ?></span>
                <span><i class="bi bi-people"></i> Max <?= (int)$selectedTournament['max_players'] ?> players</span>
            </div>
        </div>
    </section>

    <div class="overview-stat-grid mb-4">
        <div class="stat-card">
            <div class="stat-label">Registered Players</div>
            <div class="stat-number"><?= $counts['registered_players'] ?></div>
            <div class="text-muted small"><?= max(0, (int)$selectedTournament['max_players'] - $counts['registered_players']) ?> slots available</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Checked In</div>
            <div class="stat-number"><?= $counts['checked_in_players'] ?></div>
            <div class="text-muted small"><?= max(0, $counts['registered_players'] - $counts['checked_in_players']) ?> still waiting</div>
        </div>
        <div class="stat-card stat-card-matches">
            <div class="stat-label">Pending Matches</div>
            <div class="stat-number"><?= $counts['pending_matches'] ?></div>
            <div class="text-muted small">Ready for schedule or table assignment</div>
        </div>
        <div class="stat-card stat-card-matches">
            <div class="stat-label">Active Matches</div>
            <div class="stat-number"><?= $counts['active_matches'] ?></div>
            <div class="text-muted small">Currently in progress</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Completed Matches</div>
            <div class="stat-number"><?= $counts['completed_matches'] ?></div>
            <div class="text-muted small">Finalized match results</div>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <h2 class="h5 mb-3">Quick Actions</h2>
            <div class="overview-actions">
                <a class="btn btn-outline-primary" href="<?= $baseUrl ?>/admin/tournaments.php<?= $registrationQuery ?>"><i class="bi bi-person-plus"></i> Registration</a>
                <a class="btn btn-outline-primary" href="<?= $baseUrl ?>/admin/tournaments.php"><i class="bi bi-trophy"></i> Tournaments</a>
                <a class="btn btn-outline-primary" href="<?= $baseUrl ?>/director/checkin.php<?= $query ?>"><i class="bi bi-person-check"></i> Check-in</a>
                <a class="btn btn-outline-primary" href="<?= $baseUrl ?>/director/matches.php<?= $query ?>"><i class="bi bi-list-check"></i> Matches</a>
                <a class="btn btn-outline-primary" href="<?= $baseUrl ?>/director/schedule.php<?= $query ?>"><i class="bi bi-calendar2-week"></i> Schedule</a>
                <a class="btn btn-outline-primary" href="<?= $baseUrl ?>/admin/brackets.php<?= $query ?>"><i class="bi bi-diagram-3"></i> Brackets</a>
                <a class="btn btn-outline-primary" href="<?= $baseUrl ?>/scorekeeper/live-score.php<?= $liveScoreQuery ?>"><i class="bi bi-broadcast"></i> Live Score</a>
            </div>
        </div>
    </div>
<?php endif; ?>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
