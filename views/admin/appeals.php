<?php
$tabs = ['pending' => '待处理', 'approved' => '已通过', 'rejected' => '已驳回', 'all' => '全部'];
$buildUrl = function (int $page) use ($status): string {
    return admin_url('appeals', ['page' => $page, 'status' => $status]);
};
?>
<div class="admin-page-head">
    <div><span class="admin-eyebrow">Moderation</span><h2>申诉管理</h2><p>共 <?= (int) $total ?> 条解封申诉。通过后账号处罚会立即解除。</p></div>
</div>

<div class="segmented admin-segmented">
    <?php foreach ($tabs as $key => $label): ?>
        <a class="segmented__item<?= $status === $key ? ' is-active' : '' ?>" href="<?= e(admin_url('appeals', ['status' => $key])) ?>"><?= $label ?><?= isset($counts[$key]) && $counts[$key] > 0 ? '（' . (int) $counts[$key] . '）' : '' ?></a>
    <?php endforeach; ?>
</div>

<div class="admin-stack">
    <?php foreach ($appeals as $appeal): ?>
        <section class="admin-panel application-card">
            <div class="application-card__head">
                <a class="table-user" href="<?= e(admin_url('user', ['id' => (int) $appeal['user_id']])) ?>">
                    <img class="avatar avatar--sm" src="<?= e(avatar_url($appeal)) ?>" alt="">
                    <span><strong><?= e($appeal['username']) ?></strong><small>#<?= (int) $appeal['user_id'] ?> · Lv.<?= (int) $appeal['level'] ?> · 提交于 <?= e(format_date($appeal['created_at'], 'Y-m-d H:i')) ?></small></span>
                </a>
                <div class="application-card__status">
                    <?php if ($appeal['user_status'] === 'banned'): ?>
                        <span class="status-chip status-chip--danger">账号已封禁</span>
                    <?php elseif (!empty($appeal['muted_until']) && strtotime((string) $appeal['muted_until']) > time()): ?>
                        <span class="status-chip status-chip--warning">禁言至 <?= e(format_date($appeal['muted_until'], 'm-d H:i')) ?></span>
                    <?php else: ?>
                        <span class="status-chip status-chip--neutral">当前无处罚</span>
                    <?php endif; ?>
                    <span class="status-chip status-chip--<?= $appeal['status'] === 'approved' ? 'success' : ($appeal['status'] === 'rejected' ? 'danger' : 'warning') ?>"><?= $appeal['status'] === 'approved' ? '已通过' : ($appeal['status'] === 'rejected' ? '已驳回' : '待处理') ?></span>
                </div>
            </div>
            <div class="application-card__body">
                <?php if ($appeal['banned_reason'] !== ''): ?><div><span class="admin-label">处罚原因</span><p><?= e($appeal['banned_reason']) ?></p></div><?php endif; ?>
                <div><span class="admin-label">申诉理由</span><p><?= nl2br(e((string) $appeal['reason'])) ?></p></div>
                <?php if ($appeal['note'] !== ''): ?><div><span class="admin-label">处理说明</span><p><?= e($appeal['note']) ?><?= $appeal['handler_name'] ? ' · ' . e($appeal['handler_name']) : '' ?></p></div><?php endif; ?>
            </div>
            <?php if ($appeal['status'] === 'pending'): ?>
                <form action="<?= e(admin_url('appeal.decide')) ?>" method="post" class="application-review">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= (int) $appeal['id'] ?>">
                    <label class="field field--grow"><span class="field__label">处理说明（可选）</span><span class="field__box"><input type="text" name="note" maxlength="500" placeholder="会随结果通知用户"></span></label>
                    <div class="application-review__actions">
                        <button class="btn btn--danger btn--sm" type="submit" name="decision" value="reject">驳回申诉</button>
                        <button class="btn btn--primary btn--sm" type="submit" name="decision" value="approve">通过并解封</button>
                    </div>
                </form>
            <?php else: ?>
                <div class="application-card__resolved">处理于 <?= e(format_date($appeal['handled_at'], 'Y-m-d H:i')) ?><?= $appeal['handler_name'] ? ' · ' . e($appeal['handler_name']) : '' ?></div>
            <?php endif; ?>
        </section>
    <?php endforeach; ?>
</div>
<?php if (!$appeals): ?><div class="admin-empty">没有相关申诉。</div><?php endif; ?>
<?= pager((int) $total, (int) $per, (int) $page, $buildUrl) ?>
