<?php
define('ALLOWED', true);
require_once __DIR__ . '/../includes/auth.php';
guard_role(['admin', 'player']);

$userId = current_user()['id'];
$baseUrl = rtrim(BASE_URL, '/');
$search = trim($_GET['q'] ?? '');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf($_POST['csrf_token'] ?? null);
    $stmt = $pdo->prepare('UPDATE players SET checked_in = 1 WHERE user_id = ? AND tournament_id = ?');
    $stmt->execute([$userId, (int)$_POST['tournament_id']]);
    flash('success', 'You are checked in.');
    header('Location: ' . $baseUrl . '/player/my-matches.php?' . http_build_query(['q' => $_POST['q'] ?? '']));
    exit;
}

$playersStmt = $pdo->prepare('SELECT p.tournament_id, p.checked_in, t.name AS tournament_name, t.status FROM players p JOIN tournaments t ON t.id = p.tournament_id WHERE p.user_id = ? ORDER BY t.start_date DESC');
$playersStmt->execute([$userId]);
$registrations = $playersStmt->fetchAll();
$allMatches = getPlayerMatches($pdo, $userId);
$nextMatch = null;
foreach ($allMatches as $match) {
    if ($match['status'] !== 'completed') {
        $nextMatch = $match;
        break;
    }
}
$matches = $allMatches;
if ($search !== '') {
    $needle = strtolower($search);
    $matches = array_values(array_filter($matches, static function (array $match) use ($needle): bool {
        $haystack = implode(' ', [
            $match['id'],
            $match['tournament_name'],
            $match['opponent_name'] ?: 'TBD',
            $match['table_number'] ?: 'TBD',
            $match['scheduled_time'] ?: 'TBD',
            $match['status'],
        ]);
        return str_contains(strtolower($haystack), $needle);
    }));
}

require_once __DIR__ . '/../includes/header.php';
?>
<div class="page-header mb-3">
    <h1 class="h3 mb-0">My Matches</h1>
    <p class="text-muted mb-0">View your schedule, table assignments, and rack results.</p>
</div>
<form method="get" class="card mb-4">
    <div class="card-body row g-3 align-items-end">
        <div class="col-md-9">
            <label class="form-label" for="myMatchSearch">Search My Matches</label>
            <input class="form-control" id="myMatchSearch" name="q" value="<?= e($search) ?>" placeholder="Search by tournament, opponent, table, time, status, or match ID">
        </div>
        <div class="col-md-3 action-stack justify-content-start">
            <button class="btn btn-primary" type="submit">Search</button>
            <?php if ($search !== ''): ?>
                <a class="btn btn-outline-secondary" href="<?= $baseUrl ?>/player/my-matches.php">Clear</a>
            <?php endif; ?>
        </div>
    </div>
</form>
<?php foreach ($registrations as $reg): ?>
    <?php if ($reg['status'] === 'active' && !$reg['checked_in']): ?>
        <form method="post" class="alert alert-warning d-flex flex-wrap justify-content-between align-items-center gap-3">
            <span><?= e($reg['tournament_name']) ?> check-in is open.</span>
            <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
            <input type="hidden" name="tournament_id" value="<?= (int)$reg['tournament_id'] ?>">
            <input type="hidden" name="q" value="<?= e($search) ?>">
            <button class="btn btn-primary">Check In</button>
        </form>
    <?php endif; ?>
<?php endforeach; ?>

<?php if ($nextMatch): ?>
    <?php $nextScores = rackScores($pdo, (int)$nextMatch['id']); ?>
    <section class="card mb-3"><div class="card-body">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
            <div>
                <p class="hero-kicker text-success mb-1">Your next match</p>
                <h2 class="h5 mb-2"><?= e($nextMatch['tournament_name']) ?></h2>
                <p class="mb-0">Opponent: <strong><?= e($nextMatch['opponent_name'] ?: 'TBD') ?></strong></p>
            </div>
            <span class="badge text-bg-<?= $nextMatch['status'] === 'active' ? 'warning' : 'secondary' ?>"><?= e($nextMatch['status']) ?></span>
        </div>
        <div class="row g-3 mt-2">
            <div class="col-md-3">
                <div class="stat-card h-100">
                    <div class="stat-label">Table</div>
                    <div class="h4 mb-0"><?= e((string)($nextMatch['table_number'] ?? 'TBD')) ?></div>
                </div>
            </div>
            <div class="col-md-5">
                <div class="stat-card h-100">
                    <div class="stat-label">Time</div>
                    <div class="h5 mb-0"><?= e($nextMatch['scheduled_time'] ?: 'TBD') ?></div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stat-card h-100">
                    <div class="stat-label">Current Rack Score</div>
                    <div class="h4 mb-0"><?= $nextScores['p1'] ?> - <?= $nextScores['p2'] ?></div>
                </div>
            </div>
        </div>
    </div></section>
<?php endif; ?>

<?php if ($matches): ?>
    <div class="table-responsive">
        <table class="table table-striped align-middle">
            <thead><tr><th>Tournament</th><th>Opponent</th><th>Table</th><th>Time</th><th>Status</th><th>Result</th><th>Rack Breakdown</th></tr></thead>
            <tbody>
            <?php foreach ($matches as $m): $scores = rackScores($pdo, (int)$m['id']); ?>
                <tr>
                    <td><strong><?= e($m['tournament_name']) ?></strong></td>
                    <td><?= e($m['opponent_name'] ?: 'TBD') ?></td>
                    <td><?= e((string)($m['table_number'] ?? 'TBD')) ?></td>
                    <td><?= e($m['scheduled_time'] ?: 'TBD') ?></td>
                    <td><span class="badge text-bg-<?= $m['status'] === 'completed' ? 'success' : ($m['status'] === 'active' ? 'warning' : 'secondary') ?>"><?= e($m['status']) ?></span></td>
                    <td>
                        <?php if ($m['status'] === 'completed'): ?>
                            <?= (int)$m['winner_id'] === (int)$m['player_id'] ? 'Win' : 'Loss' ?>
                        <?php else: ?>Pending<?php endif; ?>
                    </td>
                    <td><?= $scores['p1'] ?> - <?= $scores['p2'] ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php else: ?>
    <div class="empty-state">
        <strong>No matches assigned</strong>
        <span><?= $search !== '' ? 'No matches match your search. Clear the search to see your full schedule.' : 'Your upcoming and completed matches will appear here after the bracket is generated.' ?></span>
    </div>
<?php endif; ?>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
