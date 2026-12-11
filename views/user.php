<?php
$levelInfo = level_progress($profile);
$certifications = user_badges((int) $profile['id']);
$me = current_user();
?>
<section class="profile-hero">
    <div class="profile-hero__cover">
        <span class="profile-hero__glow"></span>
        <span class="profile-hero__initial"><?= e(mb_substr($profile['username'], 0, 1)) ?></span>
    </div>
    <div class="profile-hero__body">
        <img class="avatar avatar--xl profile-hero__avatar" src="<?= e(avatar_url($profile)) ?>" alt="">
        <div class="profile-hero__main">
            <div class="profile-hero__name">
                <h1<?= membership_name_style($profile) ?>><?= e($profile['username']) ?></h1>
                <?= badge_html((int) $profile['id'], $profile) ?>
                <?= membership_badge_html($profile) ?>
            </div>
            <p class="profile-hero__id">ID <?= (int) $profile['id'] ?> · <?= e(format_date($profile['created_at'], 'Y 年 m 月加入')) ?></p>
            <div class="profile-hero__flags">
                <?php if (!empty($profile['email_verified_at'])): ?><span class="email-verified"><?= icon('check', '', 13) ?>邮箱已验证</span><?php endif; ?>
                <?php if (is_online($profile)): ?><span class="online-pill"><i></i>在线</span><?php endif; ?>
            </div>
            <p class="profile-hero__bio"><?= e($profile['bio'] ?: '这个人很神秘，还没有写下简介。') ?></p>
            <div class="profile-hero__level">
                <span class="level-dot" style="--level-color:<?= e($levelInfo['current']['color']) ?>">Lv.<?= (int) $levelInfo['current']['level'] ?> <?= e($levelInfo['current']['name']) ?></span>
                <div class="level-progress level-progress--inline">
                    <div class="level-progress__bar"><span style="width:<?= (int) $levelInfo['progress'] ?>%"></span></div>
                </div>
                <span class="muted-text"><?= (int) $profile['exp'] ?> EXP</span>
            </div>
        </div>
        <div class="profile-hero__actions">
            <?php if ($isSelf): ?>
                <a class="btn btn--outlined" href="<?= e(url('settings')) ?>"><?= icon('settings', '', 18) ?>编辑资料</a>
            <?php elseif ($me): ?>
                <form action="<?= e(url('user.follow')) ?>" method="post" class="inline-form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= (int) $profile['id'] ?>">
                    <button class="btn <?= $isFollowing ? 'btn--tonal' : 'btn--primary' ?>" type="submit">
                        <?= icon('users', '', 18) ?><?= $isFollowing ? '已关注' : '关注' ?>
                    </button>
                </form>
                <?php if ($canLikeProfile): ?>
                    <form action="<?= e(url('profile.like')) ?>" method="post" class="inline-form profile-like-form">
                        <?= csrf_field() ?>
                        <input type="hidden" name="target_user_id" value="<?= (int) $profile['id'] ?>">
                        <button class="btn btn--tonal" type="submit" <?= $profileLikeRemaining <= 0 ? 'disabled' : '' ?>>
                            <?= icon('thumb_up', '', 18) ?><?= $profileLikeRemaining > 0 ? '点赞' : '今日已赞满' ?>
                        </button>
                        <span class="profile-like-meta">
                            <?php if ($profileLikeRemaining > 0): ?>今日还可点 <?= (int) $profileLikeRemaining ?> 次 · <?php endif; ?>
                            主页共 <?= short_number((int) ($stats['profile_likes'] ?? 0)) ?> 赞
                        </span>
                    </form>
                <?php endif; ?>
                <a class="btn btn--outlined" href="<?= e(url('messages', ['with' => (int) $profile['id']])) ?>"><?= icon('mail', '', 18) ?>发私信</a>
                <details class="menu more-menu">
                    <summary class="btn btn--text btn--sm" aria-label="更多操作"><?= icon('more', '', 18) ?>更多</summary>
                    <div class="menu__panel">
                        <form action="<?= e(url('report.create')) ?>" method="post" class="report-form">
                            <?= csrf_field() ?>
                            <input type="hidden" name="type" value="user">
                            <input type="hidden" name="target_id" value="<?= (int) $profile['id'] ?>">
                            <p class="menu__label">举报这个用户</p>
                            <label class="field"><span class="field__label">举报理由</span><span class="field__box field__box--textarea"><textarea name="reason" rows="3" minlength="5" maxlength="1000" placeholder="请说明违规情况，5-1000 字" required></textarea></span></label>
                            <label class="field"><span class="field__label">联系方式（可选）</span><span class="field__box"><input type="text" name="contact" maxlength="190" placeholder="邮箱或其他联系方式"></span></label>
                            <button class="btn btn--danger btn--sm btn--full" type="submit">提交举报</button>
                        </form>
                    </div>
                </details>
            <?php else: ?>
                <a class="btn btn--primary" href="<?= e(url('login', ['next' => url('user', ['id' => (int) $profile['id']])])) ?>">登录后互动</a>
            <?php endif; ?>
        </div>
    </div>
    <div class="profile-hero__stats">
        <div><strong><?= short_number($stats['posts']) ?></strong><span>文章</span></div>
        <div><strong><?= short_number($stats['comments']) ?></strong><span>评论</span></div>
        <div><strong><?= short_number($stats['likes']) ?></strong><span>获赞</span></div>
        <div><strong><?= short_number($stats['profile_likes'] ?? 0) ?></strong><span>主页获赞</span></div>
        <?php if ($canViewFavorites): ?>
            <div><strong><?= short_number($stats['favorites']) ?></strong><span>被收藏</span></div>
        <?php else: ?>
            <div><strong>—</strong><span>被收藏（私密）</span></div>
        <?php endif; ?>
        <?php if ($canViewFollowing): ?>
            <a href="<?= e(url('follows', ['id' => (int) $profile['id'], 'type' => 'following'])) ?>"><strong><?= short_number($social['following']) ?></strong><span>关注</span></a>
        <?php else: ?>
            <div><strong><?= short_number($social['following']) ?></strong><span>关注</span></div>
        <?php endif; ?>
        <?php if ($canViewFollowers): ?>
            <a href="<?= e(url('follows', ['id' => (int) $profile['id'], 'type' => 'followers'])) ?>"><strong><?= short_number($social['followers']) ?></strong><span>粉丝</span></a>
        <?php else: ?>
            <div><strong><?= short_number($social['followers']) ?></strong><span>粉丝</span></div>
        <?php endif; ?>
    </div>
