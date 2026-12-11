<?php

/* ---------------------------------------------------------------------------
 * 会员体系：可配置会员等级（VIP / SVIP / LVIP / 自定义）
 * ------------------------------------------------------------------------- */

function ensure_membership_schema(): void
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;
    $columns = array_column(db_all('SHOW COLUMNS FROM users'), 'Field');
    if (!in_array('vip_type', $columns, true)) {
        db()->exec("ALTER TABLE users ADD COLUMN vip_type VARCHAR(40) NOT NULL DEFAULT 'none'");
    } else {
        db()->exec("ALTER TABLE users MODIFY COLUMN vip_type VARCHAR(40) NOT NULL DEFAULT 'none'");
    }
    if (!in_array('vip_expires_at', $columns, true)) {
        db()->exec('ALTER TABLE users ADD COLUMN vip_expires_at DATETIME NULL');
    }
    if (!in_array('vip_started_at', $columns, true)) {
        db()->exec('ALTER TABLE users ADD COLUMN vip_started_at DATETIME NULL');
    }
    if (!in_array('app_version', $columns, true)) {
        db()->exec('ALTER TABLE users ADD COLUMN app_version VARCHAR(32) NOT NULL DEFAULT ""');
    }
    if (!in_array('app_version_code', $columns, true)) {
        db()->exec('ALTER TABLE users ADD COLUMN app_version_code INT UNSIGNED NOT NULL DEFAULT 0');
    }
    if (!in_array('app_last_seen', $columns, true)) {
        db()->exec('ALTER TABLE users ADD COLUMN app_last_seen DATETIME NULL');
    }
    if (!in_array('invite_code', $columns, true)) {
        db()->exec('ALTER TABLE users ADD COLUMN invite_code VARCHAR(16) NOT NULL DEFAULT ""');
    }
    if (!in_array('invited_by', $columns, true)) {
        db()->exec('ALTER TABLE users ADD COLUMN invited_by INT UNSIGNED NOT NULL DEFAULT 0');
    }
    if (!in_array('display_cert_id', $columns, true)) {
        db()->exec('ALTER TABLE users ADD COLUMN display_cert_id INT UNSIGNED NOT NULL DEFAULT 0');
    }
    db()->exec(
        "CREATE TABLE IF NOT EXISTS membership_tiers (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            code VARCHAR(40) NOT NULL,
            name VARCHAR(40) NOT NULL,
            badge_color VARCHAR(20) NOT NULL DEFAULT '#C62828',
            name_color VARCHAR(20) NOT NULL DEFAULT '#C62828',
            multiplier INT UNSIGNED NOT NULL DEFAULT 2,
            rank INT NOT NULL DEFAULT 10,
            purchasable TINYINT(1) NOT NULL DEFAULT 1,
            sort INT NOT NULL DEFAULT 0,
            enabled TINYINT(1) NOT NULL DEFAULT 1,
            PRIMARY KEY (id),
            UNIQUE KEY uniq_code (code)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );
    $tierColumns = array_column(db_all('SHOW COLUMNS FROM membership_tiers'), 'Field');
    if (!in_array('rank', $tierColumns, true)) {
        db()->exec('ALTER TABLE membership_tiers ADD COLUMN rank INT NOT NULL DEFAULT 10');
    }
    if (!in_array('purchasable', $tierColumns, true)) {
        db()->exec('ALTER TABLE membership_tiers ADD COLUMN purchasable TINYINT(1) NOT NULL DEFAULT 1');
    }
    db()->exec(
        "CREATE TABLE IF NOT EXISTS membership_prices (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            tier_code VARCHAR(40) NOT NULL,
            days INT UNSIGNED NOT NULL DEFAULT 0,
            price INT UNSIGNED NOT NULL DEFAULT 0,
            label VARCHAR(40) NOT NULL DEFAULT '',
            sort INT NOT NULL DEFAULT 0,
            enabled TINYINT(1) NOT NULL DEFAULT 1,
            PRIMARY KEY (id),
            KEY idx_tier (tier_code, sort)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );
    $seed = [
        ['vip', 'VIP', '#C62828', '#C62828', 2, 10, 1, 10],
        ['svip', 'SVIP', '#F9A825', '#F9A825', 4, 20, 1, 20],
        ['lvip', 'LVIP', '#4FC3F7', '#1565C0', 8, 30, 1, 30],
        ['vippro', 'VIPPRO', '#7B1FA2', '#7B1FA2', 12, 40, 0, 40],
        ['svippro', 'SVIPPRO', '#F57C00', '#E65100', 20, 50, 0, 50],
        ['lvippro', 'LVIPPRO', '#26A69A', '#00695C', 24, 60, 0, 60],
    ];
    foreach ($seed as $row) {
        db_exec(
            'INSERT INTO membership_tiers (code, name, badge_color, name_color, multiplier, sort, purchasable, rank)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE name = VALUES(name)',
            $row
        );
        db_exec('UPDATE membership_tiers SET rank = ?, purchasable = ? WHERE code = ?', [(int) $row[7], (int) $row[6], $row[0]]);
    }
    $prices = [
        ['vip', 1, 1, '1 天', 1], ['vip', 7, 5, '7 天', 2], ['vip', 30, 15, '30 天', 3],
        ['vip', 90, 40, '90 天', 4], ['vip', 360, 150, '360 天', 5], ['vip', 3650, 1000, '十年', 6],
        ['svip', 1, 2, '1 天', 1], ['svip', 7, 10, '7 天', 2], ['svip', 30, 30, '30 天', 3],
        ['svip', 90, 80, '90 天', 4], ['svip', 360, 300, '360 天', 5], ['svip', 3650, 2000, '十年', 6],
        ['lvip', 1, 4, '1 天', 1], ['lvip', 7, 20, '7 天', 2], ['lvip', 30, 60, '30 天', 3],
        ['lvip', 90, 160, '90 天', 4], ['lvip', 360, 600, '360 天', 5], ['lvip', 3650, 4000, '十年', 6],
    ];
    foreach ($prices as $row) {
        $exists = db_value(
            'SELECT COUNT(*) FROM membership_prices WHERE tier_code = ? AND days = ?',
            [$row[0], $row[1]],
            0
        );
        if (!$exists) {
            db_exec(
                'INSERT INTO membership_prices (tier_code, days, price, label, sort) VALUES (?, ?, ?, ?, ?)',
                $row
            );
        }
    }
}

