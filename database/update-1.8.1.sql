-- lxlovo 1.8.1 升级脚本
USE `bbs_lxlovo_top`;
DELETE FROM `app_releases` WHERE version_name = '1.8.1';
INSERT INTO `app_releases` (`version_name`,`version_code`,`download_url`,`download_mode`,`is_forced`,`changelog`,`is_enabled`,`published_at`)
VALUES ('1.8.1',152,'https://bbs.lxlovo.top/download/lxlovo-1.8.1.apk','auto',0,'MD3 原生界面更新。\n\n- 底部导航为首页、文章、我的\n- 应用入口隐藏，功能保留\n- 移除 iOS 风格切换\n- 移除自定义主题分支\n- 全局恢复原生 Material 3 主题',1,NOW());
