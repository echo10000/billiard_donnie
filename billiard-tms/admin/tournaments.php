<?php
define('ALLOWED', true);
require_once __DIR__ . '/../includes/auth.php';
guard_role(['admin', 'director']);
$baseUrl = rtrim(BASE_URL, '/');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf($_POST['csrf_token'] ?? null);
    $action = $_POST['action'] ?? '';
    if ($action === 'save') {
        $data = [
            trim($_POST['name'] ?? ''),
            $_POST['start_date'] ?: null,
            $_POST['end_date'] ?: null,
            trim($_POST['venue'] ?? ''),
            $_POST['status'],
            $_POST['format'],
            (int)$_POST['max_players'],
            (int)($_POST['created_by'] ?: current_user()['id']),
        ];
        if (!empty($_POST['id'])) {
            $data[] = (int)$_POST['id'];
            $stmt = $pdo->prepare('UPDATE tournaments SET name=?, start_date=?, end_date=?, venue=?, status=?, format=?, max_players=?, created_by=? WHERE id=?');
        } else {
            $stmt = $pdo->prepare('INSERT INTO tournaments (name, start_date, end_date, venue, status, format, max_players, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
        }
        $stmt->execute($data);
        flash('success', 'Tournament saved.');
    } elseif ($action === 'delete') {
        $stmt = $pdo->prepare('DELETE FROM tournaments WHERE id = ?');
        $stmt->execute([(int)$_POST['id']]);
        flash('success', 'Tournament deleted.');
    } elseif ($action === 'register_player') {
        $stmt = $pdo->prepare('INSERT INTO players (user_id, tournament_id, fargo_rating, handicap, checked_in)
            VALUES (?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE fargo_rating = VALUES(fargo_rating), handicap = VALUES(handicap), checked_in = VALUES(checked_in)');
        $stmt->execute([
            (int)$_POST['user_id'],
            (int)$_POST['tournament_id'],
            (int)$_POST['fargo_rating'],
            (int)$_POST['handicap'],
            isset($_POST['checked_in']) ? 1 : 0,
        ]);
        flash('success', 'Player registration saved.');
        header('Location: ' . $baseUrl . '/admin/tournaments.php?selected_tournament_id=' . (int)$_POST['tournament_id']);
        exit;
    } elseif ($action === 'remove_player') {
        $stmt = $pdo->prepare('DELETE FROM players WHERE id = ? AND tournament_id = ?');
        $stmt->execute([(int)$_POST['player_id'], (int)$_POST['tournament_id']]);
        flash('success', 'Player removed from tournament.');
        header('Location: ' . $baseUrl . '/admin/tournaments.php?selected_tournament_id=' . (int)$_POST['tournament_id']);
        exit;
    }
    header('Location: ' . $baseUrl . '/admin/tournaments.php');
    exit;
}

$tournaments = $pdo->query('SELECT t.id, t.name, t.start_date, t.end_date, t.venue, t.status, t.format, t.max_players, t.created_by, u.name AS director FROM tournaments t LEFT JOIN users u ON u.id = t.created_by ORDER BY t.start_date DESC')->fetchAll();
$directors = $pdo->query("SELECT id, name FROM users WHERE role IN ('admin','director') ORDER BY name")->fetchAll();
$playerUsers = $pdo->query("SELECT id, name, email FROM users WHERE role = 'player' ORDER BY name")->fetchAll();
$selectedTournamentId = (int)($_GET['selected_tournament_id'] ?? ($tournaments[0]['id'] ?? 0));
$registrationStmt = $pdo->prepare('SELECT p.id, p.user_id, p.tournament_id, p.fargo_rating, p.handicap, p.checked_in, u.name, u.email FROM players p JOIN users u ON u.id = p.user_id WHERE p.tournament_id = ? ORDER BY p.fargo_rating DESC, u.name');
$registrationStmt->execute([$selectedTournamentId]);
$registrations = $registrationStmt->fetchAll();
require_once __DIR__ . '/../includes/header.php';
?>
<div class="page-header mb-3">
    <h1 class="h3 mb-0">Tournaments</h1>
    <p class="text-muted mb-0">Create events, assign directors, and manage player registrations.</p>
</div>
<div class="card mb-4"><div class="card-body">
    <h2 class="h5 mb-3">Add Tournament</h2>
    <form method="post" class="row g-3">
        <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
        <input type="hidden" name="action" value="save">
        <div class="col-md-4"><label class="form-label">Name</label><input class="form-control" name="name" required></div>
        <div class="col-md-2"><label class="form-label">Start</label><input class="form-control" type="date" name="start_date"></div>
        <div class="col-md-2"><label class="form-label">End</label><input class="form-control" type="date" name="end_date"></div>
        <div class="col-md-4"><label class="form-label">Venue</label><input class="form-control" name="venue"></div>
        <div class="col-md-2"><label class="form-label">Status</label><select class="form-select" name="status"><?php foreach (['draft','active','completed'] as $s): ?><option value="<?= $s ?>"><?= $s ?></option><?php endforeach; ?></select></div>
        <div class="col-md-2"><label class="form-label">Format</label><select class="form-select" name="format"><?php foreach (['single_elim','double_elim','round_robin'] as $f): ?><option value="<?= $f ?>"><?= $f ?></option><?php endforeach; ?></select></div>
        <div class="col-md-2"><label class="form-label">Max Players</label><input class="form-control" type="number" name="max_players" value="16" min="2"></div>
        <div class="col-md-3"><label class="form-label">Director</label><select class="form-select" name="created_by"><?php foreach ($directors as $d): ?><option value="<?= (int)$d['id'] ?>"><?= e($d['name']) ?></option><?php endforeach; ?></select></div>
        <div class="col-md-3 d-flex align-items-end"><button class="btn btn-success w-100">Add Tournament</button></div>
    </form>
</div></div>

<?php if ($tournaments): ?>
    <div class="table-responsive">
        <table class="table table-striped align-middle">
            <thead><tr><th>Name</th><th>Venue</th><th>Dates</th><th>Status</th><th>Format</th><th>Director</th><th class="text-end">Edit</th></tr></thead>
            <tbody>
            <?php foreach ($tournaments as $t): ?>
                <tr>
                    <form method="post">
                        <td><input class="form-control form-control-sm" name="name" value="<?= e($t['name']) ?>"></td>
                        <td><input class="form-control form-control-sm" name="venue" value="<?= e($t['venue']) ?>"></td>
                        <td class="date-cell"><input class="form-control form-control-sm" type="date" name="start_date" value="<?= e($t['start_date']) ?>"><input class="form-control form-control-sm mt-1" type="date" name="end_date" value="<?= e($t['end_date']) ?>"></td>
                        <td><select class="form-select form-select-sm" name="status"><?php foreach (['draft','active','completed'] as $s): ?><option value="<?= $s ?>" <?= $t['status'] === $s ? 'selected' : '' ?>><?= $s ?></option><?php endforeach; ?></select></td>
                        <td><select class="form-select form-select-sm" name="format"><?php foreach (['single_elim','double_elim','round_robin'] as $f): ?><option value="<?= $f ?>" <?= $t['format'] === $f ? 'selected' : '' ?>><?= $f ?></option><?php endforeach; ?></select></td>
                        <td><select class="form-select form-select-sm" name="created_by"><?php foreach ($directors as $d): ?><option value="<?= (int)$d['id'] ?>" <?= (int)$t['created_by'] === (int)$d['id'] ? 'selected' : '' ?>><?= e($d['name']) ?></option><?php endforeach; ?></select></td>
                        <td class="action-stack">
                                <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                                <input type="hidden" name="action" value="save">
                                <input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
                                <input type="hidden" name="max_players" value="<?= (int)$t['max_players'] ?>">
                                <button class="btn btn-sm btn-primary">Save</button>
                    </form>
                            <form method="post" data-confirm="Delete tournament and related records?">
                                <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
                                <button class="btn btn-sm btn-outline-danger">Delete</button>
                            </form>
                        </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php else: ?>
    <div class="empty-state">
        <strong>No tournaments yet</strong>
        <span>Create a tournament to start registering players and building matches.</span>
    </div>
<?php endif; ?>

<div class="card mt-4"><div class="card-body">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h2 class="h5 mb-0">Player Registration</h2>
        <form method="get" class="action-stack">
            <select class="form-select" name="selected_tournament_id">
                <?php foreach ($tournaments as $t): ?><option value="<?= (int)$t['id'] ?>" <?= $selectedTournamentId === (int)$t['id'] ? 'selected' : '' ?>><?= e($t['name']) ?></option><?php endforeach; ?>
            </select>
            <button class="btn btn-outline-primary">Load</button>
        </form>
    </div>
    <form method="post" class="row g-3 mb-3">
        <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
        <input type="hidden" name="action" value="register_player">
        <input type="hidden" name="tournament_id" value="<?= $selectedTournamentId ?>">
        <div class="col-md-4"><label class="form-label">Player User</label><select class="form-select" name="user_id"><?php foreach ($playerUsers as $p): ?><option value="<?= (int)$p['id'] ?>"><?= e($p['name']) ?> (<?= e($p['email']) ?>)</option><?php endforeach; ?></select></div>
        <div class="col-md-2"><label class="form-label">Fargo</label><input class="form-control" type="number" name="fargo_rating" value="500" min="0"></div>
        <div class="col-md-2"><label class="form-label">Handicap</label><input class="form-control" type="number" name="handicap" value="0" min="0" max="9"></div>
        <div class="col-md-2 d-flex align-items-end"><div class="form-check"><input class="form-check-input" type="checkbox" name="checked_in" id="checkedIn"><label class="form-check-label" for="checkedIn">Checked in</label></div></div>
        <div class="col-md-2 d-flex align-items-end"><button class="btn btn-success w-100">Register</button></div>
    </form>
    <?php if ($registrations): ?>
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead><tr><th>Name</th><th>Email</th><th>Fargo</th><th>Handicap</th><th>Checked In</th><th class="text-end">Action</th></tr></thead>
                <tbody>
                <?php foreach ($registrations as $p): ?>
                    <tr>
                        <td><strong><?= e($p['name']) ?></strong></td>
                        <td><?= e($p['email']) ?></td>
                        <td><?= (int)$p['fargo_rating'] ?></td>
                        <td><?= (int)$p['handicap'] ?></td>
                        <td><span class="badge text-bg-<?= $p['checked_in'] ? 'success' : 'secondary' ?>"><?= $p['checked_in'] ? 'Yes' : 'No' ?></span></td>
                        <td>
                            <div class="action-stack">
                                <form method="post" data-confirm="Remove this player from the tournament?">
                                    <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                                    <input type="hidden" name="action" value="remove_player">
                                    <input type="hidden" name="tournament_id" value="<?= $selectedTournamentId ?>">
                                    <input type="hidden" name="player_id" value="<?= (int)$p['id'] ?>">
                                    <button class="btn btn-sm btn-outline-danger">Remove</button>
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
            <span>Registered players for the selected tournament will appear here.</span>
        </div>
    <?php endif; ?>
</div></div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
