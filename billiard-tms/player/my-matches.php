<?php
define('ALLOWED', true);
require_once __DIR__ . '/../includes/auth.php';
guard_role(['admin', 'player']);

$userId = current_user()['id'];
$baseUrl = rtrim(BASE_URL, '/');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf($_POST['csrf_token'] ?? null);
    $stmt = $pdo->prepare('UPDATE players SET checked_in = 1 WHERE user_id = ? AND tournament_id = ?');
    $stmt->execute([$userId, (int)$_POST['tournament_id']]);
    flash('success', 'You are checked in.');
    header('Location: ' . $baseUrl . '/player/my-matches.php');
    exit;
}

$playersStmt = $pdo->prepare('SELECT p.tournament_id, p.checked_in, t.name AS tournament_name, t.status FROM players p JOIN tournaments t ON t.id = p.tournament_id WHERE p.user_id = ? ORDER BY t.start_date DESC');
$playersStmt->execute([$userId]);
$registrations = $playersStmt->fetchAll();
$matches = getPlayerMatches($pdo, $userId);

require_once __DIR__ . '/../includes/header.php';
?>
<div class="page-header mb-3">
    <h1 class="h3 mb-0">My Matches</h1>
    <p class="text-muted mb-0">View your schedule, table assignments, and rack results.</p>
</div>
<?php foreach ($registrations as $reg): ?>
    <?php if ($reg['status'] === 'active' && !$reg['checked_in']): ?>
        <form method="post" class="alert alert-warning d-flex flex-wrap justify-content-between align-items-center gap-3">
            <span><?= e($reg['tournament_name']) ?> check-in is open.</span>
            <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
            <input type="hidden" name="tournament_id" value="<?= (int)$reg['tournament_id'] ?>">
            <button class="btn btn-primary">Check In</button>
        </form>
    <?php endif; ?>
<?php endforeach; ?>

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
        <span>Your upcoming and completed matches will appear here.</span>
    </div>
<?php endif; ?>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
