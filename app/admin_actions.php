<?php

/* ---------------------------------------------------------------------------
 * 后台写操作
 * ------------------------------------------------------------------------- */

function admin_action(string $route): void
{
    switch ($route) {
        case 'sites.save':
            admin_sites_save();
            break;
        case 'sites.verify':
            admin_sites_verify();
            break;
        case 'sites.delete':
            admin_sites_delete();
            break;
        case 'app.toggle':
            $id=(int)($_POST['id']??0); $status=(string)($_POST['status']??'published');
            db_exec('UPDATE apps SET status=? WHERE id=?', [$status,$id]);
            flash('success','应用状态已更新。'); redirect(admin_url('apps'));
        case 'app.featured':
            $id=(int)($_POST['id']??0);
            db_exec('UPDATE apps SET featured = 1 - featured WHERE id=?', [$id]);
            flash('success','推荐状态已更新。'); redirect(admin_url('apps'));
        case 'app.report.resolve':
            db_exec('UPDATE app_reports SET status=? WHERE id=?', [(string)($_POST['status']??'resolved'),(int)($_POST['id']??0)]);
            flash('success','举报状态已更新。'); redirect(admin_url('app.reports'));
        case 'game.save':
            set_settings(['game_board_earn' => isset($_POST['earn']) ? '1' : '0', 'game_board_loss' => isset($_POST['loss']) ? '1' : '0']);
            flash('success', '游戏排行榜设置已保存。');
            redirect(admin_url('game'));
        case 'game.reset':
            db_exec('TRUNCATE TABLE game_bets');
            flash('success', '游戏排行榜已重置。');
            redirect(admin_url('game'));
        case 'medals.save':
            admin_medals_save();
            break;
        case 'medals.grant':
            admin_medals_grant();
            break;
        case 'medals.delete':
            admin_medals_delete();
            break;
        case 'icons.save':
            admin_icons_save();
            break;
        case 'icons.update':
            admin_icons_update();
            break;
        case 'icons.delete':
            admin_icons_delete();
            break;
        case 'user.update':
            admin_user_update();
            break;
        case 'user.membership':
            admin_user_membership();
            break;
        case 'user.cert':
            admin_user_cert_add();
            break;
        case 'user.cert.remove':
            admin_user_cert_remove();
            break;
        case 'user.notify':
            admin_user_notify();
            break;
        case 'post.action':
            admin_post_action();
            break;
        case 'post.batch':
            admin_post_batch();
            break;
        case 'comment.delete':
            admin_comment_delete();
            break;
        case 'board.save':
            admin_board_save();
            break;
        case 'board.delete':
            admin_board_delete();
            break;
        case 'carousel.save':
            admin_carousel_save();
            break;
        case 'carousel.delete':
            admin_carousel_delete();
            break;
        case 'announcement.save':
            admin_announcement_save();
            break;
        case 'announcement.delete':
            admin_announcement_delete();
            break;
        case 'cert.save':
            admin_cert_save();
            break;
        case 'cert.delete':
            admin_cert_delete();
            break;
        case 'application.review':
            admin_application_review();
            break;
        case 'report.review':
            admin_report_review();
            break;
        case 'report.punish':
            admin_report_punish();
            break;
        case 'report.ai':
            admin_report_ai();
            break;
        case 'appeal.decide':
            admin_appeal_decide();
            break;
        case 'user.punish':
            admin_user_punish();
            break;
        case 'user.lift':
            admin_user_lift();
            break;
        case 'logs.clean':
            admin_logs_clean();
            break;
        case 'link.save':
            admin_link_save();
            break;
        case 'link.delete':
            admin_link_delete();
            break;
        case 'nav.save':
            admin_nav_save();
            break;
        case 'nav.delete':
            admin_nav_delete();
            break;
        case 'level.save':
            admin_level_save();
            break;
        case 'reward.save':
            admin_reward_save();
            break;
        case 'reward.delete':
            admin_reward_delete();
            break;
        case 'settings.save':
            admin_settings_save();
            break;
        case 'seo.save':
            admin_seo_save();
            break;
        case 'seo.submit':
            admin_seo_submit();
            break;
        case 'ai.save':
            admin_ai_save();
            break;
        case 'ai.review':
            admin_ai_review();
            break;
        case 'ai.generate':
            admin_ai_generate();
            break;
        case 'membership.tier.save':
            admin_membership_tier_save();
            break;
        case 'membership.price.save':
            admin_membership_price_save();
            break;
        case 'membership.price.delete':
            admin_membership_price_delete();
            break;
        case 'market.product.save':
            admin_market_product_save();
            break;
        case 'market.product.review':
            admin_market_product_review();
            break;
        case 'app.release.save':
            admin_app_release_save();
            break;
        case 'app.release.delete':
            admin_app_release_delete();
            break;
        case 'app.settings.save':
            admin_app_settings_save();
            break;
        case 'broadcast.send':
            admin_broadcast_send();
            break;
        case 'email.test':
            admin_email_test();
            break;
        default:
            http_response_code(404);
            flash('error', '后台操作不存在。');
            redirect(admin_url('dashboard'));
    }
}

function admin_fail(string $message, string $url): never
{
    flash('error', $message);
    redirect($url);
}

function admin_user_membership(): void
{
    $admin = require_admin();
    $userId = (int) ($_POST['user_id'] ?? 0);
    $type = (string) ($_POST['vip_type'] ?? 'none');
    $duration = (string) ($_POST['duration'] ?? '30');
    $customDays = max(0, (int) ($_POST['custom_days'] ?? 0));
    [$ok, $message] = set_membership($userId, $type, $duration, $customDays);
    if (!$ok) {
        admin_fail($message, admin_url('user', ['id' => $userId]));
    }
    $target = db_one('SELECT username, vip_type, vip_expires_at FROM users WHERE id = ?', [$userId]);
    audit_log(
        'admin',
        'membership.set',
        '设置用户 #' . $userId . '（' . ($target['username'] ?? '') . '）会员：' . $message,
        'user',
        $userId,
        (int) $admin['id']
    );
    notify_user(
        $userId,
        (int) $admin['id'],
        'system',
        '你的会员状态已更新：' . (membership_info($target)['label'] ?: '普通用户') . '。',
        url('user', ['id' => $userId]),
        '会员状态更新',
        '会员状态更新',
        '管理员已将你的会员状态更新为：' . (membership_info($target)['label'] ?: '普通用户') . '。',
        true
    );
    flash('success', '会员状态已更新。');
    redirect(admin_url('user', ['id' => $userId]));
}

function admin_sites_save(): void
{
    $logo = '';
    if (!empty($_FILES['logo']['name'])) {
        try { $logo = upload_image($_FILES['logo'], 'sites'); } catch (Throwable $e) { admin_fail($e->getMessage(), admin_url('sites')); }
    }
    [$ok, $message] = site_add(
        (string) ($_POST['name'] ?? ''),
        (string) ($_POST['domain'] ?? ''),
        (string) ($_POST['description'] ?? ''),
        $logo,
        isset($_POST['verified'])
    );
    flash($ok ? 'success' : 'error', $message);
    redirect(admin_url('sites'));
}

function admin_sites_verify(): void
{
    $id = (int) ($_POST['id'] ?? 0);
    db_exec('UPDATE sites SET verified = IF(verified = 1, 0, 1) WHERE id = ?', [$id]);
    redirect(admin_url('sites'));
}

function admin_sites_delete(): void
{
    db_exec('DELETE FROM sites WHERE id = ?', [(int) ($_POST['id'] ?? 0)]);
    redirect(admin_url('sites'));
}

function admin_medals_save(): void
{
    $name = trim((string) ($_POST['name'] ?? ''));
    if ($name === '' || empty($_FILES['image']['name'])) {
        flash('error', '勋章名称和图片不能为空。');
        redirect(admin_url('medals'));
    }
    try { $image = upload_image($_FILES['image'], 'medals'); }
    catch (Throwable $e) { admin_fail($e->getMessage(), admin_url('medals')); }
    db_exec('INSERT INTO medals (name, image, description, sort, enabled) VALUES (?, ?, ?, ?, 1)', [
        $name, $image, trim((string) ($_POST['description'] ?? '')), (int) ($_POST['sort'] ?? 0),
    ]);
    flash('success', '勋章已添加。');
    redirect(admin_url('medals'));
}

function admin_medals_grant(): void
{
    $userId = (int) ($_POST['user_id'] ?? 0);
    $medalId = (int) ($_POST['medal_id'] ?? 0);
    if ($userId <= 0 || $medalId <= 0) admin_fail('用户或勋章无效。', admin_url('medals'));
    db_exec('INSERT IGNORE INTO user_medals (user_id, medal_id) VALUES (?, ?)', [$userId, $medalId]);
    flash('success', '勋章已授予。');
    redirect(admin_url('medals'));
}

function admin_medals_delete(): void
{
    $id = (int) ($_POST['id'] ?? 0);
    db_exec('DELETE FROM user_medals WHERE medal_id = ?', [$id]);
    db_exec('DELETE FROM medals WHERE id = ?', [$id]);
    redirect(admin_url('medals'));
}

function admin_icons_save(): void
{
    $name = trim((string) ($_POST['name'] ?? ''));
    if ($name === '' || empty($_FILES['image']['name'])) {
        flash('error', '图标名称和图片不能为空。');
        redirect(admin_url('icons'));
    }
    try { $image = upload_image($_FILES['image'], 'icons'); }
    catch (Throwable $e) { admin_fail($e->getMessage(), admin_url('icons')); }
    $alias = (string) ($_POST['alias'] ?? '');
    if (!in_array($alias, ['', 'default', 'alt'], true)) $alias = '';
    $limited = isset($_POST['limited']) ? 1 : 0;
    $until = trim((string) ($_POST['available_until'] ?? ''));
    $until = $until !== '' ? date('Y-m-d H:i:s', strtotime($until)) : null;
    $keep = isset($_POST['keep_if_used']) ? 1 : 0;
    db_exec('INSERT INTO app_icons (name, image, alias, is_default, enabled, sort, limited, available_until, keep_if_used) VALUES (?, ?, ?, 0, 1, ?, ?, ?, ?)', [
        $name, $image, $alias, (int) ($_POST['sort'] ?? 0), $limited, $until, $keep,
    ]);
    flash('success', '图标已添加。');
    redirect(admin_url('icons'));
}

