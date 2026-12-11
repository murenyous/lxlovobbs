<?php
$s = $settings;
?>
<div class="admin-page-head"><div><span class="admin-eyebrow">System</span><h2>站点设置</h2><p>站点信息、认证规则、上传权限与邮件服务。</p></div><span class="status-chip status-chip--<?= email_configured() ? 'success' : 'warning' ?>">SMTP <?= email_configured() ? '已配置' : '未配置' ?></span></div>

<div class="settings-tabs" data-settings-tabs>
    <button class="settings-tab is-active" type="button" data-tab="basic"><?= icon('settings', '', 17) ?>基本</button>
    <button class="settings-tab" type="button" data-tab="community"><?= icon('users', '', 17) ?>社区</button>
    <button class="settings-tab" type="button" data-tab="upload"><?= icon('image', '', 17) ?>上传</button>
    <button class="settings-tab" type="button" data-tab="email"><?= icon('mail', '', 17) ?>邮件</button>
    <button class="settings-tab" type="button" data-tab="about"><?= icon('info', '', 17) ?>关于页</button>
    <button class="settings-tab" type="button" data-tab="legal"><?= icon('lock', '', 17) ?>隐私与条款</button>
</div>

<form action="<?= e(admin_url('settings.save')) ?>" method="post" enctype="multipart/form-data" class="admin-settings-form">
    <?= csrf_field() ?>
    <section class="settings-panel is-active" data-panel="basic">
        <div class="admin-panel">
            <div class="admin-panel__head"><h3>站点信息</h3></div>
            <div class="admin-form-grid">
                <label class="field"><span class="field__label">站点名称</span><span class="field__box"><input type="text" name="site_name" value="<?= e($s['site_name']) ?>" maxlength="50" required></span></label>
                <label class="field"><span class="field__label">站点标语</span><span class="field__box"><input type="text" name="site_tagline" value="<?= e($s['site_tagline']) ?>" maxlength="120"></span></label>
                <label class="field field--span-2"><span class="field__label">站点描述</span><span class="field__box field__box--textarea"><textarea name="site_description" rows="3" maxlength="500"><?= e($s['site_description']) ?></textarea></span></label>
                <label class="field field--span-2"><span class="field__label">关键词</span><span class="field__box"><input type="text" name="site_keywords" value="<?= e($s['site_keywords']) ?>" maxlength="255"></span></label>
                <label class="field field--span-2"><span class="field__label">站点地址（可选）</span><span class="field__box"><input type="url" name="site_url" value="<?= e($s['site_url']) ?>" placeholder="https://bbs.lxlovo.top"></span><span class="field__hint">留空自动识别；用于邮件中的绝对链接。</span></label>
                <label class="field"><span class="field__label">备案信息</span><span class="field__box"><input type="text" name="filing_info" value="<?= e($s['filing_info']) ?>" maxlength="120" placeholder="例如 京ICP备…"></span></label>
                <label class="field"><span class="field__label">页脚补充</span><span class="field__box"><input type="text" name="footer_extra" value="<?= e($s['footer_extra']) ?>" maxlength="120"></span></label>
                <label class="field"><span class="field__label">页脚 App 下载文字</span><span class="field__box"><input type="text" name="footer_app_text" value="<?= e($s['footer_app_text']) ?>" maxlength="40" placeholder="下载 App"></span></label>
                <label class="field"><span class="field__label">默认主题</span><span class="field__box field__box--select"><select name="theme_default"><?php foreach (['light' => '白天', 'dark' => '夜晚', 'system' => '跟随系统'] as $key => $label): ?><option value="<?= $key ?>" <?= $s['theme_default'] === $key ? 'selected' : '' ?>><?= $label ?></option><?php endforeach; ?></select></span></label>
                <label class="field"><span class="field__label">每页文章数</span><span class="field__box"><input type="number" name="post_per_page" value="<?= (int) $s['post_per_page'] ?>" min="1" max="50"></span></label>
                <label class="check-line"><input type="checkbox" name="register_enabled" value="1" <?= $s['register_enabled'] === '1' ? 'checked' : '' ?>><span>开放注册</span></label>
                <label class="check-line"><input type="checkbox" name="checkin_enabled" value="1" <?= $s['checkin_enabled'] === '1' ? 'checked' : '' ?>><span>开启签到</span></label>
                <label class="check-line"><input type="checkbox" name="beta_cert_enabled" value="1" <?= $s['beta_cert_enabled'] === '1' ? 'checked' : '' ?>><span>开放内测用户认证申请（邮箱验证 + 已改头像 + Lv.2）</span></label>
            </div>
        </div>
    </section>

    <section class="settings-panel" data-panel="community">
        <div class="admin-panel">
            <div class="admin-panel__head"><h3>认证与展示</h3></div>
            <div class="admin-form-grid">
                <label class="check-line"><input type="checkbox" name="official_badge_enabled" value="1" <?= $s['official_badge_enabled'] === '1' ? 'checked' : '' ?>><span>全局显示认证标识</span></label>
                <label class="check-line"><input type="checkbox" name="official_card_enabled" value="1" <?= $s['official_card_enabled'] === '1' ? 'checked' : '' ?>><span>官方认证卡片配色</span></label>
                <label class="check-line"><input type="checkbox" name="announcement_enabled" value="1" <?= $s['announcement_enabled'] === '1' ? 'checked' : '' ?>><span>启用公告弹窗</span></label>
                <label class="check-line"><input type="checkbox" name="show_online_users" value="1" <?= $s['show_online_users'] === '1' ? 'checked' : '' ?>><span>显示在线用户</span></label>
                <label class="field"><span class="field__label">在线判定分钟</span><span class="field__box"><input type="number" name="online_minutes" value="<?= (int) $s['online_minutes'] ?>" min="1" max="240"></span></label>
                <label class="field"><span class="field__label">用户认证最低等级</span><span class="field__box"><input type="number" name="user_verify_min_level" value="<?= (int) $s['user_verify_min_level'] ?>" min="0" max="99"></span></label>
                <label class="field field--span-2"><span class="field__label">用户认证说明</span><span class="field__box field__box--textarea"><textarea name="user_verify_note" rows="3"><?= e($s['user_verify_note']) ?></textarea></span></label>
                <label class="field field--span-2"><span class="field__label">赞助认证跳转地址</span><span class="field__box"><input type="url" name="sponsor_url" value="<?= e($s['sponsor_url']) ?>" placeholder="https://…"></span></label>
                <label class="field field--span-2"><span class="field__label">赞助认证说明</span><span class="field__box field__box--textarea"><textarea name="sponsor_note" rows="3"><?= e($s['sponsor_note']) ?></textarea></span></label>
            </div>
        </div>
        <div class="admin-panel">
            <div class="admin-panel__head"><h3>社区治理</h3><span>链接策略、资料验证与审计日志</span></div>
            <div class="admin-form-grid">
                <label class="field"><span class="field__label">AI 链接策略</span><span class="field__box field__box--select">
                    <select name="ai_link_policy">
                        <?php foreach (['allow' => '允许普通用户带链接', 'review' => '含链接转人工重点审核', 'block' => '禁止普通用户带链接'] as $key => $label): ?>
                            <option value="<?= $key ?>" <?= ($s['ai_link_policy'] ?? 'allow') === $key ? 'selected' : '' ?>><?= $label ?></option>
                        <?php endforeach; ?>
                    </select>
                </span><span class="field__hint">管理员与官方认证账号始终允许带链接。</span></label>
                <label class="field"><span class="field__label">日志保留天数</span><span class="field__box"><input type="number" name="audit_retention_days" value="<?= (int) ($s['audit_retention_days'] ?? 180) ?>" min="1" max="3650"></span><span class="field__hint">超过天数的操作日志会自动清理。</span></label>
                <label class="field"><span class="field__label">默认禁言天数</span><span class="field__box"><input type="number" name="punish_mute_days" value="<?= (int) ($s['punish_mute_days'] ?? 7) ?>" min="1" max="3650"></span></label>
                <label class="field"><span class="field__label">主页每日点赞上限</span><span class="field__box"><input type="number" name="profile_like_daily_limit" value="<?= (int) ($s['profile_like_daily_limit'] ?? 10) ?>" min="1" max="100"></span></label>
                <label class="check-line"><input type="checkbox" name="report_ai_enabled" value="1" <?= ($s['report_ai_enabled'] ?? '1') === '1' ? 'checked' : '' ?>><span>举报先走 AI 初审</span></label>
                <label class="check-line"><input type="checkbox" name="profile_verify_username" value="1" <?= ($s['profile_verify_username'] ?? '1') === '1' ? 'checked' : '' ?>><span>修改用户名需要邮箱验证码</span></label>
                <label class="check-line"><input type="checkbox" name="profile_verify_password" value="1" <?= ($s['profile_verify_password'] ?? '1') === '1' ? 'checked' : '' ?>><span>修改密码需要邮箱验证码</span></label>
            </div>
            <p class="admin-note admin-note--small">验证码为 4 位数字，10 分钟内有效，60 秒内不可重复发送；站点未配置 SMTP 时自动跳过验证码校验，避免用户无法修改密码。</p>
        </div>
    </section>

    <section class="settings-panel" data-panel="upload">
        <div class="admin-panel">
            <div class="admin-panel__head"><h3>图片上传</h3><span>帖子图片自动压缩为 JPG</span></div>
            <div class="admin-form-grid">
                <label class="check-line"><input type="checkbox" name="upload_enabled" value="1" <?= $s['upload_enabled'] === '1' ? 'checked' : '' ?>><span>启用帖子图片上传</span></label>
                <label class="field"><span class="field__label">允许上传的角色</span><span class="field__box"><input type="text" name="upload_roles" value="<?= e($s['upload_roles']) ?>" placeholder="all"></span><span class="field__hint">all = 所有登录用户；也可填 official,sponsor,user。</span></label>
                <label class="field"><span class="field__label">帖子图片上限（KB）</span><span class="field__box"><input type="number" name="upload_max_kb" value="<?= (int) $s['upload_max_kb'] ?>" min="1" max="4096"></span><span class="field__hint">默认 1024KB，超过会自动压缩。</span></label>
                <label class="field"><span class="field__label">帖子图片最大宽度</span><span class="field__box"><input type="number" name="upload_max_width" value="<?= (int) $s['upload_max_width'] ?>" min="100"></span></label>
                <label class="field"><span class="field__label">头像上限（KB）</span><span class="field__box"><input type="number" name="avatar_max_kb" value="<?= (int) $s['avatar_max_kb'] ?>" min="1" max="2048"></span></label>
                <label class="field"><span class="field__label">头像最大宽度</span><span class="field__box"><input type="number" name="avatar_max_width" value="<?= (int) $s['avatar_max_width'] ?>" min="64"></span></label>
                <label class="field"><span class="field__label">轮播图上限（KB）</span><span class="field__box"><input type="number" name="carousel_max_kb" value="<?= (int) $s['carousel_max_kb'] ?>" min="1" max="4096"></span></label>
                <label class="check-line"><input type="checkbox" name="watermark_enabled" value="1" <?= $s['watermark_enabled'] === '1' ? 'checked' : '' ?>><span>启用图片水印</span></label>
                <label class="check-line"><input type="checkbox" name="watermark_username" value="1" <?= $s['watermark_username'] === '1' ? 'checked' : '' ?>><span>水印包含上传用户名</span></label>
                <label class="field"><span class="field__label">水印类型</span><span class="field__box field__box--select"><select name="watermark_type"><?php foreach (['text' => '文字', 'site' => '站点信息', 'username' => '上传用户', 'image' => '图片'] as $k => $v): ?><option value="<?= $k ?>" <?= $s['watermark_type'] === $k ? 'selected' : '' ?>><?= $v ?></option><?php endforeach; ?></select></span></label>
                <label class="field"><span class="field__label">文字水印内容</span><span class="field__box"><input type="text" name="watermark_text" value="<?= e($s['watermark_text']) ?>"></span></label>
                <label class="field"><span class="field__label">水印图片路径</span><span class="field__box"><input type="text" name="watermark_image" value="<?= e($s['watermark_image']) ?>" placeholder="uploads/watermark.png"></span></label>
                <label class="field"><span class="field__label">上传 PNG 水印图</span><span class="field__box"><input type="file" name="watermark_file" accept="image/png"></span></label>
                <label class="field"><span class="field__label">水印大小（%）</span><span class="field__box"><input type="number" name="watermark_size" value="<?= (int) $s['watermark_size'] ?>" min="5" max="80"></span></label>
                <label class="field"><span class="field__label">水印位置</span><span class="field__box field__box--select"><select name="watermark_position"><?php foreach (['top-left' => '左上', 'top-right' => '右上', 'bottom-left' => '左下', 'bottom-right' => '右下', 'center' => '居中'] as $k => $v): ?><option value="<?= $k ?>" <?= $s['watermark_position'] === $k ? 'selected' : '' ?>><?= $v ?></option><?php endforeach; ?></select></span></label>
                <label class="field"><span class="field__label">存储方式</span><span class="field__box field__box--select"><select name="storage_driver"><?php foreach (['local' => '本地存储', 'remote' => '外接存储'] as $k => $v): ?><option value="<?= $k ?>" <?= $s['storage_driver'] === $k ? 'selected' : '' ?>><?= $v ?></option><?php endforeach; ?></select></span></label>
                <label class="field field--span-2"><span class="field__label">外接上传接口</span><span class="field__box"><input type="url" name="storage_upload_url" value="<?= e($s['storage_upload_url']) ?>" placeholder="https://example.com/api/upload"></span></label>
                <label class="field field--span-2"><span class="field__label">外接公开地址前缀</span><span class="field__box"><input type="url" name="storage_public_url" value="<?= e($s['storage_public_url']) ?>" placeholder="https://cdn.example.com"></span></label>
                <label class="field"><span class="field__label">外接 Token</span><span class="field__box"><input type="text" name="storage_token" value="<?= e($s['storage_token']) ?>"></span></label>
                <label class="field"><span class="field__label">文件字段名</span><span class="field__box"><input type="text" name="storage_field" value="<?= e($s['storage_field']) ?>"></span></label>
                <label class="field"><span class="field__label">返回 JSON 路径</span><span class="field__box"><input type="text" name="storage_response_path" value="<?= e($s['storage_response_path']) ?>" placeholder="data.url"></span></label>
            </div>
        </div>
    </section>

    <section class="settings-panel" data-panel="email" id="email">
        <div class="admin-panel">
            <div class="admin-panel__head"><h3>邮件服务</h3><span>默认 QQ 邮箱：smtp.qq.com / 465 / SSL</span></div>
            <div class="admin-form-grid">
                <label class="check-line"><input type="checkbox" name="email_verify_required" value="1" <?= $s['email_verify_required'] === '1' ? 'checked' : '' ?>><span>注册后必须验证邮箱才能发帖 / 评论</span></label>
                <label class="check-line"><input type="checkbox" name="email_notify_enabled" value="1" <?= $s['email_notify_enabled'] === '1' ? 'checked' : '' ?>><span>启用邮件提醒</span></label>
                <label class="field"><span class="field__label">SMTP 主机</span><span class="field__box"><input type="text" name="smtp_host" value="<?= e($s['smtp_host']) ?>" placeholder="smtp.qq.com"></span></label>
                <label class="field"><span class="field__label">端口</span><span class="field__box"><input type="number" name="smtp_port" value="<?= (int) $s['smtp_port'] ?>" min="1" max="65535"></span></label>
                <label class="field"><span class="field__label">加密方式</span><span class="field__box field__box--select"><select name="smtp_secure"><?php foreach (['ssl' => 'SSL（465）', 'tls' => 'STARTTLS（587）', 'none' => '不加密'] as $key => $label): ?><option value="<?= $key ?>" <?= $s['smtp_secure'] === $key ? 'selected' : '' ?>><?= $label ?></option><?php endforeach; ?></select></span></label>
                <label class="field"><span class="field__label">SMTP 账号</span><span class="field__box"><input type="text" name="smtp_user" value="<?= e($s['smtp_user']) ?>" placeholder="your@qq.com"></span></label>
                <label class="field"><span class="field__label">SMTP 授权码 / 密码</span><span class="field__box"><input type="password" name="smtp_pass" value="" placeholder="<?= $s['smtp_pass'] !== '' ? '已保存，留空不修改' : 'QQ 邮箱请填写授权码' ?>" autocomplete="new-password"></span></label>
                <label class="field"><span class="field__label">发件邮箱</span><span class="field__box"><input type="email" name="smtp_from" value="<?= e($s['smtp_from']) ?>" placeholder="留空则使用 SMTP 账号"></span></label>
                <label class="field"><span class="field__label">发件人名称</span><span class="field__box"><input type="text" name="smtp_from_name" value="<?= e($s['smtp_from_name']) ?>" maxlength="60"></span></label>
                <label class="check-line"><input type="checkbox" name="clear_smtp_pass" value="1"><span>清除已保存的 SMTP 密码</span></label>
            </div>
            <p class="admin-note admin-note--small">QQ 邮箱需要在「设置 → 账户 → POP3/IMAP/SMTP 服务」中开启 SMTP 并生成授权码，不能直接使用 QQ 密码。</p>
        </div>
    </section>

    <section class="settings-panel" data-panel="about">
        <div class="admin-panel">
            <div class="admin-panel__head"><h3>关于页面</h3><span>支持 HTML</span></div>
            <label class="field"><span class="field__label">关于内容</span><span class="field__box field__box--textarea"><textarea name="about_content" rows="18" class="code-textarea"><?= e($s['about_content']) ?></textarea></span></label>
        </div>
    </section>

    <section class="settings-panel" data-panel="legal">
        <div class="admin-panel">
            <div class="admin-panel__head"><h3>隐私政策</h3><span>支持 HTML · App 与网页同步展示</span></div>
            <label class="field"><span class="field__box field__box--textarea"><textarea name="privacy_content" rows="12" class="code-textarea"><?= e($s['privacy_content'] ?? '') ?></textarea></span></label>
        </div>
        <div class="admin-panel">
            <div class="admin-panel__head"><h3>用户协议</h3><span>支持 HTML</span></div>
            <label class="field"><span class="field__box field__box--textarea"><textarea name="terms_content" rows="12" class="code-textarea"><?= e($s['terms_content'] ?? '') ?></textarea></span></label>
        </div>
        <div class="admin-panel">
            <div class="admin-panel__head"><h3>免责声明</h3><span>支持 HTML</span></div>
            <label class="field"><span class="field__box field__box--textarea"><textarea name="disclaimer_content" rows="10" class="code-textarea"><?= e($s['disclaimer_content'] ?? '') ?></textarea></span></label>
        </div>
    </section>

    <div class="admin-savebar">
        <span>所有修改保存后立即生效。</span>
        <button class="btn btn--primary" type="submit"><?= icon('check', '', 18) ?>保存全部设置</button>
    </div>
</form>

<section class="admin-panel" id="email-test">
    <div class="admin-panel__head"><h3>发送测试邮件</h3><span>先保存 SMTP 设置</span></div>
    <form action="<?= e(admin_url('email.test')) ?>" method="post" class="admin-inline-form">
        <?= csrf_field() ?>
        <label class="admin-search admin-search--wide"><?= icon('mail', '', 18) ?><input type="email" name="email" placeholder="收件邮箱" required></label>
        <button class="btn btn--tonal" type="submit">发送测试邮件</button>
    </form>
    <p class="admin-note admin-note--small">如果发送失败，请检查授权码、端口、SSL 设置以及服务器是否允许对外连接。</p>
</section>
