<?php
$statusLabels = report_status_labels();
$aiLabels = report_ai_status_labels();
$typeLabels = report_type_labels();
$tabs = [
    'human_pending' => '待人工处理',
    'pending' => 'AI 初审中',
    'ai_rejected' => 'AI 未通过',
    'resolved' => '已处理',
    'rejected' => '已驳回',
    'all' => '全部',
];
$buildUrl = function (int $page) use ($status, $type, $q): string {
    $params = ['page' => $page, 'status' => $status];
    if ($type !== '') { $params['type'] = $type; }
    if ($q !== '') { $params['q'] = $q; }
    return admin_url('reports', $params);
};
?>
<div class="admin-page-head">
    <div><span class="admin-eyebrow">Moderation</span><h2>举报管理</h2><p>共 <?= (int) $total ?> 条举报。AI 初审成立的举报会自动进入人工队列。</p></div>
    <span class="status-chip status-chip--<?= $aiEnabled ? 'success' : 'warning' ?>">AI 初审<?= $aiEnabled ? '已开启' : '已关闭' ?></span>
</div>

<div class="segmented admin-segmented">
    <?php foreach ($tabs as $key => $label): ?>
        <a class="segmented__item<?= $status === $key ? ' is-active' : '' ?>" href="<?= e(admin_url('reports', ['status' => $key])) ?>"><?= $label ?><?= isset($counts[$key]) && $counts[$key] > 0 ? '（' . (int) $counts[$key] . '）' : '' ?></a>
    <?php endforeach; ?>
</div>

<form class="admin-filter" action="<?= e(admin_url('reports')) ?>" method="get">
    <input type="hidden" name="r" value="reports">
    <input type="hidden" name="status" value="<?= e($status) ?>">
    <label class="admin-search"><?= icon('search', '', 18) ?><input type="search" name="q" value="<?= e($q) ?>" placeholder="搜索理由、联系方式、目标 ID 或举报人"></label>
    <select name="type">
        <option value="">全部类型</option>
        <option value="post" <?= $type === 'post' ? 'selected' : '' ?>>帖子</option>
        <option value="user" <?= $type === 'user' ? 'selected' : '' ?>>用户</option>
    </select>
    <button class="btn btn--primary btn--sm" type="submit">筛选</button>
    <?php if ($q !== '' || $type !== ''): ?><a class="btn btn--text btn--sm" href="<?= e(admin_url('reports', ['status' => $status])) ?>">重置</a><?php endif; ?>
</form>

