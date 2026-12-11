<?php
$tierById = [];
foreach ($prices as $price) {
    $tierById[$price['tier_code']][] = $price;
}
?>
<div class="admin-page-head">
    <div><span class="admin-eyebrow">Membership</span><h2>会员商城</h2><p>配置会员等级、颜色、签到倍率与金币售价；新增等级会自动出现在商城。</p></div>
</div>

<div class="admin-grid admin-grid--2">
    <section class="admin-panel">
        <div class="admin-panel__head"><h3>新增 / 编辑会员等级</h3><span>自定义标签与倍率</span></div>
        <form action="<?= e(admin_url('membership.tier.save')) ?>" method="post" class="admin-form">
            <?= csrf_field() ?>
            <div class="admin-form-grid">
                <label class="field"><span class="field__label">标识</span><span class="field__box"><input type="text" name="code" placeholder="lvip" maxlength="40" required></span><span class="field__hint">字母/数字/下划线，保存后不建议修改。</span></label>
                <label class="field"><span class="field__label">显示名称</span><span class="field__box"><input type="text" name="name" placeholder="LVIP" maxlength="40" required></span></label>
                <label class="field"><span class="field__label">标签颜色</span><span class="field__box"><input type="color" name="badge_color" value="#4FC3F7"></span></label>
                <label class="field"><span class="field__label">用户名颜色</span><span class="field__box"><input type="color" name="name_color" value="#1565C0"></span></label>
                <label class="field"><span class="field__label">签到倍率</span><span class="field__box"><input type="number" name="multiplier" min="1" max="99" value="2"></span></label>
                <label class="field"><span class="field__label">等级权重</span><span class="field__box"><input type="number" name="rank" min="1" max="999" value="10"></span></label>
                <label class="check-line"><input type="checkbox" name="purchasable" value="1" checked><span>允许金币购买（PRO 关闭）</span></label>
                <label class="field"><span class="field__label">排序</span><span class="field__box"><input type="number" name="sort" value="0"></span></label>
            </div>
            <label class="check-line"><input type="checkbox" name="enabled" value="1" checked><span>启用</span></label>
            <div class="form-actions"><button class="btn btn--primary" type="submit">添加会员等级</button></div>
        </form>
    </section>

    <section class="admin-panel">
        <div class="admin-panel__head"><h3>新增会员套餐</h3><span>金币购买</span></div>
        <form action="<?= e(admin_url('membership.price.save')) ?>" method="post" class="admin-form">
            <?= csrf_field() ?>
            <div class="admin-form-grid">
                <label class="field"><span class="field__label">会员等级</span><span class="field__box field__box--select"><select name="tier_code"><?php foreach ($tiers as $tier): ?><option value="<?= e($tier['code']) ?>"><?= e($tier['name']) ?></option><?php endforeach; ?></select></span></label>
                <label class="field"><span class="field__label">天数（0=永久）</span><span class="field__box"><input type="number" name="days" min="0" max="36500" value="30"></span></label>
                <label class="field"><span class="field__label">金币价格</span><span class="field__box"><input type="number" name="price" min="0" value="15"></span></label>
                <label class="field"><span class="field__label">显示文案</span><span class="field__box"><input type="text" name="label" maxlength="40" placeholder="30 天"></span></label>
                <label class="field"><span class="field__label">排序</span><span class="field__box"><input type="number" name="sort" value="0"></span></label>
            </div>
            <label class="check-line"><input type="checkbox" name="enabled" value="1" checked><span>上架</span></label>
            <div class="form-actions"><button class="btn btn--primary" type="submit">添加套餐</button></div>
        </form>
    </section>
</div>

