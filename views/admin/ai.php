<?php
$s = $settings;
$keyConfigured = trim((string) ($s['ai_api_key'] ?? '')) !== '';
$enabled = setting_bool('ai_enabled', false);
$commentEnabled = setting_bool('ai_comment_enabled', false);
$autoPostEnabled = setting_bool('ai_auto_post_enabled', false);
$boards = $boards ?? [];
$statusLabels = [
    'approved' => 'AI 已审',
    'rejected' => 'AI 未通过',
    'error' => '审核异常',
    'pending' => '审核中',
    'none' => '未审核',
];
?>
<div class="admin-page-head">
    <div><span class="admin-eyebrow">AI Moderation</span><h2>AI 审核</h2><p>通过 DeepSeek / OpenAI 兼容接口自动审核新发布和更新的文章。</p></div>
    <span class="status-chip status-chip--<?= $enabled ? 'success' : 'neutral' ?>"><?= $enabled ? 'AI 审核已开启' : 'AI 审核未开启' ?></span>
</div>

<div class="admin-stats">
    <div class="stat-card"><span>AI 已通过</span><strong><?= (int) ($counts['approved'] ?? 0) ?></strong></div>
    <div class="stat-card"><span>AI 未通过</span><strong><?= (int) ($counts['rejected'] ?? 0) ?></strong></div>
    <div class="stat-card"><span>审核异常</span><strong><?= (int) ($counts['error'] ?? 0) ?></strong></div>
    <div class="stat-card"><span>未审核 / 待审核</span><strong><?= (int) (($counts['none'] ?? 0) + ($counts['pending'] ?? 0)) ?></strong></div>
</div>

