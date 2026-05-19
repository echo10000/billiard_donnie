<?php
if (!defined('ALLOWED')) {
    http_response_code(403);
    exit('Direct access denied.');
}

function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function csrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrf(?string $token = null): void
{
    $token ??= $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
    if (!$token || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
        http_response_code(400);
        exit('Invalid CSRF token.');
    }
}

function setFlash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function getFlash(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}

function flash(string $type, string $message): void
{
    setFlash($type, $message);
}

function logAction(PDO $pdo, ?int $user_id, string $action): void
{
    $stmt = $pdo->prepare('INSERT INTO logs (user_id, action, ip_address) VALUES (?, ?, ?)');
    $stmt->execute([$user_id, $action, $_SERVER['REMOTE_ADDR'] ?? 'local']);
}

function redirectByRole(string $role): string
{
    return match ($role) {
        'admin', 'director' => 'dashboard.php',
        'scorekeeper' => 'scorekeeper/live-score.php',
        'player' => 'player/my-matches.php',
        default => 'dashboard.php',
    };
}

function playerName(PDO $pdo, ?int $player_id): string
{
    if (!$player_id) {
        return 'TBD';
    }
    $stmt = $pdo->prepare('SELECT u.name FROM players p JOIN users u ON u.id = p.user_id WHERE p.id = ?');
    $stmt->execute([$player_id]);
    return $stmt->fetchColumn() ?: 'TBD';
}

