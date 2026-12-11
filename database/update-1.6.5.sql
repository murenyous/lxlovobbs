-- lxlovo 1.6.5 升级脚本
-- 适用于 1.6.x，执行前请备份数据库。
USE `bbs_lxlovo_top`;

DELETE FROM `app_releases` WHERE version_name = '1.6.5';
INSERT INTO `app_releases` (`version_name`,`version_code`,`download_url`,`download_mode`,`is_forced`,`changelog`,`is_enabled`,`published_at`)
VALUES ('1.6.5',141,'https://bbs.lxlovo.top/download/lxlovo-1.6.5.apk','auto',0,'游戏接口与排行榜修复。\n\n- 修复网页端游戏操作接口不存在\n- 修复 App 猜大小接口异常\n- 修复游戏排行榜偶发空白\n- 普通排行榜改为可横向滚动的分类标签\n- 新增亲密度、亲密度等级排行榜入口',1,NOW());