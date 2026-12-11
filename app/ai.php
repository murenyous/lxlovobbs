<?php

/* ---------------------------------------------------------------------------
 * AI 文章审核：DeepSeek / OpenAI 兼容 Chat Completions
 * ------------------------------------------------------------------------- */

function ensure_ai_schema(): void
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;
    $columns = array_column(db_all('SHOW COLUMNS FROM posts'), 'Field');
    $wanted = [
        'ai_status' => "ALTER TABLE posts ADD COLUMN ai_status VARCHAR(16) NOT NULL DEFAULT 'none'",
        'ai_reason' => "ALTER TABLE posts ADD COLUMN ai_reason VARCHAR(500) NOT NULL DEFAULT ''",
        'ai_model' => "ALTER TABLE posts ADD COLUMN ai_model VARCHAR(80) NOT NULL DEFAULT ''",
        'ai_reviewed_at' => 'ALTER TABLE posts ADD COLUMN ai_reviewed_at DATETIME NULL',
    ];
    foreach ($wanted as $column => $sql) {
        if (!in_array($column, $columns, true)) {
            db()->exec($sql);
        }
    }
}

function ai_enabled(): bool
{
    return setting_bool('ai_enabled', false);
}

function ai_user_name(): string
{
    $name = trim((string) setting('ai_user_name', '异小芊'));
    return $name !== '' ? mb_substr($name, 0, 32) : '异小芊';
}

function ai_user_avatar(): string
{
    $avatar = trim((string) setting('ai_user_avatar', 'assets/img/ai-avatar.svg'));
    return $avatar !== '' ? $avatar : 'assets/img/ai-avatar.svg';
}

function ensure_ai_user(): void
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;
    $name = ai_user_name();
    $avatar = ai_user_avatar();
    $bio = trim((string) setting('ai_user_bio', '社区 AI 助手，负责文章审核与日常互动。'));
    $existing = db_one('SELECT id FROM users WHERE id = 0');
    if (!$existing) {
        $oldMode = (string) db_value('SELECT @@SESSION.sql_mode', [], '');
        try {
            db_exec("SET SESSION sql_mode = CONCAT_WS(',', NULLIF(@@SESSION.sql_mode, ''), 'NO_AUTO_VALUE_ON_ZERO')");
            db_exec(
                'INSERT INTO users (id, username, email, password_hash, role, status, avatar, bio, exp, coins, level, last_active_at)
                 VALUES (0, ?, NULL, ?, "user", "active", ?, ?, 0, 0, 0, NULL)',
                [$name, password_hash(bin2hex(random_bytes(16)), PASSWORD_BCRYPT), $avatar, $bio]
            );
        } catch (Throwable $e) {
            error_log('[lxlovo ai user] ' . $e->getMessage());
        } finally {
            if ($oldMode !== '') {
                try {
                    db_exec('SET SESSION sql_mode = ?', [$oldMode]);
                } catch (Throwable $e) {
                    error_log('[lxlovo ai user mode restore] ' . $e->getMessage());
                }
            }
        }
    } else {
        db_exec('UPDATE users SET username = ?, avatar = ?, bio = ? WHERE id = 0', [$name, $avatar, $bio]);
    }
}

function ai_default_prompt(): string
{
    return '你是 lxlovo 社区的内容审核员。判断文章是否适合公开发布。'
        . '拒绝违法、色情、暴力、仇恨、骚扰、诈骗、广告引流、侵权、恶意攻击和明显无意义灌水；'
        . '正常技术、生活、问答和观点讨论应通过。'
        . '只返回严格 JSON，不要 Markdown，不要额外解释：'
        . '{"approved":true或false,"reason":"不超过120字的中文原因"}';
}

function ai_default_comment_prompt(): string
{
    return '你是 lxlovo 社区里友善、自然的 AI 助手。阅读文章和当前评论，'
        . '写一句简短、有信息量、尊重他人的中文回复。不要使用 Markdown，不要输出引号或解释，'
        . '不要声称自己拥有真实情感。';
}

function ai_default_post_prompt(): string
{
    return '你是 lxlovo 社区里友善、自然的 AI 成员。写一条简短、有内容、适合社区讨论的中文帖子。'
        . '不要提及自己是 AI，不要广告、政治、色情、暴力或引战。'
        . '只返回严格 JSON：{"title":"不超过20字的标题","content":"不超过50字的正文"}。';
}

