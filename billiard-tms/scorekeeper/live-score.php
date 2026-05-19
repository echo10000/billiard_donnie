<?php
define('ALLOWED', true);
require_once __DIR__ . '/../includes/auth.php';
guard_role(['admin', 'director', 'scorekeeper']);
$baseUrl = rtrim(BASE_URL, '/');

function json_out(array $payload): void
{
    header('Content-Type: application/json');
    echo json_encode($payload);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax'])) {
    verifyCsrf($_POST['csrf_token'] ?? null);
    $matchId = (int)($_POST['match_id'] ?? 0);
    $matchStmt = $pdo->prepare('SELECT m.id, m.player1_id, m.player2_id, m.race_to, m.status FROM matches m WHERE m.id = ?');
    $matchStmt->execute([$matchId]);
    $match = $matchStmt->fetch();
    if (!$match) {
        json_out(['ok' => false, 'message' => 'Match not found.']);
    }

    if ($_POST['action'] === 'add_rack') {
        $winnerId = (int)$_POST['winner_id'];
        if (!in_array($winnerId, [(int)$match['player1_id'], (int)$match['player2_id']], true)) {
            json_out(['ok' => false, 'message' => 'Invalid rack winner.']);
        }
        $countStmt = $pdo->prepare('SELECT COUNT(*) FROM racks WHERE match_id = ? AND winner_id IS NOT NULL');
        $countStmt->execute([$matchId]);
        $rackNumber = (int)$countStmt->fetchColumn() + 1;
        $scores = rackScores($pdo, $matchId);
        $p1Score = $scores['p1'] + ($winnerId === (int)$match['player1_id'] ? 1 : 0);
        $p2Score = $scores['p2'] + ($winnerId === (int)$match['player2_id'] ? 1 : 0);
        $stmt = $pdo->prepare('INSERT INTO racks (match_id, rack_number, winner_id, player1_score, player2_score, fouls_p1, fouls_p2) VALUES (?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([$matchId, $rackNumber, $winnerId, $p1Score, $p2Score, (int)$_POST['fouls_p1'], (int)$_POST['fouls_p2']]);
        $pdo->prepare('UPDATE matches SET status = "active" WHERE id = ? AND status = "pending"')->execute([$matchId]);
    } elseif ($_POST['action'] === 'complete') {
        $winnerId = (int)$_POST['winner_id'];
        if (!in_array($winnerId, [(int)$match['player1_id'], (int)$match['player2_id']], true)) {
            json_out(['ok' => false, 'message' => 'Invalid match winner.']);
        }
        $pdo->prepare('UPDATE matches SET winner_id = ?, status = "completed" WHERE id = ?')->execute([$winnerId, $matchId]);
        advanceBracket($pdo, $matchId, $winnerId);
        logAction($pdo, current_user()['id'], 'Completed match ' . $matchId);
    }

    $scores = rackScores($pdo, $matchId);
    json_out(['ok' => true, 'scores' => $scores, 'race_to' => (int)$match['race_to']]);
}

$tournaments = $pdo->query("SELECT id, name FROM tournaments WHERE status = 'active' ORDER BY start_date DESC")->fetchAll();
$tournamentId = (int)($_GET['tournament_id'] ?? ($tournaments[0]['id'] ?? 0));
$search = trim($_GET['q'] ?? '');

$matchSql = 'SELECT m.id, m.player1_id, m.player2_id, m.table_number, m.scheduled_time, m.status, m.race_to,
        u1.name AS p1_name, u2.name AS p2_name
    FROM matches m
    LEFT JOIN players p1 ON p1.id = m.player1_id LEFT JOIN users u1 ON u1.id = p1.user_id
    LEFT JOIN players p2 ON p2.id = m.player2_id LEFT JOIN users u2 ON u2.id = p2.user_id
    WHERE m.tournament_id = ? AND m.status IN ("pending","active") AND m.player1_id IS NOT NULL AND m.player2_id IS NOT NULL
';
$matchParams = [$tournamentId];
if ($search !== '') {
    $matchSql .= ' AND (m.id LIKE ? OR u1.name LIKE ? OR u2.name LIKE ? OR m.table_number LIKE ? OR m.status LIKE ?)';
    $like = '%' . $search . '%';
    array_push($matchParams, $like, $like, $like, $like, $like);
}
$matchSql .= ' ORDER BY m.status = "active" DESC, COALESCE(m.scheduled_time, "9999-12-31"), m.id';
$matchesStmt = $pdo->prepare($matchSql);
$matchesStmt->execute($matchParams);
$matches = $matchesStmt->fetchAll();
$matchId = (int)($_GET['match_id'] ?? ($matches[0]['id'] ?? 0));

$selected = null;
foreach ($matches as $m) {
    if ((int)$m['id'] === $matchId) {
        $selected = $m;
        break;
    }
}
$scores = $selected ? rackScores($pdo, $matchId) : ['p1' => 0, 'p2' => 0];

require_once __DIR__ . '/../includes/header.php';
?>
<div class="live-score-page">
    <div class="page-header d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
        <div>
            <h1 class="h3 mb-0">Live Score</h1>
            <p class="text-muted mb-0">Tablet-friendly rack entry for active tables.</p>
        </div>
        <form method="get" action="<?= $baseUrl ?>/scorekeeper/live-score.php" class="live-score-selector">
            <input type="hidden" name="q" value="<?= e($search) ?>">
            <select class="form-select" name="tournament_id" aria-label="Tournament" onchange="this.form.submit()">
                <?php foreach ($tournaments as $t): ?><option value="<?= (int)$t['id'] ?>" <?= $tournamentId === (int)$t['id'] ? 'selected' : '' ?>><?= e($t['name']) ?></option><?php endforeach; ?>
            </select>
            <select class="form-select" name="match_id" aria-label="Match" onchange="this.form.submit()">
                <?php foreach ($matches as $m): ?><option value="<?= (int)$m['id'] ?>" <?= $matchId === (int)$m['id'] ? 'selected' : '' ?>>#<?= (int)$m['id'] ?> <?= e($m['p1_name']) ?> vs <?= e($m['p2_name']) ?></option><?php endforeach; ?>
            </select>
        </form>
    </div>

    <form method="get" class="card mb-4">
        <div class="card-body row g-3 align-items-end">
            <input type="hidden" name="tournament_id" value="<?= $tournamentId ?>">
            <input type="hidden" name="match_id" value="<?= $matchId ?>">
            <div class="col-md-9">
                <label class="form-label" for="liveScoreSearch">Search Active Matches</label>
                <input class="form-control" id="liveScoreSearch" name="q" value="<?= e($search) ?>" placeholder="Search by match ID, player, table, or status">
            </div>
            <div class="col-md-3 action-stack justify-content-start">
                <button class="btn btn-primary" type="submit">Search</button>
                <?php if ($search !== ''): ?>
                    <a class="btn btn-outline-secondary" href="<?= $baseUrl ?>/scorekeeper/live-score.php?tournament_id=<?= $tournamentId ?>">Clear</a>
                <?php endif; ?>
            </div>
        </div>
    </form>

    <?php if (!$selected): ?>
        <div class="empty-state">
            <strong>No active match</strong>
            <span>No active or pending match with both players assigned is available.</span>
        </div>
    <?php else: ?>
        <section class="score-entry"
                 data-base-url="<?= e($baseUrl) ?>"
                 data-match-id="<?= $matchId ?>"
                 data-player1-id="<?= (int)$selected['player1_id'] ?>"
                 data-player2-id="<?= (int)$selected['player2_id'] ?>"
                 data-race-to="<?= (int)$selected['race_to'] ?>"
                 data-completed="<?= $selected['status'] === 'completed' ? '1' : '0' ?>">
            <div class="score-card mb-3">
                <div class="player-panel">
                    <div class="player-name"><?= e($selected['p1_name']) ?></div>
                    <div class="rack-score" id="p1Score"><?= $scores['p1'] ?></div>
                    <div class="score-controls">
                        <button class="btn btn-success btn-lg tap-btn rack-win" data-player="1">+1 Rack</button>
                        <button class="btn btn-warning btn-lg tap-btn foul-btn" data-player="1">Foul <span class="badge text-bg-danger" id="foulsP1">0</span></button>
                    </div>
                </div>
                <div class="versus"><span>vs</span><strong>Race to <?= (int)$selected['race_to'] ?></strong></div>
                <div class="player-panel">
                    <div class="player-name"><?= e($selected['p2_name']) ?></div>
                    <div class="rack-score" id="p2Score"><?= $scores['p2'] ?></div>
                    <div class="score-controls">
                        <button class="btn btn-primary btn-lg tap-btn rack-win" data-player="2">+1 Rack</button>
                        <button class="btn btn-warning btn-lg tap-btn foul-btn" data-player="2">Foul <span class="badge text-bg-danger" id="foulsP2">0</span></button>
                    </div>
                </div>
            </div>
            <div id="matchComplete" class="alert alert-success d-none">
                <div class="match-complete-actions">
                    <strong>Match Complete.</strong>
                    <span>Confirm winner to advance the bracket.</span>
                    <button class="btn btn-sm btn-primary confirm-winner" data-player="1">Confirm <?= e($selected['p1_name']) ?></button>
                    <button class="btn btn-sm btn-primary confirm-winner" data-player="2">Confirm <?= e($selected['p2_name']) ?></button>
                </div>
            </div>
        </section>

        <div class="modal fade live-score-modal" id="foulModal" tabindex="-1" aria-labelledby="foulModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header bg-danger text-white"><h5 class="modal-title" id="foulModalLabel">3 Fouls - Ball in hand!</h5><button class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button></div>
                    <div class="modal-body fs-5">3 Fouls - Ball in hand!</div>
                    <div class="modal-footer"><button class="btn btn-primary btn-lg" data-bs-dismiss="modal">OK</button></div>
                </div>
            </div>
        </div>
        <div class="modal fade" id="matchCompleteModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-fullscreen">
                <div class="modal-content">
                    <div class="modal-body d-flex flex-column align-items-center justify-content-center text-center">
                        <h2 class="display-5 fw-bold mb-3">Match Complete</h2>
                        <p class="fs-3 mb-4" id="matchWinnerName"></p>
                        <button class="btn btn-dark btn-lg" data-bs-dismiss="modal">Close</button>
                    </div>
                </div>
            </div>
        </div>
        <script src="<?= $baseUrl ?>/assets/js/score-entry.js"></script>
        <script src="<?= $baseUrl ?>/assets/js/live-updates.js"></script>
    <?php endif; ?>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
