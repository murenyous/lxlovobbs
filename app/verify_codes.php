<?php

/* ---------------------------------------------------------------------------
 * 邮箱验证码：修改用户名 / 修改密码
 * ------------------------------------------------------------------------- */

function ensure_email_code_schema(): void
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;
    db()->exec(
        "CREATE TABLE IF NOT EXISTS email_codes (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            user_id INT UNSIGNED NOT NULL,
            email VARCHAR(190) NOT NULL DEFAULT '',
            purpose VARCHAR(32) NOT NULL DEFAULT 'username',
            code_hash CHAR(64) NOT NULL,
            attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
            expires_at DATETIME NOT NULL,
            used_at DATETIME DEFAULT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_user_purpose (user_id, purpose, created_at),
            KEY idx_expires (expires_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );
    $columns = array_column(db_all('SHOW COLUMNS FROM email_codes'), 'Field');
    if (!in_array('attempts', $columns, true)) {
        db()->exec('ALTER TABLE email_codes ADD COLUMN attempts TINYINT UNSIGNED NOT NULL DEFAULT 0');
    }
}

function email_code_purposes(): array
{
    return [
        'username' => '修改用户名',
        'password' => '修改密码',
        'reset' => '找回密码',
    ];
}

function email_code_purpose_label(string $purpose): string
{
    return email_code_purposes()[$purpose] ?? $purpose;
}

/**
 * 是否需要邮箱验证码：后台开关开启 + 已配置 SMTP + 用户有邮箱。
 */
function email_code_required(string $purpose, ?array $user = null): bool
{
    if (!array_key_exists($purpose, email_code_purposes())) {
        return false;
    }
    if (!setting_bool('profile_verify_' . $purpose, true)) {
        return false;
    }
    if (!email_configured()) {
        return false;
    }
    $user = $user ?? current_user();
    return $user !== null && trim((string) ($user['email'] ?? '')) !== '';
}

function email_code_hash(int $userId, string $purpose, string $code): string
{
    return hash('sha256', $userId . '|' . $purpose . '|' . $code);
}

/**
 * 发送 4 位验证码，10 分钟有效，60 秒内不可重复发送。
 */
function send_email_code(array $user, string $purpose): array
{
    if (!array_key_exists($purpose, email_code_purposes())) {
        return [false, '验证类型无效。'];
    }
    $userId = (int) $user['id'];
    $email = trim((string) ($user['email'] ?? ''));
    if (!valid_email($email)) {
        return [false, '请先在设置中绑定并验证邮箱。'];
    }
    if (!email_configured()) {
        return [false, '站点尚未配置 SMTP，暂时无法发送验证码。'];
    }
    $last = db_value(
        'SELECT created_at FROM email_codes WHERE user_id = ? AND purpose = ? ORDER BY id DESC LIMIT 1',
        [$userId, $purpose]
    );
    if ($last !== null && $last !== false && $last !== '') {
        $elapsed = time() - (int) strtotime((string) $last);
        if ($elapsed >= 0 && $elapsed < 60) {
            return [false, '发送过于频繁，请 ' . (60 - $elapsed) . ' 秒后再试。'];
        }
    }

    $code = $purpose === 'reset' ? (string) random_int(100000, 999999) : (string) random_int(1000, 9999);
    db_exec('UPDATE email_codes SET used_at = NOW() WHERE user_id = ? AND purpose = ? AND used_at IS NULL', [$userId, $purpose]);
    db_insert(
        'INSERT INTO email_codes (user_id, email, purpose, code_hash, expires_at, created_at) VALUES (?, ?, ?, ?, ?, NOW())',
        [$userId, $email, $purpose, email_code_hash($userId, $purpose, $code), date('Y-m-d H:i:s', time() + 600)]
    );

    $siteName = (string) setting('site_name', 'lxlovo');
    $label = email_code_purpose_label($purpose);
    $body = '<p>你正在' . e($label) . '，验证码是：</p>'
        . '<p style="font-size:32px;font-weight:800;letter-spacing:8px;color:#4f5bd5;margin:18px 0">' . e($code) . '</p>'
        . '<p>验证码 10 分钟内有效，仅可使用一次。如果不是你本人操作，请忽略这封邮件。</p>';
    $html = email_template($siteName . ' · ' . $label . '验证码', $body);
    $result = send_mail($email, $siteName . ' · ' . $label . '验证码', $html);
    if (!$result['ok']) {
        audit_log('auth', 'email.code.fail', $label . '验证码发送失败：' . ($result['error'] ?? ''), 'user', $userId, $userId);
        return [false, '验证码发送失败，请稍后再试。'];
    }
    audit_log('auth', 'email.code.send', '发送' . $label . '验证码到 ' . $email, 'user', $userId, $userId);
    return [true, '验证码已发送到 ' . $email . '，10 分钟内有效。'];
}

