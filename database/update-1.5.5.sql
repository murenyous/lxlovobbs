-- lxlovo 1.5.5 升级脚本
-- 适用于 1.5.x，执行前请备份数据库。
USE `bbs_lxlovo_top`;

UPDATE membership_tiers SET rank = 10 WHERE code = 'vip';
UPDATE membership_tiers SET rank = 20 WHERE code = 'svip';
UPDATE membership_tiers SET rank = 30 WHERE code = 'lvip';
UPDATE membership_tiers SET rank = 40 WHERE code = 'vippro';
INSERT INTO membership_tiers (code, name, badge_color, name_color, multiplier, sort, purchasable, rank)
VALUES ('svippro', 'SVIPPRO', '#F57C00', '#E65100', 20, 50, 0, 50)
ON DUPLICATE KEY UPDATE name = VALUES(name), rank = 50, purchasable = 0, multiplier = 20;
UPDATE membership_tiers SET rank = 60 WHERE code = 'lvippro';

UPDATE levels SET min_exp = 0, max_exp = 49 WHERE level = 1;
UPDATE levels SET min_exp = 50, max_exp = 149 WHERE level = 2;
UPDATE levels SET min_exp = 150, max_exp = 349 WHERE level = 3;
UPDATE levels SET min_exp = 350, max_exp = 699 WHERE level = 4;
UPDATE levels SET min_exp = 700, max_exp = 1199 WHERE level = 5;
UPDATE levels SET min_exp = 1200, max_exp = 1999 WHERE level = 6;
UPDATE levels SET min_exp = 2000, max_exp = 3199 WHERE level = 7;
UPDATE levels SET min_exp = 3200, max_exp = 4999 WHERE level = 8;
UPDATE levels SET min_exp = 5000, max_exp = 7499 WHERE level = 9;
UPDATE levels SET min_exp = 7500, max_exp = 10999 WHERE level = 10;
UPDATE levels SET min_exp = 11000, max_exp = 15999 WHERE level = 11;
UPDATE levels SET min_exp = 16000, max_exp = NULL WHERE level = 12;

DELETE FROM `app_releases` WHERE version_name = '1.5.5';
INSERT INTO `app_releases` (`version_name`,`version_code`,`download_url`,`download_mode`,`is_forced`,`changelog`,`is_enabled`,`published_at`)
VALUES ('1.5.5',135,'https://bbs.lxlovo.top/download/lxlovo-1.5.5.apk','auto',0,'商城、签到排行与等级体系更新。\n\n- 会员购买前新增确认弹窗\n- 会员等级调整为 VIP < SVIP < LVIP < VIPPRO < SVIPPRO < LVIPPRO\n- 新增今日签到排行榜并设为默认\n- 刷新首页完成后播放提示音\n- 等级经验区间重新调整\n- 发帖与评论新增经验奖励\n- 签到日历与关于页体验优化',1,NOW());
