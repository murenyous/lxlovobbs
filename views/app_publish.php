<?php ?>
<div class="page-head"><h1>发布应用</h1></div>
<form class="panel-form" method="post" action="<?= e(url('app.create')) ?>">
    <?= csrf_field() ?>
    <label>应用名称<input name="name" required maxlength="100"></label>
    <label>图标地址<input name="icon"></label>
    <label>简介<input name="summary" required maxlength="255"></label>
    <label>详细介绍<textarea name="description" rows="6"></textarea></label>
    <label>版本号<input name="version" value="1.0.0"></label>
    <label>版本类型<input name="channel" value="官方版"></label>
    <label>下载地址<input name="url" required></label>
    <label>软件大小<input name="size"></label>
    <label>截图地址（逗号分隔）<input name="screenshots"></label>
    <label>更新日志<textarea name="changelog" rows="4"></textarea></label>
    <button class="btn btn--primary" type="submit">发布应用</button>
</form>
