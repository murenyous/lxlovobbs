<?php ?>
<section class="page-head page-head--compact">
    <div>
        <span class="page-head__eyebrow">Social</span>
        <h1><?= e($profile['username']) ?> 的<?= $type === 'followers' ? '粉丝' : '关注' ?></h1>
        <p>关注与粉丝列表 · 由用户隐私设置决定是否公开。</p>
    </div>
    <a class="btn btn--outlined btn--sm" href="<?= e(url('user', ['id' => (int) $profile['id']])) ?>">返回主页</a>
</section>

<div class="segmented-tabs">
    <a class="<?= $type === 'following' ? 'is-active' : '' ?>" href="<?= e(url('follows', ['id' => (int) $profile['id'], 'type' => 'following'])) ?>">关注</a>
    <a class="<?= $type === 'followers' ? 'is-active' : '' ?>" href="<?= e(url('follows', ['id' => (int) $profile['id'], 'type' => 'followers'])) ?>">粉丝</a>
</div>

<?php if ($private): ?>
    <div class="empty-state">
        <?= icon('lock', '', 38) ?>
        <h3>该列表未公开</h3>
        <p><?= e($profile['username']) ?> 选择不公开自己的<?= $type === 'followers' ? '粉丝' : '关注' ?>列表。</p>
    </div>
<?php elseif ($users): ?>
    <div class="user-grid">
        <?php foreach ($users as $item): ?>
            <?php $level = level_for_exp((int) $item['exp']); ?>
            <a class="user-card" href="<?= e(url('user', ['id' => (int) $item['id']])) ?>">
                <span class="conversation__avatar">
                    <img class="avatar avatar--md" src="<?= e(avatar_url($item)) ?>" alt="">
                </span>
                <span class="user-card__body">
                    <span class="user-card__name"><?= e($item['username']) ?> <?= badge_html((int) $item['id'], $item) ?></span>
                    <span class="user-card__bio"><?= e($item['bio'] ?: '这个人还没有写下简介。') ?></span>
                    <span class="user-card__meta">Lv.<?= (int) $level['level'] ?> <?= e($level['name']) ?> · <?= e(time_ago($item['last_active_at'])) ?>活跃</span>
                </span>
                <?= icon('chevron_right', '', 18) ?>
            </a>
        <?php endforeach; ?>
    </div>
<?php else: ?>
    <div class="empty-state">
        <?= icon('users', '', 38) ?>
        <h3>暂时还没有<?= $type === 'followers' ? '粉丝' : '关注' ?></h3>
        <p>去社区里发现更多有趣的人。</p>
        <a class="btn btn--primary" href="<?= e(url('posts')) ?>">浏览社区</a>
    </div>
<?php endif; ?>
