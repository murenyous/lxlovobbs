-- lxlovo 1.6.0 升级脚本
-- 适用于 1.5.x，执行前请备份数据库。
USE `bbs_lxlovo_top`;

DELETE FROM `app_releases` WHERE version_name = '1.6.0';
INSERT INTO `app_releases` (`version_name`,`version_code`,`download_url`,`download_mode`,`is_forced`,`changelog`,`is_enabled`,`published_at`)
VALUES ('1.6.0',136,'https://bbs.lxlovo.top/download/lxlovo-1.6.0.apk','auto',0,'签到、作者点赞与体验更新。\n\n- 文章页刷新也播放提示音\n- 签到页改为今日签到用户列表\n- 每日前 10 名签到双倍奖励\n- 评论显示作者赞过标识\n- 我的页面布局精简',1,NOW());