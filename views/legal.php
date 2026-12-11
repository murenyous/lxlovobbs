<?php ?>
<section class="page-head page-head--compact">
    <div><span class="page-head__eyebrow">Legal</span><h1>隐私与条款</h1><p>了解我们如何收集与使用信息，以及社区使用规则。</p></div>
    <?php if ($updatedAt): ?><span class="muted-text">更新于 <?= e(format_date($updatedAt, 'Y-m-d')) ?></span><?php endif; ?>
</section>

<div class="segmented-tabs">
    <a class="is-active" href="#privacy">隐私政策</a>
    <a href="#terms">用户协议</a>
    <a href="#disclaimer">免责声明</a>
</div>

<div class="legal-stack">
    <section class="panel legal-doc" id="privacy">
        <div class="panel__head"><div><h2>隐私政策</h2><p>我们如何收集、使用与保护你的信息。</p></div></div>
        <div class="rich-content"><?= $privacy !== '' ? $privacy : '<p>站点尚未填写隐私政策。</p>' ?></div>
    </section>
    <section class="panel legal-doc" id="terms">
        <div class="panel__head"><div><h2>用户协议</h2><p>使用 lxlovo 即表示你同意以下规则。</p></div></div>
        <div class="rich-content"><?= $terms !== '' ? $terms : '<p>站点尚未填写用户协议。</p>' ?></div>
    </section>
    <section class="panel legal-doc" id="disclaimer">
        <div class="panel__head"><div><h2>免责声明</h2><p>关于用户内容与第三方链接的说明。</p></div></div>
        <div class="rich-content"><?= $disclaimer !== '' ? $disclaimer : '<p>站点尚未填写免责声明。</p>' ?></div>
    </section>
    <section class="panel legal-doc" id="moderation">
        <div class="panel__head"><div><h2>审核与申诉</h2><p>内容如何被审核，以及你可以如何申诉。</p></div></div>
        <div class="rich-content">
            <ul>
                <li><strong>审核机制：</strong>新发布的文章会先经过 AI 初审，命中风险或包含外部链接的内容会转交人工复核；举报先由 AI 判断是否成立，成立的举报进入人工处理队列。</li>
                <li><strong>处罚阶梯：</strong>视情节轻重采取警告、删除内容、禁言（7 天 / 30 天）、封禁账号，涉嫌违法的内容会依法移交相关部门。</li>
                <li><strong>举报渠道：</strong>帖子与用户主页的「举报」入口，或通过页脚联系方式联系管理员。</li>
                <li><strong>申诉渠道：</strong>举报被 AI 初审驳回后可以转人工复核；账号被禁言或封禁后，可在「设置 → 举报与申诉」提交解封申诉。</li>
            </ul>
            <p><a href="<?= e(url('settings')) ?>#appeal">前往申诉入口</a> · <a href="<?= e(url('report')) ?>">查看我的举报</a></p>
        </div>
    </section>
</div>
