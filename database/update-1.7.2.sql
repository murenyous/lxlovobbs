-- lxlovo 1.7.2 升级脚本
USE `bbs_lxlovo_top`;
DELETE FROM `app_releases` WHERE version_name = '1.7.2';
INSERT INTO `app_releases` (`version_name`,`version_code`,`download_url`,`download_mode`,`is_forced`,`changelog`,`is_enabled`,`published_at`)
VALUES ('1.7.2',148,'https://bbs.lxlovo.top/download/lxlovo-1.7.2.apk','auto',0,'通知、侧边栏与方向修复。\n\n- 通知点击直接打开对应文章\n- 通知定位到对应评论\n- 侧边栏限制宽度，不再遮满全屏\n- 侧边栏打开时返回键只关闭侧边栏\n- App 固定竖屏\n- 评论输入框与 @异小芊 使用 MD3 组件',1,NOW());
