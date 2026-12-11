-- lxlovo 1.5.2 升级脚本
-- 适用于 1.4.x / 1.5.1，执行前请备份数据库。

USE `bbs_lxlovo_top`;

CREATE TABLE IF NOT EXISTS `message_remarks` (
  `user_id` INT UNSIGNED NOT NULL,
  `target_id` INT UNSIGNED NOT NULL,
  `remark` VARCHAR(60) NOT NULL DEFAULT '',
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`user_id`,`target_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `message_reports` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `reporter_id` INT UNSIGNED NOT NULL,
  `target_id` INT UNSIGNED NOT NULL,
  `message_ids` TEXT,
  `reason` VARCHAR(1000) NOT NULL DEFAULT '',
  `ai_status` ENUM('pending','approved','rejected','error') NOT NULL DEFAULT 'pending',
  `ai_reason` VARCHAR(500) NOT NULL DEFAULT '',
  `status` ENUM('pending','human_pending','resolved','rejected') NOT NULL DEFAULT 'human_pending',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `reviewed_by` INT UNSIGNED DEFAULT NULL,
  `reviewed_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_status` (`status`,`created_at`),
  KEY `idx_target` (`target_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET @has_rank = (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'membership_tiers' AND COLUMN_NAME = 'rank');
SET @sql = IF(@has_rank = 0, 'ALTER TABLE membership_tiers ADD COLUMN rank INT NOT NULL DEFAULT 10', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @has_purchasable = (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'membership_tiers' AND COLUMN_NAME = 'purchasable');
SET @sql = IF(@has_purchasable = 0, 'ALTER TABLE membership_tiers ADD COLUMN purchasable TINYINT(1) NOT NULL DEFAULT 1', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

UPDATE settings SET svalue = 'all' WHERE skey = 'upload_roles';
UPDATE settings SET svalue = '1024' WHERE skey = 'upload_max_kb';

DELETE FROM `app_releases` WHERE version_name = '1.5.2';
INSERT INTO `app_releases` (`version_name`,`version_code`,`download_url`,`download_mode`,`is_forced`,`changelog`,`is_enabled`,`published_at`)
VALUES ('1.5.2',132,'https://bbs.lxlovo.top/download/lxlovo-1.5.2.apk','auto',0,'消息与签到体验更新。\n\n- 设置页新增独立消息设置入口\n- 新增每日签到提醒，可设时间并同时开启软件/邮箱提醒\n- 文章内链接高亮并支持内置浏览器打开\n- 签到日历支持按月查看与切换\n- 更新日志支持折叠与逐版本下载\n- 后台聊天举报入口\n- 图片查看与页面细节优化',1,NOW());
