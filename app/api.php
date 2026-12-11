<?php

/* ---------------------------------------------------------------------------
 * lxlovo Android JSON API
 * ------------------------------------------------------------------------- */

function api_input(string $key, mixed $default = null): mixed
{
    if (array_key_exists($key, $_POST)) {
        return $_POST[$key];
    }
    if (array_key_exists($key, $_GET)) {
        return $_GET[$key];
    }
    return $default;
}

function api_response(array $data, int $status = 200): never
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function api_fail(string $message, int $status = 400): never
{
    api_response(['ok' => false, 'message' => $message], $status);
}

function api_require_post(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        api_fail('该操作需要 POST 请求。', 405);
    }
}

function api_bearer_token(): ?string
{
    $authorization = $_SERVER['HTTP_AUTHORIZATION'] ?? ($_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '');
    if ($authorization === '' && function_exists('getallheaders')) {
        foreach (getallheaders() as $name => $value) {
            if (strcasecmp($name, 'Authorization') === 0) {
                $authorization = $value;
                break;
            }
        }
    }
    if (!preg_match('/Bearer\s+([a-f0-9]{64})/i', (string) $authorization, $match)) {
        return null;
    }
    return strtolower($match[1]);
}

function api_current_user(bool $touch = true): ?array
{
    static $loaded = false;
    static $user = null;
    if ($loaded) {
        return $user;
    }
    $loaded = true;
    $raw = api_bearer_token();
    if ($raw === null) {
        return null;
    }
    $user = db_one(
        "SELECT u.* FROM app_tokens t JOIN users u ON u.id = t.user_id
         WHERE t.token_hash = ? AND t.expires_at > NOW() AND u.status IN ('active','banned') LIMIT 1",
        [hash('sha256', $raw)]
    );
    if ($user && $touch) {
        $ua = (string) ($_SERVER['HTTP_USER_AGENT'] ?? '');
        $appVersion = '';
        if (preg_match('#lxlovo-android/([0-9A-Za-z._-]+)#', $ua, $match)) {
            $appVersion = mb_substr($match[1], 0, 32);
        }
        $appCode = max(0, (int) ($_SERVER['HTTP_X_APP_VERSION_CODE'] ?? 0));
        if ($appVersion !== '') {
            db_exec(
                'UPDATE users SET app_version = ?, app_version_code = ?, app_last_seen = NOW() WHERE id = ?',
                [$appVersion, $appCode, (int) $user['id']]
            );
        }
        db_exec('UPDATE app_tokens SET last_used_at = NOW() WHERE token_hash = ?', [hash('sha256', $raw)]);
    }
    return $user;
}

function api_require_user(): array
{
    $user = api_current_user();
    if ($user === null) {
        api_fail('请先登录。', 401);
    }
    return $user;
}

function api_issue_token(int $userId, string $deviceName = ''): string
{
    $raw = bin2hex(random_bytes(32));
    db_exec('DELETE FROM app_tokens WHERE expires_at <= NOW()');
    db_insert(
        'INSERT INTO app_tokens (user_id, token_hash, device_name, last_used_at, expires_at)
         VALUES (?, ?, ?, NOW(), DATE_ADD(NOW(), INTERVAL 180 DAY))',
        [$userId, hash('sha256', $raw), mb_substr($deviceName, 0, 120)]
    );
    return $raw;
}

function api_media_url(string $path): string
{
    if ($path === '') {
        return '';
    }
    if (preg_match('#^https?://#i', $path)) {
        return $path;
    }
    return absolute_url(media_url($path));
}

function api_badge_payload(array $badge): array
{
    return [
        'id' => (int) $badge['id'],
        'code' => $badge['code'],
        'name' => $badge['name'],
        'type' => $badge['type'],
        'color' => $badge['color'],
    ];
}

function api_badges_for(int $userId): array
{
    return array_map('api_badge_payload', user_badges($userId));
}

function api_user_payload(array $user, bool $private = false, bool $withSocial = false): array
{
    $levelInfo = level_progress($user);
    $payload = [
        'id' => (int) $user['id'],
        'username' => $user['username'],
        'avatar_url' => absolute_url(avatar_url($user)),
        'bio' => $user['bio'] ?? '',
        'level' => (int) $user['level'],
        'level_name' => $levelInfo['current']['name'],
        'level_color' => $levelInfo['current']['color'],
        'level_progress' => $levelInfo['progress'],
        'exp' => (int) $user['exp'],
        'to_next' => $levelInfo['to_next'],
        'badges' => api_badges_for((int) $user['id']),
        'medals' => array_map(fn ($m) => ['id' => (int) $m['id'], 'name' => $m['name'], 'image' => absolute_url(media_url($m['image'])), 'description' => $m['description']], medals_for_user((int) $user['id'])),
        'moderator_role' => moderator_role_for((int) $user['id']),
        'display_badge_id' => (int) ($user['display_cert_id'] ?? 0),
        'is_admin' => is_admin($user),
        'created_at' => $user['created_at'] ?? null,
        'last_active_at' => $user['last_active_at'] ?? null,
        'email_verified' => !empty($user['email_verified_at']),
    ];
    $member = membership_info($user);
    $payload += [
        'vip_type' => $member['type'],
        'vip_label' => $member['label'],
        'vip_active' => $member['active'],
        'vip_color' => $member['color'],
        'vip_name_color' => $member['name_color'],
        'vip_multiplier' => $member['multiplier'],
        'vip_expires_at' => $member['expires_at'],
        'vip_permanent' => $member['permanent'],
        'vip_remaining_days' => $member['remaining_days'],
        'invite_code' => (string) ($user['invite_code'] ?? ''),
    ];
    if ($private) {
        $payload += [
            'email' => $user['email'] ?? '',
            'coins' => (int) $user['coins'],
            'checkin_streak' => (int) $user['checkin_streak'],
            'last_checkin_date' => $user['last_checkin_date'] ?? null,
            'show_official_badge' => (int) ($user['show_official_badge'] ?? 1),
            'notify_comment' => (int) ($user['notify_comment'] ?? 1),
            'notify_mention' => (int) ($user['notify_mention'] ?? 1),
            'notify_message' => (int) ($user['notify_message'] ?? 1),
            'notify_system' => (int) ($user['notify_system'] ?? 1),
            'notify_email' => (int) ($user['notify_email'] ?? 1),
            'show_following' => (int) ($user['show_following'] ?? 1),
            'show_followers' => (int) ($user['show_followers'] ?? 1),
            'show_favorites' => (int) ($user['show_favorites'] ?? 1),
            'profile_verify_username' => setting_bool('profile_verify_username', true),
            'profile_verify_password' => setting_bool('profile_verify_password', true),
            'email_code_required_username' => email_code_required('username', $user),
            'email_code_required_password' => email_code_required('password', $user),
            'can_interact' => can_interact($user),
            'muted_until' => $user['muted_until'] ?? null,
            'status' => $user['status'] ?? 'active',
        ];
    }
    if ($withSocial) {
        $social = social_counts((int) $user['id']);
        $payload['followers_count'] = $social['followers'];
        $payload['following_count'] = $social['following'];
    }
    return $payload;
}

function api_author_from_post(array $post): array
{
    $user = [
        'id' => (int) $post['user_id'],
        'username' => $post['username'] ?? '',
        'avatar' => $post['avatar'] ?? '',
        'bio' => $post['bio'] ?? '',
        'level' => (int) ($post['level'] ?? 0),
        'exp' => (int) ($post['exp'] ?? 0),
        'show_official_badge' => $post['show_official_badge'] ?? 1,
        'display_cert_id' => (int) ($post['display_cert_id'] ?? 0),
        'vip_type' => $post['vip_type'] ?? 'none',
        'vip_expires_at' => $post['vip_expires_at'] ?? null,
    ];
    $levelInfo = level_progress($user);
    $member = membership_info($user);
    return [
        'id' => $user['id'],
        'username' => $user['username'],
        'avatar_url' => absolute_url(avatar_url($user)),
        'bio' => $user['bio'],
        'level' => $levelInfo['current']['level'],
        'level_name' => $levelInfo['current']['name'],
        'level_color' => $levelInfo['current']['color'],
        'badges' => api_badges_for($user['id']),
        'medals' => array_map(fn ($m) => ['id' => (int) $m['id'], 'name' => $m['name'], 'image' => absolute_url(media_url($m['image'])), 'description' => $m['description']], medals_for_user($user['id'])),
        'moderator_role' => moderator_role_for($user['id'], (int) ($post['board_id'] ?? 0)),
        'display_badge_id' => (int) ($user['display_cert_id'] ?? 0),
        'is_official' => is_official_card_enabled($user['id'], $user),
        'vip_type' => $member['type'],
        'vip_label' => $member['label'],
        'vip_active' => $member['active'],
        'vip_color' => $member['color'],
        'vip_name_color' => $member['name_color'],
    ];
}

function api_post_card(array $post): array
{
    $author = api_author_from_post($post);
    return [
        'id' => (int) $post['id'],
        'title' => $post['title'],
        'excerpt' => post_excerpt($post, 150),
        'cover_url' => api_media_url((string) ($post['cover'] ?? '')),
        'board_id' => (int) $post['board_id'],
        'board_name' => $post['board_name'] ?? '',
        'board_color' => $post['board_color'] ?? '#4F5BD5',
        'author' => $author,
        'is_pinned' => (int) ($post['is_pinned'] ?? 0) === 1,
        'is_featured' => (int) ($post['is_featured'] ?? 0) === 1,
        'is_official' => $author['is_official'],
        'moderator_role' => $author['moderator_role'] ?? '',
        'medal' => $author['medals'][0] ?? null,
        'views' => (int) ($post['views'] ?? 0),
        'likes' => (int) ($post['likes_count'] ?? 0),
        'favorites' => (int) ($post['favorites_count'] ?? 0),
        'comments' => (int) ($post['comments_count'] ?? 0),
        'ai_status' => (string) ($post['ai_status'] ?? 'none'),
        'ai_reason' => (string) ($post['ai_reason'] ?? ''),
        'needs_manual_review' => (int) ($post['needs_manual_review'] ?? 0) === 1,
        'status' => (string) ($post['status'] ?? 'published'),
        'created_at' => $post['created_at'] ?? null,
        'updated_at' => $post['updated_at'] ?? null,
    ];
}

function api_post_cards(array $posts): array
{
    preload_posts_badges($posts);
    return array_map('api_post_card', $posts);
}

function api_comment_payload(array $comment, array $likedIds = []): array
{
    $user = [
        'id' => (int) $comment['user_id'],
        'username' => $comment['username'] ?? '',
        'avatar' => $comment['avatar'] ?? '',
        'show_official_badge' => $comment['show_official_badge'] ?? 1,
        'display_cert_id' => (int) ($comment['display_cert_id'] ?? 0),
        'exp' => $comment['exp'] ?? 0,
        'vip_type' => $comment['vip_type'] ?? 'none',
        'vip_expires_at' => $comment['vip_expires_at'] ?? null,
    ];
    $levelInfo = level_progress($user);
    $member = membership_info($user);
    return [
        'id' => (int) $comment['id'],
        'post_id' => (int) $comment['post_id'],
        'parent_id' => $comment['parent_id'] !== null ? (int) $comment['parent_id'] : null,
        'content' => $comment['content'],
        'is_pinned' => (int) ($comment['is_pinned'] ?? 0) === 1,
        'likes' => (int) ($comment['likes_count'] ?? 0),
        'liked' => isset($likedIds[(int) $comment['id']]),
        'created_at' => $comment['created_at'] ?? null,
        'reply_to_user_id' => !empty($comment['reply_to_user_id']) ? (int) $comment['reply_to_user_id'] : null,
        'reply_to_username' => $comment['reply_to_username'] ?? null,
        'user' => [
            'id' => $user['id'],
            'username' => $user['username'],
            'avatar_url' => absolute_url(avatar_url($user)),
            'level' => (int) $levelInfo['current']['level'],
            'level_name' => $levelInfo['current']['name'],
            'level_color' => $levelInfo['current']['color'],
            'badges' => api_badges_for($user['id']),
            'display_badge_id' => (int) ($user['display_cert_id'] ?? 0),
            'vip_type' => $member['type'],
            'vip_label' => $member['label'],
            'vip_active' => $member['active'],
            'vip_color' => $member['color'],
            'vip_name_color' => $member['name_color'],
        ],
    ];
}

