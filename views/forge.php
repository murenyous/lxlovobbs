<?php ?>
<section class="page-head"><div><span class="page-head__eyebrow">Forge</span><h1>锻造大金币</h1><p>开始消耗 100 金币，每次锻造 20 金币。</p></div><a class="btn btn--outlined" href="<?= e(url('games')) ?>">返回游戏</a></section>
<section class="section">
    <div class="auth-card" style="max-width:560px;margin:0 auto;text-align:center">
        <p>当前金币：<strong><?= (int) $coins ?></strong></p>
        <div style="font-size:56px;font-weight:900;color:var(--primary)"><?= (int) $pot ?></div>
        <p>已锻造 <?= (int) $forges ?> 次</p>
        <?php if (!empty($message)): ?><p class="form-note"><?= e($message) ?></p><?php endif; ?>
        <?php if (!$active): ?>
            <form method="post" action="<?= e(url('forge.start')) ?>"><?= csrf_field() ?><button class="btn btn--primary btn--full" type="submit">开始锻造（100 金币）</button></form>
        <?php else: ?>
            <form method="post" action="<?= e(url('forge.action')) ?>"><?= csrf_field() ?><button class="btn btn--primary btn--full" type="submit">锻造（20 金币）</button></form>
            <form method="post" action="<?= e(url('forge.cashout')) ?>" style="margin-top:10px"><?= csrf_field() ?><button class="btn btn--outlined btn--full" type="submit">取出 <?= (int) $pot ?> 金币</button></form>
        <?php endif; ?>
    </div>
</section>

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
