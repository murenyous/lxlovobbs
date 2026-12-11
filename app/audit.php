<?php

/* ---------------------------------------------------------------------------
 * 操作日志（审计）
 * ------------------------------------------------------------------------- */

function audit_categories(): array
{
    return [
        'auth' => '登录注册',
        'post' => '帖子',
        'comment' => '评论',
        'moderation' => '审核与处罚',
        'admin' => '后台操作',
        'ai' => 'AI',
        'user' => '用户与资料',
        'system' => '系统',
    ];
}

function audit_category_label(string $category): string
{
    $categories = audit_categories();
    return $categories[$category] ?? $category;
}

function ensure_audit_schema(): void
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;
    db()->exec(
        'CREATE TABLE IF NOT EXISTS audit_logs (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            category VARCHAR(32) NOT NULL DEFAULT "system",
            action VARCHAR(64) NOT NULL DEFAULT "",
            user_id INT UNSIGNED DEFAULT NULL,
            target_type VARCHAR(32) NOT NULL DEFAULT "",
            target_id BIGINT UNSIGNED DEFAULT NULL,
            summary VARCHAR(500) NOT NULL DEFAULT "",
            ip VARCHAR(64) NOT NULL DEFAULT "",
            user_agent VARCHAR(255) NOT NULL DEFAULT "",
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_category (category, created_at),
            KEY idx_created (created_at),
            KEY idx_user (user_id, created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );
}

/**
 * 写入一条操作日志。任何异常都不会影响主流程。
 */
function audit_log(
    string $category,
    string $action,
    string $summary,
    ?string $targetType = null,
    ?int $targetId = null,
    ?int $userId = null
): void {
    try {
        if (!array_key_exists($category, audit_categories())) {
            $category = 'system';
        }
        if ($userId === null) {
            $userId = (int) (current_user()['id'] ?? 0);
        }
        $ip = PHP_SAPI === 'cli' ? 'cli' : client_ip();
        $ua = PHP_SAPI === 'cli' ? 'cli' : (string) ($_SERVER['HTTP_USER_AGENT'] ?? '');
        db_insert(
            'INSERT INTO audit_logs (category, action, user_id, target_type, target_id, summary, ip, user_agent, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())',
            [
                mb_substr($category, 0, 32),
                mb_substr($action, 0, 64),
                ($userId > 0 ? $userId : null),
                mb_substr((string) $targetType, 0, 32),
                $targetId !== null && $targetId > 0 ? $targetId : null,
                mb_substr($summary, 0, 500),
                mb_substr($ip, 0, 64),
                mb_substr($ua, 0, 255),
            ]
        );
    } catch (Throwable $e) {
        error_log('[lxlovo audit] ' . $e->getMessage());
    }
}

function audit_retention_days(): int
{
    return max(1, min(3650, setting_int('audit_retention_days', 180)));
}

/**
 * 删除超过保留期的日志。默认每 6 小时最多执行一次，可通过 $force 强制。
 */
function audit_prune(bool $force = false): int
{
    try {
        ensure_audit_schema();
        $last = strtotime((string) setting('audit_last_prune', ''));
        if (!$force && $last !== false && (time() - $last) < 21600) {
            return 0;
        }
        $days = audit_retention_days();
        $deleted = db_exec('DELETE FROM audit_logs WHERE created_at < DATE_SUB(NOW(), INTERVAL ? DAY)', [$days]);
        set_setting('audit_last_prune', date('Y-m-d H:i:s'));
        if ($deleted > 0) {
            audit_log('system', 'audit.prune', '清理超过 ' . $days . ' 天的操作日志，共 ' . $deleted . ' 条');
        }
        return $deleted;
    } catch (Throwable $e) {
        error_log('[lxlovo audit prune] ' . $e->getMessage());
        return 0;
    }
}
