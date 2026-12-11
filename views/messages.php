<?php
$me = current_user();
?>
<section class="page-head page-head--compact">
    <div>
        <span class="page-head__eyebrow">Messages</span>
        <h1>私信</h1>
        <p>和社区里的伙伴安静地聊一聊。</p>
    </div>
    <span class="status-chip status-chip--neutral"><?= icon('lock', '', 14) ?>仅双方可见</span>
</section>

<div class="chat-layout">
    <aside class="chat-sidebar">
        <div class="chat-sidebar__head"><h2>会话</h2><span><?= count($conversations) ?></span></div>
        <?php if ($conversations): ?>
            <div class="conversation-list">
                <?php foreach ($conversations as $otherId => $conversation): ?>
                    <a class="conversation<?= $chatUser && (int) $chatUser['id'] === (int) $otherId ? ' is-active' : '' ?>" href="<?= e(url('messages', ['with' => (int) $otherId])) ?>">
                        <span class="conversation__avatar">
                            <img class="avatar avatar--sm" src="<?= e(avatar_url($conversation)) ?>" alt="">
                            <?php if (is_online($conversation)): ?><i class="online-dot"></i><?php endif; ?>
                        </span>
                        <span class="conversation__body">
                            <span class="conversation__top"><strong><?= e($conversation['username']) ?></strong><time><?= e(time_ago($conversation['created_at'])) ?></time></span>
                            <span class="conversation__preview"><?= (int) $conversation['sender_id'] === (int) $me['id'] ? '我：' : '' ?><?= e(text_excerpt($conversation['content'], 40)) ?></span>
                        </span>
                        <?php if (!empty($unread[(int) $otherId])): ?><span class="count-dot count-dot--static"><?= (int) $unread[(int) $otherId] ?></span><?php endif; ?>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="chat-empty chat-empty--side">
                <?= icon('mail', '', 30) ?>
                <p>还没有私信</p>
                <span>从用户主页发起一段对话。</span>
            </div>
        <?php endif; ?>
    </aside>

    <section class="chat-panel">
        <?php if ($chatUser): ?>
            <header class="chat-panel__head">
                <a class="chat-user" href="<?= e(url('user', ['id' => (int) $chatUser['id']])) ?>">
                    <span class="conversation__avatar">
                        <img class="avatar avatar--sm" src="<?= e(avatar_url($chatUser)) ?>" alt="">
                        <?php if (is_online($chatUser)): ?><i class="online-dot"></i><?php endif; ?>
                    </span>
                    <span><strong><?= e($chatUser['username']) ?></strong><small><?= is_online($chatUser) ? '在线' : '离线' ?> · ID <?= (int) $chatUser['id'] ?></small></span>
                </a>
                <a class="icon-btn" href="<?= e(url('user', ['id' => (int) $chatUser['id']])) ?>" aria-label="查看主页"><?= icon('person') ?></a>
            </header>
            <div class="chat-messages" id="chat-messages">
                <?php if ($messages): ?>
                    <?php $lastDate = ''; ?>
                    <?php foreach ($messages as $message): ?>
                        <?php $date = date('Y-m-d', strtotime($message['created_at'])); ?>
                        <?php if ($date !== $lastDate): ?>
                            <div class="chat-date"><?= e(format_date($message['created_at'], 'm 月 d 日')) ?></div>
                            <?php $lastDate = $date; ?>
                        <?php endif; ?>
                        <div class="chat-bubble-row<?= (int) $message['sender_id'] === (int) $me['id'] ? ' is-mine' : '' ?>">
                            <?php if ((int) $message['sender_id'] !== (int) $me['id']): ?><img class="avatar avatar--xs" src="<?= e(avatar_url($chatUser)) ?>" alt=""><?php endif; ?>
                            <div class="chat-bubble">
                                <?php if (($message['type'] ?? 'text') === 'image'): ?>
                                    <img src="<?= e(media_url($message['media'])) ?>" alt="图片" style="max-width:240px;border-radius:12px">
                                <?php elseif (($message['type'] ?? 'text') === 'voice'): ?>
                                    <audio controls preload="none" src="<?= e(media_url($message['media'])) ?>" style="max-width:240px"></audio>
                                <?php else: ?>
                                    <p><?= nl2br(e($message['content'])) ?></p>
                                <?php endif; ?>
                                <time><?= e(format_date($message['created_at'], 'H:i')) ?></time>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="chat-empty">
                        <?= icon('message', '', 34) ?>
                        <p>和 <?= e($chatUser['username']) ?> 打个招呼吧</p>
                        <span>私信内容只有你们两个人可以看到。</span>
                    </div>
                <?php endif; ?>
            </div>
            <div class="chat-attach" id="chat-attach" hidden>
                <form class="chat-attach__row" action="<?= e(url('message.send')) ?>" method="post" enctype="multipart/form-data">
                    <?= csrf_field() ?><input type="hidden" name="receiver_id" value="<?= (int) $chatUser['id'] ?>">
                    <input type="hidden" name="type" value="image">
                    <input type="file" name="image" accept="image/*" required>
                    <button class="btn btn--tonal btn--sm" type="submit">发送图片</button>
                </form>
                <form class="chat-attach__row" action="<?= e(url('message.send')) ?>" method="post" enctype="multipart/form-data" id="voice-form">
                    <?= csrf_field() ?><input type="hidden" name="receiver_id" value="<?= (int) $chatUser['id'] ?>">
                    <input type="hidden" name="type" value="voice"><input type="hidden" name="duration" value="60">
                    <input type="file" name="audio" id="voice-file" accept="audio/*" required>
                    <button class="btn btn--tonal btn--sm" type="button" id="voice-record">开始录音</button>
                    <button class="btn btn--primary btn--sm" type="submit">发送语音</button>
                </form>
                <a class="btn btn--outlined btn--sm" target="_blank" rel="noopener"
                   href="https://meet.jit.si/lxlovo-<?= (int) min((int) $me['id'], (int) $chatUser['id']) ?>-<?= (int) max((int) $me['id'], (int) $chatUser['id']) ?>">语音/视频通话</a>
            </div>
            <form class="chat-form" action="<?= e(url('message.send')) ?>" method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="receiver_id" value="<?= (int) $chatUser['id'] ?>">
                <button class="btn btn--tonal icon-btn--attach" type="button" id="chat-attach-toggle" aria-label="更多功能">+</button>
                <textarea name="content" rows="2" maxlength="1000" placeholder="输入私信内容…" required></textarea>
                <button class="btn btn--primary icon-btn--send" type="submit" aria-label="发送"><?= icon('send', '', 20) ?></button>
            </form>
        <?php else: ?>
            <div class="chat-empty chat-empty--large">
                <span class="chat-empty__mark">l</span>
                <h2>选择一段会话</h2>
                <p>或者从用户主页点击「发私信」，开始新的对话。</p>
                <a class="btn btn--tonal" href="<?= e(url('online')) ?>">看看谁在线</a>
            </div>
        <?php endif; ?>
    </section>
</div>
