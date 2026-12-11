<?php

/* ---------------------------------------------------------------------------
 * 社区治理：主页点赞、举报、处罚（禁言 / 封号）、申诉与链接策略
 * ------------------------------------------------------------------------- */

const LXL_PUNISH_MUTE = 'mute';
const LXL_PUNISH_BAN = 'ban';

function ensure_moderation_schema(): void
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;

    db()->exec(
        'CREATE TABLE IF NOT EXISTS profile_likes (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            user_id INT UNSIGNED NOT NULL,
            target_user_id INT UNSIGNED NOT NULL,
            like_date DATE NOT NULL,
            likes_count INT UNSIGNED NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY uniq_like_day (user_id, target_user_id, like_date),
            KEY idx_target (target_user_id, like_date)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );

    db()->exec(
        "CREATE TABLE IF NOT EXISTS reports (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            reporter_id INT UNSIGNED NOT NULL,
            type ENUM('post','user') NOT NULL DEFAULT 'post',
            target_id BIGINT UNSIGNED NOT NULL,
            reason TEXT,
            contact VARCHAR(190) NOT NULL DEFAULT '',
            ai_status ENUM('pending','approved','rejected','error') NOT NULL DEFAULT 'pending',
            ai_reason VARCHAR(500) NOT NULL DEFAULT '',
            status ENUM('pending','ai_rejected','human_pending','resolved','rejected') NOT NULL DEFAULT 'pending',
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            reviewed_by INT UNSIGNED DEFAULT NULL,
            reviewed_at DATETIME DEFAULT NULL,
            resolution VARCHAR(500) NOT NULL DEFAULT '',
            appeal_reason VARCHAR(500) NOT NULL DEFAULT '',
            appealed_at DATETIME DEFAULT NULL,
            PRIMARY KEY (id),
            KEY idx_status (status, created_at),
            KEY idx_target (type, target_id),
            KEY idx_reporter (reporter_id, created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    db()->exec(
        "CREATE TABLE IF NOT EXISTS appeals (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            user_id INT UNSIGNED NOT NULL,
            reason TEXT,
            status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            handled_by INT UNSIGNED DEFAULT NULL,
            handled_at DATETIME DEFAULT NULL,
            note VARCHAR(500) NOT NULL DEFAULT '',
            PRIMARY KEY (id),
            KEY idx_status (status, created_at),
            KEY idx_user (user_id, created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    $userColumns = array_column(db_all('SHOW COLUMNS FROM users'), 'Field');
    $userWanted = [
        'show_favorites' => "ALTER TABLE users ADD COLUMN show_favorites TINYINT(1) NOT NULL DEFAULT 1",
        'muted_until' => 'ALTER TABLE users ADD COLUMN muted_until DATETIME NULL',
        'banned_reason' => "ALTER TABLE users ADD COLUMN banned_reason VARCHAR(500) NOT NULL DEFAULT ''",
    ];
    foreach ($userWanted as $column => $sql) {
        if (!in_array($column, $userColumns, true)) {
            db()->exec($sql);
        }
    }

    $postColumns = array_column(db_all('SHOW COLUMNS FROM posts'), 'Field');
    if (!in_array('needs_manual_review', $postColumns, true)) {
        db()->exec('ALTER TABLE posts ADD COLUMN needs_manual_review TINYINT(1) NOT NULL DEFAULT 0');
    }
}

/* ---------------------------------------------------------------------------
 * 处罚状态与互动限制
 * ------------------------------------------------------------------------- */

function punishment_exempt(?array $user): bool
{
    if ($user === null) {
        return false;
    }
    if (($user['role'] ?? '') === 'admin') {
        return true;
    }
    return is_official_user((int) ($user['id'] ?? 0));
}

/**
 * 当前处罚状态：null 表示正常。
 */
function user_restriction(?array $user): ?array
{
    if ($user === null || punishment_exempt($user)) {
        return null;
    }
    if (($user['status'] ?? 'active') === 'banned') {
        $reason = trim((string) ($user['banned_reason'] ?? ''));
        return [
            'type' => LXL_PUNISH_BAN,
            'reason' => $reason,
            'until' => null,
            'message' => '该账号已被封禁，暂时无法使用这项功能。' . ($reason !== '' ? '原因：' . $reason : ''),
        ];
    }
    $mutedUntil = trim((string) ($user['muted_until'] ?? ''));
    if ($mutedUntil !== '' && $mutedUntil !== '0000-00-00 00:00:00' && strtotime($mutedUntil) > time()) {
        return [
            'type' => LXL_PUNISH_MUTE,
            'reason' => '',
            'until' => $mutedUntil,
            'message' => '你已被禁言至 ' . format_date($mutedUntil, 'Y-m-d H:i') . '，期间不能发布内容或发送私信。',
        ];
    }
    return null;
}

function interaction_scopes_blocked_by_mute(): array
{
    return ['post', 'comment', 'message', 'report'];
}

/**
 * 是否可以执行某类互动。管理员与官方认证账号始终豁免。
 */
function can_interact(?array $user, string $scope = 'any'): bool
{
    if ($user === null) {
        return false;
    }
    $restriction = user_restriction($user);
    if ($restriction === null) {
        return true;
    }
    if ($restriction['type'] === LXL_PUNISH_BAN) {
        return false;
    }
    return !in_array($scope, interaction_scopes_blocked_by_mute(), true);
}

function interaction_block_message(?array $user, string $scope = 'any'): string
{
    $restriction = user_restriction($user);
    if ($restriction === null || can_interact($user, $scope)) {
        return '';
    }
    return $restriction['message'];
}

/**
 * 前台（网页）统一的互动检查：不通过时提示并跳转。
 */
function require_not_banned(string $scope = 'any'): array
{
    $user = require_login();
    $restriction = user_restriction($user);
    if ($restriction !== null && !can_interact($user, $scope)) {
        flash('error', $restriction['message']);
        redirect(url('me'));
    }
    return $user;
}

/**
 * App / API 统一的互动检查：不通过时返回 JSON。
 */
function api_require_not_banned(string $scope = 'any'): array
{
    $user = api_require_user();
    $restriction = user_restriction($user);
    if ($restriction !== null && !can_interact($user, $scope)) {
        api_fail($restriction['message'], 403);
    }
    return $user;
}

/* ---------------------------------------------------------------------------
 * 主页点赞
 * ------------------------------------------------------------------------- */

function profile_like_daily_limit(): int
{
    return max(1, min(100, setting_int('profile_like_daily_limit', 10)));
}

function profile_likes_total(int $userId): int
{
    try {
        return (int) db_value('SELECT COALESCE(SUM(likes_count), 0) FROM profile_likes WHERE target_user_id = ?', [$userId], 0);
    } catch (Throwable $e) {
        return 0;
    }
}

function profile_like_count_today(int $userId, int $targetId): int
{
    if ($userId <= 0 || $targetId <= 0) {
        return 0;
    }
    return (int) db_value(
        'SELECT COALESCE(likes_count, 0) FROM profile_likes WHERE user_id = ? AND target_user_id = ? AND like_date = CURDATE()',
        [$userId, $targetId],
        0
    );
}

/**
 * 给某个用户的主页点赞。每人每天对同一用户最多 profile_like_daily_limit() 次。
 */
function profile_like(int $fromId, int $targetId, ?array $actor = null): array
{
    $actor = $actor ?? current_user();
    $limit = profile_like_daily_limit();
    $fail = function (string $message) use ($fromId, $targetId, $limit): array {
        return [
            'ok' => false,
            'message' => $message,
            'total_likes' => profile_likes_total($targetId),
            'today_remaining' => max(0, $limit - profile_like_count_today($fromId, $targetId)),
            'liked_count' => profile_like_count_today($fromId, $targetId),
        ];
    };
    if ($fromId <= 0) {
        return $fail('请先登录。');
    }
    if ($targetId <= 0) {
        return $fail('用户不存在。');
    }
    if ($fromId === $targetId) {
        return $fail('不能给自己的主页点赞。');
    }
    $target = db_one("SELECT id, username, status FROM users WHERE id = ? LIMIT 1", [$targetId]);
    if (!$target || $target['status'] !== 'active') {
        return $fail('用户不存在。');
    }

    $today = profile_like_count_today($fromId, $targetId);
    if ($today >= $limit) {
        return $fail('今天已经给 ' . $target['username'] . ' 点了 ' . $limit . ' 个赞，明天再来吧。');
    }

    db_exec(
        'INSERT INTO profile_likes (user_id, target_user_id, like_date, likes_count)
         VALUES (?, ?, CURDATE(), 1)
         ON DUPLICATE KEY UPDATE likes_count = likes_count + 1',
        [$fromId, $targetId]
    );

    $liked = profile_like_count_today($fromId, $targetId);
    notify_user(
        $targetId,
        $fromId,
        'profile_like',
        ($actor['username'] ?? '有人') . ' 给你的主页点了赞',
        url('user', ['id' => $targetId])
    );
    audit_log(
        'user',
        'profile.like',
        ($actor['username'] ?? ('#' . $fromId)) . ' 给主页 #' . $targetId . '（' . $target['username'] . '）点赞，今日第 ' . $liked . ' 次',
        'user',
        $targetId,
        $fromId
    );

    return [
        'ok' => true,
        'message' => '点赞成功，今日还可以点 ' . max(0, $limit - $liked) . ' 次。',
        'total_likes' => profile_likes_total($targetId),
        'today_remaining' => max(0, $limit - $liked),
        'liked_count' => $liked,
    ];
}

/* ---------------------------------------------------------------------------
 * 举报
 * ------------------------------------------------------------------------- */

function report_type_labels(): array
{
    return ['post' => '帖子', 'user' => '用户'];
}

function report_status_labels(): array
{
    return [
        'pending' => 'AI 初审中',
        'ai_rejected' => 'AI 未通过',
        'human_pending' => '待人工处理',
        'resolved' => '已处理',
        'rejected' => '已驳回',
    ];
}

function report_ai_status_labels(): array
{
    return [
        'pending' => '排队中',
        'approved' => 'AI 认为成立',
        'rejected' => 'AI 认为不成立',
        'error' => 'AI 异常',
    ];
}

/**
 * 举报目标摘要，目标不存在时返回 null。
 */
function report_target(string $type, int $targetId): ?array
{
    if ($targetId <= 0) {
        return null;
    }
    if ($type === 'post') {
        $post = db_one('SELECT id, user_id, title, status FROM posts WHERE id = ? LIMIT 1', [$targetId]);
        if (!$post) {
            return null;
        }
        return [
            'type' => 'post',
            'id' => (int) $post['id'],
            'owner_id' => (int) $post['user_id'],
            'label' => '帖子《' . text_excerpt((string) $post['title'], 60) . '》',
            'title' => (string) $post['title'],
            'link' => url('post', ['id' => (int) $post['id']]),
            'status' => (string) $post['status'],
        ];
    }
    $user = db_one('SELECT id, username, status FROM users WHERE id = ? LIMIT 1', [$targetId]);
    if (!$user) {
        return null;
    }
    return [
        'type' => 'user',
        'id' => (int) $user['id'],
        'owner_id' => (int) $user['id'],
        'label' => '用户 ' . $user['username'],
        'title' => (string) $user['username'],
        'link' => url('user', ['id' => (int) $user['id']]),
        'status' => (string) $user['status'],
    ];
}

function report_notify_admins(array $report): void
{
    $target = report_target((string) $report['type'], (int) $report['target_id']);
    $message = '收到一条新举报：' . ($target['label'] ?? ('#' . (int) $report['target_id'])) . '，请到后台处理。';
    foreach (db_all("SELECT id FROM users WHERE role = 'admin' AND status = 'active'") as $admin) {
        notify_user((int) $admin['id'], (int) $report['reporter_id'], 'system', $message, admin_url('reports', ['id' => (int) $report['id']]));
    }
}

/**
 * 创建举报：先写库，再走 AI 初审。
 */
function report_create(int $reporterId, string $type, int $targetId, string $reason, string $contact = ''): array
{
    $type = strtolower(trim($type));
    if (!in_array($type, ['post', 'user'], true)) {
        return [false, '举报类型无效。', 0, ''];
    }
    $reason = trim($reason);
    if (mb_strlen($reason) < 5 || mb_strlen($reason) > 1000) {
        return [false, '举报理由需为 5-1000 个字符。', 0, ''];
    }
    $contact = trim($contact);
    if (mb_strlen($contact) > 190) {
        return [false, '联系方式不能超过 190 个字符。', 0, ''];
    }
    $target = report_target($type, $targetId);
    if ($target === null) {
        return [false, '举报对象不存在。', 0, ''];
    }
    if ($target['owner_id'] === $reporterId) {
        return [false, '不能举报自己。', 0, ''];
    }
    if (db_value(
        "SELECT COUNT(*) FROM reports WHERE reporter_id = ? AND type = ? AND target_id = ? AND status IN ('pending','human_pending')",
        [$reporterId, $type, $targetId],
        0
    ) > 0) {
        return [false, '你已经提交过这条举报，工作人员正在处理。', 0, ''];
    }
    $daily = (int) db_value('SELECT COUNT(*) FROM reports WHERE reporter_id = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 1 DAY)', [$reporterId], 0);
    if ($daily >= 20) {
        return [false, '今天的举报次数已达上限，请明天再试。', 0, ''];
    }

    $id = db_insert(
        "INSERT INTO reports (reporter_id, type, target_id, reason, contact, ai_status, status)
         VALUES (?, ?, ?, ?, ?, 'pending', 'pending')",
        [$reporterId, $type, $targetId, mb_substr($reason, 0, 2000), $contact]
    );
    audit_log('moderation', 'report.create', '举报 ' . $target['label'] . '：' . text_excerpt($reason, 80), $type, $targetId, $reporterId);

    $aiEnabled = setting_bool('report_ai_enabled', true);
    if (!$aiEnabled) {
        db_exec("UPDATE reports SET status = 'human_pending', ai_status = 'error', ai_reason = ? WHERE id = ?", ['站点未开启 AI 初审，转人工处理。', $id]);
        $report = db_one('SELECT * FROM reports WHERE id = ?', [$id]);
        if ($report) {
            report_notify_admins($report);
        }
        return [true, '举报已提交，工作人员会尽快处理。', $id, 'human_pending'];
    }

    $result = ai_review_report((int) $id);
    $status = (string) ($result['status'] ?? 'human_pending');
    $message = $status === 'ai_rejected'
        ? 'AI 初审认为该举报不成立。如果你有补充说明，可以提交申诉转人工复核。'
        : '举报已提交，工作人员会尽快处理。';
    return [true, $message, $id, $status];
}

/**
 * 举报人对 AI 驳回结果提出申诉，转人工。
 */
function report_appeal(int $reportId, int $reporterId, string $reason): array
{
    $reason = trim($reason);
    if (mb_strlen($reason) < 5 || mb_strlen($reason) > 500) {
        return [false, '申诉理由需为 5-500 个字符。'];
    }
    $report = db_one('SELECT * FROM reports WHERE id = ? LIMIT 1', [$reportId]);
    if (!$report || (int) $report['reporter_id'] !== $reporterId) {
        return [false, '举报记录不存在。'];
    }
    if ($report['status'] === 'resolved' || $report['status'] === 'rejected') {
        return [false, '这条举报已经处理完毕，不能再次申诉。'];
    }
    if ($report['status'] === 'human_pending' || $report['status'] === 'pending') {
        return [false, '这条举报已经在人工处理队列中。'];
    }
    db_exec(
        "UPDATE reports SET status = 'human_pending', appeal_reason = ?, appealed_at = NOW() WHERE id = ?",
        [mb_substr($reason, 0, 500), $reportId]
    );
    audit_log('moderation', 'report.appeal', '举报 #' . $reportId . ' 申诉转人工：' . text_excerpt($reason, 80), 'report', $reportId, $reporterId);
    $report['status'] = 'human_pending';
    report_notify_admins($report);
    return [true, '申诉已提交，工作人员会人工复核。'];
}

/* ---------------------------------------------------------------------------
 * 处罚与解封
 * ------------------------------------------------------------------------- */

function punishment_label(string $type): string
{
    return match ($type) {
        LXL_PUNISH_MUTE => '禁言',
        LXL_PUNISH_BAN => '封号',
        'unban' => '解封',
        default => '无',
    };
}

/**
 * 对用户执行处罚。管理员与官方认证账号豁免。
 */
function apply_punishment(int $targetId, string $type, int $days, string $reason, int $adminId, ?int $reportId = null): array
{
    $target = db_one('SELECT * FROM users WHERE id = ? LIMIT 1', [$targetId]);
    if (!$target) {
        return [false, '用户不存在。'];
    }
    if (punishment_exempt($target)) {
        return [false, '管理员与官方认证账号不受处罚，已跳过。'];
    }
    $type = strtolower(trim($type));
    if (!in_array($type, [LXL_PUNISH_MUTE, LXL_PUNISH_BAN], true)) {
        return [false, '处罚类型无效。'];
    }
    $reason = mb_substr(trim($reason), 0, 500);
    if ($reason === '') {
        return [false, '请填写处罚原因。'];
    }
    $days = max(0, min(3650, $days));
    if ($type === LXL_PUNISH_MUTE) {
        if ($days < 1) {
            $days = max(1, setting_int('punish_mute_days', 7));
        }
        $until = date('Y-m-d H:i:s', time() + $days * 86400);
        $message = '你的账号因「' . $reason . '」被禁言 ' . $days . ' 天（至 ' . format_date($until, 'Y-m-d H:i') . '）。';
        $summary = '禁言 #' . $targetId . '（' . $target['username'] . '）' . $days . ' 天：' . $reason;
        notify_user($targetId, $adminId, 'system', $message, url('settings') . '#appeal', '账号处罚通知');
        db_exec("UPDATE users SET muted_until = ?, updated_at = NOW() WHERE id = ?", [$until, $targetId]);
    } else {
        $message = '你的账号因「' . $reason . '」被封禁。如认为处理有误，可以在设置页提交申诉。';
        $summary = '封禁 #' . $targetId . '（' . $target['username'] . '）：' . $reason;
        // 先写通知再封号：notify_user 只会投递给处于 active 状态的账号。
        notify_user($targetId, $adminId, 'system', $message, url('settings') . '#appeal', '账号处罚通知');
        db_exec("UPDATE users SET status = 'banned', banned_reason = ?, muted_until = NULL, updated_at = NOW() WHERE id = ?", [$reason, $targetId]);
    }

    audit_log('moderation', 'punish.' . $type, $summary, 'user', $targetId, $adminId);

    if ($reportId !== null && $reportId > 0) {
        $resolution = punishment_label($type) . ($type === LXL_PUNISH_MUTE ? ' ' . $days . ' 天' : '') . '：' . $reason;
        db_exec(
            "UPDATE reports SET status = 'resolved', resolution = ?, reviewed_by = ?, reviewed_at = NOW() WHERE id = ?",
            [mb_substr($resolution, 0, 500), $adminId, $reportId]
        );
    }

    return [true, $summary];
}

/**
 * 解除处罚（禁言或封号）。
 */
function lift_punishment(int $targetId, int $adminId, string $note = '', ?int $appealId = null): array
{
    $target = db_one('SELECT * FROM users WHERE id = ? LIMIT 1', [$targetId]);
    if (!$target) {
        return [false, '用户不存在。'];
    }
    db_exec("UPDATE users SET status = 'active', banned_reason = '', muted_until = NULL, updated_at = NOW() WHERE id = ?", [$targetId]);
    $note = mb_substr(trim($note), 0, 500);
    notify_user(
        $targetId,
        $adminId,
        'system',
        '你的账号处罚已解除，可以正常使用社区功能了。' . ($note !== '' ? '说明：' . $note : ''),
        url('home'),
        '账号处罚已解除'
    );
    audit_log('moderation', 'punish.lift', '解除 #' . $targetId . '（' . $target['username'] . '）的处罚' . ($note !== '' ? '：' . $note : ''), 'user', $targetId, $adminId);
    if ($appealId !== null && $appealId > 0) {
        db_exec(
            "UPDATE appeals SET status = 'approved', handled_by = ?, handled_at = NOW(), note = ? WHERE id = ?",
            [$adminId, $note, $appealId]
        );
    }
    return [true, '处罚已解除。'];
}

/* ---------------------------------------------------------------------------
 * 申诉
 * ------------------------------------------------------------------------- */

function appeal_create(int $userId, string $reason): array
{
    $reason = trim($reason);
    if (mb_strlen($reason) < 10 || mb_strlen($reason) > 1000) {
        return [false, '申诉理由需为 10-1000 个字符。'];
    }
    if (db_value("SELECT COUNT(*) FROM appeals WHERE user_id = ? AND status = 'pending'", [$userId], 0) > 0) {
        return [false, '你已有一条申诉正在处理中，请耐心等待。'];
    }
    $user = db_one('SELECT id, username, status, banned_reason, muted_until FROM users WHERE id = ?', [$userId]);
    $restriction = user_restriction($user);
    if ($restriction === null) {
        return [false, '你的账号当前没有被处罚，无需申诉。'];
    }
    $id = db_insert('INSERT INTO appeals (user_id, reason) VALUES (?, ?)', [$userId, mb_substr($reason, 0, 2000)]);
    audit_log('moderation', 'appeal.create', '提交解封申诉：' . text_excerpt($reason, 80), 'appeal', (int) $id, $userId);
    foreach (db_all("SELECT id FROM users WHERE role = 'admin' AND status = 'active'") as $admin) {
        notify_user(
            (int) $admin['id'],
            $userId,
            'system',
            ($user['username'] ?? ('#' . $userId)) . ' 提交了解封申诉，请到后台处理。',
            admin_url('appeals', ['id' => (int) $id])
        );
    }
    return [true, '申诉已提交，工作人员会尽快复核。'];
}

/* ---------------------------------------------------------------------------
 * AI 链接策略
 * ------------------------------------------------------------------------- */

function link_policy_mode(): string
{
    $mode = (string) setting('ai_link_policy', 'allow');
    return in_array($mode, ['allow', 'review', 'block'], true) ? $mode : 'allow';
}

function content_has_link(string $html, string $title = ''): bool
{
    $text = preg_replace('#<img\b[^>]*>#i', ' ', $html) ?? $html;
    if (preg_match('#<a\b[^>]*href\s*=\s*["\']?\s*(?:https?:)?//#i', $text)) {
        return true;
    }
    $plain = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    if (preg_match('#https?://[^\s<>"\']+#i', $plain)) {
        return true;
    }
    if (preg_match('#(?<![\w.@])www\.[a-z0-9-]+\.[a-z]{2,}#i', $plain)) {
        return true;
    }
    $title = html_entity_decode($title, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    return (bool) preg_match('#https?://|(?<![\w.@])www\.[a-z0-9-]+\.[a-z]{2,}#i', $title);
}

/**
 * 按后台策略检查帖子里的链接。
 * 返回 ['ok' => bool, 'needs_review' => bool, 'message' => string]。
 */
function check_link_policy(?array $user, string $title, string $html): array
{
    $mode = link_policy_mode();
    if ($mode === 'allow') {
        return ['ok' => true, 'needs_review' => false, 'message' => ''];
    }
    if ($user === null) {
        return ['ok' => false, 'needs_review' => false, 'message' => '请先登录。'];
    }
    if (is_admin($user) || is_official_user((int) $user['id'])) {
        return ['ok' => true, 'needs_review' => false, 'message' => ''];
    }
    if (!content_has_link($html, $title)) {
        return ['ok' => true, 'needs_review' => false, 'message' => ''];
    }
    if ($mode === 'block') {
        return ['ok' => false, 'needs_review' => false, 'message' => '当前站点不允许普通用户在内容中附带外部链接，请删除链接后再提交；如需分享链接可以申请官方认证。'];
    }
    return ['ok' => true, 'needs_review' => true, 'message' => '内容包含外部链接，已提交人工重点审核。'];
}

/**
 * 保存帖子后按链接策略写入待人工审核标记。
 */
function flag_post_manual_review(int $postId, string $reason): void
{
    db_exec(
        "UPDATE posts SET needs_manual_review = 1, ai_status = 'pending', ai_reason = ? WHERE id = ?",
        [mb_substr($reason, 0, 500), $postId]
    );
    foreach (db_all("SELECT id FROM users WHERE role = 'admin' AND status = 'active'") as $admin) {
        notify_user(
            (int) $admin['id'],
            null,
            'system',
            '帖子 #' . $postId . ' 命中链接策略，需要人工复核。',
            admin_url('posts', ['status' => 'published', 'q' => ''])
        );
    }
}