/**
 * 校验验证码，成功后立即作废；连续输错 5 次将作废验证码。
 */
function verify_email_code(int $userId, string $purpose, string $code): array
{
    $code = preg_replace('/\D+/', '', $code) ?? '';
    $expected = $purpose === 'reset' ? 6 : 4;
    if (mb_strlen($code) !== $expected) {
        return [false, '请输入 ' . $expected . ' 位数字验证码。'];
    }
    $row = db_one(
        'SELECT * FROM email_codes WHERE user_id = ? AND purpose = ? AND used_at IS NULL AND expires_at > NOW()
         ORDER BY id DESC LIMIT 1',
        [$userId, $purpose]
    );
    if (!$row) {
        return [false, '验证码已过期，请重新获取。'];
    }
    $attempts = (int) ($row['attempts'] ?? 0);
    if ($attempts >= 5) {
        db_exec('UPDATE email_codes SET used_at = NOW() WHERE id = ?', [(int) $row['id']]);
        return [false, '验证码错误次数过多，已失效，请重新获取。'];
    }
    if (!hash_equals((string) $row['code_hash'], email_code_hash($userId, $purpose, $code))) {
        $attempts++;
        db_exec(
            'UPDATE email_codes SET attempts = ?, used_at = ? WHERE id = ?',
            [$attempts, $attempts >= 5 ? date('Y-m-d H:i:s') : null, (int) $row['id']]
        );
        return [false, $attempts >= 5 ? '验证码错误次数过多，已失效，请重新获取。' : '验证码不正确。'];
    }
    db_exec('UPDATE email_codes SET used_at = NOW() WHERE id = ?', [(int) $row['id']]);
    return [true, ''];
}

/* ---------------------------------------------------------------------------
 * 修改用户名
 * ------------------------------------------------------------------------- */

function change_username(array $user, string $newUsername, string $code = ''): array
{
    $newUsername = normalize_username($newUsername);
    if (!username_is_valid($newUsername)) {
        return [false, '用户名需为 2-32 位中文、字母、数字、下划线或短横线。'];
    }
    if ($newUsername === (string) $user['username']) {
        return [false, '新用户名与当前用户名相同。'];
    }
    if (email_code_required('username', $user)) {
        [$ok, $message] = verify_email_code((int) $user['id'], 'username', $code);
        if (!$ok) {
            return [false, $message];
        }
    }
    if (db_value('SELECT COUNT(*) FROM users WHERE username = ? AND id <> ?', [$newUsername, (int) $user['id']], 0) > 0) {
        return [false, '这个用户名已经被使用。'];
    }
    $oldName = (string) $user['username'];
    db_exec('UPDATE users SET username = ?, updated_at = NOW() WHERE id = ?', [$newUsername, (int) $user['id']]);
    refresh_current_user();
    audit_log('user', 'username.change', '用户名 ' . $oldName . ' → ' . $newUsername, 'user', (int) $user['id'], (int) $user['id']);
    return [true, '用户名已更新为「' . $newUsername . '」。'];
}