function ai_status_label(string $status): string
{
    return match ($status) {
        'approved' => 'AI 已审',
        'rejected' => 'AI 未通过',
        'error' => 'AI 审核异常',
        'pending' => 'AI 审核中',
        default => '未审核',
    };
}

function ai_http_json(string $url, array $payload, string $apiKey, int $timeout = 15): array
{
    $body = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($body === false) {
        return ['ok' => false, 'status' => 0, 'body' => '', 'error' => '请求数据编码失败'];
    }
    $headers = [
        'Content-Type: application/json; charset=utf-8',
        'Accept: application/json',
        'Authorization: Bearer ' . $apiKey,
    ];
    if (function_exists('curl_init')) {
        $handle = curl_init($url);
        curl_setopt_array($handle, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $body,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => max(5, min(60, $timeout)),
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_USERAGENT => 'lxlovo-ai/1.0',
        ]);
        $response = curl_exec($handle);
        $status = (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
        $error = curl_error($handle);
        curl_close($handle);
        return [
            'ok' => $response !== false && $status >= 200 && $status < 300,
            'status' => $status,
            'body' => is_string($response) ? $response : '',
            'error' => $error,
        ];
    }

    $context = stream_context_create([
        'http' => [
            'method' => 'POST',
            'header' => implode("\r\n", array_merge($headers, ['Content-Length: ' . strlen($body)])),
            'content' => $body,
            'timeout' => max(5, min(60, $timeout)),
            'ignore_errors' => true,
            'user_agent' => 'lxlovo-ai/1.0',
        ],
    ]);
    $response = @file_get_contents($url, false, $context);
    $status = 0;
    if (isset($http_response_header[0]) && preg_match('/\s(\d{3})\s/', $http_response_header[0], $m)) {
        $status = (int) $m[1];
    }
    return [
        'ok' => $response !== false && $status >= 200 && $status < 300,
        'status' => $status,
        'body' => is_string($response) ? $response : '',
        'error' => $response === false ? '网络请求失败' : '',
    ];
}

function ai_parse_review(string $content): array
{
    $text = trim($content);
    $text = preg_replace('/^```(?:json)?\s*/i', '', $text) ?? $text;
    $text = preg_replace('/\s*```$/', '', $text) ?? $text;
    $start = strpos($text, '{');
    $end = strrpos($text, '}');
    if ($start === false || $end === false || $end <= $start) {
        return [false, 'AI 返回格式无法解析。'];
    }
    $decoded = json_decode(substr($text, $start, $end - $start + 1), true);
    if (!is_array($decoded) || !array_key_exists('approved', $decoded)) {
        return [false, 'AI 返回内容缺少审核结果。'];
    }
    $approved = filter_var($decoded['approved'], FILTER_VALIDATE_BOOLEAN);
    $reason = trim((string) ($decoded['reason'] ?? ''));
    if ($reason === '') {
        $reason = $approved ? '内容符合社区规范。' : '内容不符合社区规范。';
    }
    return [$approved, mb_substr($reason, 0, 500)];
}