function admin_icons_update(): void
{
    $id = (int) ($_POST['id'] ?? 0);
    $icon = db_one('SELECT * FROM app_icons WHERE id = ?', [$id]);
    if (!$icon) admin_fail('图标不存在。', admin_url('icons'));
    $image = $icon['image'];
    if (!empty($_FILES['image']['name'])) {
        try { $image = upload_image($_FILES['image'], 'icons'); }
        catch (Throwable $e) { admin_fail($e->getMessage(), admin_url('icons')); }
    }
    $alias = (string) ($_POST['alias'] ?? '');
    if (!in_array($alias, ['', 'default', 'alt'], true)) $alias = '';
    $until = trim((string) ($_POST['available_until'] ?? ''));
    $until = $until !== '' ? date('Y-m-d H:i:s', strtotime($until)) : null;
    db_exec('UPDATE app_icons SET name = ?, image = ?, alias = ?, enabled = ?, sort = ?, limited = ?, available_until = ?, keep_if_used = ? WHERE id = ?', [
        trim((string) ($_POST['name'] ?? $icon['name'])),
        $image,
        $alias,
        isset($_POST['enabled']) ? 1 : 0,
        (int) ($_POST['sort'] ?? $icon['sort']),
        isset($_POST['limited']) ? 1 : 0,
        $until,
        isset($_POST['keep_if_used']) ? 1 : 0,
        $id,
    ]);
    flash('success', '图标已更新。');
    redirect(admin_url('icons'));
}

function admin_icons_delete(): void
{
    db_exec('DELETE FROM app_icons WHERE id = ?', [(int) ($_POST['id'] ?? 0)]);
    redirect(admin_url('icons'));
}

