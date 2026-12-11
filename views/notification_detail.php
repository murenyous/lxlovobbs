<?php ?>
<section class="page-head page-head--compact">
    <div><span class="page-head__eyebrow">Official message</span><h1><?= e($notification['title'] ?: '官方消息') ?></h1><p><?= e(time_ago($notification['created_at'])) ?><?= $actor ? ' · 来自 @' . e($actor['username']) : ' · 来自官方团队' ?></p></div>
    <a class="btn btn--outlined btn--sm" href="<?= e(url('notifications')) ?>">返回通知</a>
</section>

<section class="panel notification-detail">
    <div class="notification-detail__body"><?= nl2br(e($notification['content'])) ?></div>
</section>
