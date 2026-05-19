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
        } elseif ($_POST['action'] === 'update') {
            $stmt = $pdo->prepare('UPDATE matches SET player1_id = ?, player2_id = ?, table_number = ?, scheduled_time = NULLIF(?, ""), status = ?, race_to = ? WHERE id = ? AND tournament_id = ?');
            $stmt->execute([
                (int)$_POST['player1_id'] ?: null,
                (int)$_POST['player2_id'] ?: null,
                (int)$_POST['table_number'] ?: null,
                $_POST['scheduled_time'] ?? '',
                $_POST['status'],
                (int)$_POST['race_to'],
                (int)$_POST['match_id'],
                $tournamentId,
            ]);
            flash('success', 'Match updated.');
        } elseif ($_POST['action'] === 'delete') {
            $stmt = $pdo->prepare('DELETE FROM matches WHERE id = ? AND tournament_id = ?');
            $stmt->execute([(int)$_POST['match_id'], $tournamentId]);
            flash('success', 'Match deleted.');
        }
    } catch (Throwable $e) {
        flash('danger', $e->getMessage());
    }
    header('Location: ' . $baseUrl . '/director/matches.php?tournament_id=' . $tournamentId);
    exit;
}

$search = trim($_GET['q'] ?? '');

$playersStmt = $pdo->prepare('SELECT p.id, u.name, p.fargo_rating FROM players p JOIN users u ON u.id = p.user_id WHERE p.tournament_id = ? ORDER BY p.fargo_rating DESC');
$playersStmt->execute([$tournamentId]);
$players = $playersStmt->fetchAll();
$selectedTournament = null;
foreach ($tournaments as $tournament) {
    if ((int)$tournament['id'] === $tournamentId) {
        $selectedTournament = $tournament;
        break;
    }
}
$checkedInStmt = $pdo->prepare('SELECT COUNT(*) FROM players WHERE tournament_id = ? AND checked_in = 1');
$checkedInStmt->execute([$tournamentId]);
$checkedInCount = (int)$checkedInStmt->fetchColumn();
$statusCounts = ['pending' => 0, 'active' => 0, 'completed' => 0];
$statusStmt = $pdo->prepare('SELECT status, COUNT(*) AS total FROM matches WHERE tournament_id = ? GROUP BY status');
$statusStmt->execute([$tournamentId]);
foreach ($statusStmt->fetchAll() as $row) {
    $statusCounts[$row['status']] = (int)$row['total'];
}
$playerCount = count($players);
$totalMatches = array_sum($statusCounts);

$matchSql = 'SELECT m.id, m.player1_id, m.player2_id, m.table_number, m.scheduled_time, m.status, m.race_to,
        u1.name AS p1_name, u2.name AS p2_name, uw.name AS winner_name
    FROM matches m
    LEFT JOIN players p1 ON p1.id = m.player1_id LEFT JOIN users u1 ON u1.id = p1.user_id
    LEFT JOIN players p2 ON p2.id = m.player2_id LEFT JOIN users u2 ON u2.id = p2.user_id
    LEFT JOIN players pw ON pw.id = m.winner_id LEFT JOIN users uw ON uw.id = pw.user_id
    WHERE m.tournament_id = ?';
$matchParams = [$tournamentId];
if ($search !== '') {
    $matchSql .= ' AND (m.id LIKE ? OR u1.name LIKE ? OR u2.name LIKE ? OR uw.name LIKE ? OR m.table_number LIKE ? OR m.status LIKE ?)';
    $like = '%' . $search . '%';
    array_push($matchParams, $like, $like, $like, $like, $like, $like);
}
$matchSql .= ' ORDER BY m.id';
$matchesStmt = $pdo->prepare($matchSql);
$matchesStmt->execute($matchParams);
$matches = $matchesStmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>
<div class="page-header d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
    <div>
        <h1 class="h3 mb-0">Matches</h1>
        <p class="text-muted mb-0">Generate brackets and create table-ready matches.</p>
    </div>
    <form method="get" class="action-stack">
        <input type="hidden" name="q" value="<?= e($search) ?>">
        <select class="form-select" name="tournament_id">
            <?php foreach ($tournaments as $t): ?><option value="<?= (int)$t['id'] ?>" <?= $tournamentId === (int)$t['id'] ? 'selected' : '' ?>><?= e($t['name']) ?></option><?php endforeach; ?>
        </select>
        <button class="btn btn-primary">Load</button>
    </form>
</div>

<div class="card mb-4"><div class="card-body">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
        <div>
            <p class="hero-kicker text-success mb-1">Bracket readiness</p>
            <h2 class="h5 mb-2"><?= $selectedTournament ? e($selectedTournament['name']) : 'Selected Tournament' ?></h2>
            <p class="text-muted mb-0">
                <?php if ($playerCount < 2): ?>
                    Register at least 2 players before generating a bracket.
                <?php elseif ($totalMatches === 0): ?>
                    <?= $playerCount ?> players are ready. Generate the bracket to create the match list.
                <?php else: ?>
                    Matches are built. Next, assign tables and times from the schedule page.
                <?php endif; ?>
            </p>
        </div>
        <div class="action-stack justify-content-start">
            <a class="btn btn-outline-primary" href="<?= $baseUrl ?>/admin/tournaments.php?selected_tournament_id=<?= $tournamentId ?>">
                <i class="bi bi-people me-1"></i> Manage Players
            </a>
            <a class="btn btn-outline-secondary" href="<?= $baseUrl ?>/director/schedule.php?tournament_id=<?= $tournamentId ?>">
                <i class="bi bi-calendar2-week me-1"></i> Schedule
            </a>
        </div>
    </div>
    <div class="dashboard-grid mt-3">
        <div class="stat-card">
            <div class="stat-label">Registered</div>
            <div class="stat-number"><?= $playerCount ?></div>
        </div>
        <div class="stat-card stat-card-players">
            <div class="stat-label">Checked In</div>
            <div class="stat-number"><?= $checkedInCount ?></div>
        </div>
        <div class="stat-card stat-card-matches">
            <div class="stat-label">Pending / Active</div>
            <div class="stat-number"><?= $statusCounts['pending'] + $statusCounts['active'] ?></div>
        </div>
    </div>