function api_home(): void
{
    $carousels = db_all('SELECT * FROM carousels WHERE enabled = 1 ORDER BY sort ASC, id ASC');
    $boards = db_all(
        "SELECT b.*, (SELECT COUNT(*) FROM posts p WHERE p.board_id = b.id AND p.status = 'published') AS post_count
         FROM boards b WHERE b.status = 'active' ORDER BY b.sort ASC, b.id ASC"
    );
    $pinned = db_all(post_select_sql() . " WHERE p.status = 'published' AND p.is_pinned = 1 ORDER BY p.updated_at DESC LIMIT 5");
    $latest = db_all(post_select_sql() . " WHERE p.status = 'published' ORDER BY p.created_at DESC LIMIT 10");
    $hot = db_all(post_select_sql() . " WHERE p.status = 'published' AND p.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
        ORDER BY (p.views + p.likes_count * 8 + p.comments_count * 12) DESC, p.created_at DESC LIMIT 8");
    $featured = db_all(post_select_sql() . " WHERE p.status = 'published' AND p.is_featured = 1 ORDER BY p.updated_at DESC LIMIT 5");
    $random = db_all(post_select_sql() . " WHERE p.status = 'published' ORDER BY RAND() LIMIT 5");
    $online = db_all(
        'SELECT id, username, avatar, exp, level, last_active_at FROM users
         WHERE status = "active" AND last_active_at >= DATE_SUB(NOW(), INTERVAL ? MINUTE)
         ORDER BY last_active_at DESC LIMIT 16',
        [setting_int('online_minutes', 15)]
    );
    $announcements = db_all(
        "SELECT id, title, content, display_mode, created_at FROM announcements
         WHERE enabled = 1 AND (starts_at IS NULL OR starts_at <= NOW()) AND (ends_at IS NULL OR ends_at >= NOW())
         ORDER BY sort ASC, id ASC"
    );
    $stats = site_stats();
    api_response([
        'ok' => true,
        'carousels' => array_map(fn ($item) => [
            'id' => (int) $item['id'],
            'title' => $item['title'],
            'subtitle' => $item['subtitle'],
            'image_url' => api_media_url($item['image']),
            'link' => $item['link'],
        ], $carousels),
        'boards' => array_map('api_board_payload', $boards),
        'pinned' => api_post_cards($pinned),
        'latest' => api_post_cards($latest),
        'hot' => api_post_cards($hot),
        'featured' => api_post_cards($featured),
        'random' => api_post_cards($random),
        'online' => array_map(fn ($item) => [
            'id' => (int) $item['id'],
            'username' => $item['username'],
            'avatar_url' => absolute_url(avatar_url($item)),
            'level' => (int) $item['level'],
        ], $online),
        'announcements' => array_map(fn ($item) => [
            'id' => (int) $item['id'],
            'title' => $item['title'],
            'content' => $item['content'],
            'display_mode' => $item['display_mode'],
        ], $announcements),
        'stats' => $stats,
    ]);
}

function api_board_payload(array $board): array
{
    return [
        'id' => (int) $board['id'],
        'name' => $board['name'],
        'slug' => $board['slug'],
        'description' => $board['description'],
        'icon' => $board['icon'],
        'color' => $board['color'],
        'post_count' => (int) ($board['post_count'] ?? 0),
    ];
}

function api_posts(): void
{
    $boardId = (int) api_input('board', 0);
    $q = trim((string) api_input('q', ''));
    $sort = (string) api_input('sort', 'latest');
    $page = max(1, (int) api_input('page', 1));
    $per = min(30, max(6, (int) api_input('per', 15)));
    if (!in_array($sort, ['latest', 'hot', 'featured', 'random'], true)) {
        $sort = 'latest';
    }
    $where = "p.status = 'published'";
    $params = [];
    if ($boardId > 0) {
        $where .= ' AND p.board_id = ?';
        $params[] = $boardId;
    }
    if ($q !== '') {
        $where .= ' AND (p.title LIKE ? OR p.content_text LIKE ?)';
        $params[] = like_escape($q);
        $params[] = like_escape($q);
    }
    if ($sort === 'featured') {
        $where .= ' AND p.is_featured = 1';
    }
    $order = $sort === 'hot'
        ? '(p.views + p.likes_count * 8 + p.comments_count * 12 + p.favorites_count * 6) DESC, p.created_at DESC'
        : ($sort === 'random' ? 'RAND()' : 'p.is_pinned DESC, p.created_at DESC');
    $total = (int) db_value("SELECT COUNT(*) FROM posts p WHERE {$where}", $params, 0);
    $offset = ($page - 1) * $per;
    $posts = db_all(post_select_sql() . " WHERE {$where} ORDER BY {$order} LIMIT {$per} OFFSET {$offset}", $params);
    api_response([
        'ok' => true,
        'items' => api_post_cards($posts),
        'total' => $total,
        'page' => $page,
        'per' => $per,
        'pages' => max(1, (int) ceil($total / $per)),
        'sort' => $sort,
        'q' => $q,
    ]);
}

function api_post_detail(): void
{
    $id = (int) api_input('id', 0);
    $post = post_by_id($id, true);
    if (!$post) {
        api_fail('帖子不存在。', 404);
    }
    $viewer = api_current_user();
    $canSeeDraft = $viewer && ((int) $post['user_id'] === (int) $viewer['id'] || is_admin($viewer));
    if ($post['status'] === 'deleted' || ($post['status'] !== 'published' && !$canSeeDraft)) {
        api_fail('帖子不存在。', 404);
    }
    db_exec('UPDATE posts SET views = views + 1 WHERE id = ?', [$id]);
    $post['views'] = (int) $post['views'] + 1;
    $user = $viewer;
    $liked = false;
    $favorited = false;
    if ($user) {
        $liked = db_value('SELECT COUNT(*) FROM post_likes WHERE post_id = ? AND user_id = ?', [$id, (int) $user['id']], 0) > 0;
        $favorited = db_value('SELECT COUNT(*) FROM post_favorites WHERE post_id = ? AND user_id = ?', [$id, (int) $user['id']], 0) > 0;
    }
    $commentsRaw = db_all(
        "SELECT c.*, u.username, u.avatar, u.level, u.exp, u.show_official_badge, u.display_cert_id, u.vip_type, u.vip_expires_at, ru.username AS reply_to_username
         FROM comments c JOIN users u ON u.id = c.user_id
         LEFT JOIN users ru ON ru.id = c.reply_to_user_id
         WHERE c.post_id = ? AND c.status = 'published'
         ORDER BY c.is_pinned DESC, c.created_at ASC",
        [$id]
    );
    preload_badges(array_map(fn ($item) => (int) $item['user_id'], $commentsRaw));
    $likedIds = [];
    if ($user && $commentsRaw !== []) {
        $commentIds = array_map(fn ($item) => (int) $item['id'], $commentsRaw);
        $ph = implode(',', array_fill(0, count($commentIds), '?'));
        foreach (db_all("SELECT comment_id FROM comment_likes WHERE user_id = ? AND comment_id IN ({$ph})", array_merge([(int) $user['id']], $commentIds)) as $row) {
            $likedIds[(int) $row['comment_id']] = true;
        }
        $authorLikedIds = [];
        foreach (db_all("SELECT comment_id FROM comment_likes WHERE user_id = ? AND comment_id IN ({$ph})", array_merge([(int) $post['user_id']], $commentIds)) as $row) {
            $authorLikedIds[(int) $row['comment_id']] = true;
        }
    }
    $threads = [];
    $replies = [];
    foreach ($commentsRaw as $comment) {
        $item = api_comment_payload($comment, $likedIds);
        $item['author_liked'] = isset($authorLikedIds[(int) $comment['id']]);
        if (empty($comment['parent_id'])) {
            $item['replies'] = [];
            $threads[(int) $comment['id']] = $item;
        } else {
            $replies[(int) $comment['parent_id']][] = $item;
        }
    }
    foreach ($replies as $parentId => $items) {
        if (isset($threads[$parentId])) {
            $threads[$parentId]['replies'] = $items;
        }
    }
    $related = db_all(post_select_sql() . " WHERE p.status = 'published' AND p.board_id = ? AND p.id <> ? ORDER BY p.created_at DESC LIMIT 5", [(int) $post['board_id'], $id]);
    $rewardTotal = (int) db_value('SELECT COALESCE(SUM(amount), 0) FROM post_rewards WHERE post_id = ?', [$id], 0);
    $card = api_post_card($post);
    $card['content_html'] = $post['content'];
    $card['content_text'] = $post['content_text'] ?? '';
    $card['author'] = api_author_from_post($post);
    $card['liked'] = $liked;
    $card['favorited'] = $favorited;
    $card['reward_total'] = $rewardTotal;
    $card['comments_count'] = (int) $post['comments_count'];
    $card['comments'] = array_values($threads);
    $card['related'] = api_post_cards($related);
    $card['can_pin'] = $user && ((int) $post['user_id'] === (int) $user['id'] || is_admin($user) || can_moderate_board((int) $post['board_id'], $user));
    $card['can_moderate'] = $card['can_pin'];
    $card['can_edit'] = $user && can_edit_post($post, $user);
    $card['can_feature'] = $user && (is_admin($user) || is_official_user((int) $user['id']));
    api_response(['ok' => true, 'post' => $card]);
}

function api_auth_reset_send(): void
{
    api_require_post();
    $email = mb_strtolower(trim((string) api_input('email', '')));
    if (!valid_email($email)) api_fail('请输入绑定邮箱。', 422);
    $user = db_one('SELECT * FROM users WHERE email = ? LIMIT 1', [$email]);
    if (!$user) api_fail('该邮箱没有绑定账号。', 404);
    [$ok, $message] = send_email_code($user, 'reset');
    if (!$ok) api_fail($message, 429);
    api_response(['ok' => true, 'message' => $message]);
}

function api_auth_reset(): void
{
    api_require_post();
    $email = mb_strtolower(trim((string) api_input('email', '')));
    $code = preg_replace('/\D+/', '', (string) api_input('code', '')) ?? '';
    $password = (string) api_input('password', '');
    if (mb_strlen($password) < 8 || mb_strlen($password) > 72) api_fail('密码长度需为 8-72 位。', 422);
    $user = db_one('SELECT * FROM users WHERE email = ? LIMIT 1', [$email]);
    if (!$user) api_fail('账号不存在。', 404);
    [$ok, $message] = verify_email_code((int) $user['id'], 'reset', $code);
    if (!$ok) api_fail($message, 422);
    db_exec('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($password, PASSWORD_BCRYPT), (int) $user['id']]);
    api_response(['ok' => true, 'message' => '密码已重置，请使用新密码登录。']);
}

function api_login(): void
{
    api_require_post();
    $login = trim((string) api_input('login', ''));
    $password = (string) api_input('password', '');
    $user = find_user_by_login($login);
    if (!$user || !password_verify($password, $user['password_hash'])) {
        api_fail('账号或密码不正确。', 401);
    }
    // 封禁账号仍可登录查看与申诉，但互动接口会被 api_require_not_banned 拦截。
    db_exec('UPDATE users SET last_active_at = NOW() WHERE id = ?', [(int) $user['id']]);
    $token = api_issue_token((int) $user['id'], (string) api_input('device', 'Android'));
    audit_log('auth', 'login', 'App 登录：' . $user['username'], 'user', (int) $user['id'], (int) $user['id']);
    api_response(['ok' => true, 'token' => $token, 'user' => api_user_payload($user, true, true)]);
}

function api_register(): void
{
    api_require_post();
    $agree = (string) api_input('agree_terms', '');
    if (!in_array($agree, ['1', 'true', 'on', 'yes'], true)) {
        api_fail('请先阅读并同意用户协议、隐私政策与免责声明。', 422);
    }
    [$ok, $message, $user] = register_user(
        (string) api_input('username', ''),
        (string) api_input('email', ''),
        (string) api_input('password', ''),
        (string) api_input('password_confirm', ''),
        (string) api_input('invite_code', '')
    );
    if (!$ok || !$user) {
        api_fail($message, 422);
    }
    $token = api_issue_token((int) $user['id'], (string) api_input('device', 'Android'));
    audit_log('auth', 'register', 'App 注册账号：' . $user['username'], 'user', (int) $user['id'], (int) $user['id']);
    api_response(['ok' => true, 'token' => $token, 'message' => $message, 'user' => api_user_payload($user, true, true)]);
}

function api_logout(): void
{
    api_require_post();
    $raw = api_bearer_token();
    if ($raw !== null) {
        db_exec('DELETE FROM app_tokens WHERE token_hash = ?', [hash('sha256', $raw)]);
    }
    api_response(['ok' => true]);
}

function api_me(): void
{
    $user = api_require_user();
    $user['invite_code'] = ensure_user_invite_code($user);
    $stats = [
        'posts' => (int) db_value("SELECT COUNT(*) FROM posts WHERE user_id = ? AND status = 'published'", [(int) $user['id']], 0),
        'comments' => (int) db_value("SELECT COUNT(*) FROM comments WHERE user_id = ? AND status = 'published'", [(int) $user['id']], 0),
        'favorites' => (int) db_value("SELECT COUNT(*) FROM post_favorites pf JOIN posts p ON p.id = pf.post_id WHERE pf.user_id = ? AND p.status = 'published'", [(int) $user['id']], 0),
        'likes' => (int) db_value('SELECT COALESCE(SUM(likes_count), 0) FROM posts WHERE user_id = ? AND status = "published"', [(int) $user['id']], 0),
    ];
    $posts = db_all(post_select_sql() . " WHERE p.status = 'published' AND p.user_id = ? ORDER BY p.created_at DESC LIMIT 6", [(int) $user['id']]);
    $rewards = db_all('SELECT streak_days, exp, coins FROM checkin_rewards ORDER BY streak_days ASC');
    $checkinHistory = db_all('SELECT checkin_date, streak, exp, coins FROM checkins WHERE user_id = ? ORDER BY checkin_date DESC LIMIT 45', [(int) $user['id']]);
    api_response([
        'ok' => true,
        'user' => api_user_payload($user, true, true),
        'stats' => $stats,
        'recent_posts' => api_post_cards($posts),
        'checked_in_today' => ($user['last_checkin_date'] ?? '') === date('Y-m-d'),
        'checkin_rewards' => $rewards,
        'checkin_history' => array_map(fn ($item) => [
            'date' => $item['checkin_date'],
            'streak' => (int) $item['streak'],
            'exp' => (int) $item['exp'],
            'coins' => (int) $item['coins'],
        ], $checkinHistory),
        'certifications' => api_badges_for((int) $user['id']),
        'pending_applications' => (int) db_value("SELECT COUNT(*) FROM verify_applications WHERE user_id = ? AND status = 'pending'", [(int) $user['id']], 0),
        'unread_notifications' => notification_count((int) $user['id']),
        'unread_messages' => unread_message_count((int) $user['id']),
        'profile_likes' => profile_likes_total((int) $user['id']),
        'restriction' => user_restriction($user),
        'can_interact' => can_interact($user),
        'pending_appeal' => (int) db_value("SELECT COUNT(*) FROM appeals WHERE user_id = ? AND status = 'pending'", [(int) $user['id']], 0) > 0,
        'open_reports' => (int) db_value("SELECT COUNT(*) FROM reports WHERE reporter_id = ? AND status IN ('pending','human_pending','ai_rejected')", [(int) $user['id']], 0),
    ]);
}

function api_checkin(): void
{
    api_require_post();
    $user = api_require_not_banned('checkin');
    [$ok, $message, $data] = apply_checkin($user);
    if (!$ok) {
        api_fail($message, 409);
    }
    $fresh = db_one('SELECT * FROM users WHERE id = ?', [(int) $user['id']]);
    api_response([
        'ok' => true,
        'message' => $message,
        'reward' => [
            'streak_days' => (int) ($data['streak'] ?? 0),
            'exp' => (int) ($data['exp'] ?? 0),
            'coins' => (int) ($data['coins'] ?? 0),
        ],
        'user' => api_user_payload($fresh, true, true),
    ]);
}

function api_post_like(): void
{
    api_require_post();
    $user = api_require_not_banned('like');
    $postId = (int) api_input('post_id', 0);
    $post = post_by_id($postId);
    if (!$post || $post['status'] !== 'published') {
        api_fail('帖子不存在。', 404);
    }
    $exists = db_value('SELECT COUNT(*) FROM post_likes WHERE post_id = ? AND user_id = ?', [$postId, (int) $user['id']], 0) > 0;
    if ($exists) {
        db_exec('DELETE FROM post_likes WHERE post_id = ? AND user_id = ?', [$postId, (int) $user['id']]);
    } else {
        db_exec('INSERT IGNORE INTO post_likes (post_id, user_id) VALUES (?, ?)', [$postId, (int) $user['id']]);
        audit_log('post', 'like', '点赞帖子《' . text_excerpt((string) $post['title'], 50) . '》', 'post', $postId, (int) $user['id']);
    }
    sync_post_counters($postId);
    api_response(['ok' => true, 'liked' => !$exists, 'count' => (int) db_value('SELECT likes_count FROM posts WHERE id = ?', [$postId], 0)]);
}

function api_post_favorite(): void
{
    api_require_post();
    $user = api_require_not_banned('favorite');
    $postId = (int) api_input('post_id', 0);
    $post = post_by_id($postId);
    if (!$post || $post['status'] !== 'published') {
        api_fail('帖子不存在。', 404);
    }
    $exists = db_value('SELECT COUNT(*) FROM post_favorites WHERE post_id = ? AND user_id = ?', [$postId, (int) $user['id']], 0) > 0;
    if ($exists) {
        db_exec('DELETE FROM post_favorites WHERE post_id = ? AND user_id = ?', [$postId, (int) $user['id']]);
    } else {
        db_exec('INSERT IGNORE INTO post_favorites (post_id, user_id) VALUES (?, ?)', [$postId, (int) $user['id']]);
        audit_log('post', 'favorite', '收藏帖子《' . text_excerpt((string) $post['title'], 50) . '》', 'post', $postId, (int) $user['id']);
    }
    sync_post_counters($postId);
    api_response(['ok' => true, 'favorited' => !$exists, 'count' => (int) db_value('SELECT favorites_count FROM posts WHERE id = ?', [$postId], 0)]);
}

function api_comment_create(): void
{
    api_require_post();
    $user = api_require_not_banned('comment');
    if (setting_bool('email_verify_required') && empty($user['email_verified_at'])) {
        api_fail('请先在网站完成邮箱验证。', 403);
    }
    $postId = (int) api_input('post_id', 0);
    $post = post_by_id($postId);
    if (!$post) {
        api_fail('帖子不存在。', 404);
    }
    $content = comment_text((string) api_input('content', ''));
    if ($content === '' || mb_strlen($content) > 1000) {
        api_fail('评论长度需为 1-1000 个字符。', 422);
    }
    $parentId = null;
    $replyToUserId = null;
    $parentInput = (int) api_input('parent_id', 0);
    if ($parentInput > 0) {
        $parent = comment_by_id($parentInput);
        if (!$parent || (int) $parent['post_id'] !== $postId || $parent['status'] !== 'published') {
            api_fail('回复的评论不存在。', 404);
        }
        $parentId = !empty($parent['parent_id']) ? (int) $parent['parent_id'] : (int) $parent['id'];
        $replyToUserId = (int) $parent['user_id'];
    }
    $commentId = db_insert(
        'INSERT INTO comments (post_id, user_id, parent_id, reply_to_user_id, content) VALUES (?, ?, ?, ?, ?)',
        [$postId, (int) $user['id'], $parentId, $replyToUserId, $content]
    );
    sync_post_counters($postId);
    $comment = comment_by_id($commentId) ?? [];
    notify_new_comment($post, $comment, $user);
    ai_reply_to_comment((int) $commentId);
    audit_log('comment', 'create', '评论帖子《' . text_excerpt((string) $post['title'], 50) . '》：' . text_excerpt($content, 60), 'comment', (int) $commentId, (int) $user['id']);
    $fresh = db_one(
        'SELECT c.*, u.username, u.avatar, u.level, u.exp, u.show_official_badge, u.display_cert_id, u.vip_type, u.vip_expires_at, ru.username AS reply_to_username
         FROM comments c JOIN users u ON u.id = c.user_id LEFT JOIN users ru ON ru.id = c.reply_to_user_id
         WHERE c.id = ?',
        [$commentId]
    );
    preload_badges([(int) $user['id']]);
    api_response([
        'ok' => true,
        'comment' => api_comment_payload($fresh, []),
        'comments_count' => (int) db_value('SELECT comments_count FROM posts WHERE id = ?', [$postId], 0),
    ]);
}

function api_comment_like(): void
{
    api_require_post();
    $user = api_require_not_banned('like');
    $commentId = (int) api_input('comment_id', 0);
    $comment = comment_by_id($commentId);
    if (!$comment || $comment['status'] !== 'published') {
        api_fail('评论不存在。', 404);
    }
    $exists = db_value('SELECT COUNT(*) FROM comment_likes WHERE comment_id = ? AND user_id = ?', [$commentId, (int) $user['id']], 0) > 0;
    if ($exists) {
        db_exec('DELETE FROM comment_likes WHERE comment_id = ? AND user_id = ?', [$commentId, (int) $user['id']]);
    } else {
        db_exec('INSERT IGNORE INTO comment_likes (comment_id, user_id) VALUES (?, ?)', [$commentId, (int) $user['id']]);
    }
    $count = (int) db_value('SELECT COUNT(*) FROM comment_likes WHERE comment_id = ?', [$commentId], 0);
    db_exec('UPDATE comments SET likes_count = ? WHERE id = ?', [$count, $commentId]);
    api_response(['ok' => true, 'liked' => !$exists, 'count' => $count]);
}

function api_post_create(): void
{
    api_require_post();
    $user = api_require_not_banned('post');
    if (setting_bool('email_verify_required') && empty($user['email_verified_at'])) {
        api_fail('请先在网站完成邮箱验证。', 403);
    }
    $title = trim((string) api_input('title', ''));
    $boardId = (int) api_input('board_id', 0);
    $content = trim((string) api_input('content', ''));
    $rawContentHtml = trim((string) api_input('content_html', ''));
    $board = board_by_id($boardId);
    if (!$board || $board['status'] !== 'active') {
        api_fail('请选择有效的板块。', 422);
    }
    if (mb_strlen($title) < 2 || mb_strlen($title) > 120) {
        api_fail('标题长度需为 2-120 个字符。', 422);
    }
    $html = $rawContentHtml !== ''
        ? sanitize_html($rawContentHtml)
        : '<p>' . nl2br(e($content)) . '</p>';
    $plain = plain_text_from_html($html);
    if (($plain === '' && !html_has_media($html)) || mb_strlen($plain) > 50000) {
        api_fail('正文不能为空，且不能超过 50000 个字符。', 422);
    }
    $linkCheck = check_link_policy($user, $title, $html);
    if (!$linkCheck['ok']) {
        api_fail($linkCheck['message'], 422);
    }
    $cover = trim((string) api_input('cover', ''));
    if ($cover !== '' && !safe_content_url($cover, true)) {
        $cover = '';
    }
    $postId = db_insert(
        'INSERT INTO posts (board_id, user_id, title, content, content_text, cover, status) VALUES (?, ?, ?, ?, ?, ?, "published")',
        [$boardId, (int) $user['id'], $title, $html, $plain, $cover]
    );
    notify_mentions($html, $user, $title, url('post', ['id' => $postId]));
    audit_log('post', 'create', 'App 发布帖子《' . text_excerpt($title, 60) . '》', 'post', (int) $postId, (int) $user['id']);
    if ($linkCheck['needs_review']) {
        flag_post_manual_review((int) $postId, '内容包含外部链接，按链接策略转人工审核。');
        $aiResult = ['status' => 'pending', 'reason' => '内容包含外部链接，等待人工复核。'];
    } else {
        $aiResult = ai_review_post((int) $postId);
    }
    seo_submit_post((int) $postId);
    $created = db_one('SELECT status, ai_status, ai_reason FROM posts WHERE id = ?', [$postId]);
    api_response([
        'ok' => true,
        'post_id' => $postId,
        'status' => $created['status'] ?? 'published',
        'ai_status' => $created['ai_status'] ?? 'none',
        'ai_reason' => $created['ai_reason'] ?? '',
        'needs_manual_review' => $linkCheck['needs_review'],
        'message' => ($aiResult['status'] ?? '') === 'rejected'
            ? '文章未通过 AI 审核，请重新编辑。'
            : ($linkCheck['needs_review'] ? $linkCheck['message'] : ''),
    ]);
}

function api_post_update(): void
{
    api_require_post();
    $user = api_require_not_banned('post');
    $id = (int) api_input('id', 0);
    $post = post_by_id($id, true);
    if (!$post) {
        api_fail('帖子不存在。', 404);
    }
    if (!can_edit_post($post, $user)) {
        api_fail('你没有权限编辑这篇帖子。', 403);
    }
    $title = trim((string) api_input('title', ''));
    $boardId = (int) api_input('board_id', $post['board_id']);
    $content = trim((string) api_input('content', ''));
    $rawContentHtml = trim((string) api_input('content_html', ''));
    $board = board_by_id($boardId);
    if (!$board || $board['status'] !== 'active') {
        api_fail('请选择有效的板块。', 422);
    }
    if (mb_strlen($title) < 2 || mb_strlen($title) > 120) {
        api_fail('标题长度需为 2-120 个字符。', 422);
    }
    $html = $rawContentHtml !== ''
        ? sanitize_html($rawContentHtml)
        : '<p>' . nl2br(e($content)) . '</p>';
    $plain = plain_text_from_html($html);
    if (($plain === '' && !html_has_media($html)) || mb_strlen($plain) > 50000) {
        api_fail('正文不能为空，且不能超过 50000 个字符。', 422);
    }
    $linkCheck = check_link_policy($user, $title, $html);
    if (!$linkCheck['ok']) {
        api_fail($linkCheck['message'], 422);
    }
    $cover = $post['cover'] ?? '';
    if (array_key_exists('cover', $_POST) || array_key_exists('cover', $_GET)) {
        $cover = trim((string) api_input('cover', ''));
        if ($cover !== '' && !safe_content_url($cover, true)) {
            $cover = '';
        }
    }
    db_exec(
        'UPDATE posts SET board_id = ?, title = ?, content = ?, content_text = ?, cover = ?, updated_at = NOW() WHERE id = ?',
        [$boardId, $title, $html, $plain, $cover, $id]
    );
    audit_log('post', 'update', 'App 编辑帖子《' . text_excerpt($title, 60) . '》', 'post', $id, (int) $user['id']);
    if ($linkCheck['needs_review']) {
        flag_post_manual_review((int) $id, '内容包含外部链接，按链接策略转人工审核。');
        $aiResult = ['status' => 'pending', 'reason' => '内容包含外部链接，等待人工复核。'];
    } else {
        db_exec('UPDATE posts SET needs_manual_review = 0 WHERE id = ?', [$id]);
        $aiResult = ai_review_post($id);
    }
    seo_submit_post($id);
    $updated = db_one('SELECT status, ai_status, ai_reason FROM posts WHERE id = ?', [$id]);
    api_response([
        'ok' => true,
        'post_id' => $id,
        'status' => $updated['status'] ?? 'published',
        'ai_status' => $updated['ai_status'] ?? 'none',
        'ai_reason' => $updated['ai_reason'] ?? '',
        'needs_manual_review' => $linkCheck['needs_review'],
        'message' => ($aiResult['status'] ?? '') === 'rejected' ? '文章未通过 AI 审核，请重新编辑。' : '帖子已更新。',
    ]);
}

function api_post_delete(): void
{
    api_require_post();
    $user = api_require_user();
    $id = (int) api_input('id', 0);
    $post = post_by_id($id, true);
    if (!$post) {
        api_fail('帖子不存在。', 404);
    }
    if (!can_edit_post($post, $user)) {
        api_fail('你没有权限删除这篇帖子。', 403);
    }
    db_exec('UPDATE posts SET status = "deleted" WHERE id = ?', [$id]);
    audit_log('post', 'delete', 'App 删除帖子《' . text_excerpt((string) $post['title'], 60) . '》', 'post', $id, (int) $user['id']);
    api_response(['ok' => true, 'message' => '帖子已删除。']);
}

function api_post_feature(): void
{
    api_require_post();
    $user = api_require_user();
    if (!is_admin($user) && !is_official_user((int) $user['id'])) {
        api_fail('只有官方认证账号可以设置精选帖子。', 403);
    }
    $postId = (int) api_input('post_id', 0);
    $post = post_by_id($postId);
    if (!$post) {
        api_fail('帖子不存在。', 404);
    }
    $newValue = (int) $post['is_featured'] === 1 ? 0 : 1;
    db_exec('UPDATE posts SET is_featured = ?, featured_by = ? WHERE id = ?', [$newValue, $newValue ? (int) $user['id'] : null, $postId]);
    api_response(['ok' => true, 'featured' => $newValue === 1]);
}

function api_comment_pin(): void
{
    api_require_post();
    $user = api_require_user();
    $commentId = (int) api_input('comment_id', 0);
    $comment = comment_by_id($commentId);
    if (!$comment || $comment['status'] !== 'published') {
        api_fail('评论不存在。', 404);
    }
    $post = post_by_id((int) $comment['post_id'], true);
    if (!$post) {
        api_fail('帖子不存在。', 404);
    }
    if ((int) $post['user_id'] !== (int) $user['id'] && !is_admin($user) && !can_moderate_board((int) $post['board_id'], $user)) {
        api_fail('只有帖主或板块管理员可以置顶评论。', 403);
    }
    $pinned = (int) $comment['is_pinned'] === 1;
    db_exec('UPDATE comments SET is_pinned = 0 WHERE post_id = ?', [(int) $post['id']]);
    if (!$pinned) {
        db_exec('UPDATE comments SET is_pinned = 1 WHERE id = ?', [$commentId]);
    }
    api_response(['ok' => true, 'pinned' => !$pinned]);
}

function api_comment_delete(): void
{
    api_require_post();
    $user = api_require_user();
    $commentId = (int) api_input('comment_id', 0);
    $comment = comment_by_id($commentId);
    if (!$comment) {
        api_fail('评论不存在。', 404);
    }
    $post = post_by_id((int) $comment['post_id'], true);
    if (!$post) {
        api_fail('帖子不存在。', 404);
    }
    $allowed = is_admin($user)
        || (int) $comment['user_id'] === (int) $user['id']
        || (int) $post['user_id'] === (int) $user['id']
        || can_moderate_board((int) $post['board_id'], $user);
    if (!$allowed) {
        api_fail('你没有权限删除这条评论。', 403);
    }
    db_exec('UPDATE comments SET status = "deleted" WHERE id = ? OR parent_id = ?', [$commentId, $commentId]);
    sync_post_counters((int) $post['id']);
    audit_log('comment', 'delete', 'App 删除评论 #' . $commentId, 'comment', $commentId, (int) $user['id']);
    api_response(['ok' => true]);
}

function api_upload_image(): void
{
    api_require_post();
    $user = api_require_not_banned('upload');
    if (!can_upload_posts($user)) {
        api_fail('你的账号暂时没有上传图片的权限。', 403);
    }
    try {
        $path = upload_image($_FILES['image'] ?? [], 'post');
    } catch (RuntimeException $error) {
        api_fail($error->getMessage(), 422);
    }
    api_response(['ok' => true, 'url' => absolute_url(media_url($path)), 'path' => media_url($path)]);
}

function api_online(): void
{
    $users = db_all(
        'SELECT id, username, avatar, bio, exp, level, last_active_at FROM users
         WHERE status = "active" AND last_active_at >= DATE_SUB(NOW(), INTERVAL ? MINUTE)
         ORDER BY last_active_at DESC LIMIT 100',
        [setting_int('online_minutes', 15)]
    );
    preload_badges(array_map(fn ($user) => (int) $user['id'], $users));
    api_response([
        'ok' => true,
        'items' => array_map(fn ($user) => api_user_payload($user), $users),
        'online_minutes' => setting_int('online_minutes', 15),
    ]);
}

function api_about(): void
{
    $links = db_all('SELECT * FROM friend_links WHERE enabled = 1 ORDER BY sort ASC, id ASC');
    api_response([
        'ok' => true,
        'site_name' => setting('site_name', 'lxlovo'),
        'about_content' => setting('about_content', ''),
        'stats' => site_stats(),
        'online' => array_map(fn ($user) => api_user_payload($user), online_users(12)),
        'links' => array_map(fn ($link) => [
            'id' => (int) $link['id'],
            'name' => $link['name'],
            'url' => $link['url'],
            'description' => $link['description'],
            'tag' => $link['tag'],
        ], $links),
    ]);
}

function api_legal(): void
{
    api_response([
        'ok' => true,
        'privacy' => setting('privacy_content', ''),
        'terms' => setting('terms_content', ''),
        'disclaimer' => setting('disclaimer_content', ''),
        'updated_at' => setting('legal_updated_at', ''),
        'legal_version' => setting('legal_version', ''),
        'moderation' => [
            'ai_review' => ai_enabled(),
            'report_ai_review' => setting_bool('report_ai_enabled', true),
            'link_policy' => link_policy_mode(),
            'appeal_url' => absolute_url(url('settings')) . '#appeal',
            'report_url' => absolute_url(url('report')),
        ],
    ]);
}

function api_favorites(): void
{
    $user = api_require_user();
    $page = max(1, (int) api_input('page', 1));
    $per = 15;
    $offset = ($page - 1) * $per;
    $total = (int) db_value("SELECT COUNT(*) FROM post_favorites pf JOIN posts p ON p.id = pf.post_id WHERE pf.user_id = ? AND p.status = 'published'", [(int) $user['id']], 0);
    $posts = db_all(
        post_select_sql() . ' JOIN post_favorites pf ON pf.post_id = p.id
         WHERE pf.user_id = ? AND p.status = "published"
         ORDER BY pf.created_at DESC LIMIT ' . $per . ' OFFSET ' . $offset,
        [(int) $user['id']]
    );
    api_response([
        'ok' => true,
        'items' => api_post_cards($posts),
        'total' => $total,
        'page' => $page,
        'pages' => max(1, (int) ceil($total / $per)),
    ]);
}

function api_my_posts(): void
{
    $user = api_require_user();
    $page = max(1, (int) api_input('page', 1));
    $per = 15;
    $offset = ($page - 1) * $per;
    $total = (int) db_value('SELECT COUNT(*) FROM posts WHERE user_id = ? AND status <> "deleted"', [(int) $user['id']], 0);
    $posts = db_all(
        post_select_sql() . ' WHERE p.user_id = ? AND p.status <> "deleted" ORDER BY p.created_at DESC LIMIT ' . $per . ' OFFSET ' . $offset,
        [(int) $user['id']]
    );
    api_response([
        'ok' => true,
        'items' => api_post_cards($posts),
        'total' => $total,
        'page' => $page,
        'pages' => max(1, (int) ceil($total / $per)),
    ]);
}

function api_notifications(): void
{
    $user = api_require_user();
    $page = max(1, (int) api_input('page', 1));
    $per = min(50, max(10, (int) api_input('per', 20)));
    $offset = ($page - 1) * $per;
    $total = (int) db_value('SELECT COUNT(*) FROM notifications WHERE user_id = ?', [(int) $user['id']], 0);
    $items = db_all(
        'SELECT n.*, u.username AS actor_name, u.avatar AS actor_avatar
         FROM notifications n LEFT JOIN users u ON u.id = n.actor_id
         WHERE n.user_id = ? ORDER BY n.created_at DESC LIMIT ' . $per . ' OFFSET ' . $offset,
        [(int) $user['id']]
    );
    api_response([
        'ok' => true,
        'items' => array_map(fn ($item) => [
            'id' => (int) $item['id'],
            'type' => $item['type'],
            'title' => $item['title'] ?? '',
            'content' => $item['content'] ?? '',
            'message' => $item['message'],
            'link' => $item['link'],
            'post_id' => preg_match('/[?&]id=(\d+)/', (string) $item['link'], $m) ? (int) $m[1] : null,
            'comment_id' => preg_match('/#comment-(\d+)/', (string) $item['link'], $mc) ? (int) $mc[1] : null,
            'is_read' => (int) $item['is_read'] === 1,
            'created_at' => $item['created_at'],
            'actor_name' => $item['actor_name'],
            'actor_avatar_url' => $item['actor_avatar'] ? absolute_url(media_url($item['actor_avatar'])) : '',
        ], $items),
        'total' => $total,
        'unread' => notification_count((int) $user['id']),
        'page' => $page,
    ]);
}

function api_notifications_read(): void
{
    api_require_post();
    $user = api_require_user();
    mark_all_notifications_read((int) $user['id']);
    api_response(['ok' => true, 'unread' => 0]);
}

function api_messages_conversations(): void
{
    $user = api_require_user();
    $uid = (int) $user['id'];
    $rows = db_all(
        'SELECT m.*, u.id AS other_id, u.username, u.avatar, u.last_active_at
         FROM messages m
         JOIN users u ON u.id = CASE WHEN m.sender_id = ? THEN m.receiver_id ELSE m.sender_id END
         WHERE m.sender_id = ? OR m.receiver_id = ?
         ORDER BY m.created_at DESC LIMIT 200',
        [$uid, $uid, $uid]
    );
    $conversations = [];
    foreach ($rows as $row) {
        $other = (int) $row['other_id'];
        if (!isset($conversations[$other])) {
            $conversations[$other] = $row;
        }
    }
    $unread = [];
    foreach (db_all('SELECT sender_id, COUNT(*) AS c FROM messages WHERE receiver_id = ? AND is_read = 0 GROUP BY sender_id', [$uid]) as $row) {
        $unread[(int) $row['sender_id']] = (int) $row['c'];
    }
    api_response([
        'ok' => true,
        'items' => array_map(fn ($row) => [
            'user' => [
                'id' => (int) $row['other_id'],
                'username' => $row['username'],
                'avatar_url' => absolute_url(avatar_url($row)),
                'online' => is_online($row),
            ],
            'last_message' => text_excerpt($row['content'], 60),
            'last_sender_id' => (int) $row['sender_id'],
            'last_time' => $row['created_at'],
            'unread' => $unread[(int) $row['other_id']] ?? 0,
        ], array_values($conversations)),
        'total_unread' => unread_message_count($uid),
    ]);
}

function api_upload_voice(): void
{
    api_require_post();
    $user = api_require_not_banned('upload');
    $file = $_FILES['audio'] ?? null;
    if (!$file || empty($file['tmp_name'])) api_fail('没有收到语音文件。', 422);
    if ((int) $file['size'] > 8 * 1024 * 1024) api_fail('语音文件不能超过 8MB。', 422);
    $ext = strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ['m4a', 'mp3', 'aac', 'ogg', 'wav', 'webm'], true)) api_fail('不支持的音频格式。', 422);
    $dir = LXL_ROOT . '/uploads/voice/' . date('Ym');
    if (!is_dir($dir)) @mkdir($dir, 0775, true);
    $name = date('YmdHis') . '-' . bin2hex(random_bytes(4)) . '.' . $ext;
    if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) api_fail('语音保存失败。', 500);
    $path = 'uploads/voice/' . date('Ym') . '/' . $name;
    api_response(['ok' => true, 'url' => absolute_url(media_url($path)), 'path' => media_url($path)]);
}

