<?php
define('ALLOWED', true);
require_once __DIR__ . '/../includes/auth.php';
guard_role(['admin', 'director']);
$baseUrl = rtrim(BASE_URL, '/');

$tournaments = $pdo->query('SELECT id, name, format FROM tournaments ORDER BY start_date DESC')->fetchAll();
$tournamentId = (int)($_GET['tournament_id'] ?? ($_POST['tournament_id'] ?? ($tournaments[0]['id'] ?? 0)));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf($_POST['csrf_token'] ?? null);
    try {
        if ($_POST['action'] === 'generate') {
            generateBracket($pdo, $tournamentId);
            logAction($pdo, current_user()['id'], 'Generated bracket for tournament ' . $tournamentId);
            flash('success', 'Bracket generated.');
        } elseif ($_POST['action'] === 'create') {
            $stmt = $pdo->prepare('INSERT INTO matches (tournament_id, player1_id, player2_id, table_number, scheduled_time, status, race_to) VALUES (?, ?, ?, ?, NULLIF(?, ""), ?, ?)');
            $stmt->execute([
                $tournamentId,
                (int)$_POST['player1_id'],
                (int)$_POST['player2_id'],
                (int)$_POST['table_number'] ?: null,
                $_POST['scheduled_time'] ?? '',
                $_POST['status'],
                (int)$_POST['race_to'],
            ]);
            flash('success', 'Match created.');
        }
    } catch (Throwable $e) {
        flash('danger', $e->getMessage());
    }
    header('Location: ' . $baseUrl . '/director/matches.php?tournament_id=' . $tournamentId);
    exit;
}

$playersStmt = $pdo->prepare('SELECT p.id, u.name, p.fargo_rating FROM players p JOIN users u ON u.id = p.user_id WHERE p.tournament_id = ? ORDER BY p.fargo_rating DESC');
$playersStmt->execute([$tournamentId]);
$players = $playersStmt->fetchAll();

$matchesStmt = $pdo->prepare('SELECT m.id, m.table_number, m.scheduled_time, m.status, m.race_to,
        u1.name AS p1_name, u2.name AS p2_name, uw.name AS winner_name
    FROM matches m
    LEFT JOIN players p1 ON p1.id = m.player1_id LEFT JOIN users u1 ON u1.id = p1.user_id
    LEFT JOIN players p2 ON p2.id = m.player2_id LEFT JOIN users u2 ON u2.id = p2.user_id
    LEFT JOIN players pw ON pw.id = m.winner_id LEFT JOIN users uw ON uw.id = pw.user_id
    WHERE m.tournament_id = ? ORDER BY m.id');
$matchesStmt->execute([$tournamentId]);
$matches = $matchesStmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>
<div class="page-header d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
    <div>
        <h1 class="h3 mb-0">Matches</h1>
        <p class="text-muted mb-0">Generate brackets and create table-ready matches.</p>
    </div>
    <form method="get" class="action-stack">
        <select class="form-select" name="tournament_id">
            <?php foreach ($tournaments as $t): ?><option value="<?= (int)$t['id'] ?>" <?= $tournamentId === (int)$t['id'] ? 'selected' : '' ?>><?= e($t['name']) ?></option><?php endforeach; ?>
        </select>
        <button class="btn btn-primary">Load</button>
    </form>
</div>

<div class="action-stack justify-content-start mb-4">
    <form method="post" data-confirm="Regenerate this bracket? Existing matches and racks for this tournament will be replaced.">
        <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
        <input type="hidden" name="tournament_id" value="<?= $tournamentId ?>">
        <input type="hidden" name="action" value="generate">
        <button class="btn btn-success">Generate Bracket</button>
    </form>
    <button class="btn btn-outline-primary" data-bs-toggle="collapse" data-bs-target="#createMatch">Create Match</button>
</div>

<div class="collapse mb-4" id="createMatch">
    <div class="card"><div class="card-body">
        <h2 class="h5 mb-3">Create Match</h2>
        <form method="post" class="row g-3">
            <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
            <input type="hidden" name="tournament_id" value="<?= $tournamentId ?>">
            <input type="hidden" name="action" value="create">
            <div class="col-md-3"><label class="form-label">Player 1</label><select class="form-select" name="player1_id"><?php foreach ($players as $p): ?><option value="<?= (int)$p['id'] ?>"><?= e($p['name']) ?></option><?php endforeach; ?></select></div>
            <div class="col-md-3"><label class="form-label">Player 2</label><select class="form-select" name="player2_id"><?php foreach ($players as $p): ?><option value="<?= (int)$p['id'] ?>"><?= e($p['name']) ?></option><?php endforeach; ?></select></div>
            <div class="col-md-1"><label class="form-label">Table</label><input class="form-control" type="number" name="table_number" min="1" max="16"></div>
            <div class="col-md-2"><label class="form-label">Time</label><input class="form-control" type="datetime-local" name="scheduled_time"></div>
            <div class="col-md-1"><label class="form-label">Race</label><input class="form-control" type="number" name="race_to" value="5" min="1"></div>
            <div class="col-md-2"><label class="form-label">Status</label><select class="form-select" name="status"><option>pending</option><option>active</option></select></div>
            <div class="col-12"><button class="btn btn-primary">Save Match</button></div>
        </form>
    </div></div>
</div>

<?php if ($matches): ?>
    <div class="table-responsive">
        <table class="table table-striped align-middle">
            <thead><tr><th>ID</th><th>Player 1</th><th>Player 2</th><th>Table</th><th>Time</th><th>Status</th><th>Race</th><th>Winner</th></tr></thead>
            <tbody>
            <?php foreach ($matches as $m): ?>
                <tr>
                    <td><strong>#<?= (int)$m['id'] ?></strong></td>
                    <td><?= e($m['p1_name'] ?: 'TBD') ?></td>
                    <td><?= e($m['p2_name'] ?: 'TBD') ?></td>
                    <td><?= e((string)($m['table_number'] ?? 'TBD')) ?></td>
                    <td><?= e($m['scheduled_time'] ?: 'TBD') ?></td>
                    <td><span class="badge text-bg-<?= $m['status'] === 'completed' ? 'success' : ($m['status'] === 'active' ? 'warning' : 'secondary') ?>"><?= e($m['status']) ?></span></td>
                    <td><?= (int)$m['race_to'] ?></td>
                    <td><?= e($m['winner_name'] ?: '-') ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php else: ?>
    <div class="empty-state">
        <strong>No matches yet</strong>
        <span>Generate a bracket or create a match to populate this tournament.</span>
    </div>
<?php endif; ?>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
