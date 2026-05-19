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
    } elseif ($action === 'update_player') {
        $stmt = $pdo->prepare('UPDATE players SET fargo_rating = ?, handicap = ?, checked_in = ? WHERE id = ? AND tournament_id = ?');
        $stmt->execute([
            (int)$_POST['fargo_rating'],
            (int)$_POST['handicap'],
            isset($_POST['checked_in']) ? 1 : 0,
            (int)$_POST['player_id'],
            (int)$_POST['tournament_id'],
        ]);
        flash('success', 'Player registration updated.');
        header('Location: ' . $baseUrl . '/admin/tournaments.php?selected_tournament_id=' . (int)$_POST['tournament_id'] . '&player_q=' . urlencode($_POST['player_q'] ?? ''));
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

$search = trim($_GET['q'] ?? '');
$playerSearch = trim($_GET['player_q'] ?? '');
$tournamentWhere = '';
$tournamentParams = [];
if ($search !== '') {
    $tournamentWhere = 'WHERE t.name LIKE ? OR t.venue LIKE ? OR t.status LIKE ? OR t.format LIKE ? OR u.name LIKE ?';
    $like = '%' . $search . '%';
    $tournamentParams = [$like, $like, $like, $like, $like];
}
$tournamentStmt = $pdo->prepare("SELECT t.id, t.name, t.start_date, t.end_date, t.venue, t.status, t.format, t.max_players, t.created_by, u.name AS director FROM tournaments t LEFT JOIN users u ON u.id = t.created_by $tournamentWhere ORDER BY t.start_date DESC");
$tournamentStmt->execute($tournamentParams);
$tournaments = $tournamentStmt->fetchAll();
$directors = $pdo->query("SELECT id, name FROM users WHERE role IN ('admin','director') ORDER BY name")->fetchAll();
$playerUsers = $pdo->query("SELECT id, name, email FROM users WHERE role = 'player' ORDER BY name")->fetchAll();
$selectedTournamentId = (int)($_GET['selected_tournament_id'] ?? ($tournaments[0]['id'] ?? 0));
$registrationSql = 'SELECT p.id, p.user_id, p.tournament_id, p.fargo_rating, p.handicap, p.checked_in, u.name, u.email FROM players p JOIN users u ON u.id = p.user_id WHERE p.tournament_id = ?';
$registrationParams = [$selectedTournamentId];
if ($playerSearch !== '') {
    $registrationSql .= ' AND (u.name LIKE ? OR u.email LIKE ? OR p.fargo_rating LIKE ? OR p.handicap LIKE ?)';
    $like = '%' . $playerSearch . '%';
    array_push($registrationParams, $like, $like, $like, $like);
}
$registrationSql .= ' ORDER BY p.fargo_rating DESC, u.name';
$registrationStmt = $pdo->prepare($registrationSql);
$registrationStmt->execute($registrationParams);
$registrations = $registrationStmt->fetchAll();
$selectedTournament = null;
foreach ($tournaments as $tournament) {
    if ((int)$tournament['id'] === $selectedTournamentId) {
        $selectedTournament = $tournament;
        break;
    }
}
$registeredCount = count($registrations);
$checkedInCount = count(array_filter($registrations, static fn($player) => (int)$player['checked_in'] === 1));
$matchCount = 0;
if ($selectedTournamentId) {
    $matchCountStmt = $pdo->prepare('SELECT COUNT(*) FROM matches WHERE tournament_id = ?');
    $matchCountStmt->execute([$selectedTournamentId]);
    $matchCount = (int)$matchCountStmt->fetchColumn();
}
$nextSetupStep = 'Create a tournament to begin setup.';
$nextSetupUrl = $baseUrl . '/admin/tournaments.php';
if ($selectedTournament) {
    if ($registeredCount < 2) {
        $nextSetupStep = 'Register at least 2 players before generating matches.';
        $nextSetupUrl = '#player-registration';
    } elseif ($matchCount === 0) {
        $nextSetupStep = 'Players are ready. Generate the bracket next.';
        $nextSetupUrl = $baseUrl . '/director/matches.php?tournament_id=' . $selectedTournamentId;
    } else {
        $nextSetupStep = 'Bracket exists. Schedule matches and prepare check-in.';
        $nextSetupUrl = $baseUrl . '/director/schedule.php?tournament_id=' . $selectedTournamentId;
    }
}
require_once __DIR__ . '/../includes/header.php';
?>
<div class="page-header mb-3">
    <h1 class="h3 mb-0">Tournaments</h1>
    <p class="text-muted mb-0">Create events, assign directors, and manage player registrations.</p>
</div>

<div class="card mb-4"><div class="card-body">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
        <div>
            <p class="hero-kicker text-success mb-1">Setup guide</p>
            <h2 class="h5 mb-2"><?= $selectedTournament ? e($selectedTournament['name']) : 'No tournament selected' ?></h2>
            <p class="text-muted mb-0"><?= e($nextSetupStep) ?></p>
        </div>
        <a class="btn btn-primary" href="<?= e($nextSetupUrl) ?>">
            <i class="bi bi-arrow-right-circle me-1"></i> Next Step
        </a>
    </div>
    <div class="dashboard-grid mt-3">
        <div class="stat-card">
            <div class="stat-label">Registered</div>
            <div class="stat-number"><?= $registeredCount ?></div>
        </div>
        <div class="stat-card stat-card-players">
            <div class="stat-label">Checked In</div>
            <div class="stat-number"><?= $checkedInCount ?></div>
        </div>
        <div class="stat-card stat-card-matches">
            <div class="stat-label">Matches Built</div>
            <div class="stat-number"><?= $matchCount ?></div>
        </div>
    </div>
</div></div>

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

<form method="get" class="card mb-4">
    <div class="card-body row g-3 align-items-end">
        <div class="col-md-9">
            <label class="form-label" for="tournamentSearch">Search Tournaments</label>
            <input class="form-control" id="tournamentSearch" name="q" value="<?= e($search) ?>" placeholder="Search by name, venue, status, format, or director">
        </div>
        <div class="col-md-3 action-stack justify-content-start">
            <button class="btn btn-primary" type="submit">Search</button>
            <?php if ($search !== ''): ?>
                <a class="btn btn-outline-secondary" href="<?= $baseUrl ?>/admin/tournaments.php">Clear</a>
            <?php endif; ?>
        </div>
    </div>
</form>

<?php if ($tournaments): ?>
    <div class="table-responsive">
        <table class="table table-striped align-middle">
            <thead><tr><th>Name</th><th>Venue</th><th>Dates</th><th>Status</th><th>Format</th><th>Max</th><th>Director</th><th class="text-end">Edit</th></tr></thead>
            <tbody>
            <?php foreach ($tournaments as $t): ?>
                <?php $tournamentForm = 'tournamentUpdate' . (int)$t['id']; ?>
                <tr>
                        <td>
                            <form id="<?= $tournamentForm ?>" method="post"></form>
                            <input form="<?= $tournamentForm ?>" class="form-control form-control-sm" name="name" value="<?= e($t['name']) ?>">
                        </td>
                        <td><input form="<?= $tournamentForm ?>" class="form-control form-control-sm" name="venue" value="<?= e($t['venue']) ?>"></td>
                        <td class="date-cell"><input form="<?= $tournamentForm ?>" class="form-control form-control-sm" type="date" name="start_date" value="<?= e($t['start_date']) ?>"><input form="<?= $tournamentForm ?>" class="form-control form-control-sm mt-1" type="date" name="end_date" value="<?= e($t['end_date']) ?>"></td>
                        <td><select form="<?= $tournamentForm ?>" class="form-select form-select-sm" name="status"><?php foreach (['draft','active','completed'] as $s): ?><option value="<?= $s ?>" <?= $t['status'] === $s ? 'selected' : '' ?>><?= $s ?></option><?php endforeach; ?></select></td>
                        <td><select form="<?= $tournamentForm ?>" class="form-select form-select-sm" name="format"><?php foreach (['single_elim','double_elim','round_robin'] as $f): ?><option value="<?= $f ?>" <?= $t['format'] === $f ? 'selected' : '' ?>><?= $f ?></option><?php endforeach; ?></select></td>
                        <td><input form="<?= $tournamentForm ?>" class="form-control form-control-sm" type="number" name="max_players" value="<?= (int)$t['max_players'] ?>" min="2"></td>
                        <td><select form="<?= $tournamentForm ?>" class="form-select form-select-sm" name="created_by"><?php foreach ($directors as $d): ?><option value="<?= (int)$d['id'] ?>" <?= (int)$t['created_by'] === (int)$d['id'] ? 'selected' : '' ?>><?= e($d['name']) ?></option><?php endforeach; ?></select></td>
                        <td class="action-stack">
                                <input form="<?= $tournamentForm ?>" type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                                <input form="<?= $tournamentForm ?>" type="hidden" name="action" value="save">
                                <input form="<?= $tournamentForm ?>" type="hidden" name="id" value="<?= (int)$t['id'] ?>">
                                <button form="<?= $tournamentForm ?>" class="btn btn-sm btn-primary">Save</button>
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

<div class="card mt-4" id="player-registration"><div class="card-body">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h2 class="h5 mb-0">Player Registration</h2>
            <p class="text-muted mb-0">Add players here first, then generate matches from the next step.</p>
        </div>
        <form method="get" class="action-stack">
            <input type="hidden" name="q" value="<?= e($search) ?>">
            <input type="hidden" name="player_q" value="<?= e($playerSearch) ?>">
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
    <form method="get" class="row g-3 align-items-end mb-3">
        <input type="hidden" name="q" value="<?= e($search) ?>">
        <input type="hidden" name="selected_tournament_id" value="<?= $selectedTournamentId ?>">
        <div class="col-md-9">
            <label class="form-label" for="playerSearch">Search Registered Players</label>
            <input class="form-control" id="playerSearch" name="player_q" value="<?= e($playerSearch) ?>" placeholder="Search by player, email, Fargo, or handicap">
        </div>
        <div class="col-md-3 action-stack justify-content-start">
            <button class="btn btn-outline-primary" type="submit">Search</button>
            <?php if ($playerSearch !== ''): ?>
                <a class="btn btn-outline-secondary" href="<?= $baseUrl ?>/admin/tournaments.php?<?= http_build_query(['q' => $search, 'selected_tournament_id' => $selectedTournamentId]) ?>">Clear</a>
            <?php endif; ?>
        </div>
    </form>
    <?php if ($registrations): ?>
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead><tr><th>Name</th><th>Email</th><th>Fargo</th><th>Handicap</th><th>Checked In</th><th class="text-end">Actions</th></tr></thead>
                <tbody>
                <?php foreach ($registrations as $p): ?>
                    <?php $playerForm = 'playerRegistrationUpdate' . (int)$p['id']; ?>
                    <tr>
                        <td>
                            <form id="<?= $playerForm ?>" method="post"></form>
                            <input form="<?= $playerForm ?>" type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                            <input form="<?= $playerForm ?>" type="hidden" name="action" value="update_player">
                            <input form="<?= $playerForm ?>" type="hidden" name="tournament_id" value="<?= $selectedTournamentId ?>">
                            <input form="<?= $playerForm ?>" type="hidden" name="player_id" value="<?= (int)$p['id'] ?>">
                            <input form="<?= $playerForm ?>" type="hidden" name="player_q" value="<?= e($playerSearch) ?>">
                            <strong><?= e($p['name']) ?></strong>
                        </td>
                        <td><?= e($p['email']) ?></td>
                        <td><input form="<?= $playerForm ?>" class="form-control form-control-sm" type="number" name="fargo_rating" value="<?= (int)$p['fargo_rating'] ?>" min="0"></td>
                        <td><input form="<?= $playerForm ?>" class="form-control form-control-sm" type="number" name="handicap" value="<?= (int)$p['handicap'] ?>" min="0" max="9"></td>
                        <td>
                            <div class="form-check">
                                <input form="<?= $playerForm ?>" class="form-check-input" id="checkedIn<?= (int)$p['id'] ?>" type="checkbox" name="checked_in" <?= $p['checked_in'] ? 'checked' : '' ?>>
                                <label class="form-check-label" for="checkedIn<?= (int)$p['id'] ?>">Checked in</label>
                            </div>
                        </td>
                        <td>
                            <div class="action-stack">
                                <button form="<?= $playerForm ?>" class="btn btn-sm btn-primary">Save</button>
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
            <span>Select a player above and click Register. You need at least 2 players before generating a bracket.</span>
        </div>
    <?php endif; ?>
    <?php if ($registeredCount >= 2): ?>
        <div class="action-stack justify-content-start mt-3">
            <a class="btn btn-primary" href="<?= $baseUrl ?>/director/matches.php?tournament_id=<?= $selectedTournamentId ?>">
                <i class="bi bi-diagram-3 me-1"></i> Generate or View Matches
            </a>
            <a class="btn btn-outline-secondary" href="<?= $baseUrl ?>/director/checkin.php?tournament_id=<?= $selectedTournamentId ?>">
                <i class="bi bi-person-check me-1"></i> Open Check-in
            </a>
        </div>
    <?php endif; ?>
</div></div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
