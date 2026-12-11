<?php
$tabLabels = [
    'market' => '集市',
    'membership' => '会员商城',
    'official' => '官方售卖',
    'orders' => '我的订单',
];
$user = current_user();
?>
<section class="section">
    <div class="section__head">
        <div><span class="section__eyebrow">Shop</span><h2>会员商城</h2><p class="muted-text">使用签到金币购买会员，购买时长会累加。</p></div>
        <span class="status-chip status-chip--success"><?= $user ? '金币 ' . short_number((int) $coins) : '登录后购买' ?></span>
    </div>
    <div class="shop-tabs"><span class="shop-tab is-active">会员商城</span></div>

    <?php if ($tab === 'membership'): ?>
        <?php if ($membership && $membership['active']): ?>
            <div class="shop-current" style="--member-color:<?= e($membership['color']) ?>"><span>当前会员</span><strong><?= e($membership['label']) ?></strong><small><?= $membership['permanent'] ? '永久有效' : '剩余 ' . (int) $membership['remaining_days'] . ' 天' ?></small></div>
        <?php endif; ?>
        <div class="shop-tiers">
            <?php foreach ($tiers as $tier): ?>
                <article class="shop-tier" style="--member-color:<?= e($tier['badge_color']) ?>">
                    <div class="shop-tier__head"><span class="member-badge member-badge--<?= e($tier['code']) ?>" style="--member-color:<?= e($tier['badge_color']) ?>"><?= e($tier['name']) ?></span><small>签到 <?= (int) $tier['multiplier'] ?> 倍</small></div>
                    <div class="shop-tier__prices">
                        <?php foreach ($tier['prices'] as $price): ?>
                            <form action="<?= e(url('membership.buy')) ?>" method="post" class="shop-price"><?= csrf_field() ?><input type="hidden" name="price_id" value="<?= (int) $price['id'] ?>"><span><?= e($price['label']) ?></span><strong><?= (int) $price['price'] ?><small>金币</small></strong><button class="btn btn--tonal btn--sm" type="submit" <?= !$user || (int) $price['price'] > $coins ? 'disabled' : '' ?>>购买</button></form>
                        <?php endforeach; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
        <div class="admin-note">同一会员续费会在当前到期时间上累加；不同等级以新购买等级为准。</div>
    <?php elseif ($tab === 'orders'): ?>
        <?php if (!$user): ?>
            <div class="empty-state"><h3>请先登录</h3></div>
        <?php elseif (!$orders): ?>
            <div class="empty-state"><h3>还没有订单</h3><p>去集市或官方售卖看看。</p></div>
        <?php else: ?>
            <div class="market-orders">
                <?php foreach ($orders as $order): ?>
                    <div class="market-order">
                        <div class="market-order__head"><strong><?= e($order['title']) ?></strong><span class="status-chip status-chip--<?= $order['status'] === 'completed' ? 'success' : ($order['status'] === 'cancelled' ? 'neutral' : 'warning') ?>"><?= ['pending' => '待发货', 'shipped' => '已发货', 'completed' => '已完成', 'cancelled' => '已取消'][$order['status']] ?? $order['status'] ?></span></div>
                        <p>订单 #<?= (int) $order['id'] ?> · <?= (int) $order['quantity'] ?> 件 · <?= (int) $order['total'] ?> 金币 · <?= time_ago($order['created_at']) ?></p>
                        <p class="muted-text"><?= (int) $order['buyer_id'] === (int) $user['id'] ? '买家：我 · 卖家：' . e($order['seller_name_user'] ?: '官方') : '买家：' . e($order['buyer_name_user']) . ' · 卖家：我' ?></p>
                        <div class="market-order__actions">
                            <?php if ((int) $order['buyer_id'] === (int) $user['id'] && $order['status'] === 'pending'): ?>
                                <form action="<?= e(url('market.action')) ?>" method="post"><?= csrf_field() ?><input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>"><input type="hidden" name="action" value="cancel"><button class="btn btn--tonal btn--sm" type="submit">取消订单</button></form>
                            <?php endif; ?>
                            <?php if ((int) $order['seller_id'] === (int) $user['id'] && $order['status'] === 'pending'): ?>
                                <form action="<?= e(url('market.action')) ?>" method="post"><?= csrf_field() ?><input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>"><input type="hidden" name="action" value="ship"><button class="btn btn--primary btn--sm" type="submit">标记发货</button></form>
                            <?php endif; ?>
                            <?php if ((int) $order['buyer_id'] === (int) $user['id'] && $order['status'] === 'shipped'): ?>
                                <form action="<?= e(url('market.action')) ?>" method="post"><?= csrf_field() ?><input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>"><input type="hidden" name="action" value="receive"><button class="btn btn--primary btn--sm" type="submit">确认收货</button></form>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    <?php else: ?>
        <?php if ($tab === 'market' && $user): ?>
            <details class="market-create">
                <summary class="btn btn--tonal"><?= icon('add', '', 17) ?>发布我的商品</summary>
                <form action="<?= e(url('market.create')) ?>" method="post" class="admin-form" enctype="multipart/form-data">
                    <?= csrf_field() ?>
                    <div class="admin-form-grid">
                        <label class="field"><span class="field__label">标题</span><span class="field__box"><input name="title" maxlength="120" required></span></label>
                        <label class="field"><span class="field__label">价格（金币）</span><span class="field__box"><input type="number" name="price" min="1" required></span></label>
                        <label class="field"><span class="field__label">库存</span><span class="field__box"><input type="number" name="stock" min="1" value="1"></span></label>
                        <label class="field"><span class="field__label">图片</span><span class="field__box"><input type="file" name="image" accept="image/*"></span></label>
                    </div>
                    <label class="field"><span class="field__label">描述</span><span class="field__box field__box--textarea"><textarea name="description" rows="4" maxlength="5000" required></textarea></span></label>
                    <div class="check-line"><label><input type="checkbox" name="requires_name" value="1"> 需要填写姓名</label><label><input type="checkbox" name="requires_phone" value="1"> 需要手机号</label><label><input type="checkbox" name="requires_address" value="1"> 需要收货地址</label></div>
                    <div class="form-actions"><button class="btn btn--primary" type="submit">提交 AI 审核</button></div>
                </form>
            </details>
        <?php endif; ?>
        <?php if (!$products): ?>
            <div class="empty-state"><h3><?= $tab === 'official' ? '官方还没有上架商品' : '集市还没有商品' ?></h3></div>
        <?php else: ?>
            <div class="market-grid">
                <?php foreach ($products as $product): ?>
                    <article class="market-card">
                        <?php if (!empty($product['image'])): ?><img class="market-card__image" src="<?= e(media_url($product['image'])) ?>" alt=""><?php else: ?><div class="market-card__image market-card__image--empty"><?= icon('image', '', 30) ?></div><?php endif; ?>
                        <div class="market-card__body">
                            <div class="market-card__title"><strong><?= e($product['title']) ?></strong><?php if ((int) $product['official'] === 1): ?><span class="status-chip status-chip--success">官方</span><?php endif; ?></div>
                            <p><?= e(text_excerpt((string) $product['description'], 90)) ?></p>
                            <div class="market-card__meta"><span><?= (int) $product['official'] === 1 ? '官方' : e($product['username'] ?: '用户') ?></span><span>库存 <?= (int) $product['stock'] ?></span></div>
                            <div class="market-card__foot"><strong><?= (int) $product['price'] ?><small>金币</small></strong>
                                <?php if ($user && (int) $product['seller_id'] !== (int) $user['id']): ?>
                                    <details class="market-buy"><summary class="btn btn--primary btn--sm">购买</summary>
                                        <form action="<?= e(url('market.order')) ?>" method="post" class="admin-form">
                                            <?= csrf_field() ?><input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
                                            <label class="field"><span class="field__label">数量</span><span class="field__box"><input type="number" name="quantity" min="1" max="<?= (int) $product['stock'] ?>" value="1"></span></label>
                                            <?php if ((int) $product['requires_name'] === 1): ?><label class="field"><span class="field__label">姓名</span><span class="field__box"><input name="buyer_name" required></span></label><?php endif; ?>
                                            <?php if ((int) $product['requires_phone'] === 1): ?><label class="field"><span class="field__label">手机号</span><span class="field__box"><input name="buyer_phone" required></span></label><?php endif; ?>
                                            <?php if ((int) $product['requires_address'] === 1): ?><label class="field"><span class="field__label">收货地址</span><span class="field__box"><input name="buyer_address" required></span></label><?php endif; ?>
                                            <label class="field"><span class="field__label">备注</span><span class="field__box"><input name="note" maxlength="255"></span></label>
                                            <button class="btn btn--primary btn--sm" type="submit">确认下单</button>
                                        </form>
                                    </details>
                                <?php elseif (!$user): ?><a class="btn btn--tonal btn--sm" href="<?= e(url('login')) ?>">登录购买</a><?php endif; ?>
                            </div>
                            <?php if ($user && (int) $product['official'] === 0 && (int) $product['seller_id'] !== (int) $user['id']): ?>
                                <details class="market-report"><summary>举报违规</summary><form action="<?= e(url('market.report')) ?>" method="post"><?= csrf_field() ?><input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>"><textarea name="reason" rows="2" placeholder="请填写违规原因" required></textarea><button class="btn btn--tonal btn--sm" type="submit">提交举报</button></form></details>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</section>
