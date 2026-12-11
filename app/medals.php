<?php

function ensure_medals_schema(): void
{
    static $done = false;
    if ($done) return;
    $done = true;
    db()->exec("CREATE TABLE IF NOT EXISTS medals (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT,
        name VARCHAR(60) NOT NULL,
        image VARCHAR(255) NOT NULL,
        description VARCHAR(255) NOT NULL DEFAULT '',
        sort INT NOT NULL DEFAULT 0,
        enabled TINYINT(1) NOT NULL DEFAULT 1,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    db()->exec("CREATE TABLE IF NOT EXISTS user_medals (
        user_id INT UNSIGNED NOT NULL,
        medal_id INT UNSIGNED NOT NULL,
        granted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (user_id, medal_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
}

function medals_for_user(int $userId): array
{
    ensure_medals_schema();
    return db_all('SELECT m.* FROM user_medals um JOIN medals m ON m.id = um.medal_id WHERE um.user_id = ? AND m.enabled = 1 ORDER BY m.sort ASC, m.id ASC', [$userId]);
}

function preload_user_medals(array $userIds): void
{
    ensure_medals_schema();
    $GLOBALS['lxl_user_medals'] ??= [];
    foreach (array_unique(array_map('intval', $userIds)) as $id) {
        if (!isset($GLOBALS['lxl_user_medals'][$id])) {
            $GLOBALS['lxl_user_medals'][$id] = medals_for_user($id);
        }
    }
}

function cached_user_medals(int $userId): array
{
    return $GLOBALS['lxl_user_medals'][$userId] ?? medals_for_user($userId);
}

function moderator_role_for(int $userId, int $boardId = 0): string
{
    if ($userId <= 0) return '';
    if ($boardId > 0) {
        $role = db_value('SELECT role FROM board_moderators WHERE user_id = ? AND board_id = ? LIMIT 1', [$userId, $boardId], '');
    } else {
        $role = db_value('SELECT role FROM board_moderators WHERE user_id = ? ORDER BY id ASC LIMIT 1', [$userId], '');
    }
    return match ((string) $role) {
        'owner' => '板块主',
        'moderator' => '副板块主',
        default => '',
    };
}