function api_messages_thread(): void
{
    $user = api_require_user();
    $uid = (int) $user['id'];
    $otherId = (int) api_input('user_id', 0);
    $other = db_one("SELECT id, username, avatar, last_active_at FROM users WHERE id = ? AND status = 'active'", [$otherId]);
    if (!$other) {
        api_fail('用户不存在。', 404);
    }
    $messages = db_all(
        'SELECT * FROM messages WHERE (sender_id = ? AND receiver_id = ?) OR (sender_id = ? AND receiver_id = ?)
         ORDER BY created_at ASC LIMIT 200',
        [$uid, $otherId, $otherId, $uid]
    );
    db_exec('UPDATE messages SET is_read = 1 WHERE sender_id = ? AND receiver_id = ? AND is_read = 0', [$otherId, $uid]);
    api_response([
        'ok' => true,
        'user' => [
            'id' => (int) $other['id'],
            'username' => $other['username'],
            'avatar_url' => absolute_url(avatar_url($other)),
            'online' => is_online($other),
        ],
        'items' => array_map('message_row_payload', $messages),
    ]);
}

function api_messages_send(): void
{
    api_require_post();
    $user = api_require_not_banned('message');
    $receiverId = (int) api_input('user_id', 0);
    $content = trim((string) api_input('content', ''));
    $type = (string) api_input('type', 'text');
    if (!in_array($type, ['text', 'image', 'voice', 'call'], true)) $type = 'text';
    $media = trim((string) api_input('media', ''));
    $duration = max(0, min(60, (int) api_input('duration', 0)));
    if ($type !== 'text' && $media === '') api_fail('媒体地址无效。', 422);
    $receiver = db_one("SELECT * FROM users WHERE id = ? AND status = 'active'", [$receiverId]);
    if (!$receiver) {
        api_fail('收信人不存在。', 404);
    }
    if ($receiverId === (int) $user['id']) {
        api_fail('不能给自己发私信。', 422);
    }
    if ($type === 'text' && ($content === '' || mb_strlen($content) > 1000)) {
        api_fail('私信长度需为 1-1000 个字符。', 422);
    }
    $id = db_insert('INSERT INTO messages (sender_id, receiver_id, content, type, media, duration) VALUES (?, ?, ?, ?, ?, ?)', [(int) $user['id'], $receiverId, $content, $type, $media, $duration]);
    notify_new_message($user, $receiverId, $content);
    $message = db_one('SELECT * FROM messages WHERE id = ?', [$id]);
    api_response([
        'ok' => true,
        'message' => message_row_payload($message),
    ]);
}