function ai_review_post(int $postId, bool $force = false): array
{
    if (!$force && !ai_enabled()) {
        return ['ok' => false, 'status' => 'none', 'message' => 'AI 审核未开启。'];
    }
    $post = db_one(
        "SELECT p.id, p.title, p.content_text, p.status, b.name AS board_name
         FROM posts p LEFT JOIN boards b ON b.id = p.board_id
         WHERE p.id = ?",
        [$postId]
    );
    if (!$post) {
        return ['ok' => false, 'status' => 'error', 'message' => '文章不存在。'];
    }

    $url = trim((string) setting('ai_api_url', 'https://api.deepseek.com/chat/completions'));
    $key = trim((string) setting('ai_api_key', ''));
    $model = trim((string) setting('ai_model', 'deepseek-chat'));
    $timeout = (int) setting('ai_timeout', 15);
    if ($url === '' || $key === '' || $model === '') {
        $reason = $url === '' ? 'AI 接口地址未配置。' : ($key === '' ? 'AI API Key 未配置。' : 'AI 模型未配置。');
        db_exec(
            "UPDATE posts SET ai_status = 'error', ai_reason = ?, ai_model = ?, ai_reviewed_at = NOW() WHERE id = ?",
            [mb_substr($reason, 0, 500), mb_substr($model, 0, 80), $postId]
        );
        return ['ok' => false, 'status' => 'error', 'message' => $reason];
    }

    db_exec("UPDATE posts SET ai_status = 'pending', ai_reason = '' WHERE id = ?", [$postId]);
    $prompt = trim((string) setting('ai_prompt', ''));
    if ($prompt === '') {
        $prompt = ai_default_prompt();
    }
    $plain = trim((string) $post['content_text']);
    if ($plain === '') {
        $plain = '（文章只有图片或空正文）';
    }
    $userContent = '板块：' . ($post['board_name'] ?: '未分类') . "\n"
        . '标题：' . $post['title'] . "\n\n"
        . "正文：\n" . mb_substr($plain, 0, 12000);

    $response = ai_http_json($url, [
        'model' => $model,
        'messages' => [
            ['role' => 'system', 'content' => $prompt],
            ['role' => 'user', 'content' => $userContent],
        ],
        'temperature' => 0,
        'max_tokens' => 300,
        'stream' => false,
    ], $key, $timeout);

    if (!$response['ok']) {
        $error = trim((string) $response['error']);
        if ($error === '') {
            $error = 'HTTP ' . (int) $response['status'];
        }
        $body = trim((string) $response['body']);
        if ($body !== '') {
            $error .= ' · ' . mb_substr($body, 0, 250);
        }
        db_exec(
            "UPDATE posts SET ai_status = 'error', ai_reason = ?, ai_model = ?, ai_reviewed_at = NOW() WHERE id = ?",
            [mb_substr($error, 0, 500), mb_substr($model, 0, 80), $postId]
        );
        return ['ok' => false, 'status' => 'error', 'message' => $error];
    }

    $data = json_decode((string) $response['body'], true);
    $content = is_array($data)
        ? (string) ($data['choices'][0]['message']['content'] ?? '')
        : '';
    if ($content === '') {
        db_exec(
            "UPDATE posts SET ai_status = 'error', ai_reason = 'AI 返回为空。', ai_model = ?, ai_reviewed_at = NOW() WHERE id = ?",
            [mb_substr($model, 0, 80), $postId]
        );
        return ['ok' => false, 'status' => 'error', 'message' => 'AI 返回为空。'];
    }

    [$approved, $reason] = ai_parse_review($content);
    $status = $approved ? 'approved' : 'rejected';
    if ($approved) {
        db_exec(
            "UPDATE posts SET status = 'published', ai_status = 'approved', ai_reason = ?, ai_model = ?, ai_reviewed_at = NOW() WHERE id = ?",
            [$reason, mb_substr($model, 0, 80), $postId]
        );
    } else {
        db_exec(
            "UPDATE posts SET status = 'draft', ai_status = 'rejected', ai_reason = ?, ai_model = ?, ai_reviewed_at = NOW() WHERE id = ?",
            [$reason, mb_substr($model, 0, 80), $postId]
        );
        ai_notify_rejection($postId, $reason);
    }
    return ['ok' => true, 'status' => $status, 'approved' => $approved, 'reason' => $reason];
}

function ai_notify_rejection(int $postId, string $reason): void
{
    $post = db_one('SELECT id, user_id, title FROM posts WHERE id = ?', [$postId]);
    if (!$post || (int) $post['user_id'] <= 0) {
        return;
    }
    $message = '你的文章《' . $post['title'] . '》未通过 AI 审核：' . $reason
        . ' 请重新编辑并提交，审核通过后才会恢复公开展示。';
    notify_user(
        (int) $post['user_id'],
        0,
        'system',
        mb_substr($message, 0, 500),
        url('post', ['id' => $postId]),
        '文章审核未通过',
        '文章审核未通过',
        $message,
        true,
        true
    );
}

function ai_comment_enabled(): bool
{
    return setting_bool('ai_comment_enabled', false);
}