function membership_tiers(bool $onlyEnabled = true): array
{
    $where = $onlyEnabled ? 'WHERE enabled = 1' : '';
    return db_all("SELECT * FROM membership_tiers {$where} ORDER BY sort ASC, id ASC");
}

function membership_tier(string $code): ?array
{
    if ($code === '' || $code === 'none') {
        return null;
    }
    $tier = db_one('SELECT * FROM membership_tiers WHERE code = ? LIMIT 1', [$code]);
    if ($tier) {
        return $tier;
    }
    return match ($code) {
        'vip' => ['code' => 'vip', 'name' => 'VIP', 'badge_color' => '#C62828', 'name_color' => '#C62828', 'multiplier' => 2, 'rank' => 10, 'purchasable' => 1],
        'svip' => ['code' => 'svip', 'name' => 'SVIP', 'badge_color' => '#F9A825', 'name_color' => '#F9A825', 'multiplier' => 4, 'rank' => 20, 'purchasable' => 1],
        'lvip' => ['code' => 'lvip', 'name' => 'LVIP', 'badge_color' => '#4FC3F7', 'name_color' => '#1565C0', 'multiplier' => 8, 'rank' => 30, 'purchasable' => 1],
        'vippro' => ['code' => 'vippro', 'name' => 'VIPPRO', 'badge_color' => '#7B1FA2', 'name_color' => '#7B1FA2', 'multiplier' => 12, 'rank' => 40, 'purchasable' => 0],
        'svippro' => ['code' => 'svippro', 'name' => 'SVIPPRO', 'badge_color' => '#F57C00', 'name_color' => '#E65100', 'multiplier' => 20, 'rank' => 50, 'purchasable' => 0],
        'lvippro' => ['code' => 'lvippro', 'name' => 'LVIPPRO', 'badge_color' => '#26A69A', 'name_color' => '#00695C', 'multiplier' => 24, 'rank' => 60, 'purchasable' => 0],
        default => null,
    };
}

