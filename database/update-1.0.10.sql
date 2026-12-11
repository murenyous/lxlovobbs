-- lxlovo 1.0.10 升级脚本
-- 适用于已有 1.0.4 - 1.0.9 站点；全新安装直接导入 install.sql。

USE `bbs_lxlovo_top`;

INSERT IGNORE INTO `app_releases`
(`version_name`,`version_code`,`download_url`,`download_mode`,`is_forced`,`changelog`,`is_enabled`,`published_at`) VALUES
('1.0.9',109,'https://bbs.lxlovo.top/download/lxlovo-1.0.9.apk','auto',0,'注册、消息与签到体验更新。',1,NOW()),
('1.0.10',110,'https://bbs.lxlovo.top/download/lxlovo-1.0.10.apk','auto',0,'图片与版本信息更新。\n\n- 修复网页端图片无法显示\n- App 发帖新增插入图片\n- 网页页脚显示站点版本',1,NOW());
