<?php
define('ALLOWED', true);
require_once __DIR__ . '/../includes/auth.php';
guard_role(['admin', 'director']);
$baseUrl = rtrim(BASE_URL, '/');

$tournaments = $pdo->query('SELECT id, name FROM tournaments ORDER BY start_date DESC')->fetchAll();
$tournamentId = (int)($_GET['tournament_id'] ?? ($_POST['tournament_id'] ?? ($tournaments[0]['id'] ?? 0)));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf($_POST['csrf_token'] ?? null);
    foreach ($_POST['matches'] ?? [] as $matchId => $data) {
        $stmt = $pdo->prepare('UPDATE matches SET table_number = ?, scheduled_time = NULLIF(?, ""), status = ? WHERE id = ? AND tournament_id = ?');
        $stmt->execute([(int)$data['table_number'] ?: null, $data['scheduled_time'] ?? '', $data['status'], (int)$matchId, $tournamentId]);
    }
    flash('success', 'Schedule saved.');
    header('Location: ' . $baseUrl . '/director/schedule.php?tournament_id=' . $tournamentId);
    exit;
}

$stmt = $pdo->prepare('SELECT m.id, m.table_number, m.scheduled_time, m.status,
        u1.name AS p1_name, u2.name AS p2_name
    FROM matches m
    LEFT JOIN players p1 ON p1.id = m.player1_id LEFT JOIN users u1 ON u1.id = p1.user_id
    LEFT JOIN players p2 ON p2.id = m.player2_id LEFT JOIN users u2 ON u2.id = p2.user_id
    WHERE m.tournament_id = ? AND m.status <> "completed"
    ORDER BY COALESCE(m.scheduled_time, "9999-12-31"), m.id');
$stmt->execute([$tournamentId]);
$matches = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>
<div class="page-header d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
    <div>
        <h1 class="h3 mb-0">Schedule Matches</h1>
        <p class="text-muted mb-0">Assign tables, times, and status for upcoming matches.</p>
    </div>
    <form method="get" class="action-stack">
        <select class="form-select" name="tournament_id">
            <?php foreach ($tournaments as $t): ?><option value="<?= (int)$t['id'] ?>" <?= $tournamentId === (int)$t['id'] ? 'selected' : '' ?>><?= e($t['name']) ?></option><?php endforeach; ?>
        </select>
        <button class="btn btn-primary">Load</button>
    </form>
</div>

<form method="post">
    <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
    <input type="hidden" name="tournament_id" value="<?= $tournamentId ?>">
    <?php if ($matches): ?>
        <div class="table-responsive">
            <table class="table table-striped align-middle">
                <thead><tr><th>Match</th><th>Players</th><th>Table</th><th>Scheduled Time</th><th>Status</th></tr></thead>
                <tbody>
                <?php foreach ($matches as $m): ?>
                    <tr>
                        <td><strong>#<?= (int)$m['id'] ?></strong></td>
                        <td><?= e($m['p1_name'] ?: 'TBD') ?> vs <?= e($m['p2_name'] ?: 'TBD') ?></td>
                        <td><input class="form-control" type="number" min="1" max="16" name="matches[<?= (int)$m['id'] ?>][table_number]" value="<?= e((string)$m['table_number']) ?>"></td>
                        <td><input class="form-control" type="datetime-local" name="matches[<?= (int)$m['id'] ?>][scheduled_time]" value="<?= $m['scheduled_time'] ? e(date('Y-m-d\TH:i', strtotime($m['scheduled_time']))) : '' ?>"></td>
                        <td><select class="form-select" name="matches[<?= (int)$m['id'] ?>][status]"><option value="pending" <?= $m['status'] === 'pending' ? 'selected' : '' ?>>pending</option><option value="active" <?= $m['status'] === 'active' ? 'selected' : '' ?>>active</option></select></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="action-stack justify-content-start mt-3">
            <button class="btn btn-success">Save Schedule</button>
        </div>
    <?php else: ?>
        <div class="empty-state">
            <strong>No matches to schedule</strong>
            <span>Pending and active matches for the selected tournament will appear here.</span>
        </div>
    <?php endif; ?>
</form>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
