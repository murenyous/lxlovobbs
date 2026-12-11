<?php
$labels = [
    'checkin' => ['连续签到', '连续签到天数'],
    'level' => ['等级排行', '等级与经验'],
    'coins' => ['金币排行', '金币数量'],
];
$current = $labels[$type] ?? $labels['checkin'];
?>
<section class="section">
    <div class="section__head">
        <div>
            <span class="section__eyebrow">Leaderboard</span>
            <h2>排行榜</h2>
            <p class="muted-text"><?= e($current[1]) ?> · 每 5 分钟更新</p>
        </div>
    </div>
    <div class="ranking-tabs">
        <?php foreach ($labels as $key => $label): ?>
            <a class="ranking-tab<?= $key === $type ? ' is-active' : '' ?>" href="<?= e(url('ranking', ['type' => $key])) ?>"><?= e($label[0]) ?></a>
        <?php endforeach; ?>
    </div>
    <div class="ranking-list">
        <?php foreach ($items as $item): ?>
            <?php $user = $item['user']; $rank = (int) $item['rank']; ?>
            <a class="ranking-item<?= $rank <= 3 ? ' ranking-item--top' : '' ?>" href="<?= e(url('user', ['id' => (int) $user['id']])) ?>">
                <span class="ranking-item__rank"><?= $rank ?></span>
                <span class="ranking-avatar">
                    <img class="avatar avatar--sm" src="<?= e(avatar_url($user)) ?>" alt="">
                </span>
                <span class="ranking-item__body">
                    <span class="ranking-item__name">
                        <span<?= membership_name_style($user) ?>><?= e($user['username']) ?></span>
                        <?= membership_badge_html($user) ?>
                    </span>
                    <span class="ranking-item__meta">Lv.<?= (int) $user['level'] ?> · <?= (int) $user['exp'] ?> EXP</span>
                </span>
                <strong class="ranking-item__value">
                    <?php if ($type === 'checkin'): ?><?= (int) $item['value'] ?><small>天</small>
                    <?php elseif ($type === 'coins'): ?><?= short_number((int) $item['value']) ?><small>金币</small>
                    <?php else: ?>Lv.<?= (int) $item['value'] ?><?php endif; ?>
                </strong>
            </a>
        <?php endforeach; ?>
    </div>
    <?php if (!$items): ?><div class="empty-state"><h3>暂无排行数据</h3></div><?php endif; ?>
</section>
