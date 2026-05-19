<?php
define('ALLOWED', true);
require_once __DIR__ . '/../includes/auth.php';
guard_role(['admin', 'director']);
$baseUrl = rtrim(BASE_URL, '/');

$tournaments = $pdo->query('SELECT id, name FROM tournaments ORDER BY start_date DESC')->fetchAll();
$tournamentId = (int)($_GET['tournament_id'] ?? ($_POST['tournament_id'] ?? ($tournaments[0]['id'] ?? 0)));
$search = trim($_GET['q'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf($_POST['csrf_token'] ?? null);
    $stmt = $pdo->prepare('UPDATE players SET checked_in = NOT checked_in WHERE id = ? AND tournament_id = ?');
    $stmt->execute([(int)$_POST['player_id'], $tournamentId]);
    flash('success', 'Check-in updated.');
    header('Location: ' . $baseUrl . '/director/checkin.php?' . http_build_query([
        'tournament_id' => $tournamentId,
        'q' => $_POST['q'] ?? '',
    ]));
    exit;
}

$checkinSql = 'SELECT p.id, p.fargo_rating, p.handicap, p.checked_in, u.name, u.email FROM players p JOIN users u ON u.id = p.user_id WHERE p.tournament_id = ?';
$checkinParams = [$tournamentId];
if ($search !== '') {
    $checkinSql .= ' AND (u.name LIKE ? OR u.email LIKE ? OR p.fargo_rating LIKE ? OR p.handicap LIKE ? OR IF(p.checked_in, "checked in", "waiting") LIKE ?)';
    $like = '%' . $search . '%';
    array_push($checkinParams, $like, $like, $like, $like, $like);
}
$checkinSql .= ' ORDER BY p.checked_in DESC, u.name';
$stmt = $pdo->prepare($checkinSql);
$stmt->execute($checkinParams);
$players = $stmt->fetchAll();
$checked = count(array_filter($players, fn($p) => (int)$p['checked_in'] === 1));

require_once __DIR__ . '/../includes/header.php';
?>
<div class="page-header d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
    <div>
        <h1 class="h3 mb-0">Player Check-in</h1>
        <p class="text-muted mb-0">Track arrivals and toggle player check-in status.</p>
    </div>
    <form method="get" class="action-stack">
        <input type="hidden" name="q" value="<?= e($search) ?>">
        <select class="form-select" name="tournament_id">
            <?php foreach ($tournaments as $t): ?><option value="<?= (int)$t['id'] ?>" <?= $tournamentId === (int)$t['id'] ? 'selected' : '' ?>><?= e($t['name']) ?></option><?php endforeach; ?>
        </select>
        <button class="btn btn-primary">Load</button>
    </form>
</div>
<form method="get" class="card mb-4">
    <div class="card-body row g-3 align-items-end">
        <input type="hidden" name="tournament_id" value="<?= $tournamentId ?>">
        <div class="col-md-9">
            <label class="form-label" for="checkinSearch">Search Players</label>
            <input class="form-control" id="checkinSearch" name="q" value="<?= e($search) ?>" placeholder="Search by player, email, rating, handicap, or status">
        </div>
        <div class="col-md-3 action-stack justify-content-start">
            <button class="btn btn-primary" type="submit">Search</button>
            <?php if ($search !== ''): ?>
                <a class="btn btn-outline-secondary" href="<?= $baseUrl ?>/director/checkin.php?tournament_id=<?= $tournamentId ?>">Clear</a>
            <?php endif; ?>
        </div>
    </div>
</form>
<div class="alert alert-info"><?= $checked ?> checked in of <?= count($players) ?> registered players.</div>
<?php if ($players): ?>
    <div class="table-responsive">
        <table class="table table-striped align-middle">
            <thead><tr><th>Name</th><th>Email</th><th>Fargo</th><th>Handicap</th><th>Status</th><th class="text-end">Action</th></tr></thead>
            <tbody>
            <?php foreach ($players as $p): ?>
                <tr>
                    <td><strong><?= e($p['name']) ?></strong></td>
                    <td><?= e($p['email']) ?></td>
                    <td><?= (int)$p['fargo_rating'] ?></td>
                    <td><?= (int)$p['handicap'] ?></td>
                    <td><span class="badge text-bg-<?= $p['checked_in'] ? 'success' : 'secondary' ?>"><?= $p['checked_in'] ? 'Checked in' : 'Waiting' ?></span></td>
                    <td>
                        <div class="action-stack">
                            <form method="post">
                                <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                                <input type="hidden" name="tournament_id" value="<?= $tournamentId ?>">
                                <input type="hidden" name="q" value="<?= e($search) ?>">
                                <input type="hidden" name="player_id" value="<?= (int)$p['id'] ?>">
                                <button class="btn btn-sm btn-outline-primary"><?= $p['checked_in'] ? 'Undo' : 'Check In' ?></button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php else: ?>
    <div class="empty-state">
        <strong>No registered players</strong>
        <span>Players registered for the selected tournament will appear here.</span>
    </div>
<?php endif; ?>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
