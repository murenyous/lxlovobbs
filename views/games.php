<?php ?>
<section class="page-head">
    <div><span class="page-head__eyebrow">Games</span><h1>游戏中心</h1><p>猜大小，赢取金币。</p></div>
    <a class="btn btn--outlined" href="<?= e(url('games', ['tab' => 'board'])) ?>">排行榜</a>
</section>

<?php if (($tab ?? 'list') === 'board'): ?>
    <section class="section">
        <div class="section__head"><h2>游戏排行榜</h2></div>
        <div class="chip-row">
            <?php foreach (['earn' => '赚取榜', 'loss' => '亏损榜'] as $key => $label): ?>
                <a class="chip <?= $type === $key ? 'is-active' : '' ?>" href="<?= e(url('games', ['tab' => 'board', 'type' => $key])) ?>"><?= e($label) ?></a>
            <?php endforeach; ?>
        </div>
        <div class="post-list">
            <?php foreach ($ranks as $rank): ?>
                <div class="post-card post-card--compact">
                    <div class="post-card__body">
                        <div class="post-card__title">#<?= (int) $rank['rank'] ?> <?= e($rank['user']['username']) ?></div>
                        <div class="post-card__meta"><span><?= (int) $rank['value'] ?> 金币</span></div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </section>
    <section class="section">
        <div class="section__head"><h2>排行榜评论</h2></div>
        <div class="comment-list">
            <?php foreach ($comments as $comment): ?>
                <div class="comment"><div class="comment__main"><div class="comment__head"><strong><?= e($comment['username']) ?></strong><time><?= e(time_ago($comment['created_at'])) ?></time></div><div class="comment__content"><?= e($comment['content']) ?></div></div></div>
            <?php endforeach; ?>
        </div>
        <?php if ($user): ?>
            <form method="post" action="<?= e(url('game.comment')) ?>" class="comment-form">
                <?= csrf_field() ?>
                <textarea name="content" maxlength="500" required placeholder="评论排行榜…"></textarea>
                <button class="btn btn--primary" type="submit">发表评论</button>
            </form>
        <?php endif; ?>
    </section>
<?php else: ?>
    <section class="section">
        <a class="post-card" href="<?= e(url('forge')) ?>" style="margin-bottom:12px">
            <div class="post-card__body"><div class="post-card__title">锻造大金币</div><div class="post-card__meta"><span>100 金币开始，每次锻造 20 金币</span></div></div>
        </a>
        <a class="post-card" href="<?= e(url('game.guess')) ?>">
            <div class="post-card__body">
                <div class="post-card__title">猜大小</div>
                <div class="post-card__meta"><span>1-3 小 · 4-6 大 · 猜中获得投入金币</span></div>
            </div>
        </a>
    </section>
<?php endif; ?>

<script>
(function(){
  let ctx;
  document.addEventListener('click', function(e){
    if (!e.target.closest('.btn, .post-card, .chip')) return;
    try {
      ctx = ctx || new (window.AudioContext || window.webkitAudioContext)();
      const o = ctx.createOscillator(); const g = ctx.createGain();
      o.frequency.value = 660; o.type = 'sine'; g.gain.value = 0.05;
      o.connect(g); g.connect(ctx.destination); o.start();
      g.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.08);
      o.stop(ctx.currentTime + 0.09);
    } catch (err) {}
  });
})();
</script>