function api_user_detail(): void
{
    $id = (int) api_input('id', 0);
    $user = db_one('SELECT * FROM users WHERE id = ? AND status = "active"', [$id]);
    if (!$user) {
        api_fail('用户不存在。', 404);
    }
    $viewer = api_current_user();
    $canViewFavorites = can_view_favorites($id, $viewer);
    $stats = [
        'posts' => (int) db_value("SELECT COUNT(*) FROM posts WHERE user_id = ? AND status = 'published'", [$id], 0),
        'comments' => (int) db_value("SELECT COUNT(*) FROM comments WHERE user_id = ? AND status = 'published'", [$id], 0),
        'likes' => (int) db_value('SELECT COALESCE(SUM(likes_count), 0) FROM posts WHERE user_id = ? AND status = "published"', [$id], 0),
        'favorites' => $canViewFavorites
            ? (int) db_value("SELECT COUNT(*) FROM post_favorites pf JOIN posts p ON p.id = pf.post_id WHERE p.user_id = ? AND p.status = 'published'", [$id], 0)
            : null,
        'profile_likes' => profile_likes_total($id),
    ];
    $posts = db_all(post_select_sql() . " WHERE p.status = 'published' AND p.user_id = ? ORDER BY p.created_at DESC LIMIT 10", [$id]);
    $comments = db_all(
        "SELECT c.id, c.content, c.created_at, p.id AS post_id, p.title AS post_title
         FROM comments c JOIN posts p ON p.id = c.post_id
         WHERE c.user_id = ? AND c.status = 'published' AND p.status = 'published'
         ORDER BY c.created_at DESC LIMIT 10",
        [$id]
    );
    $payload = api_user_payload($user, false, true);
    $payload['is_following'] = $viewer ? is_following((int) $viewer['id'], $id) : false;
    $payload['can_view_following'] = can_view_follow_list($id, $viewer, 'following');
    $payload['can_view_followers'] = can_view_follow_list($id, $viewer, 'followers');
    $payload['can_view_favorites'] = $canViewFavorites;
    $payload['show_following'] = (int) ($user['show_following'] ?? 1);
    $payload['show_followers'] = (int) ($user['show_followers'] ?? 1);
    $payload['show_favorites'] = (int) ($user['show_favorites'] ?? 1);
    $payload['profile_likes_total'] = $stats['profile_likes'];
    $viewerId = (int) ($viewer['id'] ?? 0);
    $payload['can_like_profile'] = $viewer !== null
        && $viewerId !== $id
        && can_interact($viewer, 'like');
    $payload['profile_like'] = [
        'total_likes' => $stats['profile_likes'],
        'today_remaining' => $viewer !== null && $viewerId !== $id
            ? max(0, profile_like_daily_limit() - profile_like_count_today($viewerId, $id))
            : 0,
        'liked_count' => $viewer !== null ? profile_like_count_today($viewerId, $id) : 0,
        'daily_limit' => profile_like_daily_limit(),
    ];
    api_response([
        'ok' => true,
        'user' => $payload,
        'stats' => $stats,
        'posts' => api_post_cards($posts),
        'comments' => array_map(fn ($item) => [
            'id' => (int) $item['id'],
            'content' => $item['content'],
            'created_at' => $item['created_at'],
            'post_id' => (int) $item['post_id'],
            'post_title' => $item['post_title'],
        ], $comments),
    ]);
}

