<?php

/**
 * 操作日志清理脚本
 *
 * 用法（CLI）：
 *   php scripts/audit-cleanup.php              # 按 audit_retention_days 清理
 *   php scripts/audit-cleanup.php --days=90    # 覆盖保留天数
 *   php scripts/audit-cleanup.php --all        # 清空全部日志
 *   php scripts/audit-cleanup.php --dry-run    # 只统计不删除
 *
 * 建议计划任务：每天 04:00 执行一次。
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}

require dirname(__DIR__) . '/app/bootstrap.php';

$options = [];
foreach (array_slice($argv, 1) as $argument) {
    if (str_starts_with($argument, '--days=')) {
        $options['days'] = (int) substr($argument, 7);
    } elseif ($argument === '--all') {
        $options['all'] = true;
    } elseif ($argument === '--dry-run') {
        $options['dry'] = true;
    } elseif ($argument === '--help' || $argument === '-h') {
        echo "用法：php scripts/audit-cleanup.php [--days=180] [--all] [--dry-run]\n";
        exit(0);
    }
}

try {
    ensure_audit_schema();
} catch (Throwable $e) {
    fwrite(STDERR, '无法初始化操作日志表：' . $e->getMessage() . PHP_EOL);
    exit(1);
}

$days = max(1, min(3650, (int) ($options['days'] ?? audit_retention_days())));
$total = (int) db_value('SELECT COUNT(*) FROM audit_logs', [], 0);
$expired = (int) db_value('SELECT COUNT(*) FROM audit_logs WHERE created_at < DATE_SUB(NOW(), INTERVAL ? DAY)', [$days], 0);

if (!empty($options['dry'])) {
    echo json_encode([
        'ok' => true,
        'dry_run' => true,
        'retention_days' => $days,
        'total' => $total,
        'expired' => $expired,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . PHP_EOL;
    exit(0);
}

if (!empty($options['all'])) {
    $deleted = db_exec('DELETE FROM audit_logs WHERE 1=1');
    $mode = 'all';
} else {
    $deleted = db_exec('DELETE FROM audit_logs WHERE created_at < DATE_SUB(NOW(), INTERVAL ? DAY)', [$days]);
    $mode = 'retention';
}

set_setting('audit_last_prune', date('Y-m-d H:i:s'));
audit_log('system', 'audit.cron', '计划任务清理操作日志：' . $deleted . ' 条（模式 ' . $mode . '，保留 ' . $days . ' 天）');

echo json_encode([
    'ok' => true,
    'mode' => $mode,
    'retention_days' => $days,
    'total_before' => $total,
    'deleted' => $deleted,
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . PHP_EOL;
