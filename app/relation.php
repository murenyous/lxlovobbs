<?php

function ensure_relation_schema(): void
{
    static $done = false;
    if ($done) return;
    $done = true;
    $col = (int) db_value('SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?', ['users', 'relation_tokens'], 0);
    if ($col === 0) db()->exec('ALTER TABLE users ADD COLUMN relation_tokens INT NOT NULL DEFAULT 0');
    db()->exec("CREATE TABLE IF NOT EXISTS user_relations (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT,
        user_a INT UNSIGNED NOT NULL,
        user_b INT UNSIGNED NOT NULL,
        closeness INT UNSIGNED NOT NULL DEFAULT 0,
        status ENUM('pending','accepted','declined','cancelled') NOT NULL DEFAULT 'pending',
        requested_by INT UNSIGNED NOT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        accepted_at DATETIME DEFAULT NULL,
        PRIMARY KEY (id),
        UNIQUE KEY uniq_pair (user_a, user_b),
        KEY idx_status (status)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
}

function relation_level(int $closeness): int
{
    $level = 0;
    $need = 100;
    $total = 0;
    while ($level < 999) {
        $total += $need;
        if ($closeness < $total) break;
        $level++;
        $need *= 2;
        if ($total > 1000000000) break;
    }
    return $level;
}

function relation_next_need(int $closeness): int
{
    $level = relation_level($closeness);
    $need = 100;
    $total = 0;
    for ($i = 0; $i < $level; $i++) { $total += $need; $need *= 2; }
    return max(1, $total + $need - $closeness);
}

function relation_for_user(int $userId): ?array
{
    ensure_relation_schema();
    return db_one("SELECT * FROM user_relations WHERE (user_a = ? OR user_b = ?) AND status IN ('pending','accepted') ORDER BY id DESC LIMIT 1", [$userId, $userId]);
}

function relation_payload(int $userId): array
{
    $rel = relation_for_user($userId);
    if (!$rel) return ['active' => false, 'pending' => false, 'tokens' => (int) db_value('SELECT relation_tokens FROM users WHERE id = ?', [$userId], 0)];
    $otherId = (int) $rel['user_a'] === $userId ? (int) $rel['user_b'] : (int) $rel['user_a'];
    $other = db_one('SELECT id, username, avatar FROM users WHERE id = ?', [$otherId]);
    return [
        'active' => $rel['status'] === 'accepted',
        'pending' => $rel['status'] === 'pending',
        'requested_by_me' => (int) $rel['requested_by'] === $userId,
        'id' => (int) $rel['id'],
        'partner' => $other ? ['id' => (int) $other['id'], 'username' => $other['username'], 'avatar_url' => absolute_url(avatar_url($other))] : null,
        'closeness' => (int) $rel['closeness'],
        'level' => relation_level((int) $rel['closeness']),
        'next_need' => relation_next_need((int) $rel['closeness']),
        'tokens' => (int) db_value('SELECT relation_tokens FROM users WHERE id = ?', [$userId], 0),
        'price' => (int) setting('relation_price', '520'),
        'boost_price' => (int) setting('relation_boost_price', '10'),
        'boost_amount' => (int) setting('relation_boost_amount', '10'),
    ];
}

function relation_boost(int $userId): array
{
    $rel = relation_for_user($userId);
    if (!$rel || $rel['status'] !== 'accepted') return [false, '暂无已关联账号。'];
    $price = max(1, (int) setting('relation_boost_price', '10'));
    $amount = max(1, (int) setting('relation_boost_amount', '10'));
    $user = db_one('SELECT coins FROM users WHERE id = ?', [$userId]);
    if ((int) $user['coins'] < $price) return [false, '金币不足。'];
    db_exec('UPDATE users SET coins = coins - ? WHERE id = ?', [$price, $userId]);
    db_exec('UPDATE user_relations SET closeness = closeness + ? WHERE id = ?', [$amount, (int) $rel['id']]);
    return [true, '亲密度 +' . $amount];
}