function api_membership_shop(): void
{
    $user = api_current_user();
    $tiers = [];
    foreach (membership_tiers() as $tier) {
        $tier['prices'] = membership_prices((string) $tier['code']);
        if ($tier['prices'] !== []) {
            $tiers[] = $tier;
        }
    }
    api_response([
        'ok' => true,
        'coins' => $user ? (int) $user['coins'] : 0,
        'membership' => $user ? membership_info($user) : null,
        'items' => $tiers,
    ]);
}

function api_membership_buy(): void
{
    api_require_post();
    $user = api_require_not_banned('membership');
    [$ok, $message] = buy_membership((int) $user['id'], (int) api_input('price_id', 0));
    if (!$ok) {
        api_fail($message, 422);
    }
    $fresh = db_one('SELECT * FROM users WHERE id = ?', [(int) $user['id']]);
    api_response(['ok' => true, 'message' => $message, 'user' => api_user_payload($fresh, true, true)]);
}

function api_market_shop(): void
{
    $user = api_current_user(false);
    $market = market_products(false);
    $official = market_products(true);
    $tiers = [];
    foreach (membership_tiers() as $tier) {
        $tier['prices'] = membership_prices((string) $tier['code']);
        if ($tier['prices'] !== []) {
            $tiers[] = $tier;
        }
    }
    $payload = function (array $product): array {
        $member = membership_info([
            'vip_type' => $product['vip_type'] ?? 'none',
            'vip_expires_at' => $product['vip_expires_at'] ?? null,
        ]);
        return [
            'id' => (int) $product['id'],
            'title' => $product['title'],
            'description' => $product['description'],
            'price' => (int) $product['price'],
            'stock' => (int) $product['stock'],
            'image' => api_media_url((string) $product['image']),
            'official' => (int) $product['official'],
            'seller_id' => (int) $product['seller_id'],
            'seller_name' => $product['username'] ?? '',
            'requires_name' => (int) $product['requires_name'],
            'requires_phone' => (int) $product['requires_phone'],
            'requires_address' => (int) $product['requires_address'],
            'seller_vip' => $member,
        ];
    };
    api_response([
        'ok' => true,
        'coins' => $user ? (int) $user['coins'] : 0,
        'membership' => $user ? membership_info($user) : null,
        'tiers' => $tiers,
        'market' => array_map($payload, $market),
        'official' => array_map($payload, $official),
        'orders' => $user ? market_orders_for((int) $user['id']) : [],
    ]);
}

function api_market_create(): void
{
    api_require_post();
    $user = api_require_not_banned('market');
    [$ok, $message, $id] = market_create_product((int) $user['id'], [
        'title' => api_input('title'),
        'description' => api_input('description'),
        'price' => api_input('price', 0),
        'stock' => api_input('stock', 1),
        'image' => (string) api_input('image', ''),
        'requires_name' => api_input('requires_name', 0),
        'requires_phone' => api_input('requires_phone', 0),
        'requires_address' => api_input('requires_address', 0),
    ]);
    if (!$ok) {
        api_fail($message, 422);
    }
    api_response(['ok' => true, 'message' => $message, 'id' => $id]);
}

function api_market_order(): void
{
    api_require_post();
    $user = api_require_not_banned('market');
    [$ok, $message] = market_order_create((int) $user['id'], (int) api_input('product_id', 0), [
        'quantity' => api_input('quantity', 1),
        'buyer_name' => api_input('buyer_name'),
        'buyer_phone' => api_input('buyer_phone'),
        'buyer_address' => api_input('buyer_address'),
        'note' => api_input('note'),
    ]);
    if (!$ok) {
        api_fail($message, 422);
    }
    api_response(['ok' => true, 'message' => $message]);
}

function api_market_action(): void
{
    api_require_post();
    $user = api_require_not_banned('market');
    [$ok, $message] = market_order_action((int) $user['id'], (int) api_input('order_id', 0), (string) api_input('action', ''));
    if (!$ok) {
        api_fail($message, 422);
    }
    api_response(['ok' => true, 'message' => $message]);
}

