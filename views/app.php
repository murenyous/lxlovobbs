<?php ?>
<div class="app-detail">
    <div class="app-hero">
        <img class="app-hero__icon" src="<?= e(media_url($app['icon'])) ?>" alt="">
        <div class="app-hero__body"><h1><?= e($app['name']) ?><?php if ((int)$app['featured'] === 1): ?> <span class="badge">官方推荐</span><?php endif; ?></h1><p><?= e($app['summary']) ?></p><div class="app-meta">★ <?= e((string)$rating) ?> · <?= (int)$app['downloads'] ?> 次下载 · <?= e($app['size']) ?></div><p>发布者：<a href="<?= e(url('user', ['id' => (int)$app['user_id']])) ?>"><?= e($app['username']) ?></a></p></div>
        <div class="app-hero__actions"><a class="btn btn--primary" href="<?= e(url('app.download', ['id' => (int)$app['id']])) ?>">下载</a><form method="post" action="<?= e(url('app.favorite')) ?>"><?= csrf_field() ?><input type="hidden" name="app_id" value="<?= (int)$app['id'] ?>"><button class="btn btn--tonal" type="submit"><?= $favorited ? '取消收藏' : '收藏' ?></button></form></div>
    </div>
    <?php if ($screenshots): ?><div class="app-shots"><?php foreach ($screenshots as $shot): ?><img src="<?= e(media_url($shot)) ?>" alt="截图"><?php endforeach; ?></div><?php endif; ?>
    <div class="app-content"><?= $app['description'] ? nl2br(e($app['description'])) : '<p>暂无详细介绍。</p>' ?></div>
    <section class="app-section"><h2>版本</h2><?php foreach ($versions as $v): ?><div class="app-version"><strong><?= e($v['channel']) ?> <?= e($v['version']) ?></strong><span><?= e($v['size']) ?></span><p><?= nl2br(e($v['changelog'])) ?></p><a class="btn btn--outlined" href="<?= e($v['url']) ?>">下载</a></div><?php endforeach; ?></section>
    <section class="app-section"><h2>评论</h2>
        <?php if ($user): ?><form class="app-review-form" method="post" action="<?= e(url('app.review')) ?>"><?= csrf_field() ?><input type="hidden" name="app_id" value="<?= (int)$app['id'] ?>"><label>评分 <select name="rating"><option value="0">普通评论</option><?php for($i=5;$i>=1;$i--): ?><option value="<?= $i ?>"><?= str_repeat('★',$i) ?></option><?php endfor; ?></select></label><textarea name="content" required maxlength="1000"></textarea><button class="btn btn--primary">发布评论</button></form><?php endif; ?>
        <?php foreach ($reviews as $r): ?><div class="app-review"><strong><?= e($r['username']) ?></strong> <span><?= str_repeat('★',(int)$r['rating']) ?></span><p><?= nl2br(e($r['content'])) ?></p></div><?php endforeach; ?>
    </section>
</div>