<div class="admin-grid admin-grid--2">
    <section class="admin-panel">
        <div class="admin-panel__head"><h3>接口设置</h3><span>OpenAI 兼容 Chat Completions</span></div>
        <form action="<?= e(admin_url('ai.save')) ?>" method="post" class="admin-form">
            <?= csrf_field() ?>
            <label class="check-line"><input type="checkbox" name="ai_enabled" value="1" <?= $enabled ? 'checked' : '' ?>><span>开启文章 AI 审核</span></label>
            <label class="field"><span class="field__label">API 地址</span><span class="field__box"><input type="url" name="ai_api_url" value="<?= e($s['ai_api_url'] ?? 'https://api.deepseek.com/chat/completions') ?>" placeholder="https://api.deepseek.com/chat/completions" required></span><span class="field__hint">DeepSeek 默认地址；也可以换成其他 OpenAI 兼容接口。</span></label>
            <label class="field"><span class="field__label">API Key</span><span class="field__box"><input type="password" name="ai_api_key" value="" autocomplete="new-password" placeholder="<?= $keyConfigured ? '已保存，留空不修改' : 'sk-...' ?>"></span><span class="field__hint"><?= $keyConfigured ? 'Key 已保存。留空保存不会覆盖原 Key。' : '首次填写后保存；之后留空保存会保留原 Key。' ?></span></label>
            <?php if ($keyConfigured): ?><label class="check-line"><input type="checkbox" name="clear_ai_api_key" value="1"><span>清除已保存的 AI API Key</span></label><?php endif; ?>
            <div class="admin-form-grid">
                <label class="field"><span class="field__label">模型</span><span class="field__box"><input type="text" name="ai_model" value="<?= e($s['ai_model'] ?? 'deepseek-chat') ?>" placeholder="deepseek-chat" required></span><span class="field__hint">默认 DeepSeek 最经济的 deepseek-chat。</span></label>
                <label class="field"><span class="field__label">超时秒数</span><span class="field__box"><input type="number" name="ai_timeout" value="<?= (int) ($s['ai_timeout'] ?? 15) ?>" min="5" max="60"></span></label>
            </div>
            <label class="field"><span class="field__label">审核提示词</span><span class="field__box field__box--textarea"><textarea name="ai_prompt" rows="9"><?= e($s['ai_prompt'] ?? ai_default_prompt()) ?></textarea></span><span class="field__hint">必须要求 AI 返回 {"approved":true/false,"reason":"..."}。</span></label>

            <div class="admin-panel__head" style="padding:14px 0 6px"><h3>AI 账号</h3><span>用户 ID 0</span></div>
            <div class="admin-form-grid">
                <label class="field"><span class="field__label">AI 名称</span><span class="field__box"><input type="text" name="ai_user_name" value="<?= e($s['ai_user_name'] ?? '异小芊') ?>" maxlength="32" required></span></label>
                <label class="field"><span class="field__label">头像地址</span><span class="field__box"><input type="text" name="ai_user_avatar" value="<?= e($s['ai_user_avatar'] ?? 'assets/img/ai-avatar.svg') ?>" placeholder="assets/img/ai-avatar.svg"></span></label>
            </div>
            <label class="field"><span class="field__label">AI 简介</span><span class="field__box"><input type="text" name="ai_user_bio" value="<?= e($s['ai_user_bio'] ?? '') ?>" maxlength="500"></span></label>

            <div class="admin-panel__head" style="padding:14px 0 6px"><h3>AI 评论</h3><span>自动回复每条评论</span></div>
            <label class="check-line"><input type="checkbox" name="ai_comment_enabled" value="1" <?= $commentEnabled ? 'checked' : '' ?>><span>开启 AI 自动评论</span></label>
            <div class="admin-form-grid">
                <label class="field"><span class="field__label">评论字数上限</span><span class="field__box"><input type="number" name="ai_comment_max_chars" value="<?= (int) ($s['ai_comment_max_chars'] ?? 120) ?>" min="20" max="500"></span></label>
            </div>
            <label class="field"><span class="field__label">评论提示词</span><span class="field__box field__box--textarea"><textarea name="ai_comment_prompt" rows="5"><?= e($s['ai_comment_prompt'] ?: ai_default_comment_prompt()) ?></textarea></span></label>

            <div class="admin-panel__head" style="padding:14px 0 6px"><h3>AI 自动发帖</h3><span>由计划任务触发</span></div>
            <label class="check-line"><input type="checkbox" name="ai_auto_post_enabled" value="1" <?= $autoPostEnabled ? 'checked' : '' ?>><span>开启 AI 定时发帖</span></label>
            <div class="admin-form-grid">
                <label class="field"><span class="field__label">发帖间隔（秒）</span><span class="field__box"><input type="number" name="ai_post_interval" value="<?= (int) ($s['ai_post_interval'] ?? 3600) ?>" min="300" max="86400"></span><span class="field__hint">默认 3600 秒。</span></label>
                <label class="field"><span class="field__label">发帖板块</span><span class="field__box field__box--select"><select name="ai_post_board_id"><option value="0">按板块排序自动选择</option><?php foreach ($boards as $board): ?><option value="<?= (int) $board['id'] ?>" <?= (int) ($s['ai_post_board_id'] ?? 0) === (int) $board['id'] ? 'selected' : '' ?>><?= e($board['name']) ?></option><?php endforeach; ?></select></span></label>
                <label class="field"><span class="field__label">正文上限（字）</span><span class="field__box"><input type="number" name="ai_post_max_chars" value="<?= (int) ($s['ai_post_max_chars'] ?? 50) ?>" min="10" max="200"></span></label>
            </div>
            <label class="field"><span class="field__label">发帖提示词</span><span class="field__box field__box--textarea"><textarea name="ai_post_prompt" rows="5"><?= e($s['ai_post_prompt'] ?: ai_default_post_prompt()) ?></textarea></span></label>

            <div class="form-actions"><button class="btn btn--primary" type="submit"><?= icon('check', '', 18) ?>保存 AI 设置</button></div>
        </form>
    </section>

    <section class="admin-panel">
        <div class="admin-panel__head"><h3>手动执行</h3><span>测试与补执行</span></div>
        <p class="admin-note">AI 自动发帖需要计划任务每 5 分钟访问一次 <code>scripts/ai-cron.php</code>，脚本会按小时间隔判断是否发帖。也可以在这里立即生成一篇。</p>
        <form action="<?= e(admin_url('ai.review')) ?>" method="post" data-confirm="确定调用 AI 审核最新 10 篇文章吗？">
            <?= csrf_field() ?>
            <button class="btn btn--primary btn--full" type="submit"><?= icon('refresh', '', 18) ?>审核最新 10 篇</button>
        </form>
        <form action="<?= e(admin_url('ai.generate')) ?>" method="post" data-confirm="确定让 AI 立即发布一篇文章吗？" style="margin-top:10px">
            <?= csrf_field() ?>
            <button class="btn btn--tonal btn--full" type="submit"><?= icon('send', '', 18) ?>立即生成一篇</button>
        </form>
        <div class="admin-note admin-note--small">
            <p><strong>默认模型：</strong>deepseek-chat</p>
            <p><strong>接口格式：</strong>OpenAI Chat Completions</p>
            <p>AI 审核不通过的文章会转为草稿并通知作者重新编辑；通过后恢复公开。</p>
        </div>
    </section>
</div>

<section class="admin-panel">
    <div class="admin-panel__head"><h3>最近文章</h3><span>最近 30 篇</span></div>
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>文章</th><th>状态</th><th>原因</th><th>模型 / 时间</th><th>操作</th></tr></thead>
            <tbody>
            <?php foreach ($posts as $post): ?>
                <?php $status = (string) ($post['ai_status'] ?? 'none'); ?>
                <tr>
                    <td><a href="<?= e(url('post', ['id' => (int) $post['id']])) ?>" target="_blank" rel="noopener"><?= e($post['title']) ?></a></td>
                    <td>
                        <span class="status-chip status-chip--<?= $status === 'approved' ? 'success' : ($status === 'rejected' ? 'danger' : ($status === 'error' ? 'warning' : 'neutral')) ?>">
                            <?= e($statusLabels[$status] ?? $status) ?>
                        </span>
                    </td>
                    <td class="break-text"><?= e($post['ai_reason'] ?: '—') ?></td>
                    <td class="muted-text"><?= e($post['ai_model'] ?: '—') ?><?= $post['ai_reviewed_at'] ? '<br>' . e(format_date($post['ai_reviewed_at'], 'Y-m-d H:i')) : '' ?></td>
                    <td>
                        <form action="<?= e(admin_url('ai.review')) ?>" method="post">
                            <?= csrf_field() ?>
                            <input type="hidden" name="post_id" value="<?= (int) $post['id'] ?>">
                            <button class="table-action" type="submit">重新审核</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php if (!$posts): ?><div class="admin-empty">还没有文章。</div><?php endif; ?>
    </div>
</section>