function api_levels(): void
{
    api_response([
        'ok' => true,
        'items' => array_map(fn ($level) => [
            'level' => (int) $level['level'],
            'name' => $level['name'],
            'min_exp' => (int) $level['min_exp'],
            'max_exp' => $level['max_exp'] === null ? null : (int) $level['max_exp'],
            'color' => $level['color'],
        ], levels(true)),
    ]);
}

function api_invite_info(): void
{
    $user = api_require_user();
    $code = ensure_user_invite_code($user);
    api_response([
        'ok' => true,
        'invite_code' => $code,
        'invited_count' => (int) db_value('SELECT COUNT(*) FROM users WHERE invited_by = ?', [(int) $user['id']], 0),
        'reward_coins' => (int) db_value('SELECT COUNT(*) FROM users WHERE invited_by = ?', [(int) $user['id']], 0) * 20,
    ]);
}

function api_invite_regenerate(): void
{
    api_require_post();
    $user = api_require_user();
    $code = generate_invite_code();
    db_exec('UPDATE users SET invite_code = ? WHERE id = ?', [$code, (int) $user['id']]);
    api_response(['ok' => true, 'invite_code' => $code, 'message' => '邀请码已重新生成，旧邀请码立即失效。']);
}

function api_checkin_reminder(): void
{
    api_require_post();
    $user = api_require_user();
    if (($user['last_checkin_date'] ?? '') === date('Y-m-d')) {
        api_response(['ok' => true, 'message' => '今天已经签到，无需提醒。']);
    }
    $email = trim((string) ($user['email'] ?? ''));
    if ($email === '' || !valid_email($email)) {
        api_response(['ok' => true, 'message' => '账号未绑定邮箱。']);
    }
    [$sent, $error] = send_mail(
        $email,
        'lxlovo 签到提醒',
        '<p>你好，' . e($user['username']) . '。</p><p>今天还没有签到，打开 lxlovo App 或访问 <a href="' . e(site_root_url()) . '">' . e(site_root_url()) . '</a> 完成签到。</p>'
    );
    api_response(['ok' => true, 'message' => $sent ? '签到提醒邮件已发送。' : ('邮件发送失败：' . $error)]);
}

function api_message_remark_get(): void
{
    $user = api_require_user();
    $targetId = (int) api_input('target_id', 0);
    api_response(['ok' => true, 'remark' => message_remark_get((int) $user['id'], $targetId)]);
}

function api_message_remark(): void
{
    api_require_post();
    $user = api_require_user();
    $targetId = (int) api_input('target_id', 0);
    [$ok, $message] = message_remark_set((int) $user['id'], $targetId, (string) api_input('remark', ''));
    if (!$ok) api_fail($message, 422);
    api_response(['ok' => true, 'message' => $message, 'remark' => message_remark_get((int) $user['id'], $targetId)]);
}

function api_message_report(): void
{
    api_require_post();
    $user = api_require_user();
    $rawIds = (string) api_input('message_ids', '');
    $ids = array_filter(array_map('intval', preg_split('/[,\s]+/', $rawIds) ?: []));
    [$ok, $message] = message_report_create((int) $user['id'], (int) api_input('target_id', 0), $ids, (string) api_input('reason', ''));
    if (!$ok) api_fail($message, 422);
    api_response(['ok' => true, 'message' => $message]);
}

function api_cert_display(): void
{
    api_require_post();
    $user = api_require_user();
    $certId = (int) api_input('cert_id', 0);
    if ($certId > 0 && (int) db_value('SELECT COUNT(*) FROM user_certifications WHERE user_id = ? AND cert_id = ?', [(int) $user['id'], $certId], 0) < 1) {
        api_fail('你还没有这个认证。', 422);
    }
    db_exec('UPDATE users SET display_cert_id = ? WHERE id = ?', [$certId, (int) $user['id']]);
    api_response(['ok' => true, 'display_badge_id' => $certId]);
}

function api_ranking(): void
{
    $type = (string) api_input('type', 'checkin_today');
    if (!in_array($type, ['checkin_today', 'checkin', 'level', 'coins', 'relation', 'relation_level'], true)) {
        $type = 'checkin';
    }
    $items = ranking_users($type, 50);
    api_response([
        'ok' => true,
        'type' => $type,
        'items' => array_map(function ($item) {
            $payload = api_user_payload($item['user'], false, true);
            $payload['rank'] = $item['rank'];
            $payload['value'] = $item['value'];
            $payload['checked_at'] = $item['checked_at'] ?? null;
            return $payload;
        }, $items),
    ]);
}

function api_user_follow(): void
{
    api_require_post();
    $user = api_require_not_banned('follow');
    $targetId = (int) api_input('user_id', 0);
    $target = db_one("SELECT * FROM users WHERE id = ? AND status = 'active'", [$targetId]);
    if (!$target) {
        api_fail('用户不存在。', 404);
    }
    if ($targetId === (int) $user['id']) {
        api_fail('不能关注自己。', 422);
    }
    [$ok, $message, $following] = follow_toggle((int) $user['id'], $targetId);
    if (!$ok) {
        api_fail($message, 422);
    }
    if ($following) {
        audit_log('user', 'follow', '关注用户 ' . $target['username'], 'user', $targetId, (int) $user['id']);
    }
    $social = social_counts($targetId);
    api_response([
        'ok' => true,
        'following' => $following,
        'followers_count' => $social['followers'],
        'following_count' => $social['following'],
        'message' => $message,
    ]);
}

function api_user_follows(): void
{
    $id = (int) api_input('id', 0);
    $type = (string) api_input('type', 'following');
    if (!in_array($type, ['following', 'followers'], true)) {
        api_fail('列表类型无效。', 422);
    }
    $profile = db_one('SELECT * FROM users WHERE id = ? AND status = "active"', [$id]);
    if (!$profile) {
        api_fail('用户不存在。', 404);
    }
    $viewer = api_current_user();
    if (!can_view_follow_list($id, $viewer, $type)) {
        api_fail('该用户没有公开这个列表。', 403);
    }
    $users = follow_list($id, $type);
    api_response([
        'ok' => true,
        'type' => $type,
        'items' => array_map(fn ($item) => api_user_payload($item), $users),
        'total' => count($users),
    ]);
}

function api_boards(): void
{
    $boards = db_all(
        "SELECT b.*, (SELECT COUNT(*) FROM posts p WHERE p.board_id = b.id AND p.status = 'published') AS post_count
         FROM boards b WHERE b.status = 'active' ORDER BY b.sort ASC, b.id ASC"
    );
    foreach ($boards as &$board) {
        $board['latest_post'] = db_one(
            "SELECT id, title, created_at FROM posts WHERE board_id = ? AND status = 'published' ORDER BY created_at DESC LIMIT 1",
            [(int) $board['id']]
        );
        $board['moderators'] = db_all(
            'SELECT u.id, u.username, u.avatar, bm.role FROM board_moderators bm
             JOIN users u ON u.id = bm.user_id WHERE bm.board_id = ? ORDER BY bm.role ASC, bm.id ASC',
            [(int) $board['id']]
        );
    }
    unset($board);
    api_response(['ok' => true, 'items' => array_map(function ($board) {
        $payload = api_board_payload($board);
        $payload['latest_post'] = $board['latest_post'] ? [
            'id' => (int) $board['latest_post']['id'],
            'title' => $board['latest_post']['title'],
            'created_at' => $board['latest_post']['created_at'],
        ] : null;
        $payload['moderators'] = array_map(fn ($mod) => [
            'id' => (int) $mod['id'],
            'username' => $mod['username'],
            'avatar_url' => absolute_url(avatar_url($mod)),
            'role' => $mod['role'],
        ], $board['moderators']);
        return $payload;
    }, $boards)]);
}

function api_board_create(): void
{
    api_require_post();
    $user = api_require_user();
    if (!is_admin($user)) {
        api_fail('只有管理员可以创建板块。', 403);
    }
    $name = trim((string) api_input('name', ''));
    $slug = trim((string) api_input('slug', ''));
    $description = trim((string) api_input('description', ''));
    $color = trim((string) api_input('color', '#4F5BD5'));
    $icon = trim((string) api_input('icon', 'board'));
    $sort = (int) api_input('sort', 0);
    if (mb_strlen($name) < 2 || mb_strlen($name) > 40) {
        api_fail('板块名称需为 2-40 个字符。', 422);
    }
    if (!preg_match('/^[a-z0-9][a-z0-9_-]{1,59}$/i', $slug)) {
        api_fail('板块标识需为字母、数字、下划线或短横线。', 422);
    }
    if (mb_strlen($description) > 255) {
        api_fail('板块简介不能超过 255 个字符。', 422);
    }
    if (!preg_match('/^#[0-9a-fA-F]{6}$/', $color)) {
        $color = '#4F5BD5';
    }
    if (db_value('SELECT COUNT(*) FROM boards WHERE slug = ?', [$slug], 0) > 0) {
        api_fail('这个板块标识已经存在。', 409);
    }
    $id = db_insert(
        'INSERT INTO boards (name, slug, description, icon, color, sort, status) VALUES (?, ?, ?, ?, ?, ?, "active")',
        [$name, $slug, $description, mb_substr($icon, 0, 40), $color, $sort]
    );
    $board = board_by_id($id);
    api_response(['ok' => true, 'board' => api_board_payload($board)]);
}

function api_search(): void
{
    $q = trim((string) api_input('q', ''));
    if ($q === '') {
        api_response(['ok' => true, 'posts' => [], 'users' => [], 'boards' => []]);
    }
    $like = like_escape($q);
    $posts = db_all(post_select_sql() . " WHERE p.status = 'published' AND (p.title LIKE ? OR p.content_text LIKE ?) ORDER BY p.created_at DESC LIMIT 20", [$like, $like]);
    $users = db_all('SELECT * FROM users WHERE status = "active" AND (username LIKE ? OR bio LIKE ?) ORDER BY id ASC LIMIT 10', [$like, $like]);
    $boards = db_all("SELECT b.*, (SELECT COUNT(*) FROM posts p WHERE p.board_id = b.id AND p.status = 'published') AS post_count FROM boards b WHERE b.status = 'active' AND (name LIKE ? OR description LIKE ?) LIMIT 10", [$like, $like]);
    api_response([
        'ok' => true,
        'posts' => api_post_cards($posts),
        'users' => array_map(fn ($user) => api_user_payload($user), $users),
        'boards' => array_map('api_board_payload', $boards),
    ]);
}

function api_profile_update(): void
{
    api_require_post();
    $user = api_require_user();
    $bio = trim((string) api_input('bio', $user['bio']));
    if (mb_strlen($bio) > 500) {
        api_fail('简介不能超过 500 个字符。', 422);
    }
    $showBadge = (int) api_input('show_official_badge', (int) $user['show_official_badge']);
    $notifyComment = (int) api_input('notify_comment', (int) $user['notify_comment']);
    $notifyMention = (int) api_input('notify_mention', (int) $user['notify_mention']);
    $notifyMessage = (int) api_input('notify_message', (int) $user['notify_message']);
    $notifySystem = (int) api_input('notify_system', (int) $user['notify_system']);
    $notifyEmail = (int) api_input('notify_email', (int) $user['notify_email']);
    $showFollowing = (int) api_input('show_following', (int) ($user['show_following'] ?? 1));
    $showFollowers = (int) api_input('show_followers', (int) ($user['show_followers'] ?? 1));
    $showFavorites = (int) api_input('show_favorites', (int) ($user['show_favorites'] ?? 1));
    db_exec(
        'UPDATE users SET bio = ?, show_official_badge = ?, notify_comment = ?, notify_mention = ?, notify_message = ?, notify_system = ?, notify_email = ?, show_following = ?, show_followers = ?, show_favorites = ? WHERE id = ?',
        [$bio, $showBadge ? 1 : 0, $notifyComment ? 1 : 0, $notifyMention ? 1 : 0, $notifyMessage ? 1 : 0, $notifySystem ? 1 : 0, $notifyEmail ? 1 : 0, $showFollowing ? 1 : 0, $showFollowers ? 1 : 0, $showFavorites ? 1 : 0, (int) $user['id']]
    );
    $fresh = db_one('SELECT * FROM users WHERE id = ?', [(int) $user['id']]);
    audit_log('user', 'profile.update', '更新个人资料与隐私设置', 'user', (int) $user['id'], (int) $user['id']);
    api_response(['ok' => true, 'user' => api_user_payload($fresh, true, true)]);
}

