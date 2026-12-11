-- lxlovo 1.0.9 升级脚本
-- 适用于已有 1.0.4 - 1.0.8 站点；全新安装直接导入 install.sql。

USE `bbs_lxlovo_top`;

SET @has_title = (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'notifications' AND COLUMN_NAME = 'title'
);
SET @sql = IF(@has_title = 0,
  'ALTER TABLE notifications ADD COLUMN title VARCHAR(120) NOT NULL DEFAULT ""',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @has_content = (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'notifications' AND COLUMN_NAME = 'content'
);
SET @sql = IF(@has_content = 0,
  'ALTER TABLE notifications ADD COLUMN content TEXT NULL',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO `app_releases`
(`version_name`,`version_code`,`download_url`,`download_mode`,`is_forced`,`changelog`,`is_enabled`,`published_at`) VALUES
('1.0.8',108,'https://bbs.lxlovo.top/download/lxlovo-1.0.8.apk','auto',0,'社交、编辑器与体验更新。',1,NOW()),
('1.0.9',109,'https://bbs.lxlovo.top/download/lxlovo-1.0.9.apk','auto',0,'注册、消息与签到体验更新。\n\n- 注册条款快捷查看与强制勾选\n- 自动发送邮箱验证，主页展示已验证\n- 官方消息支持标题与完整内容\n- 修复后台单发消息\n- 签到日历\n- 修复发帖键盘遮挡\n- 文章与发帖页 MD3E 优化',1,NOW());
