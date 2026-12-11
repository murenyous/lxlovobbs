-- lxlovo 1.6.8 升级脚本
-- 适用于 1.6.x，执行前请备份数据库。
USE `bbs_lxlovo_top`;

DELETE FROM `app_releases` WHERE version_name = '1.6.8';
INSERT INTO `app_releases` (`version_name`,`version_code`,`download_url`,`download_mode`,`is_forced`,`changelog`,`is_enabled`,`published_at`)
VALUES ('1.6.8',144,'https://bbs.lxlovo.top/download/lxlovo-1.6.8.apk','auto',0,'游戏与个人中心优化。\n\n- 游戏中心只显示游戏\n- 金币与记录移动到游戏内\n- 猜大小记录使用中文描述\n- 修复锻造无响应\n- 游戏点击音效优化\n- 个人中心布局优化',1,NOW());