</section>

<?php if ($certifications): ?>
    <section class="profile-certs">
        <h2>认证</h2>
        <div class="cert-list">
            <?php foreach ($certifications as $cert): ?>
                <span class="verify-badge verify-badge--<?= e($cert['type']) ?>" style="--badge-color:<?= e($cert['color']) ?>"><?= icon('verified') ?><span><?= e($cert['name']) ?></span></span>
            <?php endforeach; ?>
        </div>
    </section>
<?php endif; ?>

<div class="profile-sections">
    <section class="section">
        <div class="section__head">
            <div><span class="section__eyebrow">Posts</span><h2>最近文章</h2></div>
            <a class="text-link" href="<?= e(url('posts')) ?>">浏览更多<?= icon('chevron_right', '', 17) ?></a>
        </div>
        <?php if ($posts): ?>
            <div class="post-grid">
                <?php foreach ($posts as $post): ?>
                    <?php $showBoard = true; $compact = false; require LXL_VIEWS . '/partials/post-card.php'; ?>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state empty-state--small"><?= icon('article', '', 32) ?><h3>还没有发布文章</h3><p>期待 <?= e($profile['username']) ?> 的第一篇分享。</p></div>
        <?php endif; ?>
    </section>

    <section class="section">
        <div class="section__head"><div><span class="section__eyebrow">Replies</span><h2>最近评论</h2></div></div>
        <?php if ($comments): ?>
            <div class="comment-history">
                <?php foreach ($comments as $comment): ?>
                    <a class="comment-history__item" href="<?= e(url('post', ['id' => (int) $comment['post_id']])) ?>#comment-<?= (int) $comment['id'] ?>">
                        <span class="comment-history__body">
                            <span class="comment-history__post"><?= e($comment['post_title']) ?></span>
                            <span class="comment-history__text"><?= e(text_excerpt($comment['content'], 120)) ?></span>
                        </span>
                        <time><?= e(time_ago($comment['created_at'])) ?></time>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p class="muted-text">还没有评论记录。</p>
        <?php endif; ?>
    </section>
</div>
