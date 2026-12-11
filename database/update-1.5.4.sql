-- lxlovo 1.5.4 升级脚本
-- 适用于 1.5.x，执行前请备份数据库。
-- 限定图标字段已存在时，请忽略对应的 duplicate column 错误。
USE `bbs_lxlovo_top`;

CREATE TABLE IF NOT EXISTS `sites` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(80) NOT NULL,
  `domain` VARCHAR(190) NOT NULL,
  `description` VARCHAR(255) NOT NULL DEFAULT '',
  `logo` VARCHAR(255) NOT NULL DEFAULT '',
  `verified` TINYINT(1) NOT NULL DEFAULT 0,
  `enabled` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_domain` (`domain`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `app_icons` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(60) NOT NULL,
  `image` VARCHAR(255) NOT NULL,
  `alias` VARCHAR(40) NOT NULL DEFAULT '',
  `is_default` TINYINT(1) NOT NULL DEFAULT 0,
  `enabled` TINYINT(1) NOT NULL DEFAULT 1,
  `sort` INT NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


ALTER TABLE `app_icons` ADD COLUMN `limited` TINYINT(1) NOT NULL DEFAULT 0;
ALTER TABLE `app_icons` ADD COLUMN `available_until` DATETIME DEFAULT NULL;
ALTER TABLE `app_icons` ADD COLUMN `keep_if_used` TINYINT(1) NOT NULL DEFAULT 1;
CREATE TABLE IF NOT EXISTS `user_app_icons` (
  `user_id` INT UNSIGNED NOT NULL,
  `icon_id` INT UNSIGNED NOT NULL,
  `used_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `kept` TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`user_id`,`icon_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DELETE FROM `app_releases` WHERE version_name = '1.5.4';
INSERT INTO `app_releases` (`version_name`,`version_code`,`download_url`,`download_mode`,`is_forced`,`changelog`,`is_enabled`,`published_at`)
VALUES ('1.5.4',134,'https://bbs.lxlovo.top/download/lxlovo-1.5.4.apk','auto',0,'图标系统与限定图标更新。\n\n- 后台可管理全部 App 图标，包括默认与内置图标\n- 支持图标名称、排序、启用、上传替换\n- 新增限定图标，可设置领取截止时间\n- 使用过的限定图标会永久保留\n- App 图标设置显示在线图标并记录使用\n- 后台可查看每个图标使用人数',1,NOW());