function ai_reply_to_comment(int $commentId): ?int
{
    if (!ai_comment_enabled()) {
        return null;
    }
    $comment = db_one(
        'SELECT c.*, p.title AS post_title, p.content_text AS post_text, p.status AS post_status
         FROM comments c JOIN posts p ON p.id = c.post_id WHERE c.id = ?',
        [$commentId]
    );
    if (!$comment || (int) $comment['user_id'] === 0 || $comment['post_status'] !== 'published') {
        return null;
    }
    $aiName = ai_user_name();
    if ($aiName === '' || !str_contains((string) $comment['content'], '@' . $aiName)) {
        return null;
    }
    $aiUser = db_one('SELECT id FROM users WHERE id = 0');
    if (!$aiUser) {
        return null;
    }
    $url = trim((string) setting('ai_api_url', 'https://api.deepseek.com/chat/completions'));
    $key = trim((string) setting('ai_api_key', ''));
    $model = trim((string) setting('ai_model', 'deepseek-chat'));
    if ($url === '' || $key === '' || $model === '') {
        return null;
    }
    $rootId = !empty($comment['parent_id']) ? (int) $comment['parent_id'] : (int) $comment['id'];
    $parent = !empty($comment['parent_id'])
        ? db_one('SELECT content, user_id FROM comments WHERE id = ?', [(int) $comment['parent_id']])
        : null;
    $maxChars = max(20, min(500, (int) setting('ai_comment_max_chars', 120)));
    $prompt = trim((string) setting('ai_comment_prompt', ''));
    if ($prompt === '') {
        $prompt = ai_default_comment_prompt() . ' 控制在 ' . $maxChars . ' 个中文字符以内。';
    }
    $context = '文章标题：' . $comment['post_title'] . "\n"
        . '文章内容：' . mb_substr((string) $comment['post_text'], 0, 3000) . "\n";
    if ($parent) {
        $context .= '上一条评论：' . mb_substr((string) $parent['content'], 0, 1000) . "\n";
    }
    $context .= '需要回复的评论：' . $comment['content'];

    $response = ai_http_json($url, [
        'model' => $model,
        'messages' => [
            ['role' => 'system', 'content' => $prompt],
            ['role' => 'user', 'content' => $context],
        ],
        'temperature' => 0.8,
        'max_tokens' => 220,
        'stream' => false,
    ], $key, (int) setting('ai_timeout', 15));
    if (!$response['ok']) {
        return null;
    }
    $data = json_decode((string) $response['body'], true);
    $reply = trim((string) ($data['choices'][0]['message']['content'] ?? ''));
    $reply = trim($reply, " \t\n\r\0\x0B\"“”'");
    if ($reply === '') {
        return null;
    }
    $reply = mb_substr($reply, 0, $maxChars);
    $aiCommentId = db_insert(
        'INSERT INTO comments (post_id, user_id, parent_id, reply_to_user_id, content) VALUES (?, 0, ?, ?, ?)',
        [(int) $comment['post_id'], $rootId, (int) $comment['user_id'], $reply]
    );
    sync_post_counters((int) $comment['post_id']);
    notify_user(
        (int) $comment['user_id'],
        0,
        'reply',
        'AI 回复了你的评论',
        url('post', ['id' => (int) $comment['post_id']]) . '#comment-' . $aiCommentId,
        'AI 回复了你的评论',
        'AI 回复了你的评论',
        $reply,
        false
    );
    return $aiCommentId;
}

function ai_review_latest(int $limit = 10): array
{
    $limit = max(1, min(50, $limit));
    $posts = db_all(
        "SELECT id FROM posts WHERE status = 'published' ORDER BY created_at DESC LIMIT {$limit}"
    );
    $counts = ['approved' => 0, 'rejected' => 0, 'error' => 0];
    foreach ($posts as $post) {
        $result = ai_review_post((int) $post['id'], true);
        $status = $result['status'] ?? 'error';
        if (isset($counts[$status])) {
            $counts[$status]++;
        }
    }
    return $counts;
}

function ai_counts(): array
{
    $counts = ['approved' => 0, 'rejected' => 0, 'error' => 0, 'pending' => 0, 'none' => 0];
    foreach (db_all('SELECT ai_status, COUNT(*) AS c FROM posts GROUP BY ai_status') as $row) {
        $status = (string) ($row['ai_status'] ?? 'none');
        $counts[$status] = (int) $row['c'];
    }
    return $counts;
}

