-- lxlovo 1.6.3 升级脚本
-- 适用于 1.6.x，执行前请备份数据库。
USE `bbs_lxlovo_top`;

ALTER TABLE `users` ADD COLUMN `gender` ENUM('male','female','secret') NOT NULL DEFAULT 'secret';
ALTER TABLE `users` ADD COLUMN `relation_tokens` INT NOT NULL DEFAULT 0;

CREATE TABLE IF NOT EXISTS `user_relations` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_a` INT UNSIGNED NOT NULL,
  `user_b` INT UNSIGNED NOT NULL,
  `closeness` INT UNSIGNED NOT NULL DEFAULT 0,
  `status` ENUM('pending','accepted','declined','cancelled') NOT NULL DEFAULT 'pending',
  `requested_by` INT UNSIGNED NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `accepted_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_pair` (`user_a`,`user_b`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `settings` (`skey`,`svalue`) VALUES
('relation_price','520'),
('relation_boost_price','10'),
('relation_boost_amount','10')
ON DUPLICATE KEY UPDATE svalue = VALUES(svalue);

DELETE FROM `app_releases` WHERE version_name = '1.6.3';
INSERT INTO `app_releases` (`version_name`,`version_code`,`download_url`,`download_mode`,`is_forced`,`changelog`,`is_enabled`,`published_at`)
VALUES ('1.6.3',139,'https://bbs.lxlovo.top/download/lxlovo-1.6.3.apk','auto',0,'账号关联、性别与签到体验更新。\n\n- 新增性别设置：男/女/保密\n- 签到页改为独立页面，修复卡死\n- 商城会员档位支持折叠\n- 连续签到 7/15/30 天自动获得勋章\n- 新增账号关联、亲密度与道具此刻唯一\n- 排行榜新增亲密度与亲密度等级',1,NOW());