function api_profile_avatar(): void
{
    api_require_post();
    $user = api_require_user();
    try {
        $path = upload_image($_FILES['avatar'] ?? [], 'avatar');
    } catch (RuntimeException $error) {
        api_fail($error->getMessage(), 422);
    }
    db_exec('UPDATE users SET avatar = ? WHERE id = ?', [$path, (int) $user['id']]);
    $fresh = db_one('SELECT * FROM users WHERE id = ?', [(int) $user['id']]);
    api_response(['ok' => true, 'user' => api_user_payload($fresh, true, true)]);
}

function api_password_change(): void
{
    api_require_post();
    $user = api_require_user();
    [$ok, $message] = change_password(
        $user,
        (string) api_input('old_password', ''),
        (string) api_input('new_password', ''),
        (string) api_input('confirm', (string) api_input('new_password_confirm', '')),
        (string) api_input('code', '')
    );
    if (!$ok) {
        api_fail($message, 422);
    }
    api_response([
        'ok' => true,
        'message' => $message,
        'email_code_required' => email_code_required('password', $user),
    ]);
}

function api_password_code(): void
{
    api_require_post();
    $user = api_require_user();
    [$ok, $message] = send_email_code($user, 'password');
    if (!$ok) {
        api_fail($message, 429);
    }
    api_response(['ok' => true, 'message' => $message, 'cooldown' => 60, 'expires_in' => 600]);
}

function api_username_code(): void
{
    api_require_post();
    $user = api_require_user();
    [$ok, $message] = send_email_code($user, 'username');
    if (!$ok) {
        api_fail($message, 429);
    }
    api_response(['ok' => true, 'message' => $message, 'cooldown' => 60, 'expires_in' => 600]);
}

function api_username_change(): void
{
    api_require_post();
    $user = api_require_user();
    [$ok, $message] = change_username($user, (string) api_input('username', ''), (string) api_input('code', ''));
    if (!$ok) {
        api_fail($message, 422);
    }
    $fresh = db_one('SELECT * FROM users WHERE id = ?', [(int) $user['id']]);
    api_response([
        'ok' => true,
        'message' => $message,
        'user' => api_user_payload($fresh, true, true),
        'email_code_required' => email_code_required('username', $user),
    ]);
}

function api_profile_like(): void
{
    api_require_post();
    $user = api_require_not_banned('like');
    $targetId = (int) api_input('target_user_id', api_input('user_id', 0));
    $result = profile_like((int) $user['id'], $targetId, $user);
    if (!$result['ok']) {
        api_fail($result['message'], 422);
    }
    api_response([
        'ok' => true,
        'message' => $result['message'],
        'liked' => true,
        'total_likes' => $result['total_likes'],
        'total' => $result['total_likes'],
        'today_remaining' => $result['today_remaining'],
        'remaining' => $result['today_remaining'],
        'liked_count' => $result['liked_count'],
        'count' => $result['liked_count'],
    ]);
}

function api_report_create(): void
{
    api_require_post();
    $user = api_require_not_banned('report');
    [$ok, $message, $reportId, $status] = report_create(
        (int) $user['id'],
        (string) api_input('type', 'post'),
        (int) api_input('target_id', 0),
        (string) api_input('reason', ''),
        (string) api_input('contact', '')
    );
    if (!$ok) {
        api_fail($message, 422);
    }
    $report = db_one('SELECT ai_status, ai_reason, status FROM reports WHERE id = ?', [(int) $reportId]);
    api_response([
        'ok' => true,
        'report_id' => (int) $reportId,
        'status' => $report['status'] ?? $status,
        'ai_status' => $report['ai_status'] ?? 'pending',
        'ai_reason' => $report['ai_reason'] ?? '',
        'message' => $message,
        'can_appeal' => ($report['status'] ?? $status) === 'ai_rejected',
    ]);
}

function api_report_appeal(): void
{
    api_require_post();
    $user = api_require_user();
    [$ok, $message] = report_appeal(
        (int) api_input('report_id', 0),
        (int) $user['id'],
        (string) api_input('reason', '')
    );
    if (!$ok) {
        api_fail($message, 422);
    }
    api_response(['ok' => true, 'message' => $message, 'status' => 'human_pending']);
}

function api_appeal_create(): void
{
    api_require_post();
    $user = api_require_user();
    [$ok, $message] = appeal_create((int) $user['id'], (string) api_input('reason', ''));
    if (!$ok) {
        api_fail($message, 422);
    }
    api_response(['ok' => true, 'message' => $message, 'status' => 'pending']);
}

function api_email_change(): void
{
    api_require_post();
    $user = api_require_user();
    [$ok, $message] = change_email(
        $user,
        (string) api_input('email', ''),
        (string) api_input('password', '')
    );
    if (!$ok) {
        api_fail($message, 422);
    }
    $fresh = db_one('SELECT * FROM users WHERE id = ?', [(int) $user['id']]);
    api_response(['ok' => true, 'message' => $message, 'user' => api_user_payload($fresh, true, true)]);
}

function api_email_resend(): void
{
    api_require_post();
    $user = api_require_user();
    if (!empty($user['email_verified_at'])) {
        api_fail('这个邮箱已经验证过了。', 409);
    }
    if (!rate_limit('app_resend_verify_' . (int) $user['id'], 3, 600)) {
        api_fail('发送过于频繁，请十分钟后再试。', 429);
    }
    [$ok, $message] = send_email_verification((int) $user['id']);
    if (!$ok) {
        api_fail($message, 422);
    }
    api_response(['ok' => true, 'message' => '验证邮件已发送，请到邮箱点击链接完成验证。']);
}

function api_verify_apply(): void
{
    api_require_post();
    $user = api_require_not_banned('verify');
    $type = (string) api_input('type', '');
    if ($type === 'beta') {
        [$ok, $message] = claim_beta_certification($user);
        if (!$ok) {
            api_fail($message, 422);
        }
        api_response(['ok' => true, 'message' => $message, 'beta_owned' => true]);
    }
    if (!in_array($type, ['user', 'sponsor'], true)) {
        api_fail('认证类型无效。', 422);
    }
    if (db_value(
        "SELECT COUNT(*) FROM verify_applications WHERE user_id = ? AND type = ? AND status = 'pending'",
        [(int) $user['id'], $type],
        0
    ) > 0) {
        api_fail('你已经提交过该认证申请，请耐心等待审核。', 409);
    }
    if ($type === 'user' && (int) $user['level'] < setting_int('user_verify_min_level', 2)) {
        api_fail('用户认证需要达到 Lv.' . setting_int('user_verify_min_level', 2) . '。', 422);
    }
    $reason = trim((string) api_input('reason', ''));
    $proof = trim((string) api_input('proof', ''));
    if (mb_strlen($reason) < 5 || mb_strlen($reason) > 1000) {
        api_fail('申请理由需为 5-1000 个字符。', 422);
    }
    if (mb_strlen($proof) > 500) {
        api_fail('补充信息不能超过 500 个字符。', 422);
    }
    $id = db_insert(
        'INSERT INTO verify_applications (user_id, type, reason, proof) VALUES (?, ?, ?, ?)',
        [(int) $user['id'], $type, $reason, $proof]
    );
    audit_log('user', 'verify.apply', 'App 提交' . ($type === 'sponsor' ? '赞助认证' : '用户认证') . '申请', 'verify_application', (int) $id, (int) $user['id']);
    foreach (db_all("SELECT id FROM users WHERE role = 'admin' AND status = 'active'") as $admin) {
        notify_user(
            (int) $admin['id'],
            (int) $user['id'],
            'system',
            $user['username'] . ' 提交了' . ($type === 'sponsor' ? '赞助认证' : '用户认证') . '申请',
            admin_url('applications', ['id' => $id])
        );
    }
    api_response(['ok' => true, 'id' => $id, 'message' => '认证申请已提交，请耐心等待审核。']);
}

function api_verify_status(): void
{
    $user = api_require_user();
    $applications = db_all(
        'SELECT id, type, status, reason, proof, created_at, reviewed_at FROM verify_applications
         WHERE user_id = ? ORDER BY created_at DESC LIMIT 20',
        [(int) $user['id']]
    );
    api_response([
        'ok' => true,
        'certifications' => api_badges_for((int) $user['id']),
        'beta_enabled' => setting_bool('beta_cert_enabled', true),
        'beta_eligible' => beta_cert_eligible($user),
        'beta_owned' => (int) db_value(
            'SELECT COUNT(*) FROM user_certifications uc JOIN certifications c ON c.id = uc.cert_id WHERE uc.user_id = ? AND c.code = "beta"',
            [(int) $user['id']],
            0
        ) > 0,
        'applications' => array_map(fn ($item) => [
            'id' => (int) $item['id'],
            'type' => $item['type'],
            'status' => $item['status'],
            'reason' => $item['reason'],
            'proof' => $item['proof'],
            'created_at' => $item['created_at'],
            'reviewed_at' => $item['reviewed_at'],
        ], $applications),
    ]);
}

function api_post_reward(): void
{
    api_require_post();
    $user = api_require_not_banned('reward');
    $postId = (int) api_input('post_id', 0);
    $amount = (int) api_input('amount', 0);
    $post = post_by_id($postId);
    if (!$post || $post['status'] !== 'published') {
        api_fail('帖子不存在。', 404);
    }
    if ((int) $post['user_id'] === (int) $user['id']) {
        api_fail('不能打赏自己的帖子。', 422);
    }
    if ($amount < 1 || $amount > 1000) {
        api_fail('打赏金额需在 1-1000 之间。', 422);
    }
    try {
        db_transaction(function (PDO $pdo) use ($user, $post, $amount, $postId) {
            $stmt = $pdo->prepare('SELECT coins FROM users WHERE id = ? FOR UPDATE');
            $stmt->execute([(int) $user['id']]);
            $coins = (int) $stmt->fetchColumn();
            if ($coins < $amount) {
                throw new RuntimeException('金币不足。');
            }
            $pdo->prepare('UPDATE users SET coins = coins - ? WHERE id = ?')->execute([$amount, (int) $user['id']]);
            $pdo->prepare('UPDATE users SET coins = coins + ? WHERE id = ?')->execute([$amount, (int) $post['user_id']]);
            $pdo->prepare('INSERT INTO post_rewards (post_id, user_id, amount) VALUES (?, ?, ?)')->execute([$postId, (int) $user['id'], $amount]);
        });
    } catch (RuntimeException $e) {
        api_fail($e->getMessage(), 409);
    }
    sync_post_counters($postId);
    notify_user((int) $post['user_id'], (int) $user['id'], 'reward', $user['username'] . ' 打赏了你的帖子 ' . $amount . ' 金币', url('post', ['id' => $postId]));
    $fresh = db_one('SELECT * FROM users WHERE id = ?', [(int) $user['id']]);
    api_response(['ok' => true, 'coins' => (int) $fresh['coins'], 'reward_total' => (int) db_value('SELECT COALESCE(SUM(amount), 0) FROM post_rewards WHERE post_id = ?', [$postId], 0)]);
}

function api_medals_mine(): void
{
    $user = api_require_user();
    api_response(['ok' => true, 'items' => array_map(fn ($m) => [
        'id' => (int) $m['id'], 'name' => $m['name'], 'image' => absolute_url(media_url($m['image'])), 'description' => $m['description'],
    ], medals_for_user((int) $user['id']))]);
}

function api_relation_status(): void
{
    $user = api_require_user();
    api_response(['ok' => true] + relation_payload((int) $user['id']));
}

function api_relation_buy(): void
{
    api_require_post();
    $user = api_require_user();
    $price = max(1, (int) setting('relation_price', '520'));
    if ((int) $user['coins'] < $price) api_fail('金币不足，需要 ' . $price . ' 金币。', 422);
    db_exec('UPDATE users SET coins = coins - ?, relation_tokens = relation_tokens + 1 WHERE id = ?', [$price, (int) $user['id']]);
    api_response(['ok' => true, 'message' => '已购买「此刻唯一」。', 'tokens' => (int) db_value('SELECT relation_tokens FROM users WHERE id = ?', [(int) $user['id']], 0)]);
}

