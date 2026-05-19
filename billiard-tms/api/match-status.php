<?php
define('ALLOWED', true);
require_once __DIR__ . '/../includes/auth.php';
require_login();
header('Content-Type: application/json');

$matchId = (int)($_GET['match_id'] ?? 0);
$stmt = $pdo->prepare('SELECT m.id, m.status, m.race_to, u1.name AS p1_name, u2.name AS p2_name
    FROM matches m
    LEFT JOIN players p1 ON p1.id = m.player1_id LEFT JOIN users u1 ON u1.id = p1.user_id
    LEFT JOIN players p2 ON p2.id = m.player2_id LEFT JOIN users u2 ON u2.id = p2.user_id
    WHERE m.id = ?');
$stmt->execute([$matchId]);
$match = $stmt->fetch();
if (!$match) {
    echo json_encode(['ok' => false, 'message' => 'Match not found.']);
    exit;
}
$scores = rackScores($pdo, $matchId);
echo json_encode([
    'ok' => true,
    'match' => [
        'id' => (int)$match['id'],
        'status' => $match['status'],
        'race_to' => (int)$match['race_to'],
        'player1' => $match['p1_name'] ?: 'TBD',
        'player2' => $match['p2_name'] ?: 'TBD',
    ],
    'scores' => $scores,
]);