function generateBracket(PDO $pdo, int $tournament_id): void
{
    $tournamentStmt = $pdo->prepare('SELECT t.id, t.format FROM tournaments t WHERE t.id = ?');
    $tournamentStmt->execute([$tournament_id]);
    $tournament = $tournamentStmt->fetch();
    if (!$tournament) {
        throw new RuntimeException('Tournament not found.');
    }

    $playerStmt = $pdo->prepare('SELECT p.id, p.fargo_rating, p.registered_at FROM players p WHERE p.tournament_id = ? ORDER BY p.fargo_rating DESC, p.registered_at ASC');
    $playerStmt->execute([$tournament_id]);
    $players = $playerStmt->fetchAll();
    if (count($players) < 2) {
        throw new RuntimeException('At least 2 players are required.');
    }

    $pdo->beginTransaction();
    try {
        $matchIds = $pdo->prepare('SELECT m.id FROM matches m WHERE m.tournament_id = ?');
        $matchIds->execute([$tournament_id]);
        $ids = $matchIds->fetchAll(PDO::FETCH_COLUMN);
        if ($ids) {
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $pdo->prepare("DELETE FROM racks WHERE match_id IN ($placeholders)")->execute($ids);
        }
        $pdo->prepare('DELETE FROM brackets WHERE tournament_id = ?')->execute([$tournament_id]);
        $pdo->prepare('DELETE FROM matches WHERE tournament_id = ?')->execute([$tournament_id]);

        if ($tournament['format'] === 'round_robin') {
            $position = 1;
            for ($i = 0; $i < count($players); $i++) {
                for ($j = $i + 1; $j < count($players); $j++) {
                    $insertMatch = $pdo->prepare('INSERT INTO matches (tournament_id, player1_id, player2_id, status, race_to) VALUES (?, ?, ?, "pending", 5)');
                    $insertMatch->execute([$tournament_id, $players[$i]['id'], $players[$j]['id']]);
                    $matchId = (int)$pdo->lastInsertId();
                    $pdo->prepare('INSERT INTO brackets (tournament_id, round_number, match_id, bracket_side, position) VALUES (?, 1, ?, "winners", ?)')
                        ->execute([$tournament_id, $matchId, $position++]);
                }
            }
            $pdo->commit();
            return;
        }

        // Seed strongest vs weakest for practical local-tournament brackets.
        $seededPairs = [];
        $byePlayer = null;
        $left = 0;
        $right = count($players) - 1;
        while ($left < $right) {
            $seededPairs[] = [$players[$left++], $players[$right--]];
        }
        if ($left === $right) {
            $byePlayer = $players[$left];
        }

        $round1Ids = [];
        foreach ($seededPairs as $index => $pair) {
            $stmt = $pdo->prepare('INSERT INTO matches (tournament_id, player1_id, player2_id, table_number, status, race_to) VALUES (?, ?, ?, ?, "pending", 5)');
            $stmt->execute([$tournament_id, $pair[0]['id'], $pair[1]['id'], ($index % 16) + 1]);
            $round1Ids[] = (int)$pdo->lastInsertId();
        }

        $totalRound1 = count($round1Ids);
        $currentSources = [];
        foreach ($round1Ids as $i => $matchId) {
            $currentSources[] = ['type' => 'match', 'id' => $matchId, 'round' => 1, 'position' => $i + 1];
        }
        if ($byePlayer) {
            $currentSources[] = ['type' => 'player', 'id' => (int)$byePlayer['id']];
        }

        $roundNumber = 2;
        while (count($currentSources) > 1) {
            $nextSources = [];
            for ($i = 0; $i < count($currentSources); $i += 2) {
                $sourceA = $currentSources[$i];
                $sourceB = $currentSources[$i + 1] ?? null;
                if (!$sourceB) {
                    $nextSources[] = $sourceA;
                    continue;
                }

                $pdo->prepare('INSERT INTO matches (tournament_id, status, race_to) VALUES (?, "pending", 5)')->execute([$tournament_id]);
                $nextMatchId = (int)$pdo->lastInsertId();

                foreach ([$sourceA, $sourceB] as $slotIndex => $source) {
                    if ($source['type'] === 'match') {
                        $pdo->prepare('INSERT INTO brackets (tournament_id, round_number, match_id, next_match_id, bracket_side, position) VALUES (?, ?, ?, ?, "winners", ?)')
                            ->execute([$tournament_id, $source['round'], $source['id'], $nextMatchId, $source['position']]);
                    } else {
                        // Byes are local player rows, so fill them directly into the next match slot.
                        $column = $slotIndex === 0 ? 'player1_id' : 'player2_id';
                        $pdo->prepare("UPDATE matches SET $column = ? WHERE id = ?")->execute([$source['id'], $nextMatchId]);
                    }
                }

                $nextSources[] = [
                    'type' => 'match',
                    'id' => $nextMatchId,
                    'round' => $roundNumber,
                    'position' => count($nextSources) + 1,
                ];
            }
            $currentSources = $nextSources;
            $roundNumber++;
        }

        if ($currentSources && $currentSources[0]['type'] === 'match') {
            $finalSource = $currentSources[0];
            $pdo->prepare('INSERT INTO brackets (tournament_id, round_number, match_id, next_match_id, bracket_side, position) VALUES (?, ?, ?, NULL, "winners", ?)')
                ->execute([$tournament_id, $finalSource['round'], $finalSource['id'], $finalSource['position']]);
        }

        if ($tournament['format'] === 'double_elim') {
            $loserMatches = max(1, $totalRound1 - 1);
            for ($i = 1; $i <= $loserMatches; $i++) {
                $pdo->prepare('INSERT INTO matches (tournament_id, status, race_to) VALUES (?, "pending", 5)')->execute([$tournament_id]);
                $matchId = (int)$pdo->lastInsertId();
                $pdo->prepare('INSERT INTO brackets (tournament_id, round_number, match_id, bracket_side, position) VALUES (?, 1, ?, "losers", ?)')
                    ->execute([$tournament_id, $matchId, $i]);
            }
        }

        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

function getPlayerMatches(PDO $pdo, int $user_id, ?int $tournament_id = null): array
{
    $params = [$user_id];
    $whereTournament = '';
    if ($tournament_id) {
        $whereTournament = ' AND m.tournament_id = ?';
        $params[] = $tournament_id;
    }

    $sql = "SELECT m.id,
                   m.tournament_id,
                   m.player1_id,
                   m.player2_id,
                   m.winner_id,
                   m.table_number,
                   m.scheduled_time,
                   m.status,
                   m.race_to,
                   t.name AS tournament_name,
                   p.id AS player_id,
                   CASE WHEN m.player1_id = p.id THEN u2.name ELSE u1.name END AS opponent_name
            FROM players p
            JOIN matches m ON (m.player1_id = p.id OR m.player2_id = p.id)
            JOIN tournaments t ON t.id = m.tournament_id
            LEFT JOIN players op1 ON op1.id = m.player1_id
            LEFT JOIN users u1 ON u1.id = op1.user_id
            LEFT JOIN players op2 ON op2.id = m.player2_id
            LEFT JOIN users u2 ON u2.id = op2.user_id
            WHERE p.user_id = ? $whereTournament
            ORDER BY COALESCE(m.scheduled_time, '9999-12-31'), m.id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function advanceBracket(PDO $pdo, int $match_id, int $winner_id): void
{
    $stmt = $pdo->prepare('SELECT b.next_match_id FROM brackets b WHERE b.match_id = ? LIMIT 1');
    $stmt->execute([$match_id]);
    $nextMatchId = $stmt->fetchColumn();
    if (!$nextMatchId) {
        return;
    }

    $next = $pdo->prepare('SELECT m.player1_id, m.player2_id FROM matches m WHERE m.id = ?');
    $next->execute([$nextMatchId]);
    $row = $next->fetch();
    if (!$row) {
        return;
    }

    if (!$row['player1_id']) {
        $update = $pdo->prepare('UPDATE matches SET player1_id = ? WHERE id = ?');
    } elseif (!$row['player2_id']) {
        $update = $pdo->prepare('UPDATE matches SET player2_id = ? WHERE id = ?');
    } else {
        return;
    }
    $update->execute([$winner_id, $nextMatchId]);
}

function getStandings(PDO $pdo, int $tournament_id): array
{
    $sql = "SELECT p.id AS id,
                   u.name AS name,
                   p.fargo_rating AS fargo_rating,
                   p.handicap AS handicap,
                   SUM(CASE WHEN m.winner_id = p.id THEN 1 ELSE 0 END) AS wins,
                   SUM(CASE WHEN m.status = 'completed' AND m.winner_id <> p.id THEN 1 ELSE 0 END) AS losses
            FROM players p
            JOIN users u ON u.id = p.user_id
            LEFT JOIN matches m ON (m.player1_id = p.id OR m.player2_id = p.id)
            WHERE p.tournament_id = ?
            GROUP BY p.id, u.name, p.fargo_rating, p.handicap
            ORDER BY wins DESC, losses ASC, p.fargo_rating DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$tournament_id]);
    return $stmt->fetchAll();
}

function rackScores(PDO $pdo, int $match_id): array
{
    $stmt = $pdo->prepare('SELECT
        SUM(CASE WHEN r.winner_id = m.player1_id THEN 1 ELSE 0 END) AS p1_score,
        SUM(CASE WHEN r.winner_id = m.player2_id THEN 1 ELSE 0 END) AS p2_score
        FROM racks r JOIN matches m ON m.id = r.match_id WHERE r.match_id = ?');
    $stmt->execute([$match_id]);
    $row = $stmt->fetch() ?: ['p1_score' => 0, 'p2_score' => 0];
    return ['p1' => (int)$row['p1_score'], 'p2' => (int)$row['p2_score']];
}
