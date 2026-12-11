<?php ?>
<section class="page-head"><div><span class="page-head__eyebrow">Guess</span><h1>猜大小</h1><p>选择投入金币，猜大或小。</p></div><a class="btn btn--outlined" href="<?= e(url('games')) ?>">返回游戏</a></section>
<section class="section">
    <div class="section__head"><h2>操作记录</h2></div>
    <div class="post-list">
        <?php foreach (($history ?? []) as $record): ?>
            <div class="post-card post-card--compact"><div class="post-card__body"><div class="post-card__meta"><span><?= e($record['game']) ?> · <?= e($record['choice']) ?></span><span style="color:<?= $record['profit'] >= 0 ? 'var(--primary)' : 'var(--error)' ?>"><?= $record['profit'] >= 0 ? '+' : '' ?><?= (int) $record['profit'] ?> 金币</span></div></div></div>
        <?php endforeach; ?>
    </div>
</section>
<section class="section">
    <p style="text-align:center;font-weight:700">当前金币：<?= (int) ($coins ?? 0) ?></p>
    <div class="auth-card" style="max-width:560px;margin:0 auto;text-align:center">
        <div style="font-size:64px;font-weight:900;color:var(--primary)"><?= (int) ($roll ?? 1) ?></div>
        <p>1-3 小 · 4-6 大</p>
        <?php if (!empty($message)): ?><p class="form-note"><?= e($message) ?></p><?php endif; ?>
        <?php if ($user): ?>
        <form method="post" action="<?= e(url('game.play')) ?>">
            <?= csrf_field() ?>
            <label class="field"><span class="field__label">投入金币</span><span class="field__box"><input type="number" name="bet" min="1" value="20" required></span></label>
            <div class="chip-row" style="justify-content:center">
                <?php foreach ([1,2,3,5,10,20,50,100,500,1000] as $v): ?><span class="chip"><?= $v ?></span><?php endforeach; ?>
            </div>
            <div style="display:flex;gap:10px;margin-top:12px">
                <button class="btn btn--primary" style="flex:1" name="choice" value="big" type="submit">大</button>
                <button class="btn btn--primary" style="flex:1" name="choice" value="small" type="submit">小</button>
            </div>
        </form>
        <?php else: ?><p><a class="btn btn--primary" href="<?= e(url('login')) ?>">登录后游戏</a></p><?php endif; ?>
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
