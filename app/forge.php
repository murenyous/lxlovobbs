<?php

function ensure_forge_schema(): void
{
    static $done = false;
    if ($done) return;
    $done = true;
    db()->exec("CREATE TABLE IF NOT EXISTS forge_sessions (
        user_id INT UNSIGNED NOT NULL,
        pot INT UNSIGNED NOT NULL DEFAULT 100,
        forges INT UNSIGNED NOT NULL DEFAULT 0,
        active TINYINT(1) NOT NULL DEFAULT 1,
        started_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (user_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
}

function forge_session(int $userId): ?array
{
    ensure_forge_schema();
    return db_one('SELECT * FROM forge_sessions WHERE user_id = ? AND active = 1', [$userId]);
}

function forge_start(int $userId): array
{
    ensure_forge_schema();
    if (forge_session($userId)) return [false, '已有进行中的锻造。'];
    $user = db_one('SELECT coins FROM users WHERE id = ?', [$userId]);
    if ((int) $user['coins'] < 100) return [false, '金币不足，需要 100 金币。'];
    db_exec('UPDATE users SET coins = coins - 100 WHERE id = ?', [$userId]);
    db_exec('INSERT INTO forge_sessions (user_id, pot, forges, active) VALUES (?, 100, 0, 1)', [$userId]);
    return [true, '锻造开始，初始金币价值 100。'];
}

function forge_action(int $userId): array
{
    ensure_forge_schema();
    $session = forge_session($userId);
    if (!$session) return [false, '请先开始锻造。'];
    $user = db_one('SELECT coins FROM users WHERE id = ?', [$userId]);
    if ((int) $user['coins'] < 20) return [false, '金币不足，锻造需要 20 金币。'];
    $forges = (int) $session['forges'];
    $chance = max(10, 100 - $forges * 10);
    $success = random_int(1, 100) <= $chance;
    db_exec('UPDATE users SET coins = coins - 20 WHERE id = ?', [$userId]);
    $cost = 100 + 20 * ($forges + 1);
    if (!$success) {
        db_exec('UPDATE forge_sessions SET active = 0 WHERE user_id = ?', [$userId]);
        db_exec('INSERT INTO game_bets (user_id, game, bet, choice, roll, win, profit) VALUES (?, "forge", ?, "forge", 0, 0, ?)', [$userId, $cost, -$cost]);
        return [true, '锻造失败，本局结束。', ['active' => false, 'pot' => 0, 'success' => false, 'chance' => $chance]];
    }
    $pot = (int) $session['pot'] + 20;
    db_exec('UPDATE forge_sessions SET pot = ?, forges = forges + 1 WHERE user_id = ?', [$pot, $userId]);
    return [true, '锻造成功，金币价值 +20。', ['active' => true, 'pot' => $pot, 'success' => true, 'chance' => $chance]];
}

function forge_cashout(int $userId): array
{
    ensure_forge_schema();
    $session = forge_session($userId);
    if (!$session) return [false, '没有可取出的锻造。'];
    $pot = (int) $session['pot'];
    $cost = 100 + 20 * (int) $session['forges'];
    db_exec('UPDATE users SET coins = coins + ? WHERE id = ?', [$pot, $userId]);
    db_exec('UPDATE forge_sessions SET active = 0 WHERE user_id = ?', [$userId]);
    db_exec('INSERT INTO game_bets (user_id, game, bet, choice, roll, win, profit) VALUES (?, "forge", ?, "cashout", 0, 1, ?)', [$userId, $cost, $pot - $cost]);
    return [true, '已取出 ' . $pot . ' 金币。', ['pot' => $pot]];
}

function game_history(int $userId): array
{
    ensure_game_schema();
    $rows = db_all('SELECT * FROM game_bets WHERE user_id = ? ORDER BY id DESC LIMIT 50', [$userId]);
    return array_map(fn ($r) => [
        'id' => (int) $r['id'], 'game' => $r['game'], 'bet' => (int) $r['bet'], 'choice' => $r['choice'],
        'roll' => (int) $r['roll'], 'win' => (int) $r['win'] === 1, 'profit' => (int) $r['profit'],
        'created_at' => $r['created_at'],
    ], $rows);
}
