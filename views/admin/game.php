<?php ?>
<div class="admin-page-head"><div><span class="admin-eyebrow">Games</span><h2>游戏排行榜</h2><p>控制排行榜是否显示，或重置榜单数据。</p></div></div>
<section class="admin-panel">
    <form method="post" action="<?= e(admin_url('game.save')) ?>" class="form-grid">
        <?= csrf_field() ?>
        <label class="checkbox"><input type="checkbox" name="earn" value="1" <?= setting_bool('game_board_earn', true) ? 'checked' : '' ?>> 显示赚取榜</label>
        <label class="checkbox"><input type="checkbox" name="loss" value="1" <?= setting_bool('game_board_loss', true) ? 'checked' : '' ?>> 显示亏损榜</label>
        <button class="btn btn--primary" type="submit">保存</button>
    </form>
</section>
<section class="admin-panel">
    <form method="post" action="<?= e(admin_url('game.reset')) ?>" onsubmit="return confirm('确定清空所有游戏投注与排行榜数据？')">
        <?= csrf_field() ?>
        <button class="btn btn--danger" type="submit">重置游戏排行榜</button>
    </form>
</section>
