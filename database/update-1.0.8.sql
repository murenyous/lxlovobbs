-- lxlovo 1.0.8 升级脚本
-- 适用于已有 1.0.4 - 1.0.7 站点；全新安装直接导入 install.sql。

USE `bbs_lxlovo_top`;

CREATE TABLE IF NOT EXISTS `app_releases` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `version_name` VARCHAR(40) NOT NULL,
  `version_code` INT UNSIGNED NOT NULL,
  `download_url` VARCHAR(1000) NOT NULL DEFAULT '',
  `download_mode` ENUM('auto','direct','page') NOT NULL DEFAULT 'auto',
  `is_forced` TINYINT(1) NOT NULL DEFAULT 0,
  `changelog` TEXT,
  `is_enabled` TINYINT(1) NOT NULL DEFAULT 1,
  `published_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_version_code` (`version_code`),
  KEY `idx_enabled_code` (`is_enabled`,`version_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `app_tokens` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `token_hash` CHAR(64) NOT NULL,
  `device_name` VARCHAR(120) NOT NULL DEFAULT '',
  `last_used_at` DATETIME DEFAULT NULL,
  `expires_at` DATETIME NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_token_hash` (`token_hash`),
  KEY `idx_user` (`user_id`),
  KEY `idx_expires` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `user_follows` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `follower_id` INT UNSIGNED NOT NULL,
  `following_id` INT UNSIGNED NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_follow` (`follower_id`,`following_id`),
  KEY `idx_following` (`following_id`,`created_at`),
  KEY `idx_follower` (`follower_id`,`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET @has_show_following = (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'show_following'
);
SET @sql = IF(@has_show_following = 0,
  'ALTER TABLE users ADD COLUMN show_following TINYINT(1) NOT NULL DEFAULT 1',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @has_show_followers = (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'show_followers'
);
SET @sql = IF(@has_show_followers = 0,
  'ALTER TABLE users ADD COLUMN show_followers TINYINT(1) NOT NULL DEFAULT 1',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO `settings` (`skey`,`svalue`) VALUES
('app_inapp_browser_default','1'),
('privacy_content','<h2>隐私政策</h2><p>lxlovo 重视你的隐私。我们仅收集提供服务所必需的账号信息、内容与互动记录，用于登录、内容展示、消息通知和社区安全。</p><h3>我们收集的信息</h3><ul><li>注册时提供的用户名、邮箱与加密后的密码。</li><li>你主动发布的文章、评论、私信、头像与简介。</li><li>为保障安全与体验所需的登录状态、设备与访问日志。</li></ul><h3>信息如何使用</h3><p>用于身份验证、内容展示、互动通知、违规处理与服务改进。我们不会出售你的个人信息。</p><h3>你的权利</h3><p>你可以修改个人资料、邮箱与密码，也可以通过后台或联系管理员申请删除账号与相关内容。</p>'),
('terms_content','<h2>用户协议</h2><p>欢迎使用 lxlovo。注册和使用即表示你同意遵守本协议与社区规则。</p><h3>社区规范</h3><ul><li>尊重他人，不发布攻击、歧视、骚扰或违法内容。</li><li>鼓励原创，转载注明来源。</li><li>不发布垃圾广告、恶意链接或侵犯他人权益的内容。</li></ul><h3>账号安全</h3><p>请妥善保管账号与密码。因个人保管不当造成的损失由账号使用者承担。</p><h3>内容管理</h3><p>管理员有权对违反规则的内容进行处理，并保留暂停或终止违规账号的权利。</p>'),
('disclaimer_content','<h2>免责声明</h2><p>lxlovo 是一个开放社区，用户发布的内容仅代表作者个人观点，不代表本站立场。</p><p>本站不对用户内容的真实性、完整性或适用性作出保证。因使用本站内容产生的直接或间接损失，本站不承担责任。</p><p>站外链接由第三方提供，本站不对其内容与安全性负责。请自行判断并谨慎访问。</p><p>如发现侵权或违法内容，请联系管理员，我们会依法依规处理。</p>'),
('legal_updated_at',NOW());

INSERT IGNORE INTO `app_releases`
(`version_name`,`version_code`,`download_url`,`download_mode`,`is_forced`,`changelog`,`is_enabled`,`published_at`) VALUES
('1.0.5',105,'https://bbs.lxlovo.top/download/lxlovo-1.0.5.apk','auto',0,'首个 Android 客户端版本。',1,NOW()),
('1.0.6',106,'https://bbs.lxlovo.top/download/lxlovo-1.0.6.apk','auto',0,'原生 Android 重写版本。',1,NOW()),
('1.0.7',107,'https://bbs.lxlovo.top/download/lxlovo-1.0.7.apk','auto',0,'原生功能补齐与体验升级。',1,NOW()),
('1.0.8',108,'https://bbs.lxlovo.top/download/lxlovo-1.0.8.apk','auto',0,'社交、编辑器与体验更新。\n\n- 新增关注 / 粉丝系统与隐私开关\n- 新增隐私政策、用户协议、免责声明\n- App 新增后台消息提醒\n- App 新增原生富文本编辑器\n- 修复轮播图、页面状态与首页视觉',1,NOW());
