-- lxlovo 1.6.6 升级脚本
-- 适用于 1.6.x，执行前请备份数据库。
USE `bbs_lxlovo_top`;

CREATE TABLE IF NOT EXISTS `forge_sessions` (
  `user_id` INT UNSIGNED NOT NULL,
  `pot` INT UNSIGNED NOT NULL DEFAULT 100,
  `forges` INT UNSIGNED NOT NULL DEFAULT 0,
  `active` TINYINT(1) NOT NULL DEFAULT 1,
  `started_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DELETE FROM `app_releases` WHERE version_name = '1.6.6';
INSERT INTO `app_releases` (`version_name`,`version_code`,`download_url`,`download_mode`,`is_forced`,`changelog`,`is_enabled`,`published_at`)
VALUES ('1.6.6',142,'https://bbs.lxlovo.top/download/lxlovo-1.6.6.apk','auto',0,'游戏体验更新。\n\n- 优化网页端猜大小界面\n- 猜大小新增当前金币与操作记录\n- 新增锻造大金币游戏\n- 锻造支持开始、锻造、取出\n- 失败损失本局全部投入',1,NOW());