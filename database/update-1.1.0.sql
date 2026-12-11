-- lxlovo 1.1.0 升级脚本
-- 适用于已有 1.0.4 - 1.0.10 站点；全新安装直接导入 install.sql。

USE `bbs_lxlovo_top`;

INSERT IGNORE INTO `settings` (`skey`,`svalue`) VALUES
('seo_auto_submit','0'),
('seo_bing_enabled','0'),
('seo_bing_api_key',''),
('seo_bing_site_url',''),
('seo_baidu_enabled','0'),
('seo_baidu_token',''),
('seo_baidu_site_url',''),
('seo_last_submit','');

INSERT IGNORE INTO `app_releases`
(`version_name`,`version_code`,`download_url`,`download_mode`,`is_forced`,`changelog`,`is_enabled`,`published_at`) VALUES
('1.0.10',110,'https://bbs.lxlovo.top/download/lxlovo-1.0.10.apk','auto',0,'图片与版本信息更新。',1,NOW()),
('1.1.0',111,'https://bbs.lxlovo.top/download/lxlovo-1.1.0.apk','auto',0,'搜索引擎收录与搜索体验更新。\n\n- 后台 Bing / 百度收录设置\n- 发布文章自动提交收录\n- App 搜索页重构',1,NOW());
