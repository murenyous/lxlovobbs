-- lxlovo 1.6.7 升级脚本
-- 适用于 1.6.x，执行前请备份数据库。
USE `bbs_lxlovo_top`;

DELETE FROM `app_releases` WHERE version_name = '1.6.7';
INSERT INTO `app_releases` (`version_name`,`version_code`,`download_url`,`download_mode`,`is_forced`,`changelog`,`is_enabled`,`published_at`)
VALUES ('1.6.7',143,'https://bbs.lxlovo.top/download/lxlovo-1.6.7.apk','auto',0,'游戏中心 UI、锻造与音效更新。\n\n- App 游戏列表新增锻造大金币入口\n- App 游戏页新增当前金币与操作记录\n- 网页游戏页面增加金币、记录和锻造入口\n- 游戏按钮新增点击音效\n- 修复游戏列表入口显示问题',1,NOW());