<?php

function api_apps_list(): void
{
    ensure_store_schema();
    $category = trim((string) api_input('category', ''));
    $sort = (string) api_input('sort', 'downloads');
    $order = match ($sort) {
        'rating' => '(SELECT COALESCE(AVG(rating),0) FROM app_reviews r WHERE r.app_id = a.id) DESC, a.downloads DESC',
        'featured' => 'a.featured DESC, a.downloads DESC',
        'random' => 'RAND()',
        default => 'a.downloads DESC',
    };
    $where = "a.status = 'published'";
    $params = [];
    if ($category !== '') { $where .= ' AND a.category = ?'; $params[] = $category; }
    $rows = db_all("SELECT a.*, u.username, u.avatar,
        (SELECT ROUND(AVG(rating),1) FROM app_reviews r WHERE r.app_id = a.id AND rating > 0) AS rating
        FROM apps a JOIN users u ON u.id = a.user_id WHERE $where ORDER BY $order LIMIT 100", $params);
    api_response(['ok' => true, 'items' => array_map(fn ($row) => [
        'id' => (int) $row['id'], 'name' => $row['name'], 'icon' => absolute_url(media_url($row['icon'])),
        'summary' => $row['summary'], 'category' => $row['category'], 'size' => $row['size'],
        'downloads' => (int) $row['downloads'], 'featured' => (int) $row['featured'] === 1,
        'rating' => (float) ($row['rating'] ?? 0), 'author' => ['id' => (int) $row['user_id'], 'username' => $row['username'], 'avatar_url' => absolute_url(avatar_url($row))],
    ], $rows)]);
}

function api_app_detail(): void
{
    ensure_store_schema();
    $id = (int) api_input('id', 0);
    $user = api_current_user();
    $app = db_one('SELECT a.*, u.username, u.avatar, u.exp, u.level FROM apps a JOIN users u ON u.id = a.user_id WHERE a.id = ?', [$id]);
    if (!$app || ($app['status'] !== 'published' && (!$user || ((int) $app['user_id'] !== (int) $user['id'] && !is_admin($user))))) api_fail('应用不存在。', 404);
    $versions = db_all('SELECT * FROM app_versions WHERE app_id = ? ORDER BY id DESC', [$id]);
    $reviews = db_all('SELECT r.*, u.username, u.avatar FROM app_reviews r JOIN users u ON u.id = r.user_id WHERE r.app_id = ? ORDER BY r.id DESC LIMIT 50', [$id]);
    $rating = (float) (db_value('SELECT ROUND(AVG(rating),1) FROM app_reviews WHERE app_id = ? AND rating > 0', [$id], 0));
    api_response(['ok' => true, 'app' => [
        'id' => (int) $app['id'], 'name' => $app['name'], 'icon' => absolute_url(media_url($app['icon'])),
        'summary' => $app['summary'], 'description' => $app['description'], 'category' => $app['category'],
        'size' => $app['size'], 'downloads' => (int) $app['downloads'], 'featured' => (int) $app['featured'] === 1,
        'screenshots' => array_values(array_filter(array_map(fn ($v) => absolute_url(media_url(trim($v))), explode(',', (string) ($app['screenshots'] ?? ''))))),
        'rating' => $rating, 'author' => ['id' => (int) $app['user_id'], 'username' => $app['username'], 'avatar_url' => absolute_url(avatar_url($app))],
        'is_owner' => $user && (int) $app['user_id'] === (int) $user['id'], 'can_manage' => $user && ((int) $app['user_id'] === (int) $user['id'] || is_admin($user)),
        'favorited' => $user ? (int) db_value('SELECT COUNT(*) FROM app_favorites WHERE user_id = ? AND app_id = ?', [(int) $user['id'], $id], 0) > 0 : false,
        'versions' => array_map(fn ($v) => ['id' => (int) $v['id'], 'version' => $v['version'], 'channel' => $v['channel'], 'size' => $v['size'], 'url' => $v['url'], 'changelog' => $v['changelog'], 'created_at' => $v['created_at']], $versions),
        'reviews' => array_map(fn ($r) => ['id' => (int) $r['id'], 'rating' => (int) $r['rating'], 'content' => $r['content'], 'created_at' => $r['created_at'], 'username' => $r['username'], 'avatar_url' => absolute_url(avatar_url($r))], $reviews),
    ]]);
}

function api_app_review(): void
{
    api_require_post();
    $user = api_require_user();
    $appId = (int) api_input('app_id', 0);
    $rating = max(0, min(5, (int) api_input('rating', 0)));
    $content = trim((string) api_input('content', ''));
    if ($content === '' || mb_strlen($content) > 1000) api_fail('评论内容需为 1-1000 字。', 422);
    if (!db_value('SELECT id FROM apps WHERE id = ?', [$appId])) api_fail('应用不存在。', 404);
    db_exec('INSERT INTO app_reviews (app_id, user_id, rating, content) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE rating = VALUES(rating), content = VALUES(content)', [$appId, (int) $user['id'], $rating, $content]);
    api_response(['ok' => true, 'message' => '评论已发布。']);
}

function api_app_favorite(): void
{
    api_require_post();
    $user = api_require_user();
    $appId = (int) api_input('app_id', 0);
    $exists = db_value('SELECT COUNT(*) FROM app_favorites WHERE user_id = ? AND app_id = ?', [(int) $user['id'], $appId], 0);
    if ($exists) db_exec('DELETE FROM app_favorites WHERE user_id = ? AND app_id = ?', [(int) $user['id'], $appId]);
    else db_exec('INSERT INTO app_favorites (user_id, app_id) VALUES (?, ?)', [(int) $user['id'], $appId]);
    api_response(['ok' => true, 'favorited' => !$exists]);
}

function api_app_report(): void
{
    api_require_post();
    $user = api_require_user();
    $appId = (int) api_input('app_id', 0);
    $reason = trim((string) api_input('reason', ''));
    if ($reason === '' || mb_strlen($reason) > 500) api_fail('举报原因需为 1-500 字。', 422);
    db_exec('INSERT INTO app_reports (app_id, user_id, reason) VALUES (?, ?, ?)', [$appId, (int) $user['id'], $reason]);
    api_response(['ok' => true, 'message' => '举报已提交后台。']);
}

function api_app_create(): void
{
    api_require_post();
    $user = api_require_user();
    $name = trim((string) api_input('name', ''));
    $summary = trim((string) api_input('summary', ''));
    $description = trim((string) api_input('description', ''));
    $icon = trim((string) api_input('icon', ''));
    $version = trim((string) api_input('version', '1.0.0'));
    $channel = trim((string) api_input('channel', '官方版'));
    $url = trim((string) api_input('url', ''));
    $size = trim((string) api_input('size', ''));
    $screenshots = trim((string) api_input('screenshots', ''));
    $changelog = trim((string) api_input('changelog', ''));
    if ($name === '' || $summary === '' || $url === '') api_fail('应用名称、简介和下载地址不能为空。', 422);
    $id = db_insert('INSERT INTO apps (user_id, name, icon, summary, description, size, screenshots) VALUES (?, ?, ?, ?, ?, ?, ?)', [(int) $user['id'], $name, $icon, $summary, $description, $size, $screenshots]);
    db_exec('INSERT INTO app_versions (app_id, version, channel, size, url, changelog) VALUES (?, ?, ?, ?, ?, ?)', [$id, $version, $channel, $size, $url, $changelog]);
    api_response(['ok' => true, 'id' => $id, 'message' => '应用已发布。']);
}

function api_app_remove(): void
{
    api_require_post();
    $user = api_require_user();
    $id = (int) api_input('id', 0);
    $app = db_one('SELECT * FROM apps WHERE id = ?', [$id]);
    if (!$app || ((int) $app['user_id'] !== (int) $user['id'] && !is_admin($user))) api_fail('无权操作。', 403);
    db_exec("UPDATE apps SET status = 'removed' WHERE id = ?", [$id]);
    api_response(['ok' => true, 'message' => '应用已下架。']);
}


function api_lanzou_get(): void
{
    $user = api_require_user();
    $row = db_one('SELECT account, cookie, share_url FROM lanzou_accounts WHERE user_id = ?', [(int) $user['id']]);
    api_response(['ok' => true, 'account' => $row['account'] ?? '', 'cookie' => $row['cookie'] ?? '', 'share_url' => $row['share_url'] ?? '']);
}

function api_lanzou_save(): void
{
    api_require_post();
    $user = api_require_user();
    $account = trim((string) api_input('account', ''));
    $password = (string) api_input('password', '');
    $cookie = trim((string) api_input('cookie', ''));
    $share = trim((string) api_input('share_url', ''));
    db_exec('INSERT INTO lanzou_accounts (user_id, account, password, cookie, share_url) VALUES (?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE account = VALUES(account), password = VALUES(password), cookie = VALUES(cookie), share_url = VALUES(share_url)', [(int) $user['id'], $account, $password === '' ? '' : base64_encode($password), $cookie, $share]);
    api_response(['ok' => true, 'message' => '蓝奏云信息已保存。']);
}


function api_lanzou_login(): void
{
    api_require_post();
    $user = api_require_user();
    $account = trim((string) api_input('account', ''));
    $password = (string) api_input('password', '');
    if ($account === '' || $password === '') api_fail('账号和密码不能为空。', 422);
    [$ok, $cookie, $msg] = lanzou_login($account, $password);
    if (!$ok) api_fail($msg, 422);
    db_exec('INSERT INTO lanzou_accounts (user_id, account, password, cookie) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE account=VALUES(account), password=VALUES(password), cookie=VALUES(cookie)', [(int) $user['id'], $account, base64_encode($password), $cookie]);
    api_response(['ok' => true, 'message' => '蓝奏云登录成功，Cookie 已保存。']);
}

function api_lanzou_upload(): void
{
    api_require_post();
    $user = api_require_user();
    $file = $_FILES['apk'] ?? null;
    if (!$file || empty($file['tmp_name'])) api_fail('没有收到 APK 文件。', 422);
    $row = db_one('SELECT * FROM lanzou_accounts WHERE user_id = ?', [(int) $user['id']]);
    if (!$row) api_fail('请先登录蓝奏云。', 422);
    $cookie = (string) ($row['cookie'] ?? '');
    if ($cookie === '') {
        $password = base64_decode((string) ($row['password'] ?? ''), true) ?: '';
        [$ok, $cookie, $msg] = lanzou_login((string) $row['account'], $password);
        if (!$ok) api_fail('蓝奏云 Cookie 已失效：' . $msg, 422);
        db_exec('UPDATE lanzou_accounts SET cookie = ? WHERE user_id = ?', [$cookie, (int) $user['id']]);
    }
    $name = preg_replace('/[^A-Za-z0-9._-]+/', '-', (string) $file['name']) ?: 'app.apk';
    [$ok, $url, $msg] = lanzou_upload_file($cookie, (string) $file['tmp_name'], $name);
    if (!$ok) api_fail($msg, 422);
    api_response(['ok' => true, 'url' => $url, 'message' => '已上传到蓝奏云。']);
}
