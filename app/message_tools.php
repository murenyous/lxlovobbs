<?php

function ensure_message_tools_schema(): void
{
    static $done = false;
    if ($done) return;
    $done = true;
    db()->exec("CREATE TABLE IF NOT EXISTS message_remarks (
        user_id INT UNSIGNED NOT NULL,
        target_id INT UNSIGNED NOT NULL,
        remark VARCHAR(60) NOT NULL DEFAULT '',
        updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (user_id, target_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    db()->exec("CREATE TABLE IF NOT EXISTS message_reports (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        reporter_id INT UNSIGNED NOT NULL,
        target_id INT UNSIGNED NOT NULL,
        message_ids TEXT,
        reason VARCHAR(1000) NOT NULL DEFAULT '',
        ai_status ENUM('pending','approved','rejected','error') NOT NULL DEFAULT 'pending',
        ai_reason VARCHAR(500) NOT NULL DEFAULT '',
        status ENUM('pending','human_pending','resolved','rejected') NOT NULL DEFAULT 'human_pending',
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        reviewed_by INT UNSIGNED DEFAULT NULL,
        reviewed_at DATETIME DEFAULT NULL,
        PRIMARY KEY (id),
        KEY idx_status (status, created_at),
        KEY idx_target (target_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
}

function message_remark_get(int $userId, int $targetId): string
{
    return (string) db_value('SELECT remark FROM message_remarks WHERE user_id = ? AND target_id = ?', [$userId, $targetId], '');
}

function message_remark_set(int $userId, int $targetId, string $remark): array
{
    if ($userId === $targetId) return [false, '不能给自己设置备注。'];
    $remark = trim($remark);
    if (mb_strlen($remark) > 60) return [false, '备注不能超过 60 个字符。'];
    db_exec('INSERT INTO message_remarks (user_id, target_id, remark) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE remark = VALUES(remark)', [$userId, $targetId, $remark]);
    return [true, '备注已保存。'];
}

function message_report_create(int $userId, int $targetId, array $messageIds, string $reason): array
{
    if ($userId === $targetId) return [false, '不能举报自己。'];
    $reason = trim($reason);
    if (mb_strlen($reason) < 5 || mb_strlen($reason) > 1000) return [false, '举报原因需为 5-1000 个字符。'];
    $ids = array_values(array_filter(array_map('intval', $messageIds)));
    if ($ids === []) return [false, '请选择要举报的聊天记录。'];
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $messages = db_all(
        "SELECT id, sender_id, receiver_id, content FROM messages WHERE id IN ({$placeholders})
         AND ((sender_id = ? AND receiver_id = ?) OR (sender_id = ? AND receiver_id = ?))",
        array_merge($ids, [$userId, $targetId, $targetId, $userId])
    );
    if ($messages === []) return [false, '未找到可举报的聊天记录。'];
    $text = '';
    foreach ($messages as $message) {
        $text .= ($message['sender_id'] == $userId ? '我：' : '对方：') . mb_substr($message['content'], 0, 500) . "\n";
    }
    $status = 'human_pending';
    $aiStatus = 'pending';
    $aiReason = '';
    $url = trim((string) setting('ai_api_url', ''));
    $key = trim((string) setting('ai_api_key', ''));
    $model = trim((string) setting('ai_model', 'deepseek-chat'));
    if ($url !== '' && $key !== '' && $model !== '') {
        $response = ai_http_json($url, [
            'model' => $model,
            'messages' => [
                ['role' => 'system', 'content' => '你是聊天举报审核员。判断举报内容是否包含骚扰、辱骂、诈骗、色情、威胁或其他违规。只返回 JSON：{"approved":true或false,"reason":"简短原因"}。'],
                ['role' => 'user', 'content' => '举报原因：' . $reason . "\n聊天记录：\n" . mb_substr($text, 0, 3000)],
            ],
            'temperature' => 0,
            'max_tokens' => 200,
            'stream' => false,
        ], $key, (int) setting('ai_timeout', 15));
        if ($response['ok']) {
            $data = json_decode((string) $response['body'], true);
            $content = (string) ($data['choices'][0]['message']['content'] ?? '');
            $json = null;
            if (preg_match('/\{.*\}/s', $content, $match)) $json = json_decode($match[0], true);
            $approved = is_array($json) ? (bool) ($json['approved'] ?? false) : false;
            $aiReason = is_array($json) ? (string) ($json['reason'] ?? '') : 'AI 返回格式无法解析';
            $aiStatus = $approved ? 'approved' : 'rejected';
            $status = $approved ? 'pending' : 'rejected';
        } else {
            $aiStatus = 'error';
            $aiReason = 'AI 审核暂不可用，转人工审核';
        }
    }
    $id = db_insert(
        'INSERT INTO message_reports (reporter_id, target_id, message_ids, reason, ai_status, ai_reason, status) VALUES (?, ?, ?, ?, ?, ?, ?)',
        [$userId, $targetId, implode(',', $ids), $reason, $aiStatus, mb_substr($aiReason, 0, 500), $status]
    );
    foreach (db_all("SELECT id FROM users WHERE role = 'admin' AND status = 'active'") as $admin) {
        notify_user((int) $admin['id'], $userId, 'system', '收到一条聊天举报，等待后台处理。', admin_url('message_reports'));
    }
    return [true, $aiStatus === 'approved' ? '举报已通过 AI 初审，等待后台处理。' : '举报已提交后台。', $id];
}
