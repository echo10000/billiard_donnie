<?php
define('ALLOWED', true);
require_once __DIR__ . '/../includes/auth.php';
guard_role(['admin', 'director']);
$baseUrl = rtrim(BASE_URL, '/');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf($_POST['csrf_token'] ?? null);
    $stmt = $pdo->prepare('UPDATE matches SET table_number = ?, scheduled_time = NULLIF(?, ""), status = ? WHERE id = ?');
    $stmt->execute([(int)$_POST['table_number'] ?: null, $_POST['scheduled_time'] ?? '', $_POST['status'], (int)$_POST['match_id']]);
    flash('success', 'Match updated.');
    header('Location: ' . $baseUrl . '/admin/brackets.php?' . http_build_query([
        'tournament_id' => (int)$_POST['tournament_id'],
        'q' => $_POST['q'] ?? '',
    ]));
    exit;
}

$tournaments = $pdo->query('SELECT id, name FROM tournaments ORDER BY start_date DESC')->fetchAll();
$tournamentId = (int)($_GET['tournament_id'] ?? ($tournaments[0]['id'] ?? 0));
$search = trim($_GET['q'] ?? '');
$bracketSql = 'SELECT b.id AS bracket_id, b.tournament_id, b.round_number, b.match_id, b.next_match_id, b.bracket_side, b.position,
                              m.player1_id, m.player2_id, m.winner_id AS match_winner_id, m.table_number, m.scheduled_time, m.status, m.race_to
                       FROM brackets b
                       JOIN matches m ON m.id = b.match_id
                       LEFT JOIN players p1 ON p1.id = m.player1_id LEFT JOIN users u1 ON u1.id = p1.user_id
                       LEFT JOIN players p2 ON p2.id = m.player2_id LEFT JOIN users u2 ON u2.id = p2.user_id
                       WHERE b.tournament_id = ?';
$bracketParams = [$tournamentId];
if ($search !== '') {
    $bracketSql .= ' AND (b.round_number LIKE ? OR b.bracket_side LIKE ? OR m.id LIKE ? OR m.table_number LIKE ? OR m.status LIKE ? OR u1.name LIKE ? OR u2.name LIKE ?)';
    $like = '%' . $search . '%';
    array_push($bracketParams, $like, $like, $like, $like, $like, $like, $like);
}
$bracketSql .= ' ORDER BY b.bracket_side, b.round_number, b.position';
$stmt = $pdo->prepare($bracketSql);
$stmt->execute($bracketParams);
$bracketRows = $stmt->fetchAll();
$rounds = [];
foreach ($bracketRows as $row) {
    $rounds[$row['bracket_side']][$row['round_number']][] = $row;
}

function roundLabel(int $round, int $roundCount): string
{
    if ($round === $roundCount) {
        return 'Final';
    }
    if ($round === $roundCount - 1) {
        return 'Semi-finals';
    }
    if ($round === $roundCount - 2) {
        return 'Quarter-finals';
    }
    return 'Round ' . $round;
}

require_once __DIR__ . '/../includes/header.php';
?>
<div class="page-header d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
    <div>
        <h1 class="h3 mb-0">Bracket Tree</h1>
        <p class="text-muted mb-0">Round layout, table assignments, and match status.</p>
    </div>
    <form method="get" action="<?= $baseUrl ?>/admin/brackets.php" class="bracket-filter">
        <input type="hidden" name="q" value="<?= e($search) ?>">
        <select class="form-select" name="tournament_id" aria-label="Tournament">
            <?php foreach ($tournaments as $t): ?><option value="<?= (int)$t['id'] ?>" <?= $tournamentId === (int)$t['id'] ? 'selected' : '' ?>><?= e($t['name']) ?></option><?php endforeach; ?>
        </select>
        <button class="btn btn-primary">View</button>
    </form>
</div>

