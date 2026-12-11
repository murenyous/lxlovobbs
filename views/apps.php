<?php ?>
<div class="page-head"><div><span class="eyebrow">Apps</span><h1>应用商店</h1><p>下载、评分和分享社区应用。</p></div><a class="btn btn--primary" href="<?= e(url('app.publish')) ?>">发布应用</a></div>
<div class="app-grid">
<?php foreach ($apps as $app): ?>
    <a class="app-card" href="<?= e(url('app', ['id' => (int) $app['id']])) ?>">
        <img src="<?= e(media_url($app['icon'])) ?>" alt="">
        <div><strong><?= e($app['name']) ?></strong><span><?= e($app['summary']) ?></span><small>★ <?= e((string) ($app['rating'] ?? '0')) ?> · <?= (int) $app['downloads'] ?> 次下载</small></div>
        <?php if ((int) $app['featured'] === 1): ?><em class="badge">官方推荐</em><?php endif; ?>
    </a>
<?php endforeach; ?>
</div>
<?php if (!$apps): ?><div class="empty">还没有应用，来发布第一个吧。</div><?php endif; ?>