<section class="admin-panel">
    <div class="admin-panel__head"><h3>会员等级</h3><span>颜色与倍率</span></div>
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>等级</th><th>标识</th><th>颜色</th><th>倍率</th><th>状态</th><th>操作</th></tr></thead>
            <tbody>
            <?php foreach ($tiers as $tier): ?>
                <tr>
                    <td><span class="member-badge member-badge--<?= e($tier['code']) ?>" style="--member-color:<?= e($tier['badge_color']) ?>"><?= e($tier['name']) ?></span></td>
                    <td><?= e($tier['code']) ?></td>
                    <td><span class="admin-color-dot" style="background:<?= e($tier['badge_color']) ?>"></span> <?= e($tier['badge_color']) ?></td>
                    <td><?= (int) $tier['multiplier'] ?> 倍</td>
                    <td><span class="status-chip status-chip--<?= (int) $tier['enabled'] === 1 ? 'success' : 'neutral' ?>"><?= (int) $tier['enabled'] === 1 ? '启用' : '停用' ?></span></td>
                    <td>
                        <details class="admin-disclosure"><summary class="table-action">编辑</summary><div class="admin-disclosure__body">
                            <form action="<?= e(admin_url('membership.tier.save')) ?>" method="post" class="admin-form">
                                <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $tier['id'] ?>">
                                <div class="admin-form-grid">
                                    <label class="field"><span class="field__label">标识</span><span class="field__box"><input name="code" value="<?= e($tier['code']) ?>" required></span></label>
                                    <label class="field"><span class="field__label">名称</span><span class="field__box"><input name="name" value="<?= e($tier['name']) ?>" required></span></label>
                                    <label class="field"><span class="field__label">标签颜色</span><span class="field__box"><input type="color" name="badge_color" value="<?= e($tier['badge_color']) ?>"></span></label>
                                    <label class="field"><span class="field__label">名字颜色</span><span class="field__box"><input type="color" name="name_color" value="<?= e($tier['name_color']) ?>"></span></label>
                                    <label class="field"><span class="field__label">倍率</span><span class="field__box"><input type="number" name="multiplier" value="<?= (int) $tier['multiplier'] ?>" min="1" max="99"></span></label>
                                    <label class="field"><span class="field__label">等级权重</span><span class="field__box"><input type="number" name="rank" value="<?= (int) ($tier['rank'] ?? 10) ?>" min="1" max="999"></span></label>
                                    <label class="field"><span class="field__label">排序</span><span class="field__box"><input type="number" name="sort" value="<?= (int) $tier['sort'] ?>"></span></label>
                                </div>
                                <label class="check-line"><input type="checkbox" name="purchasable" value="1" <?= (int) ($tier['purchasable'] ?? 1) === 1 ? 'checked' : '' ?>><span>允许金币购买</span></label>
                                <label class="check-line"><input type="checkbox" name="enabled" value="1" <?= (int) $tier['enabled'] === 1 ? 'checked' : '' ?>><span>启用</span></label>
                                <div class="form-actions"><button class="btn btn--primary btn--sm" type="submit">保存</button></div>
                            </form>
                        </div></details>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<section class="admin-panel">
    <div class="admin-panel__head"><h3>会员套餐</h3><span>金币售卖</span></div>
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>等级</th><th>时长</th><th>价格</th><th>状态</th><th>操作</th></tr></thead>
            <tbody>
            <?php foreach ($prices as $price): ?>
                <tr>
                    <td><?= e($price['tier_code']) ?></td>
                    <td><?= (int) $price['days'] === 0 ? '永久' : (int) $price['days'] . ' 天' ?></td>
                    <td><?= (int) $price['price'] ?> 金币</td>
                    <td><span class="status-chip status-chip--<?= (int) $price['enabled'] === 1 ? 'success' : 'neutral' ?>"><?= (int) $price['enabled'] === 1 ? '上架' : '下架' ?></span></td>
                    <td>
                        <details class="admin-disclosure"><summary class="table-action">编辑</summary><div class="admin-disclosure__body">
                            <form action="<?= e(admin_url('membership.price.save')) ?>" method="post" class="admin-form">
                                <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $price['id'] ?>">
                                <div class="admin-form-grid">
                                    <label class="field"><span class="field__label">等级</span><span class="field__box field__box--select"><select name="tier_code"><?php foreach ($tiers as $tier): ?><option value="<?= e($tier['code']) ?>" <?= $tier['code'] === $price['tier_code'] ? 'selected' : '' ?>><?= e($tier['name']) ?></option><?php endforeach; ?></select></span></label>
                                    <label class="field"><span class="field__label">天数</span><span class="field__box"><input type="number" name="days" value="<?= (int) $price['days'] ?>" min="0"></span></label>
                                    <label class="field"><span class="field__label">价格</span><span class="field__box"><input type="number" name="price" value="<?= (int) $price['price'] ?>" min="0"></span></label>
                                    <label class="field"><span class="field__label">文案</span><span class="field__box"><input name="label" value="<?= e($price['label']) ?>"></span></label>
                                    <label class="field"><span class="field__label">排序</span><span class="field__box"><input type="number" name="sort" value="<?= (int) $price['sort'] ?>"></span></label>
                                </div>
                                <label class="check-line"><input type="checkbox" name="enabled" value="1" <?= (int) $price['enabled'] === 1 ? 'checked' : '' ?>><span>上架</span></label>
                                <div class="form-actions"><button class="btn btn--primary btn--sm" type="submit">保存</button></div>
                            </form>
                            <form action="<?= e(admin_url('membership.price.delete')) ?>" method="post" data-confirm="确定删除这个套餐吗？"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $price['id'] ?>"><button class="btn btn--danger btn--sm" type="submit">删除</button></form>
                        </div></details>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