</div></div>

<form method="get" class="card mb-4">
    <div class="card-body row g-3 align-items-end">
        <input type="hidden" name="tournament_id" value="<?= $tournamentId ?>">
        <div class="col-md-9">
            <label class="form-label" for="matchSearch">Search Matches</label>
            <input class="form-control" id="matchSearch" name="q" value="<?= e($search) ?>" placeholder="Search by match ID, player, winner, table, or status">
        </div>
        <div class="col-md-3 action-stack justify-content-start">
            <button class="btn btn-primary" type="submit">Search</button>
            <?php if ($search !== ''): ?>
                <a class="btn btn-outline-secondary" href="<?= $baseUrl ?>/director/matches.php?tournament_id=<?= $tournamentId ?>">Clear</a>
            <?php endif; ?>
        </div>
    </div>
</form>

<div class="action-stack justify-content-start mb-4">
    <form method="post" data-confirm="Regenerate this bracket? Existing matches and racks for this tournament will be replaced.">
        <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
        <input type="hidden" name="tournament_id" value="<?= $tournamentId ?>">
        <input type="hidden" name="action" value="generate">
        <button class="btn btn-success" <?= $playerCount < 2 ? 'disabled' : '' ?>>
            <i class="bi bi-diagram-3 me-1"></i> Generate Bracket
        </button>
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
            <thead><tr><th>ID</th><th>Player 1</th><th>Player 2</th><th>Table</th><th>Time</th><th>Status</th><th>Race</th><th>Winner</th><th class="text-end">Actions</th></tr></thead>
            <tbody>
            <?php foreach ($matches as $m): ?>
                <?php $updateForm = 'matchUpdate' . (int)$m['id']; ?>
                <tr>
                    <td>
                        <form id="<?= $updateForm ?>" method="post"></form>
                        <input form="<?= $updateForm ?>" type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                        <input form="<?= $updateForm ?>" type="hidden" name="tournament_id" value="<?= $tournamentId ?>">
                        <input form="<?= $updateForm ?>" type="hidden" name="action" value="update">
                        <input form="<?= $updateForm ?>" type="hidden" name="match_id" value="<?= (int)$m['id'] ?>">
                        <strong>#<?= (int)$m['id'] ?></strong>
                    </td>
                    <td>
                        <select form="<?= $updateForm ?>" class="form-select form-select-sm" name="player1_id">
                            <option value="">TBD</option>
                            <?php foreach ($players as $p): ?><option value="<?= (int)$p['id'] ?>" <?= (int)$m['player1_id'] === (int)$p['id'] ? 'selected' : '' ?>><?= e($p['name']) ?></option><?php endforeach; ?>
                        </select>
                    </td>
                    <td>
                        <select form="<?= $updateForm ?>" class="form-select form-select-sm" name="player2_id">
                            <option value="">TBD</option>
                            <?php foreach ($players as $p): ?><option value="<?= (int)$p['id'] ?>" <?= (int)$m['player2_id'] === (int)$p['id'] ? 'selected' : '' ?>><?= e($p['name']) ?></option><?php endforeach; ?>
                        </select>
                    </td>
                    <td><input form="<?= $updateForm ?>" class="form-control form-control-sm" type="number" min="1" max="16" name="table_number" value="<?= e((string)$m['table_number']) ?>"></td>
                    <td><input form="<?= $updateForm ?>" class="form-control form-control-sm" type="datetime-local" name="scheduled_time" value="<?= $m['scheduled_time'] ? e(date('Y-m-d\TH:i', strtotime($m['scheduled_time']))) : '' ?>"></td>
                    <td><select form="<?= $updateForm ?>" class="form-select form-select-sm" name="status"><?php foreach (['pending','active','completed'] as $s): ?><option value="<?= $s ?>" <?= $m['status'] === $s ? 'selected' : '' ?>><?= $s ?></option><?php endforeach; ?></select></td>
                    <td><input form="<?= $updateForm ?>" class="form-control form-control-sm" type="number" name="race_to" value="<?= (int)$m['race_to'] ?>" min="1"></td>
                    <td><?= e($m['winner_name'] ?: '-') ?></td>
                    <td>
                        <div class="action-stack">
                            <button form="<?= $updateForm ?>" class="btn btn-sm btn-primary">Save</button>
                            <form method="post" data-confirm="Delete this match and its rack/bracket records?">
                                <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                                <input type="hidden" name="tournament_id" value="<?= $tournamentId ?>">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="match_id" value="<?= (int)$m['id'] ?>">
                                <button class="btn btn-sm btn-outline-danger">Delete</button>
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
        <strong>No matches yet</strong>
        <span><?= $playerCount < 2 ? 'Register at least 2 players first, then return here to generate the bracket.' : 'Generate a bracket to auto-create tournament matches, or create a manual match.' ?></span>
    </div>
<?php endif; ?>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