function membership_info(array $user): array
{
    $code = (string) ($user['vip_type'] ?? 'none');
    $tier = membership_tier($code);
    if (!$tier) {
        return [
            'active' => false, 'type' => 'none', 'label' => '', 'color' => '', 'name_color' => '',
            'multiplier' => 1, 'expires_at' => null, 'permanent' => false, 'remaining_days' => 0,
            'rank' => 0, 'purchasable' => false,
        ];
    }
    $expires = $user['vip_expires_at'] ?? null;
    $expiresTs = $expires ? strtotime((string) $expires) : false;
    $permanent = $expires === null || $expires === '';
    $active = $permanent || ($expiresTs !== false && $expiresTs > time());
    if (!$active) {
        return [
            'active' => false, 'type' => 'none', 'label' => '', 'color' => '', 'name_color' => '',
            'multiplier' => 1, 'expires_at' => $expires, 'permanent' => false, 'remaining_days' => 0,
            'rank' => 0, 'purchasable' => false,
        ];
    }
    $days = $permanent ? PHP_INT_MAX : max(0, (int) ceil(($expiresTs - time()) / 86400));
    if ($permanent) {
        $period = '永久';
    } elseif ($days >= 3650) {
        $period = '十年';
    } elseif ($days >= 360) {
        $period = '年';
    } elseif ($days >= 90) {
        $period = '季';
    } elseif ($days >= 30) {
        $period = '月';
    } else {
        $period = '体验';
    }
    return [
        'active' => true,
        'type' => (string) $tier['code'],
        'label' => $period . $tier['name'],
        'color' => (string) $tier['badge_color'],
        'name_color' => (string) $tier['name_color'],
        'multiplier' => max(1, (int) $tier['multiplier']),
        'expires_at' => $expires,
        'permanent' => $permanent,
        'remaining_days' => $permanent ? 0 : $days,
        'rank' => (int) ($tier['rank'] ?? 0),
        'purchasable' => (int) ($tier['purchasable'] ?? 1) === 1,
    ];
}

function membership_multiplier(array $user): int
{
    return (int) (membership_info($user)['multiplier'] ?? 1);
}

function membership_badge_html(array $user): string
{
    $info = membership_info($user);
    if (!$info['active']) {
        return '';
    }
    return '<span class="member-badge member-badge--' . e($info['type']) . '" style="--member-color:' . e($info['color']) . '">'
        . e($info['label']) . '</span>';
}

function membership_name_style(array $user): string
{
    $info = membership_info($user);
    return $info['active'] ? ' style="color:' . e($info['name_color']) . '"' : '';
}

function membership_admin_choices(): array
{
    $choices = ['30' => '30 天', '90' => '90 天', '360' => '360 天（一年）', 'custom' => '自定义天数', 'permanent' => '永久'];
    return $choices;
}

function set_membership(int $userId, string $type, string $duration, int $customDays = 0): array
{
    $user = db_one('SELECT id, username FROM users WHERE id = ?', [$userId]);
    if (!$user) {
        return [false, '用户不存在。'];
    }
    if ($type !== 'none' && !membership_tier($type)) {
        return [false, '会员类型无效。'];
    }
    if ($type === 'none') {
        db_exec('UPDATE users SET vip_type = "none", vip_expires_at = NULL, vip_started_at = NULL WHERE id = ?', [$userId]);
        return [true, '已取消会员。'];
    }
    if ($duration === 'permanent') {
        $expires = null;
    } else {
        $days = $duration === 'custom' ? $customDays : (int) $duration;
        if (!in_array($duration, ['30', '90', '360', 'custom'], true) || $days < 1 || $days > 36500) {
            return [false, '会员时长需为 1-36500 天。'];
        }
        $expires = date('Y-m-d H:i:s', strtotime('+' . $days . ' days'));
    }
    db_exec(
        'UPDATE users SET vip_type = ?, vip_expires_at = ?, vip_started_at = NOW() WHERE id = ?',
        [$type, $expires, $userId]
    );
    return [true, '会员已更新。'];
}

function membership_prices(string $tierCode, bool $onlyEnabled = true): array{
    $where = $onlyEnabled ? 'AND enabled = 1' : '';
    return db_all(
        "SELECT * FROM membership_prices WHERE tier_code = ? {$where} ORDER BY sort ASC, days ASC",
        [$tierCode]
    );
}