<form method="get" class="card mb-4">
    <div class="card-body row g-3 align-items-end">
        <input type="hidden" name="tournament_id" value="<?= $tournamentId ?>">
        <div class="col-md-9">
            <label class="form-label" for="bracketSearch">Search Bracket</label>
            <input class="form-control" id="bracketSearch" name="q" value="<?= e($search) ?>" placeholder="Search by round, side, match ID, player, table, or status">
        </div>
        <div class="col-md-3 action-stack justify-content-start">
            <button class="btn btn-primary" type="submit">Search</button>
            <?php if ($search !== ''): ?>
                <a class="btn btn-outline-secondary" href="<?= $baseUrl ?>/admin/brackets.php?tournament_id=<?= $tournamentId ?>">Clear</a>
            <?php endif; ?>
        </div>
    </div>
</form>

<?php if (!$bracketRows): ?>
    <div class="empty-state">
        <strong>No bracket generated</strong>
        <span>Generate a bracket from the matches page to view the tournament tree here.</span>
    </div>
<?php endif; ?>

<?php foreach ($rounds as $side => $sideRounds): ?>
    <?php $roundCount = count($sideRounds); ?>
    <h2 class="h5 mt-4 bracket-side-title"><?= e(ucfirst($side)) ?> Bracket</h2>
    <div class="bracket-scroll">
        <div class="bracket-tree">
            <?php foreach ($sideRounds as $round => $matches): ?>
                <div class="bracket-round">
                    <div class="round-title"><?= e(roundLabel((int)$round, $roundCount)) ?></div>
                    <?php foreach ($matches as $m): $matchId = (int)$m['match_id']; $scores = rackScores($pdo, $matchId); ?>
                        <div class="bracket-match status-<?= e($m['status']) ?>">
                            <?php $p1Name = playerName($pdo, $m['player1_id']); $p2Name = playerName($pdo, $m['player2_id']); ?>
                            <div class="bracket-player <?= (int)$m['match_winner_id'] === (int)$m['player1_id'] ? 'is-winner' : ((int)$m['match_winner_id'] === (int)$m['player2_id'] ? 'is-loser' : '') ?> <?= !$m['player1_id'] ? 'is-pending' : '' ?>">
                                <span><?= e($m['player1_id'] ? $p1Name : 'TBD') ?></span>
                                <span class="bracket-score"><?= $scores['p1'] ?></span>
                            </div>
                            <div class="bracket-player <?= (int)$m['match_winner_id'] === (int)$m['player2_id'] ? 'is-winner' : ((int)$m['match_winner_id'] === (int)$m['player1_id'] ? 'is-loser' : '') ?> <?= !$m['player2_id'] ? 'is-pending' : '' ?>">
                                <span><?= e($m['player2_id'] ? $p2Name : 'TBD') ?></span>
                                <span class="bracket-score"><?= $scores['p2'] ?></span>
                            </div>
                            <div class="bracket-match-meta">
                                <span class="badge text-bg-<?= $m['status'] === 'completed' ? 'success' : ($m['status'] === 'active' ? 'warning' : 'secondary') ?>"><?= e($m['status']) ?></span>
                                <span>Table <?= e((string)($m['table_number'] ?: 'TBD')) ?></span>
                            </div>
                            <form method="post" action="<?= $baseUrl ?>/admin/brackets.php" class="mt-2 small-edit bracket-edit-form">
                                <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                                <input type="hidden" name="tournament_id" value="<?= $tournamentId ?>">
                                <input type="hidden" name="q" value="<?= e($search) ?>">
                                <input type="hidden" name="match_id" value="<?= $matchId ?>">
                                <input class="form-control form-control-sm" type="number" name="table_number" min="1" max="16" value="<?= e((string)$m['table_number']) ?>" placeholder="Table">
                                <input class="form-control form-control-sm" type="datetime-local" name="scheduled_time" value="<?= $m['scheduled_time'] ? e(date('Y-m-d\TH:i', strtotime($m['scheduled_time']))) : '' ?>">
                                <select class="form-select form-select-sm" name="status">
                                    <?php foreach (['pending','active','completed'] as $s): ?><option value="<?= $s ?>" <?= $m['status'] === $s ? 'selected' : '' ?>><?= $s ?></option><?php endforeach; ?>
                                </select>
                                <button class="btn btn-sm btn-outline-primary">Save</button>
                            </form>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
<?php endforeach; ?>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
