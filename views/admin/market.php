<?php ?>
<div class="admin-page-head"><div><span class="admin-eyebrow">Market</span><h2>集市与官方售卖</h2><p>官方商品直接上架；用户商品先经过 AI 审核，也可在这里人工复核。</p></div></div>

<section class="admin-panel">
    <div class="admin-panel__head"><h3>上架官方商品</h3><span>金币售卖</span></div>
    <form action="<?= e(admin_url('market.product.save')) ?>" method="post" enctype="multipart/form-data" class="admin-form">
        <?= csrf_field() ?>
        <div class="admin-form-grid">
            <label class="field"><span class="field__label">标题</span><span class="field__box"><input name="title" maxlength="120" required></span></label>
            <label class="field"><span class="field__label">价格（金币）</span><span class="field__box"><input type="number" name="price" min="1" required></span></label>
            <label class="field"><span class="field__label">库存</span><span class="field__box"><input type="number" name="stock" min="1" value="10"></span></label>
            <label class="field"><span class="field__label">图片</span><span class="field__box"><input type="file" name="image" accept="image/*"></span></label>
            <label class="field field--span-2"><span class="field__label">图片地址（可选）</span><span class="field__box"><input name="image_url" placeholder="uploads/..."></span></label>
        </div>
        <label class="field"><span class="field__label">描述</span><span class="field__box field__box--textarea"><textarea name="description" rows="3" maxlength="5000" required></textarea></span></label>
        <div class="check-line"><label><input type="checkbox" name="requires_name" value="1"> 需要姓名</label><label><input type="checkbox" name="requires_phone" value="1"> 需要手机号</label><label><input type="checkbox" name="requires_address" value="1"> 需要收货地址</label></div>
        <div class="form-actions"><button class="btn btn--primary" type="submit">上架官方商品</button></div>
    </form>
</section>

<section class="admin-panel">
    <div class="admin-panel__head"><h3>用户商品审核</h3><span>AI 已审核，可人工复核</span></div>
    <div class="table-wrap"><table class="data-table"><thead><tr><th>商品</th><th>发布者</th><th>价格</th><th>AI</th><th>状态</th><th>操作</th></tr></thead><tbody>
    <?php foreach ($pending as $p): ?>
        <tr><td><strong><?= e($p['title']) ?></strong><br><small><?= e(text_excerpt((string) $p['description'], 50)) ?></small></td><td><?= (int) $p['seller_id'] ?></td><td><?= (int) $p['price'] ?></td><td><?= e($p['ai_status']) ?><?= $p['ai_reason'] ? '<br><small>' . e($p['ai_reason']) . '</small>' : '' ?></td><td><?= e($p['status']) ?></td><td><form action="<?= e(admin_url('market.product.review')) ?>" method="post" style="display:flex;gap:6px"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $p['id'] ?>"><button class="btn btn--primary btn--sm" name="decision" value="approve" type="submit">通过</button><button class="btn btn--danger btn--sm" name="decision" value="reject" type="submit">拒绝</button></form></td></tr>
    <?php endforeach; ?>
    </tbody></table></div>
</section>

<div class="admin-grid admin-grid--2">
    <section class="admin-panel"><div class="admin-panel__head"><h3>官方商品</h3></div><div class="table-wrap"><table class="data-table"><thead><tr><th>标题</th><th>价格</th><th>库存</th><th>状态</th></tr></thead><tbody><?php foreach ($products as $p): ?><tr><td><?= e($p['title']) ?></td><td><?= (int) $p['price'] ?></td><td><?= (int) $p['stock'] ?></td><td><?= e($p['status']) ?></td></tr><?php endforeach; ?></tbody></table></div></section>
    <section class="admin-panel"><div class="admin-panel__head"><h3>最近订单</h3></div><div class="table-wrap"><table class="data-table"><thead><tr><th>订单</th><th>商品</th><th>买家</th><th>金额</th><th>状态</th></tr></thead><tbody><?php foreach ($orders as $o): ?><tr><td>#<?= (int) $o['id'] ?></td><td><?= e($o['title']) ?></td><td><?= e($o['buyer_name_user']) ?></td><td><?= (int) $o['total'] ?></td><td><?= e($o['status']) ?></td></tr><?php endforeach; ?></tbody></table></div></section>
</div>

<section class="admin-panel">
    <div class="admin-panel__head"><h3>商品举报</h3><span>用户提交的违规商品举报</span></div>
    <div class="table-wrap"><table class="data-table"><thead><tr><th>商品</th><th>举报人</th><th>原因</th><th>状态</th><th>时间</th></tr></thead><tbody>
    <?php foreach ($reports as $report): ?><tr><td><?= e($report['title']) ?></td><td><?= e($report['reporter_name']) ?></td><td><?= e($report['reason']) ?></td><td><?= e($report['status']) ?></td><td><?= e(time_ago($report['created_at'])) ?></td></tr><?php endforeach; ?>
    </tbody></table></div>
</section>