function buy_membership(int $userId, int $priceId): array
{
    $user = db_one('SELECT * FROM users WHERE id = ?', [$userId]);
    if (!$user) {
        return [false, '用户不存在。'];
    }
    $price = db_one('SELECT * FROM membership_prices WHERE id = ? AND enabled = 1', [$priceId]);
    if (!$price) {
        return [false, '该会员套餐不存在或已下架。'];
    }
    $tier = membership_tier((string) $price['tier_code']);
    if (!$tier) {
        return [false, '会员等级不存在。'];
    }
    if ((int) ($tier['purchasable'] ?? 1) !== 1) {
        return [false, '该会员等级只能由后台授予，无法直接购买。'];
    }
    $coins = (int) $user['coins'];
    $cost = (int) $price['price'];
    if ($cost <= 0 || $coins < $cost) {
        return [false, '金币不足。'];
    }
    $days = (int) $price['days'];
    $current = membership_info($user);
    $currentRank = (int) ($current['rank'] ?? 0);
    $targetRank = (int) ($tier['rank'] ?? 0);
    if ($current['active'] && $targetRank < $currentRank) {
        return [false, '不能购买低于当前等级的会员。'];
    }
    $base = time();
    if ($current['active'] && $current['type'] === $tier['code'] && !empty($user['vip_expires_at'])) {
        $base = max($base, strtotime((string) $user['vip_expires_at']));
    }
    $expires = $days > 0 ? date('Y-m-d H:i:s', strtotime('+' . $days . ' days', $base)) : null;
    db_exec('UPDATE users SET coins = coins - ?, vip_type = ?, vip_expires_at = ?, vip_started_at = NOW() WHERE id = ?', [
        $cost, $tier['code'], $expires, $userId,
    ]);
    audit_log('user', 'membership.buy', '购买会员 ' . $tier['name'] . ' ' . $price['label'] . '，花费 ' . $cost . ' 金币', 'user', $userId, $userId);
    notify_user(
        $userId,
        null,
        'system',
        '你已购买 ' . $tier['name'] . '（' . $price['label'] . '），花费 ' . $cost . ' 金币。',
        url('user', ['id' => $userId]),
        '会员购买成功',
        '会员购买成功',
        '你已购买 ' . $tier['name'] . '（' . $price['label'] . '），花费 ' . $cost . ' 金币。',
        true
    );
    return [true, '购买成功，会员已到账。'];
}

function beta_certification_id(): int
{
    static $id = null;
    if ($id !== null) {
        return $id;
    }
    $row = db_one('SELECT id FROM certifications WHERE code = ? LIMIT 1', ['beta']);
    if ($row) {
        return $id = (int) $row['id'];
    }
    return $id = db_insert(
        'INSERT INTO certifications (code, name, type, color, description, enabled, sort) VALUES (?, ?, ?, ?, ?, 1, 0)',
        ['beta', '内测用户', 'user', '#7C4DFF', '满足邮箱验证、头像和等级条件后自动获得的内测认证']
    );
}

function beta_cert_eligible(array $user): bool
{
    return setting_bool('beta_cert_enabled', true)
        && !empty($user['email_verified_at'])
        && trim((string) ($user['avatar'] ?? '')) !== ''
        && (int) ($user['level'] ?? 0) >= 2;
}

function claim_beta_certification(array $user): array
{
    if (!setting_bool('beta_cert_enabled', true)) {
        return [false, '内测用户认证当前未开放。'];
    }
    if (!beta_cert_eligible($user)) {
        return [false, '需完成邮箱验证、修改头像并达到 Lv.2 后才能申请。'];
    }
    $certId = beta_certification_id();
    if ((int) db_value('SELECT COUNT(*) FROM user_certifications WHERE user_id = ? AND cert_id = ?', [(int) $user['id'], $certId], 0) > 0) {
        return [true, '你已经拥有内测用户认证。'];
    }
    db_exec('INSERT IGNORE INTO user_certifications (user_id, cert_id, granted_by) VALUES (?, ?, NULL)', [(int) $user['id'], $certId]);
    notify_user(
        (int) $user['id'],
        null,
        'system',
        '你已获得「内测用户」认证。',
        url('verify'),
        '内测认证已到账',
        '内测认证已到账',
        '你已满足条件，内测用户认证已发放，可在认证中心切换展示。',
        true
    );
    audit_log('user', 'cert.beta', '申请获得内测用户认证', 'user', (int) $user['id'], (int) $user['id']);
    return [true, '内测用户认证已获得。'];
}
