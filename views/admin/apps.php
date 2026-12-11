<div class="admin-page-head"><h2>应用管理</h2></div>
<table class="admin-table"><thead><tr><th>ID</th><th>应用</th><th>发布者</th><th>下载</th><th>状态</th><th>操作</th></tr></thead><tbody>
<?php foreach ($apps as $a): ?><tr><td><?= (int)$a['id'] ?></td><td><?= e($a['name']) ?></td><td><?= e($a['username']) ?></td><td><?= (int)$a['downloads'] ?></td><td><?= e($a['status']) ?><?= (int)$a['featured'] === 1 ? ' · 推荐' : '' ?></td><td>
<form method="post" action="<?= e(admin_url('app.toggle')) ?>" style="display:inline"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$a['id'] ?>"><input type="hidden" name="status" value="<?= $a['status']==='published'?'hidden':'published' ?>"><button class="btn btn--sm"><?= $a['status']==='published'?'下架':'上架' ?></button></form>
<form method="post" action="<?= e(admin_url('app.featured')) ?>" style="display:inline"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$a['id'] ?>"><button class="btn btn--sm">推荐/取消</button></form>
</td></tr><?php endforeach; ?>
</tbody></table>