function admin_user_update(): void
{
    $admin = require_admin();
    $id = (int) ($_POST['id'] ?? 0);
    $user = db_one('SELECT * FROM users WHERE id = ?', [$id]);
    if (!$user) {
        admin_fail('用户不存在。', admin_url('users'));
    }
    $username = normalize_username((string) ($_POST['username'] ?? ''));
    $email = mb_strtolower(trim((string) ($_POST['email'] ?? '')));
    $role = (string) ($_POST['role'] ?? 'user');
    $status = (string) ($_POST['status'] ?? 'active');
    $bio = trim((string) ($_POST['bio'] ?? ''));
    $exp = max(0, (int) ($_POST['exp'] ?? 0));
    $coins = max(0, (int) ($_POST['coins'] ?? 0));
    if (!username_is_valid($username)) {
        admin_fail('用户名格式不正确。', admin_url('user', ['id' => $id]));
    }
    if ($email !== '' && !valid_email($email)) {
        admin_fail('邮箱格式不正确。', admin_url('user', ['id' => $id]));
    }
    if (!in_array($role, ['user', 'admin'], true) || !in_array($status, ['active', 'banned'], true)) {
        admin_fail('角色或状态无效。', admin_url('user', ['id' => $id]));
    }
    if ($id === (int) $admin['id'] && ($role !== 'admin' || $status !== 'active')) {
        admin_fail('不能封禁或降级当前登录的管理员账号。', admin_url('user', ['id' => $id]));
    }
    if ($user['role'] === 'admin' && ($role !== 'admin' || $status !== 'active')) {
        $adminCount = (int) db_value("SELECT COUNT(*) FROM users WHERE role = 'admin' AND status = 'active'", [], 0);
        if ($adminCount <= 1) {
            admin_fail('必须保留至少一个可用的管理员账号。', admin_url('user', ['id' => $id]));
        }
    }
    if (db_value('SELECT COUNT(*) FROM users WHERE username = ? AND id <> ?', [$username, $id], 0) > 0) {
        admin_fail('用户名已被使用。', admin_url('user', ['id' => $id]));
    }
    if ($email !== '' && db_value('SELECT COUNT(*) FROM users WHERE email = ? AND id <> ?', [$email, $id], 0) > 0) {
        admin_fail('邮箱已被使用。', admin_url('user', ['id' => $id]));
    }
    if (mb_strlen($bio) > 500) {
        admin_fail('简介不能超过 500 个字符。', admin_url('user', ['id' => $id]));
    }
    $emailVerified = isset($_POST['email_verified']) ? 'NOW()' : 'NULL';
    $password = (string) ($_POST['new_password'] ?? '');
    $sql = "UPDATE users SET username = ?, email = ?, bio = ?, role = ?, status = ?, exp = ?, coins = ?, email_verified_at = {$emailVerified} WHERE id = ?";
    $params = [$username, $email !== '' ? $email : null, $bio, $role, $status, $exp, $coins, $id];
    db_exec($sql, $params);
    if (mb_strlen($password) > 0) {
        if (mb_strlen($password) < 8 || mb_strlen($password) > 72) {
            admin_fail('新密码长度需为 8-72 位。', admin_url('user', ['id' => $id]));
        }
        db_exec('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($password, PASSWORD_BCRYPT), $id]);
    }
    recalculate_level($id);
    audit_log('admin', 'user.update', '更新用户 #' . $id . '（' . $username . '）资料，角色 ' . $role . '，状态 ' . $status, 'user', $id, (int) $admin['id']);
    flash('success', '用户资料已更新。');
    redirect(admin_url('user', ['id' => $id]));
}

function admin_user_cert_add(): void
{
    $admin = require_admin();
    $userId = (int) ($_POST['user_id'] ?? 0);
    $certId = (int) ($_POST['cert_id'] ?? 0);
    $cert = db_one('SELECT * FROM certifications WHERE id = ?', [$certId]);
    if (!$cert || !db_one('SELECT id FROM users WHERE id = ?', [$userId])) {
        admin_fail('用户或认证不存在。', admin_url('user', ['id' => $userId]));
    }
    db_exec('INSERT IGNORE INTO user_certifications (user_id, cert_id, granted_by) VALUES (?, ?, ?)', [$userId, $certId, (int) current_user()['id']]);
    $target = db_one('SELECT * FROM users WHERE id = ?', [$userId]);
    notify_user($userId, (int) current_user()['id'], 'system', '你已获得「' . $cert['name'] . '」认证。', url('user', ['id' => $userId]), '你获得了新认证');
    audit_log('admin', 'cert.grant', '授予用户 #' . $userId . '（' . $target['username'] . '）认证「' . $cert['name'] . '」', 'user', $userId, (int) $admin['id']);
    flash('success', '认证已授予。');
    redirect(admin_url('user', ['id' => $userId]));
}

function admin_user_cert_remove(): void
{
    $admin = require_admin();
    $userId = (int) ($_POST['user_id'] ?? 0);
    $certId = (int) ($_POST['cert_id'] ?? 0);
    $cert = db_one('SELECT * FROM certifications WHERE id = ?', [$certId]);
    db_exec('DELETE FROM user_certifications WHERE user_id = ? AND cert_id = ?', [$userId, $certId]);
    audit_log('admin', 'cert.revoke', '移除用户 #' . $userId . ' 的认证「' . (string) ($cert['name'] ?? $certId) . '」', 'user', $userId, (int) $admin['id']);
    flash('success', '认证已移除。');
    redirect(admin_url('user', ['id' => $userId]));
}

function admin_user_notify(): void
{
    $admin = require_admin();
    $userId = (int) ($_POST['user_id'] ?? 0);
    $title = trim((string) ($_POST['title'] ?? ''));
    $content = trim((string) ($_POST['content'] ?? $_POST['message'] ?? ''));
    if (!db_one('SELECT id FROM users WHERE id = ?', [$userId])) {
        admin_fail('用户不存在。', admin_url('users'));
    }
    if ($title === '' || mb_strlen($title) > 120) {
        admin_fail('消息标题不能为空，且不能超过 120 个字符。', admin_url('user', ['id' => $userId]));
    }
    if ($content === '' || mb_strlen($content) > 20000) {
        admin_fail('消息内容不能为空，且不能超过 20000 个字符。', admin_url('user', ['id' => $userId]));
    }
    notify_user(
        $userId,
        (int) $admin['id'],
        'system',
        mb_substr($content, 0, 500),
        url('notifications'),
        '来自管理员的消息：' . $title,
        $title,
        $content,
        true
    );
    flash('success', '系统消息已发送。');
    redirect(admin_url('user', ['id' => $userId]) . '#notify');
}

function admin_post_action(): void
{
    require_admin();
    $id = (int) ($_POST['id'] ?? 0);
    $action = (string) ($_POST['action'] ?? '');
    $post = db_one('SELECT * FROM posts WHERE id = ?', [$id]);
    if (!$post) {
        admin_fail('帖子不存在或已经被彻底删除。', admin_url('posts'));
    }
    switch ($action) {
        case 'pin':
            db_exec('UPDATE posts SET is_pinned = ? WHERE id = ?', [(int) $post['is_pinned'] === 1 ? 0 : 1, $id]);
            flash('success', '置顶状态已更新。');
            break;
        case 'feature':
            db_exec('UPDATE posts SET is_featured = ?, featured_by = ? WHERE id = ?', [(int) $post['is_featured'] === 1 ? 0 : 1, (int) current_user()['id'], $id]);
            flash('success', '精选状态已更新。');
            break;
        case 'delete':
            db_exec('UPDATE posts SET status = "deleted" WHERE id = ?', [$id]);
            flash('success', '帖子已移入回收站，可随时恢复或彻底删除。');
            break;
        case 'restore':
            db_exec('UPDATE posts SET status = "published" WHERE id = ?', [$id]);
            flash('success', '帖子已恢复。');
            break;
        case 'purge':
            purge_posts([$id]);
            flash('success', '帖子已彻底删除，相关评论、点赞、收藏、打赏与通知已一并清理。');
            break;
        case 'clear_review':
            db_exec('UPDATE posts SET needs_manual_review = 0 WHERE id = ?', [$id]);
            flash('success', '已清除人工审核标记，帖子保持当前状态。');
            break;
        default:
            admin_fail('操作无效。', admin_url('posts'));
    }
    audit_log('admin', 'post.' . $action, '后台' . $action . '帖子 #' . $id . '（' . text_excerpt((string) $post['title'], 50) . '）', 'post', $id, (int) current_user()['id']);
    redirect(admin_url('posts'));
}

function admin_post_batch(): void
{
    require_admin();
    $ids = array_values(array_unique(array_filter(array_map('intval', (array) ($_POST['ids'] ?? [])), fn ($id) => $id > 0)));
    $action = (string) ($_POST['action'] ?? '');
    if ($ids === []) {
        admin_fail('请先选择要处理的帖子。', admin_url('posts'));
    }
    if (!in_array($action, ['purge', 'delete', 'restore'], true)) {
        admin_fail('批量操作无效。', admin_url('posts'));
    }

    if ($action === 'purge') {
        $count = purge_posts($ids);
        flash('success', '已彻底删除 ' . $count . ' 篇帖子，相关互动数据已清理。');
    } else {
        $status = $action === 'restore' ? 'published' : 'deleted';
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $count = db_exec("UPDATE posts SET status = ? WHERE id IN ({$placeholders})", array_merge([$status], $ids));
        flash('success', $action === 'restore' ? '已恢复 ' . $count . ' 篇帖子。' : '已将 ' . $count . ' 篇帖子移入回收站。');
    }
    audit_log('admin', 'post.batch.' . $action, '批量' . $action . '帖子 ' . $count . ' 篇', 'post', null, (int) current_user()['id']);
    redirect(admin_url('posts'));
}

function purge_posts(array $ids): int
{
    $ids = array_values(array_unique(array_filter(array_map('intval', $ids), fn ($id) => $id > 0)));
    if ($ids === []) {
        return 0;
    }
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $posts = db_all("SELECT id, cover, content FROM posts WHERE id IN ({$placeholders})", $ids);
    if ($posts === []) {
        return 0;
    }
    $postIds = array_map(fn ($post) => (int) $post['id'], $posts);
    $postPlaceholders = implode(',', array_fill(0, count($postIds), '?'));
    $commentIds = array_map(
        fn ($row) => (int) $row['id'],
        db_all("SELECT id FROM comments WHERE post_id IN ({$postPlaceholders})", $postIds)
    );

    db_transaction(function (PDO $pdo) use ($postIds, $postPlaceholders, $commentIds) {
        if ($commentIds !== []) {
            $commentPlaceholders = implode(',', array_fill(0, count($commentIds), '?'));
            $pdo->prepare("DELETE FROM comment_likes WHERE comment_id IN ({$commentPlaceholders})")->execute($commentIds);
        }
        $pdo->prepare("DELETE FROM comments WHERE post_id IN ({$postPlaceholders})")->execute($postIds);
        $pdo->prepare("DELETE FROM post_likes WHERE post_id IN ({$postPlaceholders})")->execute($postIds);
        $pdo->prepare("DELETE FROM post_favorites WHERE post_id IN ({$postPlaceholders})")->execute($postIds);
        $pdo->prepare("DELETE FROM post_rewards WHERE post_id IN ({$postPlaceholders})")->execute($postIds);

        $notificationWhere = [];
        $notificationParams = [];
        foreach ($postIds as $postId) {
            $notificationWhere[] = '(link LIKE ? OR link LIKE ?)';
            $notificationParams[] = '%r=post&id=' . $postId;
            $notificationParams[] = '%r=post&id=' . $postId . '#%';
        }
        $pdo->prepare('DELETE FROM notifications WHERE ' . implode(' OR ', $notificationWhere))->execute($notificationParams);
        $pdo->prepare("DELETE FROM posts WHERE id IN ({$postPlaceholders})")->execute($postIds);
    });

    delete_post_uploaded_media($posts);
    return count($postIds);
}

function normalize_uploaded_media_path(string $url): ?string
{
    $url = html_entity_decode(trim($url), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    if ($url === '') {
        return null;
    }
    if (preg_match('#^https?://#i', $url)) {
        $path = parse_url($url, PHP_URL_PATH);
        $url = is_string($path) ? $path : '';
    }
    $url = ltrim($url, '/');
    $base = ltrim(LXL_BASE_PATH, '/');
    if ($base !== '' && str_starts_with($url, $base . '/')) {
        $url = substr($url, strlen($base) + 1);
    }
    if (!preg_match('#^uploads/posts/[A-Za-z0-9_./-]+\.(?:jpe?g|png|webp|gif)$#i', $url) || str_contains($url, '..')) {
        return null;
    }
    return $url;
}

function delete_post_uploaded_media(array $posts): void
{
    $paths = [];
    foreach ($posts as $post) {
        $candidate = normalize_uploaded_media_path((string) ($post['cover'] ?? ''));
        if ($candidate !== null) {
            $paths[] = $candidate;
        }
        if (preg_match_all('/<img[^>]+src=["\']([^"\']+)["\']/i', (string) ($post['content'] ?? ''), $matches)) {
            foreach ($matches[1] as $src) {
                $candidate = normalize_uploaded_media_path($src);
                if ($candidate !== null) {
                    $paths[] = $candidate;
                }
            }
        }
    }
    $paths = array_values(array_unique($paths));
    if ($paths === []) {
        return;
    }
    $uploadsRoot = realpath(LXL_UPLOADS);
    if ($uploadsRoot === false) {
        return;
    }
    foreach ($paths as $path) {
        $like = like_escape($path);
        $references = (int) db_value(
            'SELECT
                (SELECT COUNT(*) FROM posts WHERE cover LIKE ? OR content LIKE ?)
                + (SELECT COUNT(*) FROM carousels WHERE image LIKE ?)
                + (SELECT COUNT(*) FROM announcements WHERE content LIKE ?)
                + (SELECT COUNT(*) FROM settings WHERE svalue LIKE ?)
                + (SELECT COUNT(*) FROM friend_links WHERE logo LIKE ?)',
            array_fill(0, 6, $like),
            0
        );
        if ($references > 0) {
            continue;
        }
        $relative = substr($path, strlen('uploads/'));
        $file = realpath(LXL_UPLOADS . '/' . $relative);
        if ($file !== false && str_starts_with($file, $uploadsRoot . DIRECTORY_SEPARATOR) && is_file($file)) {
            @unlink($file);
        }
    }
}

function admin_comment_delete(): void
{
    require_admin();
    $id = (int) ($_POST['id'] ?? 0);
    $comment = comment_by_id($id);
    if (!$comment) {
        admin_fail('评论不存在。', admin_url('comments'));
    }
    db_exec('UPDATE comments SET status = "deleted" WHERE id = ? OR parent_id = ?', [$id, $id]);
    sync_post_counters((int) $comment['post_id']);
    audit_log('admin', 'comment.delete', '删除评论 #' . $id . '：' . text_excerpt((string) $comment['content'], 60), 'comment', $id, (int) current_user()['id']);
    flash('success', '评论已删除。');
    redirect(admin_url('comments'));
}

function admin_board_save(): void
{
    require_admin();
    $id = (int) ($_POST['id'] ?? 0);
    $name = trim((string) ($_POST['name'] ?? ''));
    $slug = trim((string) ($_POST['slug'] ?? ''));
    $description = trim((string) ($_POST['description'] ?? ''));
    $icon = trim((string) ($_POST['icon'] ?? 'board')) ?: 'board';
    $color = trim((string) ($_POST['color'] ?? '#6750A4'));
    $sort = (int) ($_POST['sort'] ?? 0);
    $status = (string) ($_POST['status'] ?? 'active');
    if (mb_strlen($name) < 1 || mb_strlen($name) > 40) {
        admin_fail('板块名称需为 1-40 个字符。', admin_url('board', ['id' => $id]));
    }
    if ($slug === '') {
        $slug = 'board-' . ($id > 0 ? $id : time());
    }
    if (!preg_match('/^[a-z0-9\-]{2,60}$/', $slug)) {
        admin_fail('板块标识只能使用小写字母、数字和短横线。', admin_url('board', ['id' => $id]));
    }
    if (!preg_match('/^#[0-9a-f]{6}$/i', $color)) {
        $color = '#6750A4';
    }
    if (!in_array($status, ['active', 'hidden'], true)) {
        $status = 'active';
    }
    if (db_value('SELECT COUNT(*) FROM boards WHERE slug = ? AND id <> ?', [$slug, $id], 0) > 0) {
        admin_fail('板块标识已被使用。', admin_url('board', ['id' => $id]));
    }
    $ownerId = (int) ($_POST['owner_id'] ?? 0);
    $coowners = array_values(array_unique(array_filter(array_map('intval', (array) ($_POST['coowner_ids'] ?? [])))));
    $coowners = array_slice(array_values(array_filter($coowners, fn ($uid) => $uid > 0 && $uid !== $ownerId)), 0, 3);
    if ($ownerId > 0 && !db_one('SELECT id FROM users WHERE id = ?', [$ownerId])) {
        admin_fail('板块主不存在。', admin_url('board', ['id' => $id]));
    }
    foreach ($coowners as $uid) {
        if (!db_one('SELECT id FROM users WHERE id = ?', [$uid])) {
            admin_fail('副板块主不存在。', admin_url('board', ['id' => $id]));
        }
    }
    $newId = db_transaction(function (PDO $pdo) use ($id, $name, $slug, $description, $icon, $color, $sort, $status, $ownerId, $coowners) {
        if ($id > 0) {
            $pdo->prepare('UPDATE boards SET name = ?, slug = ?, description = ?, icon = ?, color = ?, sort = ?, status = ? WHERE id = ?')
                ->execute([$name, $slug, $description, $icon, $color, $sort, $status, $id]);
            $boardId = $id;
            $pdo->prepare('DELETE FROM board_moderators WHERE board_id = ?')->execute([$boardId]);
        } else {
            $pdo->prepare('INSERT INTO boards (name, slug, description, icon, color, sort, status) VALUES (?, ?, ?, ?, ?, ?, ?)')
                ->execute([$name, $slug, $description, $icon, $color, $sort, $status]);
            $boardId = (int) $pdo->lastInsertId();
        }
        if ($ownerId > 0) {
            $pdo->prepare('INSERT INTO board_moderators (board_id, user_id, role) VALUES (?, ?, "owner")')->execute([$boardId, $ownerId]);
        }
        foreach ($coowners as $uid) {
            $pdo->prepare('INSERT INTO board_moderators (board_id, user_id, role) VALUES (?, ?, "coowner")')->execute([$boardId, $uid]);
        }
        return $boardId;
    });
    flash('success', '板块已保存。');
    redirect(admin_url('board', ['id' => $newId]));
}

function admin_board_delete(): void
{
    require_admin();
    $id = (int) ($_POST['id'] ?? 0);
    $count = (int) db_value('SELECT COUNT(*) FROM posts WHERE board_id = ?', [$id], 0);
    if ($count > 0) {
        admin_fail('该板块下还有 ' . $count . ' 篇帖子，不能删除。可以先将板块设为隐藏。', admin_url('board', ['id' => $id]));
    }
    db_transaction(function (PDO $pdo) use ($id) {
        $pdo->prepare('DELETE FROM board_moderators WHERE board_id = ?')->execute([$id]);
        $pdo->prepare('DELETE FROM boards WHERE id = ?')->execute([$id]);
    });
    flash('success', '板块已删除。');
    redirect(admin_url('boards'));
}

function admin_carousel_save(): void
{
    require_admin();
    $id = (int) ($_POST['id'] ?? 0);
    $title = trim((string) ($_POST['title'] ?? ''));
    $subtitle = trim((string) ($_POST['subtitle'] ?? ''));
    $image = trim((string) ($_POST['image'] ?? ''));
    $link = trim((string) ($_POST['link'] ?? ''));
    $sort = (int) ($_POST['sort'] ?? 0);
    $enabled = isset($_POST['enabled']) ? 1 : 0;
    if ($title === '') {
        admin_fail('轮播标题不能为空。', admin_url('carousels'));
    }
    if (!empty($_FILES['image_file']['name'])) {
        try {
            $image = upload_image($_FILES['image_file'], 'carousel');
        } catch (RuntimeException $e) {
            admin_fail($e->getMessage(), admin_url('carousels'));
        }
    }
    if ($image === '') {
        admin_fail('请填写图片地址或上传图片。', admin_url('carousels'));
    }
    if (preg_match('/^\s*javascript:/i', $image) || !preg_match('#^(https?://|uploads/|assets/|/)#i', $image)) {
        admin_fail('图片地址格式无效。', admin_url('carousels'));
    }
    if ($link !== '' && !preg_match('#^(https?://|index\.php\?|admin\.php\?|/|#)#i', $link)) {
        admin_fail('跳转链接格式无效。', admin_url('carousels'));
    }
    if ($id > 0) {
        db_exec('UPDATE carousels SET title = ?, subtitle = ?, image = ?, link = ?, sort = ?, enabled = ? WHERE id = ?', [$title, $subtitle, $image, $link, $sort, $enabled, $id]);
    } else {
        db_insert('INSERT INTO carousels (title, subtitle, image, link, sort, enabled) VALUES (?, ?, ?, ?, ?, ?)', [$title, $subtitle, $image, $link, $sort, $enabled]);
    }
    flash('success', '轮播图已保存。');
    redirect(admin_url('carousels'));
}

function admin_carousel_delete(): void
{
    require_admin();
    $id = (int) ($_POST['id'] ?? 0);
    db_exec('DELETE FROM carousels WHERE id = ?', [$id]);
    flash('success', '轮播图已删除。');
    redirect(admin_url('carousels'));
}

function admin_announcement_save(): void
{
    require_admin();
    $id = (int) ($_POST['id'] ?? 0);
    $title = trim((string) ($_POST['title'] ?? ''));
    $content = sanitize_html((string) ($_POST['content'] ?? ''));
    $mode = (string) ($_POST['display_mode'] ?? 'daily');
    $enabled = isset($_POST['enabled']) ? 1 : 0;
    $sort = (int) ($_POST['sort'] ?? 0);
    $starts = trim((string) ($_POST['starts_at'] ?? ''));
    $ends = trim((string) ($_POST['ends_at'] ?? ''));
    if ($title === '' || plain_text_from_html($content) === '') {
        admin_fail('公告标题和内容不能为空。', admin_url('announcements'));
    }
    if (!in_array($mode, ['every', 'daily', 'once'], true)) {
        $mode = 'daily';
    }
    $startsAt = $starts !== '' ? date('Y-m-d H:i:s', strtotime($starts)) : null;
    $endsAt = $ends !== '' ? date('Y-m-d H:i:s', strtotime($ends)) : null;
    if ($id > 0) {
        db_exec('UPDATE announcements SET title = ?, content = ?, display_mode = ?, enabled = ?, sort = ?, starts_at = ?, ends_at = ? WHERE id = ?', [$title, $content, $mode, $enabled, $sort, $startsAt, $endsAt, $id]);
    } else {
        db_insert('INSERT INTO announcements (title, content, display_mode, enabled, sort, starts_at, ends_at) VALUES (?, ?, ?, ?, ?, ?, ?)', [$title, $content, $mode, $enabled, $sort, $startsAt, $endsAt]);
    }
    flash('success', '公告已保存。');
    redirect(admin_url('announcements'));
}

function admin_announcement_delete(): void
{
    require_admin();
    $id = (int) ($_POST['id'] ?? 0);
    db_exec('DELETE FROM announcements WHERE id = ?', [$id]);
    flash('success', '公告已删除。');
    redirect(admin_url('announcements'));
}

function admin_cert_save(): void
{
    require_admin();
    $id = (int) ($_POST['id'] ?? 0);
    $code = strtolower(trim((string) ($_POST['code'] ?? '')));
    $name = trim((string) ($_POST['name'] ?? ''));
    $type = (string) ($_POST['type'] ?? 'official');
    $color = trim((string) ($_POST['color'] ?? '#1A73E8'));
    $description = trim((string) ($_POST['description'] ?? ''));
    $conditions = trim((string) ($_POST['conditions'] ?? ''));
    $enabled = isset($_POST['enabled']) ? 1 : 0;
    $sort = (int) ($_POST['sort'] ?? 0);
    if (!preg_match('/^[a-z0-9_-]{2,40}$/', $code) || $name === '') {
        admin_fail('认证标识或名称格式不正确。', admin_url('certifications'));
    }
    if (!in_array($type, ['official', 'user', 'sponsor'], true)) {
        admin_fail('认证类型无效。', admin_url('certifications'));
    }
    if (!preg_match('/^#[0-9a-f]{6}$/i', $color)) {
        $color = '#1A73E8';
    }
    if (db_value('SELECT COUNT(*) FROM certifications WHERE code = ? AND id <> ?', [$code, $id], 0) > 0) {
        admin_fail('认证标识已被使用。', admin_url('certifications'));
    }
    if ($id > 0) {
        db_exec('UPDATE certifications SET code = ?, name = ?, type = ?, color = ?, description = ?, conditions = ?, enabled = ?, sort = ? WHERE id = ?', [$code, $name, $type, $color, $description, $conditions, $enabled, $sort, $id]);
    } else {
        db_insert('INSERT INTO certifications (code, name, type, color, description, conditions, enabled, sort) VALUES (?, ?, ?, ?, ?, ?, ?, ?)', [$code, $name, $type, $color, $description, $conditions, $enabled, $sort]);
    }
    flash('success', '认证配置已保存。');
    redirect(admin_url('certifications'));
}

function admin_cert_delete(): void
{
    require_admin();
    $id = (int) ($_POST['id'] ?? 0);
    db_transaction(function (PDO $pdo) use ($id) {
        $pdo->prepare('DELETE FROM user_certifications WHERE cert_id = ?')->execute([$id]);
        $pdo->prepare('DELETE FROM certifications WHERE id = ?')->execute([$id]);
    });
    flash('success', '认证已删除，相关用户的认证也已移除。');
    redirect(admin_url('certifications'));
}

function admin_application_review(): void
{
    $admin = require_admin();
    $id = (int) ($_POST['id'] ?? 0);
    $decision = (string) ($_POST['decision'] ?? '');
    $certId = (int) ($_POST['cert_id'] ?? 0);
    $note = trim((string) ($_POST['admin_note'] ?? ''));
    $application = db_one('SELECT * FROM verify_applications WHERE id = ?', [$id]);
    if (!$application || $application['status'] !== 'pending') {
        admin_fail('申请不存在或已经处理过。', admin_url('applications'));
    }
    if (!in_array($decision, ['approve', 'reject'], true)) {
        admin_fail('处理方式无效。', admin_url('applications'));
    }
    $user = db_one('SELECT * FROM users WHERE id = ?', [(int) $application['user_id']]);
    if (!$user) {
        admin_fail('申请人不存在。', admin_url('applications'));
    }
    if (mb_strlen($note) > 500) {
        admin_fail('审核备注不能超过 500 个字符。', admin_url('applications'));
    }
    if ($decision === 'approve') {
        $cert = db_one('SELECT * FROM certifications WHERE id = ? AND enabled = 1', [$certId]);
        if (!$cert || $cert['type'] !== $application['type']) {
            admin_fail('请选择与申请类型匹配的有效认证。', admin_url('applications'));
        }
        db_transaction(function (PDO $pdo) use ($id, $application, $certId, $admin, $note) {
            $pdo->prepare('UPDATE verify_applications SET status = "approved", admin_note = ?, reviewed_by = ?, reviewed_at = NOW() WHERE id = ?')
                ->execute([$note, (int) $admin['id'], $id]);
            $pdo->prepare('INSERT IGNORE INTO user_certifications (user_id, cert_id, granted_by) VALUES (?, ?, ?)')
                ->execute([(int) $application['user_id'], $certId, (int) $admin['id']]);
        });
        notify_verification_result($user, true, $application['type'], $note);
        audit_log('moderation', 'verify.approve', '通过用户 #' . (int) $application['user_id'] . ' 的认证申请 #' . $id, 'verify_application', $id, (int) $admin['id']);
        flash('success', '申请已通过，认证已授予。');
    } else {
        db_exec('UPDATE verify_applications SET status = "rejected", admin_note = ?, reviewed_by = ?, reviewed_at = NOW() WHERE id = ?', [$note, (int) $admin['id'], $id]);
        notify_verification_result($user, false, $application['type'], $note);
        audit_log('moderation', 'verify.reject', '驳回用户 #' . (int) $application['user_id'] . ' 的认证申请 #' . $id, 'verify_application', $id, (int) $admin['id']);
        flash('success', '申请已拒绝。');
    }
    redirect(admin_url('applications'));
}

/* ---------------------------------------------------------------------------
 * 举报、申诉与操作日志
 * ------------------------------------------------------------------------- */

function admin_report_review(): void
{
    $admin = require_admin();
    $id = (int) ($_POST['id'] ?? 0);
    $decision = (string) ($_POST['decision'] ?? '');
    $resolution = trim((string) ($_POST['resolution'] ?? ''));
    $punishType = (string) ($_POST['punish_type'] ?? 'none');
    $punishDays = (int) ($_POST['punish_days'] ?? 0);
    if (!in_array($decision, ['approve', 'reject'], true)) {
        admin_fail('处理方式无效。', admin_url('reports'));
    }
    $report = db_one('SELECT * FROM reports WHERE id = ?', [$id]);
    if (!$report) {
        admin_fail('举报不存在。', admin_url('reports'));
    }
    if (in_array($report['status'], ['resolved', 'rejected'], true)) {
        admin_fail('这条举报已经处理过了。', admin_url('reports'));
    }
    if (mb_strlen($resolution) > 500) {
        admin_fail('处理说明不能超过 500 个字符。', admin_url('reports', ['status' => 'all']));
    }
    $target = report_target((string) $report['type'], (int) $report['target_id']);
    $reporterId = (int) $report['reporter_id'];

    if ($decision === 'reject') {
        $note = $resolution !== '' ? $resolution : '经人工复核，举报不成立。';
        db_exec(
            "UPDATE reports SET status = 'rejected', resolution = ?, reviewed_by = ?, reviewed_at = NOW() WHERE id = ?",
            [mb_substr($note, 0, 500), (int) $admin['id'], $id]
        );
        notify_user($reporterId, (int) $admin['id'], 'system', '你的举报未通过人工复核：' . $note, url('report', ['id' => $id]), '举报处理结果');
        audit_log('moderation', 'report.reject', '驳回举报 #' . $id . '：' . $note, 'report', $id, (int) $admin['id']);
        flash('success', '举报已驳回。');
        redirect(admin_url('reports', ['status' => 'all']));
    }

    if (!in_array($punishType, ['none', 'mute', 'ban'], true)) {
        $punishType = 'none';
    }
    if ($punishType !== 'none' && $target !== null) {
        $reason = $resolution !== '' ? $resolution : '举报成立，内容违反社区规范。';
        [$ok, $message] = apply_punishment((int) $target['owner_id'], $punishType, $punishDays, $reason, (int) $admin['id'], $id);
        if (!$ok) {
            db_exec(
                "UPDATE reports SET status = 'resolved', resolution = ?, reviewed_by = ?, reviewed_at = NOW() WHERE id = ?",
                [mb_substr('举报成立（未处罚：' . $message . '）' . $resolution, 0, 500), (int) $admin['id'], $id]
            );
            notify_user($reporterId, (int) $admin['id'], 'system', '你的举报已处理：' . $message, url('report', ['id' => $id]), '举报处理结果');
            audit_log('moderation', 'report.resolve', '处理举报 #' . $id . '，未处罚：' . $message, 'report', $id, (int) $admin['id']);
            flash('warning', '举报已标记处理，但未执行处罚：' . $message);
            redirect(admin_url('reports', ['status' => 'all']));
        }
        notify_user($reporterId, (int) $admin['id'], 'system', '你的举报已处理：' . $message, url('report', ['id' => $id]), '举报处理结果');
        flash('success', '举报已处理并执行处罚：' . $message);
        redirect(admin_url('reports', ['status' => 'all']));
    }

    $note = $resolution !== '' ? $resolution : '举报成立，已记录处理。';
    db_exec(
        "UPDATE reports SET status = 'resolved', resolution = ?, reviewed_by = ?, reviewed_at = NOW() WHERE id = ?",
        [mb_substr($note, 0, 500), (int) $admin['id'], $id]
    );
    notify_user($reporterId, (int) $admin['id'], 'system', '你的举报已通过人工复核：' . $note, url('report', ['id' => $id]), '举报处理结果');
    audit_log('moderation', 'report.resolve', '通过举报 #' . $id . '：' . $note, 'report', $id, (int) $admin['id']);
    flash('success', '举报已标记为处理完成。');
    redirect(admin_url('reports', ['status' => 'all']));
}

function admin_report_punish(): void
{
    $admin = require_admin();
    $id = (int) ($_POST['id'] ?? 0);
    $userId = (int) ($_POST['user_id'] ?? 0);
    $type = (string) ($_POST['punish_type'] ?? 'mute');
    $days = (int) ($_POST['punish_days'] ?? 0);
    $reason = trim((string) ($_POST['reason'] ?? ''));
    if (!in_array($type, ['mute', 'ban'], true)) {
        admin_fail('处罚类型无效。', admin_url('reports'));
    }
    if ($reason === '') {
        $reason = '举报成立，违反社区规范。';
    }
    [$ok, $message] = apply_punishment($userId, $type, $days, $reason, (int) $admin['id'], $id > 0 ? $id : null);
    flash($ok ? 'success' : 'error', $ok ? '已执行处罚：' . $message : $message);
    redirect($id > 0 ? admin_url('reports', ['status' => 'all']) : admin_url('user', ['id' => $userId]));
}

function admin_report_ai(): void
{
    require_admin();
    $id = (int) ($_POST['id'] ?? 0);
    $report = db_one('SELECT id FROM reports WHERE id = ?', [$id]);
    if (!$report) {
        admin_fail('举报不存在。', admin_url('reports'));
    }
    $result = ai_review_report($id, true);
    $labels = report_ai_status_labels();
    $status = (string) ($result['status'] ?? 'error');
    $label = $labels[$status] ?? (report_status_labels()[$status] ?? $status);
    flash($status === 'ai_rejected' ? 'warning' : 'success', 'AI 初审完成：' . $label . ' · ' . ($result['reason'] ?? $result['message'] ?? ''));
    redirect(admin_url('reports', ['status' => 'all']));
}

function admin_appeal_decide(): void
{
    $admin = require_admin();
    $id = (int) ($_POST['id'] ?? 0);
    $decision = (string) ($_POST['decision'] ?? '');
    $note = trim((string) ($_POST['note'] ?? ''));
    if (!in_array($decision, ['approve', 'reject'], true)) {
        admin_fail('处理方式无效。', admin_url('appeals'));
    }
    if (mb_strlen($note) > 500) {
        admin_fail('处理说明不能超过 500 个字符。', admin_url('appeals'));
    }
    $appeal = db_one('SELECT * FROM appeals WHERE id = ?', [$id]);
    if (!$appeal || $appeal['status'] !== 'pending') {
        admin_fail('申诉不存在或已经处理过。', admin_url('appeals'));
    }
    if ($decision === 'approve') {
        [$ok, $message] = lift_punishment((int) $appeal['user_id'], (int) $admin['id'], $note, $id);
        flash($ok ? 'success' : 'error', $ok ? '申诉已通过，账号处罚已解除。' : $message);
        redirect(admin_url('appeals'));
    }
    db_exec(
        "UPDATE appeals SET status = 'rejected', handled_by = ?, handled_at = NOW(), note = ? WHERE id = ?",
        [(int) $admin['id'], mb_substr($note, 0, 500), $id]
    );
    notify_user(
        (int) $appeal['user_id'],
        (int) $admin['id'],
        'system',
        '你的解封申诉未通过。' . ($note !== '' ? '说明：' . $note : ''),
        url('settings') . '#appeal',
        '申诉处理结果'
    );
    audit_log('moderation', 'appeal.reject', '驳回申诉 #' . $id, 'appeal', $id, (int) $admin['id']);
    flash('success', '申诉已驳回。');
    redirect(admin_url('appeals'));
}

function admin_user_punish(): void
{
    $admin = require_admin();
    $userId = (int) ($_POST['user_id'] ?? 0);
    $type = (string) ($_POST['punish_type'] ?? 'mute');
    $days = (int) ($_POST['punish_days'] ?? 0);
    $reason = trim((string) ($_POST['reason'] ?? ''));
    if (!in_array($type, ['mute', 'ban'], true)) {
        admin_fail('处罚类型无效。', admin_url('user', ['id' => $userId]));
    }
    if ($reason === '') {
        admin_fail('请填写处罚原因。', admin_url('user', ['id' => $userId]));
    }
    [$ok, $message] = apply_punishment($userId, $type, $days, $reason, (int) $admin['id']);
    flash($ok ? 'success' : 'error', $ok ? '已执行处罚：' . $message : $message);
    redirect(admin_url('user', ['id' => $userId]));
}

function admin_user_lift(): void
{
    $admin = require_admin();
    $userId = (int) ($_POST['user_id'] ?? 0);
    $note = trim((string) ($_POST['note'] ?? ''));
    [$ok, $message] = lift_punishment($userId, (int) $admin['id'], $note);
    flash($ok ? 'success' : 'error', $ok ? '处罚已解除，账号恢复正常。' : $message);
    redirect(admin_url('user', ['id' => $userId]));
}

function admin_logs_clean(): void
{
    $admin = require_admin();
    $mode = (string) ($_POST['mode'] ?? 'retention');
    $days = max(1, min(3650, (int) ($_POST['days'] ?? audit_retention_days())));
    if ($mode === 'all') {
        $deleted = db_exec('DELETE FROM audit_logs WHERE 1=1');
    } elseif ($mode === 'older') {
        $deleted = db_exec('DELETE FROM audit_logs WHERE created_at < DATE_SUB(NOW(), INTERVAL ? DAY)', [$days]);
    } else {
        $deleted = audit_prune(true);
    }
    set_setting('audit_last_prune', date('Y-m-d H:i:s'));
    audit_log('system', 'audit.clean', '手动清理操作日志：删除 ' . $deleted . ' 条（模式 ' . $mode . '，保留 ' . $days . ' 天）', null, null, (int) $admin['id']);
    flash('success', '操作日志已清理，共删除 ' . $deleted . ' 条记录。');
    redirect(admin_url('logs'));
}

function admin_link_save(): void
{
    require_admin();
    $id = (int) ($_POST['id'] ?? 0);
    $name = trim((string) ($_POST['name'] ?? ''));
    $url = trim((string) ($_POST['url'] ?? ''));
    $description = trim((string) ($_POST['description'] ?? ''));
    $logo = trim((string) ($_POST['logo'] ?? ''));
    $tag = trim((string) ($_POST['tag'] ?? ''));
    $sort = (int) ($_POST['sort'] ?? 0);
    $enabled = isset($_POST['enabled']) ? 1 : 0;
    if ($name === '' || !preg_match('#^https?://#i', $url)) {
        admin_fail('友链名称不能为空，链接需以 http(s):// 开头。', admin_url('links'));
    }
    if ($logo !== '' && !preg_match('#^(https?://|uploads/|assets/|/)#i', $logo)) {
        $logo = '';
    }
    if ($id > 0) {
        db_exec('UPDATE friend_links SET name = ?, url = ?, description = ?, logo = ?, tag = ?, sort = ?, enabled = ? WHERE id = ?', [$name, $url, $description, $logo, $tag, $sort, $enabled, $id]);
    } else {
        db_insert('INSERT INTO friend_links (name, url, description, logo, tag, sort, enabled) VALUES (?, ?, ?, ?, ?, ?, ?)', [$name, $url, $description, $logo, $tag, $sort, $enabled]);
    }
    flash('success', '友链已保存。');
    redirect(admin_url('links'));
}

function admin_link_delete(): void
{
    require_admin();
    db_exec('DELETE FROM friend_links WHERE id = ?', [(int) ($_POST['id'] ?? 0)]);
    flash('success', '友链已删除。');
    redirect(admin_url('links'));
}

function admin_nav_save(): void
{
    require_admin();
    $id = (int) ($_POST['id'] ?? 0);
    $label = trim((string) ($_POST['label'] ?? ''));
    $urlValue = trim((string) ($_POST['url'] ?? ''));
    $iconName = trim((string) ($_POST['icon'] ?? 'link'));
    $sort = (int) ($_POST['sort'] ?? 0);
    $enabled = isset($_POST['enabled']) ? 1 : 0;
    if ($label === '' || $urlValue === '') {
        admin_fail('快捷方式名称和地址不能为空。', admin_url('navigation'));
    }
    if (!array_key_exists($iconName, icon_paths())) {
        $iconName = 'link';
    }
    if (preg_match('#^\s*(javascript|data|vbscript):#i', $urlValue)) {
        admin_fail('快捷方式地址不能使用脚本协议。', admin_url('navigation'));
    }
    if ($id > 0) {
        db_exec('UPDATE nav_links SET label = ?, url = ?, icon = ?, sort = ?, enabled = ? WHERE id = ?', [$label, $urlValue, $iconName, $sort, $enabled, $id]);
    } else {
        db_insert('INSERT INTO nav_links (label, url, icon, sort, enabled) VALUES (?, ?, ?, ?, ?)', [$label, $urlValue, $iconName, $sort, $enabled]);
    }
    flash('success', '快捷方式已保存。');
    redirect(admin_url('navigation'));
}

function admin_nav_delete(): void
{
    require_admin();
    db_exec('DELETE FROM nav_links WHERE id = ?', [(int) ($_POST['id'] ?? 0)]);
    flash('success', '快捷方式已删除。');
    redirect(admin_url('navigation'));
}

function admin_level_save(): void
{
    require_admin();
    $id = (int) ($_POST['id'] ?? 0);
    $level = (int) ($_POST['level'] ?? 0);
    $name = trim((string) ($_POST['name'] ?? ''));
    $minExp = max(0, (int) ($_POST['min_exp'] ?? 0));
    $maxExpRaw = trim((string) ($_POST['max_exp'] ?? ''));
    $maxExp = $maxExpRaw === '' ? null : max(0, (int) $maxExpRaw);
    $color = trim((string) ($_POST['color'] ?? '#6750A4'));
    if ($level < 0 || $level > 99 || $name === '') {
        admin_fail('等级配置无效。', admin_url('levels'));
    }
    if ($maxExp !== null && $maxExp < $minExp) {
        admin_fail('最高经验不能小于最低经验。', admin_url('levels'));
    }
    if (db_value('SELECT COUNT(*) FROM levels WHERE level = ? AND id <> ?', [$level, $id], 0) > 0) {
        admin_fail('等级数字已存在。', admin_url('levels'));
    }
    if (!preg_match('/^#[0-9a-f]{6}$/i', $color)) {
        $color = '#6750A4';
    }
    if ($id > 0) {
        db_exec('UPDATE levels SET level = ?, name = ?, min_exp = ?, max_exp = ?, color = ? WHERE id = ?', [$level, $name, $minExp, $maxExp, $color, $id]);
    } else {
        db_insert('INSERT INTO levels (level, name, min_exp, max_exp, color, sort) VALUES (?, ?, ?, ?, ?, ?)', [$level, $name, $minExp, $maxExp, $color, $level]);
    }
    $GLOBALS['lxl_levels_cache'] = null;
    levels(true);
    foreach (db_all('SELECT id FROM users') as $row) {
        recalculate_level((int) $row['id']);
    }
    flash('success', '等级配置已保存，所有用户等级已重新计算。');
    redirect(admin_url('levels'));
}

function admin_reward_save(): void
{
    require_admin();
    $id = (int) ($_POST['id'] ?? 0);
    $streak = (int) ($_POST['streak_days'] ?? 0);
    $exp = max(0, (int) ($_POST['exp'] ?? 0));
    $coins = max(0, (int) ($_POST['coins'] ?? 0));
    if ($streak < 1 || $streak > 3650) {
        admin_fail('连续天数需在 1-3650 之间。', admin_url('rewards'));
    }
    if (db_value('SELECT COUNT(*) FROM checkin_rewards WHERE streak_days = ? AND id <> ?', [$streak, $id], 0) > 0) {
        admin_fail('该连续天数已有奖励配置。', admin_url('rewards'));
    }
    if ($id > 0) {
        db_exec('UPDATE checkin_rewards SET streak_days = ?, exp = ?, coins = ? WHERE id = ?', [$streak, $exp, $coins, $id]);
    } else {
        db_insert('INSERT INTO checkin_rewards (streak_days, exp, coins) VALUES (?, ?, ?)', [$streak, $exp, $coins]);
    }
    flash('success', '签到奖励已保存。');
    redirect(admin_url('rewards'));
}

function admin_reward_delete(): void
{
    require_admin();
    db_exec('DELETE FROM checkin_rewards WHERE id = ?', [(int) ($_POST['id'] ?? 0)]);
    flash('success', '签到奖励已删除。');
    redirect(admin_url('rewards'));
}

function admin_seo_save(): void
{
    require_admin();
    $bingSite = trim((string) ($_POST['seo_bing_site_url'] ?? ''));
    $baiduSite = trim((string) ($_POST['seo_baidu_site_url'] ?? ''));
    foreach ([$bingSite, $baiduSite] as $site) {
        if ($site !== '' && !preg_match('#^https?://[^\s]+$#i', $site)) {
            admin_fail('站点地址需以 http:// 或 https:// 开头。', admin_url('seo'));
        }
    }
    $bingKey = trim((string) ($_POST['seo_bing_api_key'] ?? ''));
    if (isset($_POST['clear_seo_bing_key'])) {
        $bingKey = '';
    } elseif ($bingKey === '') {
        $bingKey = trim((string) setting('seo_bing_api_key', ''));
    }
    $baiduToken = trim((string) ($_POST['seo_baidu_token'] ?? ''));
    if (isset($_POST['clear_seo_baidu_token'])) {
        $baiduToken = '';
    } elseif ($baiduToken === '') {
        $baiduToken = trim((string) setting('seo_baidu_token', ''));
    }
    set_settings([
        'seo_auto_submit' => isset($_POST['seo_auto_submit']) ? '1' : '0',
        'seo_bing_enabled' => isset($_POST['seo_bing_enabled']) ? '1' : '0',
        'seo_bing_api_key' => $bingKey,
        'seo_bing_site_url' => rtrim($bingSite, '/'),
        'seo_baidu_enabled' => isset($_POST['seo_baidu_enabled']) ? '1' : '0',
        'seo_baidu_token' => $baiduToken,
        'seo_baidu_site_url' => rtrim($baiduSite, '/'),
    ]);
    flash('success', '搜索收录设置已保存。');
    redirect(admin_url('seo'));
}

function admin_seo_submit(): void
{
    require_admin();
    $posts = seo_latest_posts(20);
    $urls = array_map(fn ($post) => absolute_url(url('post', ['id' => (int) $post['id']])), $posts);
    $result = seo_submit_urls($urls, true);
    flash(
        $result['ok'] ? 'success' : 'warning',
        $result['ok'] ? '已向启用的搜索引擎提交 ' . count($urls) . ' 个链接。' : ($result['message'] ?? '提交失败，请检查配置。')
    );
    redirect(admin_url('seo'));
}

function admin_ai_save(): void
{
    require_admin();
    $url = trim((string) ($_POST['ai_api_url'] ?? ''));
    if ($url === '' || !preg_match('#^https?://[^\s]+$#i', $url)) {
        admin_fail('AI 接口地址需以 http:// 或 https:// 开头。', admin_url('ai'));
    }
    $model = trim((string) ($_POST['ai_model'] ?? 'deepseek-chat'));
    if ($model === '') {
        admin_fail('AI 模型名称不能为空。', admin_url('ai'));
    }
    $timeout = max(5, min(60, (int) ($_POST['ai_timeout'] ?? 15)));
    $key = trim((string) ($_POST['ai_api_key'] ?? ''));
    if (isset($_POST['clear_ai_api_key'])) {
        $key = '';
    } elseif ($key === '') {
        $key = trim((string) setting('ai_api_key', ''));
    }
    $prompt = trim((string) ($_POST['ai_prompt'] ?? ''));
    if (mb_strlen($prompt) > 6000) {
        admin_fail('审核提示词不能超过 6000 个字符。', admin_url('ai'));
    }
    $userName = trim((string) ($_POST['ai_user_name'] ?? 'lxlovo AI'));
    if ($userName === '') {
        admin_fail('AI 账号名称不能为空。', admin_url('ai'));
    }
    $duplicate = db_one('SELECT id FROM users WHERE username = ? AND id <> 0', [$userName]);
    if ($duplicate) {
        admin_fail('这个用户名已被其他账号使用。', admin_url('ai'));
    }
    $avatar = trim((string) ($_POST['ai_user_avatar'] ?? 'assets/img/ai-avatar.svg'));
    $bio = trim((string) ($_POST['ai_user_bio'] ?? ''));
    $commentPrompt = trim((string) ($_POST['ai_comment_prompt'] ?? ''));
    $postPrompt = trim((string) ($_POST['ai_post_prompt'] ?? ''));
    $boardId = (int) ($_POST['ai_post_board_id'] ?? 0);
    if ($boardId > 0 && !db_one('SELECT id FROM boards WHERE id = ? AND status = "active"', [$boardId])) {
        $boardId = 0;
    }
    set_settings([
        'ai_enabled' => isset($_POST['ai_enabled']) ? '1' : '0',
        'ai_api_url' => $url,
        'ai_api_key' => $key,
        'ai_model' => mb_substr($model, 0, 80),
        'ai_timeout' => (string) $timeout,
        'ai_prompt' => $prompt !== '' ? $prompt : ai_default_prompt(),
        'ai_user_name' => mb_substr($userName, 0, 32),
        'ai_user_avatar' => $avatar !== '' ? $avatar : 'assets/img/ai-avatar.svg',
        'ai_user_bio' => mb_substr($bio, 0, 500),
        'ai_comment_enabled' => isset($_POST['ai_comment_enabled']) ? '1' : '0',
        'ai_comment_prompt' => $commentPrompt !== '' ? mb_substr($commentPrompt, 0, 6000) : '',
        'ai_comment_max_chars' => (string) max(20, min(500, (int) ($_POST['ai_comment_max_chars'] ?? 120))),
        'ai_auto_post_enabled' => isset($_POST['ai_auto_post_enabled']) ? '1' : '0',
        'ai_post_interval' => (string) max(300, min(86400, (int) ($_POST['ai_post_interval'] ?? 3600))),
        'ai_post_board_id' => (string) $boardId,
        'ai_post_prompt' => $postPrompt !== '' ? mb_substr($postPrompt, 0, 6000) : '',
        'ai_post_max_chars' => (string) max(10, min(200, (int) ($_POST['ai_post_max_chars'] ?? 50))),
    ]);
    db_exec(
        'UPDATE users SET username = ?, avatar = ?, bio = ? WHERE id = 0',
        [mb_substr($userName, 0, 32), $avatar !== '' ? $avatar : 'assets/img/ai-avatar.svg', mb_substr($bio, 0, 500)]
    );
    audit_log('ai', 'settings.save', '保存 AI 审核设置：模型 ' . $model . '，AI 审核' . (isset($_POST['ai_enabled']) ? '开启' : '关闭'), 'settings', null, (int) current_user()['id']);
    flash('success', 'AI 审核设置已保存。');
    redirect(admin_url('ai'));
}

function admin_ai_generate(): void
{
    require_admin();
    $result = ai_auto_post_tick(true);
    flash(
        !empty($result['ok']) ? 'success' : 'warning',
        !empty($result['ok'])
            ? 'AI 已发布文章：' . ($result['title'] ?? '')
            : ($result['message'] ?? '生成失败，请检查 AI 配置。')
    );
    redirect(admin_url('ai'));
}

function admin_ai_review(): void
{
    require_admin();
    $id = (int) ($_POST['post_id'] ?? 0);
    if ($id > 0) {
        $result = ai_review_post($id, true);
        audit_log('ai', 'post.review', '人工触发 AI 复审帖子 #' . $id . '：' . ai_status_label((string) ($result['status'] ?? 'error')), 'post', $id, (int) current_user()['id']);
        flash(
            ($result['status'] ?? '') === 'approved' ? 'success' : 'warning',
            '文章审核完成：' . ai_status_label((string) ($result['status'] ?? 'error')) . ' · ' . ($result['reason'] ?? $result['message'] ?? '')
        );
    } else {
        $counts = ai_review_latest(10);
        audit_log('ai', 'post.review.batch', '批量复审最新 10 篇：通过 ' . $counts['approved'] . '，未通过 ' . $counts['rejected'] . '，异常 ' . $counts['error'], 'post', null, (int) current_user()['id']);
        flash(
            'success',
            '已审核最新 10 篇文章：通过 ' . $counts['approved'] . ' 篇，未通过 ' . $counts['rejected'] . ' 篇，异常 ' . $counts['error'] . ' 篇。'
        );
    }
    redirect(admin_url('ai'));
}

function admin_membership_tier_save(): void
{
    require_admin();
    $id = (int) ($_POST['id'] ?? 0);
    $code = strtolower(trim((string) ($_POST['code'] ?? '')));
    $name = trim((string) ($_POST['name'] ?? ''));
    if (!preg_match('/^[a-z0-9][a-z0-9_-]{1,39}$/', $code) || $name === '') {
        admin_fail('会员标识需为 2-40 位字母、数字、下划线或短横线，名称不能为空。', admin_url('membership'));
    }
    $badge = (string) ($_POST['badge_color'] ?? '#C62828');
    $nameColor = (string) ($_POST['name_color'] ?? '#C62828');
    if (!preg_match('/^#[0-9a-fA-F]{6}$/', $badge)) $badge = '#C62828';
    if (!preg_match('/^#[0-9a-fA-F]{6}$/', $nameColor)) $nameColor = $badge;
    $multiplier = max(1, min(99, (int) ($_POST['multiplier'] ?? 2)));
    $rank = max(1, min(999, (int) ($_POST['rank'] ?? 10)));
    $purchasable = isset($_POST['purchasable']) ? 1 : 0;
    $sort = (int) ($_POST['sort'] ?? 0);
    $enabled = isset($_POST['enabled']) ? 1 : 0;
    if ($id > 0) {
        db_exec(
            'UPDATE membership_tiers SET code = ?, name = ?, badge_color = ?, name_color = ?, multiplier = ?, rank = ?, purchasable = ?, sort = ?, enabled = ? WHERE id = ?',
            [$code, mb_substr($name, 0, 40), $badge, $nameColor, $multiplier, $rank, $purchasable, $sort, $enabled, $id]
        );
    } else {
        db_exec(
            'INSERT INTO membership_tiers (code, name, badge_color, name_color, multiplier, rank, purchasable, sort, enabled) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$code, mb_substr($name, 0, 40), $badge, $nameColor, $multiplier, $rank, $purchasable, $sort, $enabled]
        );
    }
    flash('success', '会员等级已保存。');
    redirect(admin_url('membership'));
}

function admin_membership_price_save(): void
{
    require_admin();
    $id = (int) ($_POST['id'] ?? 0);
    $tier = trim((string) ($_POST['tier_code'] ?? ''));
    if (!membership_tier($tier)) {
        admin_fail('会员等级不存在。', admin_url('membership'));
    }
    $days = max(0, min(36500, (int) ($_POST['days'] ?? 0)));
    $price = max(0, (int) ($_POST['price'] ?? 0));
    $label = trim((string) ($_POST['label'] ?? ''));
    if ($label === '') $label = $days > 0 ? $days . ' 天' : '永久';
    $sort = (int) ($_POST['sort'] ?? 0);
    $enabled = isset($_POST['enabled']) ? 1 : 0;
    if ($id > 0) {
        db_exec(
            'UPDATE membership_prices SET tier_code = ?, days = ?, price = ?, label = ?, sort = ?, enabled = ? WHERE id = ?',
            [$tier, $days, $price, mb_substr($label, 0, 40), $sort, $enabled, $id]
        );
    } else {
        db_exec(
            'INSERT INTO membership_prices (tier_code, days, price, label, sort, enabled) VALUES (?, ?, ?, ?, ?, ?)',
            [$tier, $days, $price, mb_substr($label, 0, 40), $sort, $enabled]
        );
    }
    flash('success', '会员套餐已保存。');
    redirect(admin_url('membership'));
}

function admin_membership_price_delete(): void
{
    require_admin();
    db_exec('DELETE FROM membership_prices WHERE id = ?', [(int) ($_POST['id'] ?? 0)]);
    flash('success', '会员套餐已删除。');
    redirect(admin_url('membership'));
}

function admin_market_product_save(): void
{
    require_admin();
    $image = trim((string) ($_POST['image_url'] ?? ''));
    if (!empty($_FILES['image']['name'])) {
        try {
            $image = upload_image($_FILES['image'], 'market');
        } catch (Throwable $exception) {
            admin_fail($exception->getMessage(), admin_url('market'));
        }
    }
    [$ok, $message] = market_create_product(0, [
        'title' => $_POST['title'] ?? '',
        'description' => $_POST['description'] ?? '',
        'price' => $_POST['price'] ?? 0,
        'stock' => $_POST['stock'] ?? 1,
        'image' => $image,
        'requires_name' => $_POST['requires_name'] ?? 0,
        'requires_phone' => $_POST['requires_phone'] ?? 0,
        'requires_address' => $_POST['requires_address'] ?? 0,
    ], true);
    flash($ok ? 'success' : 'error', $message);
    redirect(admin_url('market'));
}

function admin_market_product_review(): void
{
    $admin = require_admin();
    $id = (int) ($_POST['id'] ?? 0);
    $decision = (string) ($_POST['decision'] ?? '');
    $product = market_product($id);
    if (!$product) {
        admin_fail('商品不存在。', admin_url('market'));
    }
    if ($decision === 'approve') {
        db_exec("UPDATE market_products SET status = 'active', ai_status = 'approved', ai_reason = '管理员审核通过' WHERE id = ?", [$id]);
    } else {
        db_exec("UPDATE market_products SET status = 'rejected', ai_status = 'rejected', ai_reason = '管理员审核未通过' WHERE id = ?", [$id]);
    }
    audit_log('admin', 'market.review', '审核商品《' . $product['title'] . '》：' . $decision, 'market_product', $id, (int) $admin['id']);
    flash('success', '商品审核状态已更新。');
    redirect(admin_url('market'));
}

function admin_settings_save(): void
{
    require_admin();
    $textKeys = [
        'site_name', 'site_tagline', 'site_description', 'site_keywords', 'site_url', 'filing_info', 'footer_extra', 'footer_app_text',
        'theme_default', 'online_minutes', 'smtp_host', 'smtp_port', 'smtp_secure', 'smtp_user', 'smtp_from',
        'smtp_from_name', 'upload_max_kb', 'upload_roles', 'upload_max_width', 'avatar_max_kb', 'avatar_max_width',
        'carousel_max_kb', 'user_verify_min_level', 'user_verify_note', 'sponsor_url', 'sponsor_note', 'post_per_page',
        'ai_link_policy', 'audit_retention_days', 'punish_mute_days', 'profile_like_daily_limit',
        'watermark_type', 'watermark_text', 'watermark_image', 'watermark_size', 'watermark_position',
        'storage_driver', 'storage_upload_url', 'storage_public_url', 'storage_token', 'storage_field', 'storage_response_path',
    ];
    $boolKeys = [
        'register_enabled', 'checkin_enabled', 'official_badge_enabled', 'official_card_enabled', 'show_online_users',
        'email_verify_required', 'email_notify_enabled', 'upload_enabled', 'announcement_enabled',
        'profile_verify_username', 'profile_verify_password', 'report_ai_enabled', 'beta_cert_enabled',
        'watermark_enabled', 'watermark_username',
    ];
    $values = [];
    $uploadedWatermark = null;
    if (!empty($_FILES['watermark_file']['name']) && ($_FILES['watermark_file']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
        $tmp = (string) $_FILES['watermark_file']['tmp_name'];
        $info = @getimagesize($tmp);
        if ($info !== false && ($info['mime'] ?? '') === 'image/png') {
            $dir = LXL_UPLOADS . '/watermarks';
            if (!is_dir($dir)) {
                @mkdir($dir, 0755, true);
            }
            $name = 'watermark-' . bin2hex(random_bytes(6)) . '.png';
            if (move_uploaded_file($tmp, $dir . '/' . $name)) {
                $uploadedWatermark = 'uploads/watermarks/' . $name;
            }
        }
    }
    foreach ($textKeys as $key) {
        if (array_key_exists($key, $_POST)) {
            $values[$key] = trim((string) $_POST[$key]);
        }
    }
    if ($uploadedWatermark !== null) {
        $values['watermark_image'] = $uploadedWatermark;
    }
    foreach ($boolKeys as $key) {
        $values[$key] = isset($_POST[$key]) ? '1' : '0';
    }
    if (isset($_POST['about_content'])) {
        $values['about_content'] = sanitize_html((string) $_POST['about_content']);
        $values['about_updated_at'] = date('Y-m-d H:i:s');
    }
    foreach (['privacy_content', 'terms_content', 'disclaimer_content'] as $legalKey) {
        if (isset($_POST[$legalKey])) {
            $values[$legalKey] = sanitize_html((string) $_POST[$legalKey]);
            $values['legal_updated_at'] = date('Y-m-d H:i:s');
        }
    }
    if (isset($values['site_url']) && $values['site_url'] !== '' && !preg_match('#^https?://#i', $values['site_url'])) {
        admin_fail('站点地址需以 http:// 或 https:// 开头。', admin_url('settings'));
    }
    if (isset($values['smtp_port'])) {
        $port = (int) $values['smtp_port'];
        if ($port < 1 || $port > 65535) {
            admin_fail('SMTP 端口无效。', admin_url('settings'));
        }
        $values['smtp_port'] = (string) $port;
    }
    if (isset($values['smtp_secure']) && !in_array($values['smtp_secure'], ['ssl', 'tls', 'none'], true)) {
        $values['smtp_secure'] = 'ssl';
    }
    if (isset($_POST['smtp_pass']) && (string) $_POST['smtp_pass'] !== '') {
        $values['smtp_pass'] = (string) $_POST['smtp_pass'];
    }
    if (isset($_POST['clear_smtp_pass'])) {
        $values['smtp_pass'] = '';
    }
    if (isset($values['theme_default']) && !in_array($values['theme_default'], ['light', 'dark', 'system'], true)) {
        $values['theme_default'] = 'light';
    }
    foreach (['online_minutes', 'upload_max_kb', 'upload_max_width', 'avatar_max_kb', 'avatar_max_width', 'carousel_max_kb', 'user_verify_min_level', 'post_per_page'] as $key) {
        if (isset($values[$key])) {
            $values[$key] = (string) max(1, (int) $values[$key]);
        }
    }
    if (isset($values['upload_roles'])) {
        $allowedRoles = ['official', 'sponsor', 'user'];
        $roles = array_values(array_intersect(array_filter(array_map('trim', explode(',', $values['upload_roles']))), $allowedRoles));
        $values['upload_roles'] = implode(',', $roles);
    }
    if (isset($values['ai_link_policy']) && !in_array($values['ai_link_policy'], ['allow', 'review', 'block'], true)) {
        $values['ai_link_policy'] = 'allow';
    }
    if (isset($values['audit_retention_days'])) {
        $values['audit_retention_days'] = (string) max(1, min(3650, (int) $values['audit_retention_days']));
    }
    if (isset($values['punish_mute_days'])) {
        $values['punish_mute_days'] = (string) max(1, min(3650, (int) $values['punish_mute_days']));
    }
    if (isset($values['profile_like_daily_limit'])) {
        $values['profile_like_daily_limit'] = (string) max(1, min(100, (int) $values['profile_like_daily_limit']));
    }
    set_settings($values);
    audit_log(
        'admin',
        'settings.save',
        '保存站点设置：' . implode('、', array_slice(array_keys($values), 0, 12)) . (count($values) > 12 ? ' 等 ' . count($values) . ' 项' : ''),
        'settings',
        null,
        (int) current_user()['id']
    );
    flash('success', '站点设置已保存。');
    redirect(admin_url('settings'));
}

function admin_app_release_save(): void
{
    require_admin();
    ensure_app_release_schema();
    $id = (int) ($_POST['id'] ?? 0);
    $versionName = trim((string) ($_POST['version_name'] ?? ''));
    $versionCode = (int) ($_POST['version_code'] ?? 0);
    $downloadUrl = trim((string) ($_POST['download_url'] ?? ''));
    $downloadMode = (string) ($_POST['download_mode'] ?? 'auto');
    $isForced = isset($_POST['is_forced']) ? 1 : 0;
    $isEnabled = isset($_POST['is_enabled']) ? 1 : 0;
    $changelog = trim((string) ($_POST['changelog'] ?? ''));
    $publishedAtRaw = trim((string) ($_POST['published_at'] ?? ''));

    if ($versionName === '' || mb_strlen($versionName) > 40) {
        admin_fail('版本号名称不能为空，且不能超过 40 个字符。', admin_url('app'));
    }
    if ($versionCode < 1) {
        admin_fail('版本代码必须是大于 0 的整数。', admin_url('app'));
    }
    if (!in_array($downloadMode, ['auto', 'direct', 'page'], true)) {
        $downloadMode = 'auto';
    }
    if ($downloadUrl !== '' && !preg_match('#^https://#i', $downloadUrl)) {
        admin_fail('更新链接必须使用 HTTPS。', admin_url('app'));
    }
    if ($isEnabled && $downloadUrl === '') {
        admin_fail('启用中的版本必须填写更新链接。', admin_url('app'));
    }
    if (mb_strlen($changelog) > 20000) {
        admin_fail('更新内容不能超过 20000 个字符。', admin_url('app'));
    }
    if (db_value('SELECT COUNT(*) FROM app_releases WHERE version_code = ? AND id <> ?', [$versionCode, $id], 0) > 0) {
        admin_fail('这个版本代码已经存在。', admin_url('app'));
    }
    $publishedAt = $publishedAtRaw !== '' ? date('Y-m-d H:i:s', strtotime($publishedAtRaw)) : date('Y-m-d H:i:s');

    if ($id > 0) {
        db_exec(
            'UPDATE app_releases SET version_name = ?, version_code = ?, download_url = ?, download_mode = ?, is_forced = ?, changelog = ?, is_enabled = ?, published_at = ? WHERE id = ?',
            [$versionName, $versionCode, $downloadUrl, $downloadMode, $isForced, $changelog, $isEnabled, $publishedAt, $id]
        );
    } else {
        db_insert(
            'INSERT INTO app_releases (version_name, version_code, download_url, download_mode, is_forced, changelog, is_enabled, published_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            [$versionName, $versionCode, $downloadUrl, $downloadMode, $isForced, $changelog, $isEnabled, $publishedAt]
        );
    }
    flash('success', 'App 版本已保存。');
    redirect(admin_url('app'));
}

function admin_app_release_delete(): void
{
    require_admin();
    ensure_app_release_schema();
    db_exec('DELETE FROM app_releases WHERE id = ?', [(int) ($_POST['id'] ?? 0)]);
    flash('success', 'App 版本记录已删除。');
    redirect(admin_url('app'));
}

function admin_app_settings_save(): void
{
    require_admin();
    set_setting('app_inapp_browser_default', isset($_POST['app_inapp_browser_default']) ? '1' : '0');
    flash('success', 'App 设置已保存。');
    redirect(admin_url('app'));
}

function admin_broadcast_send(): void
{
    require_admin();
    $title = trim((string) ($_POST['title'] ?? ''));
    $content = trim((string) ($_POST['content'] ?? $_POST['message'] ?? ''));
    $sendEmail = isset($_POST['send_email']);
    if ($title === '' || mb_strlen($title) > 120) {
        admin_fail('广播标题不能为空，且不能超过 120 个字符。', admin_url('broadcast'));
    }
    if ($content === '' || mb_strlen($content) > 20000) {
        admin_fail('广播内容不能为空，且不能超过 20000 个字符。', admin_url('broadcast'));
    }
    $count = broadcast_notification(mb_substr($content, 0, 500), $sendEmail, '站点公告：' . $title, $title, $content);
    audit_log('admin', 'broadcast.send', '发送系统广播「' . $title . '」给 ' . $count . ' 位用户' . ($sendEmail ? '（含邮件）' : ''), 'user', null, (int) current_user()['id']);
    flash('success', '已向 ' . $count . ' 位用户发送系统消息。');
    redirect(admin_url('broadcast'));
}

function admin_email_test(): void
{
    require_admin();
    $email = trim((string) ($_POST['email'] ?? ''));
    if (!valid_email($email)) {
        admin_fail('请输入有效的收件邮箱。', admin_url('settings') . '#email');
    }
    $result = send_test_email($email);
    flash($result['ok'] ? 'success' : 'error', $result['ok'] ? '测试邮件已发送。' : '发送失败：' . ($result['error'] ?? '未知错误'));
    redirect(admin_url('settings') . '#email');
}