<div class="admin-stack">
    <?php foreach ($reports as $report): ?>
        <?php
        $target = report_target((string) $report['type'], (int) $report['target_id']);
        $owner = $target ? db_one('SELECT id, username, avatar, role, status FROM users WHERE id = ?', [(int) $target['owner_id']]) : null;
        $closed = in_array($report['status'], ['resolved', 'rejected'], true);
        ?>
        <section class="admin-panel application-card">
            <div class="application-card__head">
                <a class="table-user" href="<?= e(admin_url('user', ['id' => (int) $report['reporter_id']])) ?>">
                    <img class="avatar avatar--sm" src="<?= e(avatar_url(['avatar' => $report['reporter_avatar']])) ?>" alt="">
                    <span><strong><?= e($report['reporter_name']) ?></strong><small>举报人 #<?= (int) $report['reporter_id'] ?> · <?= e(format_date($report['created_at'], 'Y-m-d H:i')) ?></small></span>
                </a>
                <div class="application-card__status">
                    <span class="chip chip--soft"><?= e($typeLabels[$report['type']] ?? $report['type']) ?> #<?= (int) $report['target_id'] ?></span>
                    <span class="status-chip status-chip--<?= $report['status'] === 'resolved' ? 'success' : ($report['status'] === 'rejected' || $report['status'] === 'ai_rejected' ? 'danger' : 'warning') ?>"><?= e($statusLabels[$report['status']] ?? $report['status']) ?></span>
                    <span class="chip chip--draft">AI <?= e($aiLabels[$report['ai_status']] ?? $report['ai_status']) ?></span>
                </div>
            </div>
            <div class="application-card__body">
                <div>
                    <span class="admin-label">举报对象</span>
                    <?php if ($target): ?>
                        <p>
                            <a class="text-link" href="<?= e($target['link']) ?>" target="_blank"><?= e($target['label']) ?></a>
                            <?php if ($owner): ?>
                                · 作者 <a class="text-link" href="<?= e(admin_url('user', ['id' => (int) $owner['id']])) ?>"><?= e($owner['username']) ?></a>
                                <?php if (punishment_exempt($owner)): ?><span class="status-chip status-chip--violet">豁免处罚</span>
                                <?php elseif ($owner['status'] === 'banned'): ?><span class="status-chip status-chip--danger">已封禁</span><?php endif; ?>
                            <?php endif; ?>
                        </p>
                    <?php else: ?>
                        <p class="muted-text">目标内容已被删除。</p>
                    <?php endif; ?>
                </div>
                <div><span class="admin-label">举报理由</span><p><?= nl2br(e((string) $report['reason'])) ?></p></div>
                <?php if ($report['contact'] !== ''): ?><div><span class="admin-label">联系方式</span><p class="break-text"><?= e($report['contact']) ?></p></div><?php endif; ?>
                <?php if ($report['ai_reason'] !== ''): ?><div><span class="admin-label">AI 初审说明</span><p><?= e($report['ai_reason']) ?></p></div><?php endif; ?>
                <?php if ($report['appeal_reason'] !== ''): ?><div><span class="admin-label">举报人申诉</span><p><?= nl2br(e($report['appeal_reason'])) ?></p></div><?php endif; ?>
                <?php if ($report['resolution'] !== ''): ?><div><span class="admin-label">处理结果</span><p><?= e($report['resolution']) ?><?= $report['reviewer_name'] ? ' · ' . e($report['reviewer_name']) : '' ?><?= $report['reviewed_at'] ? ' · ' . e(format_date($report['reviewed_at'], 'Y-m-d H:i')) : '' ?></p></div><?php endif; ?>
            </div>
            <?php if (!$closed): ?>
                <form action="<?= e(admin_url('report.review')) ?>" method="post" class="application-review">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= (int) $report['id'] ?>">
                    <label class="field"><span class="field__label">处罚方式</span><span class="field__box field__box--select">
                        <select name="punish_type">
                            <option value="none">仅标记处理</option>
                            <option value="mute">禁言</option>
                            <option value="ban">封号</option>
                        </select>
                    </span></label>
                    <label class="field"><span class="field__label">禁言天数</span><span class="field__box"><input type="number" name="punish_days" value="<?= (int) $muteDefaultDays ?>" min="0" max="3650"></span></label>
                    <label class="field field--grow"><span class="field__label">处理说明（可选）</span><span class="field__box"><input type="text" name="resolution" maxlength="500" placeholder="会通知举报人与被处罚用户"></span></label>
                    <div class="application-review__actions">
                        <button class="btn btn--danger btn--sm" type="submit" name="decision" value="reject">驳回举报</button>
                        <button class="btn btn--primary btn--sm" type="submit" name="decision" value="approve">举报成立并处理</button>
                    </div>
                </form>
            <?php endif; ?>
            <div class="application-card__resolved">
                <?php if ($report['ai_status'] !== 'approved'): ?>
                    <form action="<?= e(admin_url('report.ai')) ?>" method="post" class="inline-form">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= (int) $report['id'] ?>">
                        <button class="table-action" type="submit">重新 AI 初审</button>
                    </form>
                <?php endif; ?>
                <?php if (!$closed && $owner && !punishment_exempt($owner)): ?>
                    <form action="<?= e(admin_url('report.punish')) ?>" method="post" class="inline-form" data-confirm="确认直接处罚该用户吗？">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= (int) $report['id'] ?>">
                        <input type="hidden" name="user_id" value="<?= (int) $owner['id'] ?>">
                        <input type="hidden" name="punish_type" value="mute">
                        <input type="hidden" name="punish_days" value="<?= (int) $muteDefaultDays ?>">
                        <input type="hidden" name="reason" value="举报 #<?= (int) $report['id'] ?> 成立">
                        <button class="table-action" type="submit">快速禁言 <?= (int) $muteDefaultDays ?> 天</button>
                    </form>
                <?php endif; ?>
                <a class="table-action" href="<?= e(admin_url('user', ['id' => (int) $report['reporter_id']])) ?>">举报人资料</a>
            </div>
        </section>
    <?php endforeach; ?>
</div>
<?php if (!$reports): ?><div class="admin-empty">没有符合条件的举报。</div><?php endif; ?>
<?= pager((int) $total, (int) $per, (int) $page, $buildUrl) ?>
