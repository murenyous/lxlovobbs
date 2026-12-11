<?php ?>
<div class="admin-page-head"><div><span class="admin-eyebrow">Medals</span><h2>勋章</h2><p>上传勋章并授予用户。用户在帖子和主页展示。</p></div></div>
<section class="admin-panel">
    <form method="post" action="<?= e(admin_url('medals.save')) ?>" class="form-grid" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <label>勋章名称<input type="text" name="name" required maxlength="60"></label>
        <label>勋章图片<input type="file" name="image" accept="image/*" required></label>
        <label>描述<input type="text" name="description" maxlength="255"></label>
        <label>排序<input type="number" name="sort" value="0"></label>
        <button class="btn btn--primary" type="submit">添加勋章</button>
    </form>
</section>
<section class="admin-panel">
    <form method="post" action="<?= e(admin_url('medals.grant')) ?>" class="form-grid">
        <?= csrf_field() ?>
        <label>用户 ID<input type="number" name="user_id" required></label>
        <label>勋章
            <select name="medal_id">
                <?php foreach ($medals as $medal): ?><option value="<?= (int) $medal['id'] ?>"><?= e($medal['name']) ?></option><?php endforeach; ?>
            </select>
        </label>
        <button class="btn btn--primary" type="submit">授予</button>
    </form>
</section>
<section class="admin-panel">
    <div class="table-wrap"><table class="data-table">
        <thead><tr><th>预览</th><th>名称</th><th>描述</th><th>授予人数</th><th>操作</th></tr></thead>
        <tbody>
        <?php foreach ($medals as $medal): ?>
            <tr>
                <td><img src="<?= e(media_url($medal['image'])) ?>" style="width:44px;height:44px;object-fit:cover;border-radius:50%"></td>
                <td><?= e($medal['name']) ?></td><td><?= e($medal['description']) ?></td>
                <td><?= (int) db_value('SELECT COUNT(*) FROM user_medals WHERE medal_id = ?', [(int) $medal['id']], 0) ?></td>
                <td><form method="post" action="<?= e(admin_url('medals.delete')) ?>" class="inline-form" onsubmit="return confirm('删除勋章？')">
                    <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $medal['id'] ?>"><button class="btn btn--small btn--danger">删除</button>
                </form></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
</section>
