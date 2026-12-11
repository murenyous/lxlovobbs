<?php
$statusLabels = report_status_labels();
$aiLabels = report_ai_status_labels();
$typeLabels = report_type_labels();
?>
<section class="page-head page-head--compact">
    <div>
        <span class="page-head__eyebrow">Reports</span>
        <h1>我的举报</h1>
        <p>查看举报的初审与处理进度；如果 AI 初审未通过，可以提交申诉转人工复核。</p>
    </div>
    <a class="btn btn--outlined" href="<?= e(url('settings')) ?>"><?= icon('settings', '', 18) ?>返回设置</a>
</section>

<div class="report-layout">
    <section class="panel">
        <div class="panel__head"><div><h2>举报记录</h2><p>最近 30 条。</p></div></div>
        <?php if ($reports): ?>
            <div class="report-list">
                <?php foreach ($reports as $report): ?>
                    <?php $isActive = $current && (int) $current['id'] === (int) $report['id']; ?>
                    <a class="report-list__item<?= $isActive ? ' is-active' : '' ?>" href="<?= e(url('report', ['id' => (int) $report['id']])) ?>">
                        <span class="report-list__head">
                            <span class="chip chip--soft"><?= e($typeLabels[$report['type']] ?? $report['type']) ?> #<?= (int) $report['target_id'] ?></span>
                            <span class="status-chip status-chip--<?= $report['status'] === 'resolved' ? 'success' : ($report['status'] === 'ai_rejected' || $report['status'] === 'rejected' ? 'danger' : 'warning') ?>"><?= e($statusLabels[$report['status']] ?? $report['status']) ?></span>
                        </span>
                        <span class="report-list__text"><?= e(text_excerpt((string) $report['reason'], 80)) ?></span>
                        <time><?= e(format_date($report['created_at'], 'Y-m-d H:i')) ?></time>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state empty-state--small"><?= icon('shield', '', 32) ?><h3>还没有举报记录</h3><p>在帖子或个人主页的「举报」入口可以提交举报。</p></div>
        <?php endif; ?>
    </section>

    <section class="panel">
        <?php if ($current): ?>
            <div class="panel__head"><div><h2>举报详情 #<?= (int) $current['id'] ?></h2><p>提交于 <?= e(format_date($current['created_at'], 'Y-m-d H:i')) ?></p></div>
                <span class="status-chip status-chip--<?= $current['status'] === 'resolved' ? 'success' : ($current['status'] === 'ai_rejected' || $current['status'] === 'rejected' ? 'danger' : 'warning') ?>"><?= e($statusLabels[$current['status']] ?? $current['status']) ?></span>
            </div>
            <div class="report-meta">
                <div><span class="muted-text">举报对象</span>
                    <?php if ($target): ?>
                        <a class="text-link" href="<?= e($target['link']) ?>"><?= e($target['label']) ?></a>
                    <?php else: ?>
                        <span>目标内容已不存在</span>
                    <?php endif; ?>
                </div>
                <div><span class="muted-text">AI 初审</span><span><?= e($aiLabels[$current['ai_status']] ?? $current['ai_status']) ?></span></div>
                <?php if ($current['ai_reason'] !== ''): ?>
                    <div><span class="muted-text">初审说明</span><span><?= e($current['ai_reason']) ?></span></div>
                <?php endif; ?>
                <?php if ($current['contact'] !== ''): ?>
                    <div><span class="muted-text">联系方式</span><span><?= e($current['contact']) ?></span></div>
                <?php endif; ?>
                <div><span class="muted-text">举报理由</span><p><?= nl2br(e((string) $current['reason'])) ?></p></div>
                <?php if ($current['resolution'] !== ''): ?>
                    <div><span class="muted-text">处理结果</span><p><?= nl2br(e($current['resolution'])) ?></p></div>
                <?php endif; ?>
                <?php if ($current['appeal_reason'] !== ''): ?>
                    <div><span class="muted-text">我的申诉</span><p><?= nl2br(e($current['appeal_reason'])) ?></p></div>
                <?php endif; ?>
            </div>
            <?php if ($current['status'] === 'ai_rejected'): ?>
                <div class="admin-note">如果 AI 初审遗漏了关键信息，可以提交一次申诉，举报会转交人工复核。</div>
                <form action="<?= e(url('report.appeal')) ?>" method="post" class="form-stack">
                    <?= csrf_field() ?>
                    <input type="hidden" name="report_id" value="<?= (int) $current['id'] ?>">
                    <label class="field"><span class="field__label">申诉理由</span><span class="field__box field__box--textarea"><textarea name="reason" rows="4" minlength="5" maxlength="500" placeholder="补充说明为什么这条举报应当成立（5-500 字）" required></textarea></span></label>
                    <div class="form-actions"><button class="btn btn--primary" type="submit">转人工复核</button></div>
                </form>
            <?php elseif ($current['status'] === 'human_pending'): ?>
                <p class="muted-text">这条举报已进入人工处理队列，请耐心等待工作人员处理。</p>
            <?php endif; ?>
        <?php else: ?>
            <div class="empty-state empty-state--small"><?= icon('info', '', 32) ?><h3>选择一条举报查看详情</h3><p>左侧列表里可以看到所有举报的当前状态。</p></div>
        <?php endif; ?>
    </section>
</div>
