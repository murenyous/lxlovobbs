-- lxlovo 1.6.9 修复脚本
-- 适用于 1.6.x，执行前请备份数据库。
USE `bbs_lxlovo_top`;

DELETE FROM `app_releases` WHERE version_name = '1.6.9';
INSERT INTO `app_releases` (`version_name`,`version_code`,`download_url`,`download_mode`,`is_forced`,`changelog`,`is_enabled`,`published_at`)
VALUES ('1.6.9',145,'https://bbs.lxlovo.top/download/lxlovo-1.6.9.apk','auto',0,'游戏记录、锻造与稳定性修复。\n\n- 游戏中心只保留游戏入口\n- 金币和记录移入游戏内\n- 猜大小记录使用中文\n- 修复锻造按钮无响应\n- 修复网页游戏接口与周榜报错\n- 个人中心布局继续优化',1,NOW());