<?php

function ensure_social_schema(): void
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;
    db()->exec(
        'CREATE TABLE IF NOT EXISTS user_follows (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            follower_id INT UNSIGNED NOT NULL,
            following_id INT UNSIGNED NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY uniq_follow (follower_id, following_id),
            KEY idx_following (following_id, created_at),
            KEY idx_follower (follower_id, created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );
    $columns = array_column(db_all('SHOW COLUMNS FROM users'), 'Field');
    foreach (['show_following', 'show_followers'] as $column) {
        if (!in_array($column, $columns, true)) {
            db()->exec('ALTER TABLE users ADD COLUMN `' . $column . '` TINYINT(1) NOT NULL DEFAULT 1');
        }
    }
}

function social_counts(int $userId): array
{
    return [
        'followers' => (int) db_value('SELECT COUNT(*) FROM user_follows WHERE following_id = ?', [$userId], 0),
        'following' => (int) db_value('SELECT COUNT(*) FROM user_follows WHERE follower_id = ?', [$userId], 0),
    ];
}

function is_following(int $followerId, int $followingId): bool
{
    if ($followerId <= 0 || $followingId <= 0 || $followerId === $followingId) {
        return false;
    }
    return db_value(
        'SELECT COUNT(*) FROM user_follows WHERE follower_id = ? AND following_id = ?',
        [$followerId, $followingId],
        0
    ) > 0;
}

function follow_user(int $followerId, int $followingId): array
{
    if ($followerId === $followingId) {
        return [false, '不能关注自己。'];
    }
    $target = db_one("SELECT * FROM users WHERE id = ? AND status = 'active'", [$followingId]);
    if (!$target) {
        return [false, '用户不存在。'];
    }
    $exists = is_following($followerId, $followingId);
    if (!$exists) {
        db_exec('INSERT IGNORE INTO user_follows (follower_id, following_id) VALUES (?, ?)', [$followerId, $followingId]);
        notify_user(
            $followingId,
            $followerId,
            'follow',
            db_value('SELECT username FROM users WHERE id = ?', [$followerId], '有人') . ' 关注了你',
            url('user', ['id' => $followerId])
        );
    }
    return [true, $exists ? '已取消关注。' : '关注成功。', !$exists];
}

function unfollow_user(int $followerId, int $followingId): array
{
    db_exec('DELETE FROM user_follows WHERE follower_id = ? AND following_id = ?', [$followerId, $followingId]);
    return [true, '已取消关注。', false];
}

function follow_toggle(int $followerId, int $followingId): array
{
    if (is_following($followerId, $followingId)) {
        return unfollow_user($followerId, $followingId);
    }
    return follow_user($followerId, $followingId);
}

function can_view_follow_list(int $profileId, ?array $viewer, string $type): bool
{
    if ($viewer && ((int) $viewer['id'] === $profileId || is_admin($viewer))) {
        return true;
    }
    $profile = db_one('SELECT show_following, show_followers FROM users WHERE id = ?', [$profileId]);
    if (!$profile) {
        return false;
    }
    return $type === 'followers'
        ? (int) ($profile['show_followers'] ?? 1) === 1
        : (int) ($profile['show_following'] ?? 1) === 1;
}

function can_view_favorites(int $profileId, ?array $viewer): bool
{
    if ($viewer && ((int) $viewer['id'] === $profileId || is_admin($viewer))) {
        return true;
    }
    $profile = db_one('SELECT show_favorites FROM users WHERE id = ?', [$profileId]);
    if (!$profile) {
        return false;
    }
    return (int) ($profile['show_favorites'] ?? 1) === 1;
}

function follow_list(int $userId, string $type): array
{
    if ($type === 'followers') {
        $rows = db_all(
            'SELECT u.* FROM user_follows f JOIN users u ON u.id = f.follower_id
             WHERE f.following_id = ? AND u.status = "active"
             ORDER BY f.created_at DESC',
            [$userId]
        );
    } else {
        $rows = db_all(
            'SELECT u.* FROM user_follows f JOIN users u ON u.id = f.following_id
             WHERE f.follower_id = ? AND u.status = "active"
             ORDER BY f.created_at DESC',
            [$userId]
        );
    }
    preload_badges(array_map(fn ($user) => (int) $user['id'], $rows));
    return $rows;
}
