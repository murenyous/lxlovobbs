-- lxlovo 1.6.1 升级脚本
-- 适用于 1.6.0，执行前请备份数据库。
USE `bbs_lxlovo_top`;

CREATE TABLE IF NOT EXISTS `medals` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(60) NOT NULL,
  `image` VARCHAR(255) NOT NULL,
  `description` VARCHAR(255) NOT NULL DEFAULT '',
  `sort` INT NOT NULL DEFAULT 0,
  `enabled` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `user_medals` (
  `user_id` INT UNSIGNED NOT NULL,
  `medal_id` INT UNSIGNED NOT NULL,
  `granted_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`user_id`,`medal_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DELETE FROM `app_releases` WHERE version_name = '1.6.1';
INSERT INTO `app_releases` (`version_name`,`version_code`,`download_url`,`download_mode`,`is_forced`,`changelog`,`is_enabled`,`published_at`)
VALUES ('1.6.1',137,'https://bbs.lxlovo.top/download/lxlovo-1.6.1.apk','auto',0,'签到、勋章与板块主更新。\n\n- 今日签到页使用 MD3 重写\n- 所有账号可上传发帖图片\n- 帖子列表显示板块主/副板块主标识\n- 修复其他用户主页邮箱验证标签布局\n- 新增勋章系统、后台勋章管理与用户授予\n- 帖子列表显示勋章，其他用户主页显示全部勋章',1,NOW());
UPDATE settings SET svalue = 'all' WHERE skey = 'upload_roles';
