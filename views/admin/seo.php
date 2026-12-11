<?php
$s = $settings;
$lastBing = $last['bing'] ?? null;
$lastBaidu = $last['baidu'] ?? null;
$lastUrls = $last['urls'] ?? [];
$bingConfigured = trim((string) ($s['seo_bing_api_key'] ?? '')) !== '';
$baiduConfigured = trim((string) ($s['seo_baidu_token'] ?? '')) !== '';
?>
<div class="admin-page-head">
    <div><span class="admin-eyebrow">SEO</span><h2>搜索引擎收录</h2><p>配置 Bing 与百度的主动推送，发布文章后自动提交链接。</p></div>
    <span class="status-chip status-chip--<?= setting_bool('seo_auto_submit', false) ? 'success' : 'neutral' ?>"><?= setting_bool('seo_auto_submit', false) ? '自动提交已开启' : '自动提交未开启' ?></span>
</div>

<div class="admin-grid admin-grid--2">
    <section class="admin-panel">
        <div class="admin-panel__head"><h3>接口配置</h3><span>仅管理员可见</span></div>
        <form action="<?= e(admin_url('seo.save')) ?>" method="post" class="admin-form">
            <?= csrf_field() ?>
            <label class="check-line"><input type="checkbox" name="seo_auto_submit" value="1" <?= setting_bool('seo_auto_submit', false) ? 'checked' : '' ?>><span>发布或更新文章后自动提交 URL</span></label>

            <div class="admin-panel__head" style="padding:14px 0 6px"><h3>Bing Webmaster</h3><span>SubmitUrlbatch API</span></div>
            <label class="check-line"><input type="checkbox" name="seo_bing_enabled" value="1" <?= setting_bool('seo_bing_enabled', false) ? 'checked' : '' ?>><span>启用 Bing 收录提交</span></label>
            <label class="field"><span class="field__label">Bing API Key</span><span class="field__box"><input type="password" name="seo_bing_api_key" value="" autocomplete="new-password" placeholder="<?= $bingConfigured ? '已保存，留空不修改' : 'Bing Webmaster Tools → API 访问' ?>"></span><span class="field__hint"><?= $bingConfigured ? 'Key 已保存。留空保存不会覆盖原 Key。' : '首次填写后保存；之后留空保存会保留原 Key。' ?></span></label>
            <?php if ($bingConfigured): ?><label class="check-line"><input type="checkbox" name="clear_seo_bing_key" value="1"><span>清除已保存的 Bing API Key</span></label><?php endif; ?>
            <label class="field"><span class="field__label">Bing 站点地址</span><span class="field__box"><input type="url" name="seo_bing_site_url" value="<?= e($s['seo_bing_site_url'] ?? '') ?>" placeholder="<?= e($origin) ?>"></span><span class="field__hint">需与 Bing 后台验证的站点一致，留空使用当前站点。</span></label>

            <div class="admin-panel__head" style="padding:14px 0 6px"><h3>百度搜索资源平台</h3><span>普通收录 API</span></div>
            <label class="check-line"><input type="checkbox" name="seo_baidu_enabled" value="1" <?= setting_bool('seo_baidu_enabled', false) ? 'checked' : '' ?>><span>启用百度收录提交</span></label>
            <label class="field"><span class="field__label">百度推送 token</span><span class="field__box"><input type="password" name="seo_baidu_token" value="" autocomplete="new-password" placeholder="<?= $baiduConfigured ? '已保存，留空不修改' : '搜索资源平台 → 普通收录 → token' ?>"></span><span class="field__hint"><?= $baiduConfigured ? 'token 已保存。留空保存不会覆盖原 token。' : '首次填写后保存；之后留空保存会保留原 token。' ?></span></label>
            <?php if ($baiduConfigured): ?><label class="check-line"><input type="checkbox" name="clear_seo_baidu_token" value="1"><span>清除已保存的百度 token</span></label><?php endif; ?>
            <label class="field"><span class="field__label">百度站点地址</span><span class="field__box"><input type="url" name="seo_baidu_site_url" value="<?= e($s['seo_baidu_site_url'] ?? '') ?>" placeholder="<?= e($origin) ?>"></span><span class="field__hint">留空使用当前站点；建议填写完整 https 地址。</span></label>

            <div class="form-actions"><button class="btn btn--primary" type="submit"><?= icon('check', '', 18) ?>保存收录设置</button></div>
        </form>
    </section>

    <section class="admin-panel">
        <div class="admin-panel__head"><h3>手动提交</h3><span>最新 <?= count($posts) ?> 篇文章</span></div>
        <p class="admin-note">自动提交开启后，文章发布 / 更新会立即推送。也可以在这里手动提交最新文章，适合首次接入或补交。</p>
        <div class="admin-kv"><span>当前站点</span><strong class="break-text"><?= e($origin) ?></strong></div>
        <div class="admin-kv"><span>Bing</span><strong><?= e(seo_result_label($lastBing)) ?></strong></div>
        <div class="admin-kv"><span>百度</span><strong><?= e(seo_result_label($lastBaidu)) ?></strong></div>
        <div class="admin-kv"><span>最近提交</span><strong><?= e($last['at'] ?? '尚未提交') ?></strong></div>
        <form action="<?= e(admin_url('seo.submit')) ?>" method="post" data-confirm="确定提交最新文章到已启用的搜索引擎吗？">
            <?= csrf_field() ?>
            <button class="btn btn--primary btn--full" type="submit" <?= $posts ? '' : 'disabled' ?>><?= icon('send', '', 18) ?>提交最新文章</button>
        </form>
        <?php if ($lastUrls): ?>
            <div class="admin-panel__head" style="padding-top:18px"><h3>最近提交的 URL</h3></div>
            <div class="admin-list">
                <?php foreach (array_slice($lastUrls, 0, 8) as $url): ?>
                    <div class="admin-list__item"><span class="admin-list__body"><strong class="break-text"><?= e($url) ?></strong></span></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <?php if ($last): ?>
            <details class="seo-response">
                <summary>查看接口原始返回</summary>
                <pre><?= e((string) json_encode(['bing' => $lastBing, 'baidu' => $lastBaidu], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)) ?></pre>
            </details>
        <?php endif; ?>
    </section>
</div>

<section class="admin-panel">
    <div class="admin-panel__head"><h3>可提交文章</h3><span>最近 20 篇已发布文章</span></div>
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>标题</th><th>URL</th><th>发布时间</th></tr></thead>
            <tbody>
            <?php foreach ($posts as $post): ?>
                <tr>
                    <td><?= e($post['title']) ?></td>
                    <td class="break-text"><a href="<?= e(url('post', ['id' => (int) $post['id']])) ?>" target="_blank" rel="noopener"><?= e(absolute_url(url('post', ['id' => (int) $post['id']]))) ?></a></td>
                    <td><?= e(format_date($post['created_at'], 'Y-m-d H:i')) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php if (!$posts): ?><div class="admin-empty">还没有已发布文章。</div><?php endif; ?>
    </div>
</section>
