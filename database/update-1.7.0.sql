-- lxlovo 1.7.0 升级脚本
USE `bbs_lxlovo_top`;
DELETE FROM `app_releases` WHERE version_name = '1.7.0';
INSERT INTO `app_releases` (`version_name`,`version_code`,`download_url`,`download_mode`,`is_forced`,`changelog`,`is_enabled`,`published_at`)
VALUES ('1.7.0',146,'https://bbs.lxlovo.top/download/lxlovo-1.7.0.apk','auto',0,'侧边栏、找回密码、折叠与游戏设置更新。\n\n- 点击顶部 lxlovo 打开 MD3 侧边栏\n- 登录页找回密码\n- 通知跳转到对应评论\n- 商城会员档位折叠\n- 最近发布折叠\n- 移除周榜入口\n- 后台新增游戏排行榜设置与重置',1,NOW());
