-- lxlovo 1.7.1 升级脚本
USE `bbs_lxlovo_top`;
DELETE FROM `app_releases` WHERE version_name = '1.7.1';
INSERT INTO `app_releases` (`version_name`,`version_code`,`download_url`,`download_mode`,`is_forced`,`changelog`,`is_enabled`,`published_at`)
VALUES ('1.7.1',147,'https://bbs.lxlovo.top/download/lxlovo-1.7.1.apk','auto',0,'商城、评论与 MD3 组件更新。\n\n- 会员商城使用 MD3 卡片与按钮\n- 评论输入框改为 MD3 OutlinedTextField\n- @异小芊改为输入框内紧凑图标\n- 侧边栏使用原生 ModalNavigationDrawer\n- 通知定位评论与折叠功能修复',1,NOW());
