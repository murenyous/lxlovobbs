<div class="admin-page-head"><h2>应用举报</h2></div>
<table class="admin-table"><thead><tr><th>ID</th><th>应用</th><th>举报人</th><th>原因</th><th>状态</th><th>操作</th></tr></thead><tbody>
<?php foreach ($reports as $r): ?><tr><td><?= (int)$r['id'] ?></td><td><?= e($r['name']) ?></td><td><?= e($r['username']) ?></td><td><?= e($r['reason']) ?></td><td><?= e($r['status']) ?></td><td>
<form method="post" action="<?= e(admin_url('app.report.resolve')) ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><select name="status"><option value="resolved">已处理</option><option value="rejected">驳回</option></select><button class="btn btn--sm">保存</button></form>
</td></tr><?php endforeach; ?>
</tbody></table>
