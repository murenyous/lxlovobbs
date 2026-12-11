-- lxlovo 1.1.1 升级脚本
-- 适用于已有 1.0.4 - 1.1.0 站点；全新安装直接导入 install.sql。

USE `bbs_lxlovo_top`;

INSERT IGNORE INTO `app_releases`
(`version_name`,`version_code`,`download_url`,`download_mode`,`is_forced`,`changelog`,`is_enabled`,`published_at`) VALUES
('1.1.0',111,'https://bbs.lxlovo.top/download/lxlovo-1.1.0.apk','auto',0,'搜索引擎收录与搜索体验更新。',1,NOW()),
('1.1.1',112,'https://bbs.lxlovo.top/download/lxlovo-1.1.1.apk','auto',0,'更新下载稳定性修复。\n\n- 下载更新时校验 APK 版本\n- 下载增加缓存绕过与唯一文件名\n- 旧版本安装包直接提示，不再循环安装',1,NOW());
