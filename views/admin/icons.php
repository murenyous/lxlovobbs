<?php ?>
<div class="admin-page-head">
    <div><span class="admin-eyebrow">App icons</span><h2>软件图标</h2><p>管理 App 可见的全部图标。限定图标只有使用过、或仍在有效期内的用户才能继续看到。</p></div>
</div>
<section class="admin-panel">
    <form method="post" action="<?= e(admin_url('icons.save')) ?>" class="form-grid" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <label>图标名称<input type="text" name="name" required maxlength="60"></label>
        <label>图标图片<input type="file" name="image" accept="image/*" required></label>
        <label>内置别名
            <select name="alias">
                <option value="">无（仅展示/下载）</option>
                <option value="default">默认图标</option>
                <option value="alt">紫色图标</option>
            </select>
        </label>
        <label>排序<input type="number" name="sort" value="0"></label>
        <label class="checkbox"><input type="checkbox" name="limited" value="1"> 限定图标</label>
        <label>可领取截止<input type="datetime-local" name="available_until"></label>
        <label class="checkbox"><input type="checkbox" name="keep_if_used" value="1" checked> 使用后永久保留</label>
        <button class="btn btn--primary" type="submit">添加图标</button>
    </form>
</section>
<section class="admin-panel">
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>预览</th><th>名称</th><th>内置</th><th>限定/截止</th><th>使用人数</th><th>排序</th><th>操作</th></tr></thead>
            <tbody>
            <?php foreach ($icons as $icon): ?>
                <?php $used = (int) db_value('SELECT COUNT(*) FROM user_app_icons WHERE icon_id = ?', [(int) $icon['id']], 0); ?>
                <tr>
                    <td><img src="<?= e(media_url($icon['image'])) ?>" alt="" style="width:44px;height:44px;border-radius:12px;object-fit:cover"></td>
                    <td><input form="icon-<?= (int) $icon['id'] ?>" type="text" name="name" value="<?= e($icon['name']) ?>" style="max-width:140px"></td>
                    <td>
                        <select form="icon-<?= (int) $icon['id'] ?>" name="alias">
                            <option value="" <?= $icon['alias'] === '' ? 'selected' : '' ?>>无</option>
                            <option value="default" <?= $icon['alias'] === 'default' ? 'selected' : '' ?>>默认</option>
                            <option value="alt" <?= $icon['alias'] === 'alt' ? 'selected' : '' ?>>紫色</option>
                        </select>
                    </td>
                    <td>
                        <label class="checkbox"><input form="icon-<?= (int) $icon['id'] ?>" type="checkbox" name="limited" value="1" <?= (int) ($icon['limited'] ?? 0) === 1 ? 'checked' : '' ?>> 限定</label>
                        <input form="icon-<?= (int) $icon['id'] ?>" type="datetime-local" name="available_until" value="<?= e($icon['available_until'] ? date('Y-m-d\TH:i', strtotime($icon['available_until'])) : '') ?>">
                        <label class="checkbox"><input form="icon-<?= (int) $icon['id'] ?>" type="checkbox" name="keep_if_used" value="1" <?= (int) ($icon['keep_if_used'] ?? 1) === 1 ? 'checked' : '' ?>> 用过保留</label>
                    </td>
                    <td><?= $used ?></td>
                    <td><input form="icon-<?= (int) $icon['id'] ?>" type="number" name="sort" value="<?= (int) $icon['sort'] ?>" style="width:70px"></td>
                    <td>
                        <form id="icon-<?= (int) $icon['id'] ?>" method="post" action="<?= e(admin_url('icons.update')) ?>" enctype="multipart/form-data">
                            <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $icon['id'] ?>">
                            <input type="file" name="image" accept="image/*">
                            <label class="checkbox"><input type="checkbox" name="enabled" value="1" <?= (int) $icon['enabled'] === 1 ? 'checked' : '' ?>> 启用</label>
                            <button class="btn btn--small btn--primary" type="submit">保存</button>
                        </form>
                        <form method="post" action="<?= e(admin_url('icons.delete')) ?>" class="inline-form" onsubmit="return confirm('删除这个图标？')">
                            <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $icon['id'] ?>">
                            <button class="btn btn--small btn--danger" type="submit">删除</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