function ai_generate_post(): array
{
    $url = trim((string) setting('ai_api_url', 'https://api.deepseek.com/chat/completions'));
    $key = trim((string) setting('ai_api_key', ''));
    $model = trim((string) setting('ai_model', 'deepseek-chat'));
    if ($url === '' || $key === '' || $model === '') {
        return ['ok' => false, 'message' => 'AI 接口未配置完整。'];
    }
    $boardId = (int) setting('ai_post_board_id', 0);
    $board = $boardId > 0
        ? db_one('SELECT * FROM boards WHERE id = ? AND status = "active"', [$boardId])
        : db_one('SELECT * FROM boards WHERE status = "active" ORDER BY sort ASC, id ASC LIMIT 1');
    if (!$board) {
        return ['ok' => false, 'message' => '没有可用板块。'];
    }
    $maxChars = max(10, min(200, (int) setting('ai_post_max_chars', 50)));
    $prompt = trim((string) setting('ai_post_prompt', ''));
    if ($prompt === '') {
        $prompt = ai_default_post_prompt();
    }
    $response = ai_http_json($url, [
        'model' => $model,
        'messages' => [
            ['role' => 'system', 'content' => $prompt],
            ['role' => 'user', 'content' => '请生成今天的一条社区帖子，主题可以从技术、生活、阅读、效率、开源中任选。'],
        ],
        'temperature' => 0.9,
        'max_tokens' => 280,
        'stream' => false,
    ], $key, (int) setting('ai_timeout', 15));
    if (!$response['ok']) {
        return ['ok' => false, 'message' => 'AI 接口请求失败。'];
    }
    $data = json_decode((string) $response['body'], true);
    $raw = trim((string) ($data['choices'][0]['message']['content'] ?? ''));
    $raw = preg_replace('/^```(?:json)?\s*/i', '', $raw) ?? $raw;
    $raw = preg_replace('/\s*```$/', '', $raw) ?? $raw;
    $start = strpos($raw, '{');
    $end = strrpos($raw, '}');
    $title = '';
    $content = '';
    if ($start !== false && $end !== false && $end > $start) {
        $decoded = json_decode(substr($raw, $start, $end - $start + 1), true);
        if (is_array($decoded)) {
            $title = trim((string) ($decoded['title'] ?? ''));
            $content = trim((string) ($decoded['content'] ?? ''));
        }
    }
    if ($content === '') {
        $lines = preg_split('/\R/u', $raw) ?: [];
        $title = trim((string) ($lines[0] ?? ''));
        $content = trim(implode("\n", array_slice($lines, 1)));
        if ($content === '') {
            $content = $title;
            $title = 'AI 随手记';
        }
    }
    $title = mb_substr($title !== '' ? $title : 'AI 随手记', 0, 120);
    $content = mb_substr($content, 0, $maxChars);
    if ($content === '') {
        return ['ok' => false, 'message' => 'AI 没有生成有效正文。'];
    }
    $html = '<p>' . nl2br(e($content)) . '</p>';
    $postId = db_insert(
        'INSERT INTO posts (board_id, user_id, title, content, content_text, cover, status, ai_status, ai_reason, ai_model, ai_reviewed_at)
         VALUES (?, 0, ?, ?, ?, \'\', "published", "approved", ?, ?, NOW())',
        [(int) $board['id'], $title, $html, $content, 'AI 自动生成', mb_substr($model, 0, 80)]
    );
    sync_post_counters((int) $postId);
    return ['ok' => true, 'post_id' => $postId, 'title' => $title, 'content' => $content];
}

function ai_auto_post_tick(bool $force = false): array
{
    if (!$force && !setting_bool('ai_auto_post_enabled', false)) {
        return ['ok' => false, 'message' => 'AI 自动发帖未开启。'];
    }
    $interval = max(300, (int) setting('ai_post_interval', 3600));
    $last = strtotime((string) setting('ai_last_auto_post', ''));
    if (!$force && $last !== false && (time() - $last) < $interval) {
        return ['ok' => false, 'message' => '还没到下一次自动发帖时间。'];
    }
    $result = ai_generate_post();
    set_settings(['ai_last_auto_post' => date('Y-m-d H:i:s')]);
    return $result;
}

/* ---------------------------------------------------------------------------
 * 举报 AI 初审
 * ------------------------------------------------------------------------- */

function ai_report_prompt(): string
{
    return '你是 lxlovo 社区的举报初审员。用户举报了社区里的帖子或用户，请判断举报是否成立。'
        . '成立的标准：内容确实违反社区规范，包括违法信息、色情低俗、暴力血腥、仇恨歧视、骚扰辱骂、诈骗与赌博、'
        . '广告引流、侵权盗版、恶意刷屏或无意义灌水、冒充他人、泄露隐私等。'
        . '如果举报理由含糊、证据不足、属于观点分歧或正常讨论被误报，则判定不成立。'
        . '只返回严格 JSON，不要 Markdown，不要额外解释：'
        . '{"valid":true或false,"reason":"不超过120字的中文原因"}';
}

/**
 * 解析 AI 返回的布尔判定。返回 [是否解析成功, 判定值, 原因]。
 */
function ai_parse_verdict(string $content, string $key = 'valid'): array
{
    $text = trim($content);
    $text = preg_replace('/^```(?:json)?\s*/i', '', $text) ?? $text;
    $text = preg_replace('/\s*```$/', '', $text) ?? $text;
    $start = strpos($text, '{');
    $end = strrpos($text, '}');
    if ($start === false || $end === false || $end <= $start) {
        return [false, false, 'AI 返回格式无法解析。'];
    }
    $decoded = json_decode(substr($text, $start, $end - $start + 1), true);
    if (!is_array($decoded) || !array_key_exists($key, $decoded)) {
        return [false, false, 'AI 返回内容缺少判定结果。'];
    }
    $flag = filter_var($decoded[$key], FILTER_VALIDATE_BOOLEAN);
    $reason = trim((string) ($decoded['reason'] ?? ''));
    if ($reason === '') {
        $reason = $flag ? '举报成立。' : '举报不成立。';
    }
    return [true, $flag, mb_substr($reason, 0, 500)];
}

function ai_report_target_context(array $report): string
{
    $targetId = (int) $report['target_id'];
    $reason = text_excerpt((string) ($report['reason'] ?? ''), 600);
    $context = '举报类型：' . ($report['type'] === 'user' ? '用户' : '帖子') . "\n"
        . '举报理由：' . $reason . "\n";
    if ($report['type'] === 'post') {
        $post = db_one(
            'SELECT p.title, p.content_text, p.status, u.username, b.name AS board_name
             FROM posts p JOIN users u ON u.id = p.user_id LEFT JOIN boards b ON b.id = p.board_id
             WHERE p.id = ?',
            [$targetId]
        );
        if ($post) {
            $context .= '被举报帖子标题：' . $post['title'] . "\n"
                . '作者：' . $post['username'] . "\n"
                . '板块：' . ($post['board_name'] ?: '未分类') . "\n"
                . '正文节选：' . mb_substr((string) $post['content_text'], 0, 4000) . "\n";
        }
    } else {
        $user = db_one('SELECT username, bio, status FROM users WHERE id = ?', [$targetId]);
        if ($user) {
            $context .= '被举报用户：' . $user['username'] . "\n"
                . '简介：' . mb_substr((string) $user['bio'], 0, 500) . "\n";
            $latest = db_all(
                "SELECT title FROM posts WHERE user_id = ? AND status = 'published' ORDER BY created_at DESC LIMIT 3",
                [$targetId]
            );
            foreach ($latest as $row) {
                $context .= '近期帖子：' . $row['title'] . "\n";
            }
            $comments = db_all(
                "SELECT content FROM comments WHERE user_id = ? AND status = 'published' ORDER BY created_at DESC LIMIT 5",
                [$targetId]
            );
            foreach ($comments as $row) {
                $context .= '近期评论：' . text_excerpt((string) $row['content'], 200) . "\n";
            }
        }
    }
    return $context;
}

/**
 * 对一条举报做 AI 初审，并回写 reports 的 ai_status / status。
 * 举报成立 → human_pending（进入后台人工队列）；不成立 → ai_rejected（用户可申诉）。
 */
function ai_review_report(int $reportId, bool $force = false): array
{
    $report = db_one('SELECT * FROM reports WHERE id = ? LIMIT 1', [$reportId]);
    if (!$report) {
        return ['ok' => false, 'status' => 'error', 'message' => '举报不存在。'];
    }
    if (!$force && !setting_bool('report_ai_enabled', true)) {
        db_exec("UPDATE reports SET status = 'human_pending', ai_status = 'error', ai_reason = ? WHERE id = ?", ['站点未开启 AI 初审，转人工处理。', $reportId]);
        $report['status'] = 'human_pending';
        report_notify_admins($report);
        return ['ok' => false, 'status' => 'human_pending', 'message' => 'AI 初审未开启，已转人工。'];
    }

    $url = trim((string) setting('ai_api_url', 'https://api.deepseek.com/chat/completions'));
    $key = trim((string) setting('ai_api_key', ''));
    $model = trim((string) setting('ai_model', 'deepseek-chat'));
    if ($url === '' || $key === '' || $model === '') {
        $reason = 'AI 接口未配置，已转人工审核。';
        db_exec("UPDATE reports SET status = 'human_pending', ai_status = 'error', ai_reason = ? WHERE id = ?", [$reason, $reportId]);
        audit_log('ai', 'report.review.error', '举报 #' . $reportId . '：' . $reason, 'report', $reportId);
        $report['status'] = 'human_pending';
        report_notify_admins($report);
        return ['ok' => false, 'status' => 'human_pending', 'message' => $reason];
    }

    db_exec("UPDATE reports SET ai_status = 'pending', ai_reason = '' WHERE id = ?", [$reportId]);
    $prompt = trim((string) setting('ai_report_prompt', ''));
    if ($prompt === '') {
        $prompt = ai_report_prompt();
    }
    $response = ai_http_json($url, [
        'model' => $model,
        'messages' => [
            ['role' => 'system', 'content' => $prompt],
            ['role' => 'user', 'content' => ai_report_target_context($report)],
        ],
        'temperature' => 0,
        'max_tokens' => 300,
        'stream' => false,
    ], $key, (int) setting('ai_timeout', 15));

    if (!$response['ok']) {
        $error = trim((string) $response['error']);
        if ($error === '') {
            $error = 'HTTP ' . (int) $response['status'];
        }
        $error = 'AI 初审请求失败：' . mb_substr($error, 0, 200);
        db_exec("UPDATE reports SET status = 'human_pending', ai_status = 'error', ai_reason = ? WHERE id = ?", [$error, $reportId]);
        audit_log('ai', 'report.review.error', '举报 #' . $reportId . '：' . $error, 'report', $reportId);
        $report['status'] = 'human_pending';
        report_notify_admins($report);
        return ['ok' => false, 'status' => 'human_pending', 'message' => $error];
    }

    $data = json_decode((string) $response['body'], true);
    $content = is_array($data) ? (string) ($data['choices'][0]['message']['content'] ?? '') : '';
    if ($content === '') {
        db_exec("UPDATE reports SET status = 'human_pending', ai_status = 'error', ai_reason = 'AI 返回为空，已转人工。' WHERE id = ?", [$reportId]);
        $report['status'] = 'human_pending';
        report_notify_admins($report);
        return ['ok' => false, 'status' => 'human_pending', 'message' => 'AI 返回为空，已转人工。'];
    }

    [$parsed, $valid, $reason] = ai_parse_verdict($content, 'valid');
    if (!$parsed) {
        db_exec("UPDATE reports SET status = 'human_pending', ai_status = 'error', ai_reason = ? WHERE id = ?", [$reason, $reportId]);
        $report['status'] = 'human_pending';
        report_notify_admins($report);
        return ['ok' => false, 'status' => 'human_pending', 'message' => $reason];
    }

    if ($valid) {
        db_exec(
            "UPDATE reports SET status = 'human_pending', ai_status = 'approved', ai_reason = ? WHERE id = ?",
            [$reason, $reportId]
        );
        $report['status'] = 'human_pending';
        report_notify_admins($report);
        audit_log('ai', 'report.review', '举报 #' . $reportId . ' AI 判定成立，转人工：' . $reason, 'report', $reportId);
        return ['ok' => true, 'status' => 'human_pending', 'approved' => true, 'reason' => $reason];
    }

    db_exec(
        "UPDATE reports SET status = 'ai_rejected', ai_status = 'rejected', ai_reason = ? WHERE id = ?",
        [$reason, $reportId]
    );
    notify_user(
        (int) $report['reporter_id'],
        null,
        'system',
        '你的举报经 AI 初审未通过：' . $reason . ' 如果你有补充证据，可以在举报记录中提交申诉转人工复核。',
        url('report', ['id' => (int) $reportId]),
        '举报初审结果'
    );
    audit_log('ai', 'report.review', '举报 #' . $reportId . ' AI 判定不成立：' . $reason, 'report', $reportId);
    return ['ok' => true, 'status' => 'ai_rejected', 'approved' => false, 'reason' => $reason];
}