function api_relation_request(): void
{
    api_require_post();
    $user = api_require_user();
    $target = trim((string) api_input('target', ''));
    $other = ctype_digit($target)
        ? db_one('SELECT * FROM users WHERE id = ?', [(int) $target])
        : db_one('SELECT * FROM users WHERE username = ?', [$target]);
    if (!$other || (int) $other['id'] === (int) $user['id']) api_fail('对方账号不存在。', 404);
    if ((int) $user['relation_tokens'] < 1) api_fail('请先购买「此刻唯一」。', 422);
    if (relation_for_user((int) $user['id']) || relation_for_user((int) $other['id'])) api_fail('已有账号关联或申请。', 422);
    $a = min((int) $user['id'], (int) $other['id']);
    $b = max((int) $user['id'], (int) $other['id']);
    db_exec('INSERT INTO user_relations (user_a, user_b, requested_by, status) VALUES (?, ?, ?, "pending")', [$a, $b, (int) $user['id']]);
    db_exec('UPDATE users SET relation_tokens = relation_tokens - 1 WHERE id = ?', [(int) $user['id']]);
    notify_user((int) $other['id'], (int) $user['id'], 'system', $user['username'] . ' 请求与你关联账号。', url('me'));
    api_response(['ok' => true, 'message' => '关联申请已发送。']);
}

function api_relation_respond(): void
{
    api_require_post();
    $user = api_require_user();
    $rel = relation_for_user((int) $user['id']);
    if (!$rel || $rel['status'] !== 'pending' || (int) $rel['requested_by'] === (int) $user['id']) api_fail('没有待处理申请。', 422);
    $accept = (int) api_input('accept', 1) === 1;
    db_exec('UPDATE user_relations SET status = ?, accepted_at = ' . ($accept ? 'NOW()' : 'NULL') . ' WHERE id = ?', [$accept ? 'accepted' : 'declined', (int) $rel['id']]);
    api_response(['ok' => true, 'message' => $accept ? '已建立账号关联。' : '已拒绝申请。']);
}

function api_relation_boost(): void
{
    api_require_post();
    $user = api_require_user();
    [$ok, $message] = relation_boost((int) $user['id']);
    if (!$ok) api_fail($message, 422);
    api_response(['ok' => true, 'message' => $message] + relation_payload((int) $user['id']));
}

function api_game_play(): void
{
    api_require_post();
    $user = api_require_user();
    [$ok, $message, $data] = game_play_guess((int) $user['id'], (int) api_input('bet', 0), (string) api_input('choice', ''));
    if (!$ok) api_fail($message, 422);
    api_response(['ok' => true, 'message' => $message] + $data);
}

function api_game_leaderboard(): void
{
    $type = (string) api_input('type', 'earn');
    if (!in_array($type, ['earn', 'loss', 'week_earn', 'week_loss'], true)) $type = 'earn';
    ensure_game_schema();
    api_response(['ok' => true, 'type' => $type, 'items' => game_leaderboard($type)]);
}

function api_game_comments(): void
{
    ensure_game_schema();
    $items = db_all('SELECT c.*, u.username, u.avatar FROM game_comments c JOIN users u ON u.id = c.user_id ORDER BY c.id DESC LIMIT 50');
    api_response(['ok' => true, 'items' => array_map(fn ($c) => [
        'id' => (int) $c['id'], 'content' => $c['content'], 'username' => $c['username'],
        'avatar_url' => absolute_url(avatar_url($c)), 'created_at' => $c['created_at'],
    ], $items)]);
}

function api_game_comment(): void
{
    api_require_post();
    $user = api_require_user();
    $content = trim((string) api_input('content', ''));
    if ($content === '' || mb_strlen($content) > 500) api_fail('评论长度需为 1-500 个字符。', 422);
    db_exec('INSERT INTO game_comments (user_id, content) VALUES (?, ?)', [(int) $user['id'], $content]);
    api_response(['ok' => true, 'message' => '评论成功。']);
}

function api_game_history(): void
{
    $user = api_require_user();
    api_response(['ok' => true, 'coins' => (int) db_value('SELECT coins FROM users WHERE id = ?', [(int) $user['id']], 0), 'items' => game_history((int) $user['id'])]);
}

function api_forge_status(): void
{
    $user = api_require_user();
    $session = forge_session((int) $user['id']);
    api_response(['ok' => true, 'coins' => (int) db_value('SELECT coins FROM users WHERE id = ?', [(int) $user['id']], 0), 'active' => $session !== null,
        'pot' => (int) ($session['pot'] ?? 0), 'forges' => (int) ($session['forges'] ?? 0)]);
}

function api_forge_start(): void
{
    api_require_post();
    $user = api_require_user();
    [$ok, $message] = forge_start((int) $user['id']);
    if (!$ok) api_fail($message, 422);
    api_response(['ok' => true, 'message' => $message, 'coins' => (int) db_value('SELECT coins FROM users WHERE id = ?', [(int) $user['id']], 0)]);
}

function api_forge_action(): void
{
    api_require_post();
    $user = api_require_user();
    [$ok, $message, $data] = forge_action((int) $user['id']);
    if (!$ok) api_fail($message, 422);
    api_response(['ok' => true, 'message' => $message, 'coins' => (int) db_value('SELECT coins FROM users WHERE id = ?', [(int) $user['id']], 0)] + $data);
}

function api_forge_cashout(): void
{
    api_require_post();
    $user = api_require_user();
    [$ok, $message, $data] = forge_cashout((int) $user['id']);
    if (!$ok) api_fail($message, 422);
    api_response(['ok' => true, 'message' => $message, 'coins' => (int) db_value('SELECT coins FROM users WHERE id = ?', [(int) $user['id']], 0)] + $data);
}

function api_sites_list(): void
{
    ensure_sites_schema();
    $query = trim((string) api_input('q', ''));
    $default = rtrim((string) setting('site_url', 'https://bbs.lxlovo.top'), '/');
    api_response([
        'ok' => true,
        'default' => $default,
        'items' => array_map(fn ($site) => [
            'id' => (int) $site['id'],
            'name' => $site['name'],
            'domain' => rtrim((string) $site['domain'], '/'),
            'description' => $site['description'],
            'logo' => $site['logo'] !== '' ? absolute_url(media_url($site['logo'])) : '',
            'is_default' => rtrim((string) $site['domain'], '/') === $default,
        ], site_public_list($query)),
    ]);
}

function api_site_info(): void
{
    api_response([
        'ok' => true,
        'name' => setting('site_name', 'lxlovo'),
        'description' => setting('site_tagline', ''),
        'version' => LXL_VERSION,
        'package' => 'com.bbs.lxlovo.top',
    ]);
}

function api_app_icons(): void
{
    ensure_sites_schema();
    $user = current_user();
    $items = [];
    foreach (app_icon_list(true) as $icon) {
        if (!app_icon_available($icon, $user)) continue;
        $used = $user ? db_one('SELECT kept FROM user_app_icons WHERE user_id = ? AND icon_id = ?', [(int) $user['id'], (int) $icon['id']]) : null;
        $items[] = [
            'id' => (int) $icon['id'],
            'name' => $icon['name'],
            'image' => absolute_url(media_url($icon['image'])),
            'alias' => $icon['alias'],
            'is_default' => (int) $icon['is_default'] === 1,
            'limited' => (int) ($icon['limited'] ?? 0) === 1,
            'available_until' => $icon['available_until'] ?? null,
            'used' => $used !== null,
        ];
    }
    api_response(['ok' => true, 'items' => $items]);
}

function api_app_icon_use(): void
{
    api_require_post();
    $user = api_require_user();
    [$ok, $message] = app_icon_use((int) $user['id'], (int) api_input('icon_id', 0));
    if (!$ok) api_fail($message, 422);
    api_response(['ok' => true, 'message' => $message]);
}

function api_handle(string $action): void
{
    ensure_app_release_schema();
    switch ($action) {
        case 'app.version':
            api_response(app_update_payload(max(0, (int) api_input('version_code', 0)), (string) api_input('version_name', '')));
        case 'ping':
            api_response(['ok' => true, 'name' => 'lxlovo', 'package' => 'com.bbs.lxlovo.top', 'time' => date('c')]);
        case 'sites.list':
            api_sites_list();
        case 'site.info':
            api_site_info();
        case 'apps.list':
            api_apps_list();
        case 'app.detail':
            api_app_detail();
        case 'app.review':
            api_app_review();
        case 'app.favorite':
            api_app_favorite();
        case 'app.report':
            api_app_report();
        case 'app.create':
            api_app_create();
        case 'app.remove':
            api_app_remove();
        case 'app.icons':
            api_app_icons();
        case 'medals.mine':
            api_medals_mine();
        case 'game.history':
            api_game_history();
        case 'game.forge.status':
            api_forge_status();
        case 'game.forge.start':
            api_forge_start();
        case 'game.forge.action':
            api_forge_action();
        case 'game.forge.cashout':
            api_forge_cashout();
        case 'game.play':
            api_game_play();
        case 'game.leaderboard':
            api_game_leaderboard();
        case 'game.comments':
            api_game_comments();
        case 'game.comment':
            api_game_comment();
        case 'relation.status':
            api_relation_status();
        case 'relation.buy':
            api_relation_buy();
        case 'relation.request':
            api_relation_request();
        case 'relation.respond':
            api_relation_respond();
        case 'relation.boost':
            api_relation_boost();
        case 'app.icon.use':
            api_app_icon_use();
        case 'auth.reset.send':
            api_auth_reset_send();
        case 'auth.reset':
            api_auth_reset();
        case 'auth.login':
            api_login();
        case 'auth.register':
            api_register();
        case 'auth.logout':
            api_logout();
        case 'auth.me':
            api_response(['ok' => true, 'user' => api_user_payload(api_require_user(), true, true)]);
        case 'home':
            api_home();
        case 'posts':
            api_posts();
        case 'post':
            api_post_detail();
        case 'post.like':
            api_post_like();
        case 'post.favorite':
            api_post_favorite();
        case 'post.reward':
            api_post_reward();
        case 'post.create':
            api_post_create();
        case 'post.update':
            api_post_update();
        case 'post.delete':
            api_post_delete();
        case 'post.feature':
            api_post_feature();
        case 'comment.create':
            api_comment_create();
        case 'comment.like':
            api_comment_like();
        case 'comment.pin':
            api_comment_pin();
        case 'comment.delete':
            api_comment_delete();
        case 'checkin':
            api_checkin();
        case 'me':
            api_me();
        case 'notifications':
            api_notifications();
        case 'notifications.read':
            api_notifications_read();
        case 'messages.conversations':
            api_messages_conversations();
        case 'messages.thread':
            api_messages_thread();
        case 'upload.voice':
            api_upload_voice();
        case 'messages.send':
            api_messages_send();
        case 'user':
            api_user_detail();
        case 'ranking':
            api_ranking();
        case 'levels':
            api_levels();
        case 'cert.display':
            api_cert_display();
        case 'invite.info':
            api_invite_info();
        case 'invite.regenerate':
            api_invite_regenerate();
        case 'messages.remark':
            api_message_remark();
        case 'checkin.reminder':
            api_checkin_reminder();
        case 'messages.remark.get':
            api_message_remark_get();
        case 'messages.report':
            api_message_report();
        case 'membership.shop':
            api_membership_shop();
        case 'membership.buy':
            api_membership_buy();
        case 'market.shop':
            api_market_shop();
        case 'market.create':
            api_market_create();
        case 'market.order':
            api_market_order();
        case 'market.action':
            api_market_action();
        case 'user.follow':
            api_user_follow();
        case 'user.follows':
            api_user_follows();
        case 'boards':
            api_boards();
        case 'board.create':
            api_board_create();
        case 'search':
            api_search();
        case 'online':
            api_online();
        case 'about':
            api_about();
        case 'legal':
            api_legal();
        case 'favorites':
            api_favorites();
        case 'my.posts':
            api_my_posts();
        case 'upload.image':
            api_upload_image();
        case 'profile.update':
            api_profile_update();
        case 'profile.avatar':
            api_profile_avatar();
        case 'profile.like':
            api_profile_like();
        case 'profile.username.code':
            api_username_code();
        case 'profile.username':
            api_username_change();
        case 'profile.password.code':
            api_password_code();
        case 'profile.password':
            api_password_change();
        case 'report.create':
            api_report_create();
        case 'report.appeal':
            api_report_appeal();
        case 'appeal.create':
            api_appeal_create();
        case 'profile.email':
            api_email_change();
        case 'auth.email.resend':
            api_email_resend();
        case 'auth.verify.apply':
            api_verify_apply();
        case 'auth.verify.status':
            api_verify_status();
        default:
            api_fail('接口不存在。', 404);
    }
}
