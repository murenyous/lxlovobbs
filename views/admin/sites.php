<?php ?>
<div class="admin-page-head">
    <div><span class="admin-eyebrow">Network</span><h2>子站点</h2><p>添加已经完成认证的 lxlovo 子站点，App 会从主站同步这份列表。</p></div>
</div>
<section class="admin-panel">
    <form method="post" action="<?= e(admin_url('sites.save')) ?>" class="form-grid" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <label>站点名称<input type="text" name="name" required maxlength="80"></label>
        <label>域名<input type="text" name="domain" required placeholder="https://bbs.example.com"></label>
        <label>简介<input type="text" name="description" maxlength="255"></label>
        <label>Logo<input type="file" name="logo" accept="image/*"></label>
        <label class="checkbox"><input type="checkbox" name="verified" value="1"> 已认证</label>
        <button class="btn btn--primary" type="submit">添加子站点</button>
    </form>
</section>
<section class="admin-panel">
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>站点</th><th>域名</th><th>认证</th><th>启用</th><th>操作</th></tr></thead>
            <tbody>
            <?php foreach ($sites as $site): ?>
                <tr>
                    <td><?= e($site['name']) ?><br><small><?= e($site['description']) ?></small></td>
                    <td><?= e($site['domain']) ?></td>
                    <td><?= (int) $site['verified'] === 1 ? '已认证' : '未认证' ?></td>
                    <td><?= (int) $site['enabled'] === 1 ? '启用' : '停用' ?></td>
                    <td>
                        <form method="post" action="<?= e(admin_url('sites.verify')) ?>" class="inline-form">
                            <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $site['id'] ?>">
                            <button class="btn btn--small" type="submit">切换认证</button>
                        </form>
                        <form method="post" action="<?= e(admin_url('sites.delete')) ?>" class="inline-form" onsubmit="return confirm('删除这个子站点？')">
                            <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $site['id'] ?>">
                            <button class="btn btn--small btn--danger" type="submit">删除</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
