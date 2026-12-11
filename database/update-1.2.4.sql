-- lxlovo 1.2.4 升级脚本
-- 在已有 1.2.3 站点执行；全新安装使用 install.sql。

USE `bbs_lxlovo_top`;

SET @has_vip_type = (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'vip_type');
SET @sql = IF(@has_vip_type = 0,
  "ALTER TABLE users ADD COLUMN vip_type ENUM('none','vip','svip') NOT NULL DEFAULT 'none'",
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @has_vip_expires = (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'vip_expires_at');
SET @sql = IF(@has_vip_expires = 0,
  'ALTER TABLE users ADD COLUMN vip_expires_at DATETIME NULL',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @has_vip_started = (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'vip_started_at');
SET @sql = IF(@has_vip_started = 0,
  'ALTER TABLE users ADD COLUMN vip_started_at DATETIME NULL',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @has_app_version = (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'app_version');
SET @sql = IF(@has_app_version = 0,
  'ALTER TABLE users ADD COLUMN app_version VARCHAR(32) NOT NULL DEFAULT ""',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @has_app_version_code = (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'app_version_code');
SET @sql = IF(@has_app_version_code = 0,
  'ALTER TABLE users ADD COLUMN app_version_code INT UNSIGNED NOT NULL DEFAULT 0',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @has_app_last_seen = (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'app_last_seen');
SET @sql = IF(@has_app_last_seen = 0,
  'ALTER TABLE users ADD COLUMN app_last_seen DATETIME NULL',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

UPDATE settings SET svalue = '异小芊'
WHERE skey = 'ai_user_name' AND svalue = 'lxlovo AI';
UPDATE users SET username = '异小芊'
WHERE id = 0 AND username = 'lxlovo AI';

INSERT IGNORE INTO `settings` (`skey`,`svalue`) VALUES
('ai_user_name','异小芊');

INSERT IGNORE INTO `app_releases`
(`version_name`,`version_code`,`download_url`,`download_mode`,`is_forced`,`changelog`,`is_enabled`,`published_at`) VALUES
('1.2.4',117,'https://bbs.lxlovo.top/download/lxlovo-1.2.4.apk','auto',0,'1.2.4 会员与体验更新。\n\n- 新增 VIP / SVIP 会员，后台可设时长或永久\n- VIP 红色标识、2 倍签到奖励；SVIP 蓝色标识、4 倍奖励\n- 用户主页、文章与评论展示会员标签和名字颜色\n- 签到页本月视图与评论快捷 @异小芊\n- 修复手机网页用户主页布局',1,NOW());
