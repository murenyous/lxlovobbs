<?php
$buildUrl = function (int $page) use ($category, $q): string {
    $params = ['page' => $page];
    if ($category !== '') { $params['category'] = $category; }
    if ($q !== '') { $params['q'] = $q; }
    return admin_url('logs', $params);
};
$retention = audit_retention_days();
?>
<div class="admin-page-head">
    <div><span class="admin-eyebrow">Audit</span><h2>操作日志</h2><p>共 <?= (int) $total ?> 条记录。默认保留 <?= (int) $retention ?> 天，可在站点设置中调整。</p></div>
    <span class="status-chip status-chip--neutral">最近清理 <?= e(setting('audit_last_prune', '') !== '' ? format_date(setting('audit_last_prune'), 'Y-m-d H:i') : '尚未执行') ?></span>
</div>

<form class="admin-filter" action="<?= e(admin_url('logs')) ?>" method="get">
    <input type="hidden" name="r" value="logs">
    <label class="admin-search"><?= icon('search', '', 18) ?><input type="search" name="q" value="<?= e($q) ?>" placeholder="搜索摘要、动作或 IP"></label>
    <select name="category">
        <option value="">全部分类</option>
        <?php foreach ($categories as $key => $label): ?>
            <option value="<?= e($key) ?>" <?= $category === $key ? 'selected' : '' ?>><?= e($label) ?><?= isset($categoryCounts[$key]) ? '（' . (int) $categoryCounts[$key] . '）' : '' ?></option>
        <?php endforeach; ?>
    </select>
    <button class="btn btn--primary btn--sm" type="submit">筛选</button>
    <?php if ($q !== '' || $category !== ''): ?><a class="btn btn--text btn--sm" href="<?= e(admin_url('logs')) ?>">重置</a><?php endif; ?>
</form>

<section class="admin-panel">
    <div class="admin-batch-bar">
        <form action="<?= e(admin_url('logs.clean')) ?>" method="post" class="admin-inline-form" data-confirm="清理后不可恢复，确定继续吗？">
            <?= csrf_field() ?>
            <select name="mode">
                <option value="retention">按保留期清理（<?= (int) $retention ?> 天前）</option>
                <option value="older">自定义天数前</option>
                <option value="all">清空全部日志</option>
            </select>
            <input type="number" name="days" value="<?= (int) $retention ?>" min="1" max="3650" style="max-width:110px">
            <button class="btn btn--danger btn--sm" type="submit">清理日志</button>
        </form>
        <p class="admin-batch-bar__note">系统在每次访问后台时按保留期自动清理；也可以配置 scripts/audit-cleanup.php 定时任务。</p>
    </div>

    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>时间</th><th>分类</th><th>动作</th><th>用户</th><th>摘要</th><th>IP</th></tr></thead>
            <tbody>
            <?php foreach ($logs as $log): ?>
                <tr>
                    <td><?= e(format_date($log['created_at'], 'Y-m-d H:i:s')) ?></td>
                    <td><span class="chip chip--soft"><?= e(audit_category_label((string) $log['category'])) ?></span></td>
                    <td><code><?= e($log['action']) ?></code></td>
                    <td>
                        <?php if (!empty($log['username'])): ?>
                            <a class="table-action" href="<?= e(admin_url('user', ['id' => (int) $log['user_id']])) ?>"><?= e($log['username']) ?></a>
                        <?php else: ?>
                            <span class="muted-text">系统</span>
                        <?php endif; ?>
                    </td>
                    <td class="table-cell-clamp"><?= e($log['summary']) ?></td>
                    <td><small class="table-sub"><?= e($log['ip']) ?></small></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php if (!$logs): ?><div class="admin-empty">没有符合条件的日志。</div><?php endif; ?>
    <?= pager((int) $total, (int) $per, (int) $page, $buildUrl) ?>
</section>
