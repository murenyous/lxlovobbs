<?php

function ensure_game_schema(): void
{
    static $done = false;
    if ($done) return;
    $done = true;
    db()->exec("CREATE TABLE IF NOT EXISTS game_bets (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        user_id INT UNSIGNED NOT NULL,
        game VARCHAR(30) NOT NULL DEFAULT 'guess',
        bet INT UNSIGNED NOT NULL,
        choice VARCHAR(10) NOT NULL,
        roll TINYINT UNSIGNED NOT NULL,
        win TINYINT(1) NOT NULL DEFAULT 0,
        profit INT NOT NULL DEFAULT 0,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY idx_user (user_id, created_at),
        KEY idx_created (created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    db()->exec("CREATE TABLE IF NOT EXISTS game_comments (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        user_id INT UNSIGNED NOT NULL,
        content VARCHAR(500) NOT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
}

function game_play_guess(int $userId, int $bet, string $choice): array
{
    ensure_game_schema();
    if (!in_array($choice, ['big', 'small'], true)) return [false, '请选择大或小。'];
    if ($bet < 1) return [false, '投入金币必须大于 0。'];
    $user = db_one('SELECT coins FROM users WHERE id = ? FOR UPDATE', [$userId]);
    if (!$user || (int) $user['coins'] < $bet) return [false, '金币不足。'];
    $roll = random_int(1, 6);
    $win = ($choice === 'big' && $roll >= 4) || ($choice === 'small' && $roll <= 3);
    $profit = $win ? $bet : -$bet;
    db_exec('UPDATE users SET coins = coins + ? WHERE id = ?', [$profit, $userId]);
    db_exec('INSERT INTO game_bets (user_id, bet, choice, roll, win, profit) VALUES (?, ?, ?, ?, ?, ?)', [$userId, $bet, $choice, $roll, $win ? 1 : 0, $profit]);
    return [true, $win ? '猜中了！获得 ' . $bet . ' 金币。' : '很遗憾，扣除 ' . $bet . ' 金币。', [
        'roll' => $roll, 'win' => $win, 'profit' => $profit,
        'coins' => (int) db_value('SELECT coins FROM users WHERE id = ?', [$userId], 0),
    ]];
}

function game_leaderboard(string $type): array
{
    ensure_game_schema();
    $period = str_starts_with($type, 'week_') ? 'AND created_at >= DATE_SUB(CURDATE(), INTERVAL WEEKDAY(CURDATE()) DAY)' : '';
    $order = str_contains($type, 'loss') ? 'ASC' : 'DESC';
    $rows = db_all("SELECT u.id, u.username, u.avatar, SUM(b.profit) AS total, COUNT(*) AS rounds
        FROM game_bets b JOIN users u ON u.id = b.user_id
        WHERE u.status = 'active' $period
        GROUP BY u.id ORDER BY total $order LIMIT 50");
    return array_map(function ($row, $index) {
        return [
            'rank' => $index + 1,
            'user' => ['id' => (int) $row['id'], 'username' => $row['username'], 'avatar_url' => absolute_url(avatar_url($row))],
            'value' => (int) $row['total'],
            'rounds' => (int) $row['rounds'],
        ];
    }, $rows, array_keys($rows));
}
