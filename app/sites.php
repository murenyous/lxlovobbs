<?php

function ensure_sites_schema(): void
{
    static $done = false;
    if ($done) return;
    $done = true;
    db()->exec("CREATE TABLE IF NOT EXISTS sites (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT,
        name VARCHAR(80) NOT NULL,
        domain VARCHAR(190) NOT NULL,
        description VARCHAR(255) NOT NULL DEFAULT '',
        logo VARCHAR(255) NOT NULL DEFAULT '',
        verified TINYINT(1) NOT NULL DEFAULT 0,
        enabled TINYINT(1) NOT NULL DEFAULT 1,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY uniq_domain (domain)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    db()->exec("CREATE TABLE IF NOT EXISTS app_icons (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT,
        name VARCHAR(60) NOT NULL,
        image VARCHAR(255) NOT NULL,
        alias VARCHAR(40) NOT NULL DEFAULT '',
        is_default TINYINT(1) NOT NULL DEFAULT 0,
        enabled TINYINT(1) NOT NULL DEFAULT 1,
        sort INT NOT NULL DEFAULT 0,
        limited TINYINT(1) NOT NULL DEFAULT 0,
        available_until DATETIME DEFAULT NULL,
        keep_if_used TINYINT(1) NOT NULL DEFAULT 1,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    db()->exec("CREATE TABLE IF NOT EXISTS user_app_icons (
        user_id INT UNSIGNED NOT NULL,
        icon_id INT UNSIGNED NOT NULL,
        used_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        kept TINYINT(1) NOT NULL DEFAULT 1,
        PRIMARY KEY (user_id, icon_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    foreach ([
        'limited' => "ALTER TABLE app_icons ADD COLUMN limited TINYINT(1) NOT NULL DEFAULT 0",
        'available_until' => "ALTER TABLE app_icons ADD COLUMN available_until DATETIME DEFAULT NULL",
        'keep_if_used' => "ALTER TABLE app_icons ADD COLUMN keep_if_used TINYINT(1) NOT NULL DEFAULT 1",
    ] as $column => $sql) {
        $exists = (int) db_value('SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?', ['app_icons', $column], 0);
        if ($exists === 0) db()->exec($sql);
    }
    if ((int) db_value('SELECT COUNT(*) FROM app_icons', [], 0) === 0) {
        db_exec("INSERT INTO app_icons (name, image, alias, is_default, enabled, sort) VALUES
            ('默认图标', 'assets/img/logo.png', 'default', 1, 1, 0),
            ('紫色图标', 'assets/img/apple-touch-icon.png', 'alt', 0, 1, 10)");
    }
    if ((int) db_value('SELECT COUNT(*) FROM sites', [], 0) === 0) {
        db_exec('INSERT INTO sites (name, domain, description, verified, enabled) VALUES (?, ?, ?, 1, 1)', [
            setting('site_name', 'lxlovo'),
            rtrim((string) setting('site_url', 'https://bbs.lxlovo.top'), '/'),
            setting('site_tagline', '一个开放、自由、原创的中文社区'),
        ]);
    }
}

function site_public_list(string $query = ''): array
{
    $sql = 'SELECT id, name, domain, description, logo FROM sites WHERE verified = 1 AND enabled = 1';
    $params = [];
    if ($query !== '') {
        $sql .= ' AND (name LIKE ? OR domain LIKE ?)';
        $like = '%' . $query . '%';
        $params = [$like, $like];
    }
    $sql .= ' ORDER BY id ASC LIMIT 100';
    return db_all($sql, $params);
}

function site_normalize_domain(string $domain): string
{
    $domain = trim($domain);
    if ($domain !== '' && !preg_match('#^https?://#i', $domain)) {
        $domain = 'https://' . $domain;
    }
    return rtrim($domain, '/');
}

function site_add(string $name, string $domain, string $description, string $logo, bool $verified): array
{
    $name = trim($name);
    $domain = site_normalize_domain($domain);
    if ($name === '' || mb_strlen($name) > 80) return [false, '站点名不能为空且不能超过 80 个字符。'];
    if (!filter_var($domain, FILTER_VALIDATE_URL)) return [false, '域名格式不正确。'];
    if (db_value('SELECT id FROM sites WHERE domain = ?', [$domain])) return [false, '该域名已经存在。'];
    db_exec('INSERT INTO sites (name, domain, description, logo, verified, enabled) VALUES (?, ?, ?, ?, ?, 1)', [
        $name, $domain, trim($description), trim($logo), $verified ? 1 : 0,
    ]);
    return [true, '子站点已添加。'];
}

function app_icon_list(bool $publicOnly = false): array
{
    $sql = 'SELECT * FROM app_icons';
    if ($publicOnly) $sql .= ' WHERE enabled = 1';
    $sql .= ' ORDER BY is_default DESC, sort ASC, id ASC';
    return db_all($sql);
}


function app_icon_available(array $icon, ?array $user): bool
{
    if ((int) $icon['enabled'] !== 1) return false;
    if ((int) ($icon['limited'] ?? 0) !== 1) return true;
    $until = $icon['available_until'] ?? null;
    if (!$until || strtotime($until) >= time()) return true;
    if (!$user) return false;
    $owned = db_one('SELECT kept FROM user_app_icons WHERE user_id = ? AND icon_id = ?', [(int) $user['id'], (int) $icon['id']]);
    return $owned && (int) $owned['kept'] === 1;
}

function app_icon_use(int $userId, int $iconId): array
{
    $icon = db_one('SELECT * FROM app_icons WHERE id = ? AND enabled = 1', [$iconId]);
    if (!$icon) return [false, '图标不存在。'];
    if (!app_icon_available($icon, db_one('SELECT * FROM users WHERE id = ?', [$userId]))) {
        return [false, '这个限定图标已经过期。'];
    }
    db_exec('INSERT INTO user_app_icons (user_id, icon_id, kept) VALUES (?, ?, 1) ON DUPLICATE KEY UPDATE kept = 1', [$userId, $iconId]);
    return [true, '图标已记录使用。'];
}
