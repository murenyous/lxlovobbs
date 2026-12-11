<?php ?>
<div class="admin-page-head"><div><span class="admin-eyebrow">Message reports</span><h2>聊天举报</h2><p>AI 初审结果与用户提交的聊天举报。</p></div></div>
<section class="admin-panel">
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>举报人</th><th>被举报人</th><th>原因</th><th>AI</th><th>状态</th><th>时间</th></tr></thead>
            <tbody>
            <?php foreach ($items as $item): ?>
                <tr>
                    <td><?= e($item['reporter_name']) ?></td>
                    <td><?= e($item['target_name']) ?></td>
                    <td><?= e(text_excerpt($item['reason'], 80)) ?></td>
                    <td><?= e($item['ai_status']) ?><?= $item['ai_reason'] ? '<br><small>' . e($item['ai_reason']) . '</small>' : '' ?></td>
                    <td><?= e($item['status']) ?></td>
                    <td><?= e(time_ago($item['created_at'])) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php if (!$items): ?><div class="admin-empty">暂无聊天举报。</div><?php endif; ?>
</section>
