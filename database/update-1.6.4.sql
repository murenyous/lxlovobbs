-- lxlovo 1.6.4 升级脚本
-- 适用于 1.6.x，执行前请备份数据库。
USE `bbs_lxlovo_top`;

CREATE TABLE IF NOT EXISTS `game_bets` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `game` VARCHAR(30) NOT NULL DEFAULT 'guess',
  `bet` INT UNSIGNED NOT NULL,
  `choice` VARCHAR(10) NOT NULL,
  `roll` TINYINT UNSIGNED NOT NULL,
  `win` TINYINT(1) NOT NULL DEFAULT 0,
  `profit` INT NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`), KEY `idx_user` (`user_id`,`created_at`), KEY `idx_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `game_comments` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `content` VARCHAR(500) NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

UPDATE `carousels` SET `title`='猜大小上线', `subtitle`='投入金币，猜中获得奖励', `link`='index.php?r=game.guess' WHERE `id`=1;

INSERT INTO `announcements` (`title`,`content`,`display_mode`,`enabled`,`sort`) VALUES
('游戏中心上线', '猜大小游戏已上线，欢迎前往游戏中心体验。请理性游戏。', 'once', 1, 100);

DELETE FROM `app_releases` WHERE version_name = '1.6.4';
INSERT INTO `app_releases` (`version_name`,`version_code`,`download_url`,`download_mode`,`is_forced`,`changelog`,`is_enabled`,`published_at`)
VALUES ('1.6.4',140,'https://bbs.lxlovo.top/download/lxlovo-1.6.4.apk','auto',0,'游戏中心上线。\n\n- App 顶栏新增游戏入口\n- 网页快捷栏新增游戏中心\n- 新增猜大小游戏\n- 新增赚取/亏损/周榜排行榜\n- 排行榜支持评论\n- 首页轮播与公告同步游戏上线',1,NOW());