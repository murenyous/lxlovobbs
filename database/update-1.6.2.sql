-- lxlovo 1.6.2 升级脚本
-- 适用于 1.6.x，执行前请备份数据库。
USE `bbs_lxlovo_top`;

DELETE FROM `app_releases` WHERE version_name = '1.6.2';
INSERT INTO `app_releases` (`version_name`,`version_code`,`download_url`,`download_mode`,`is_forced`,`changelog`,`is_enabled`,`published_at`)
VALUES ('1.6.2',138,'https://bbs.lxlovo.top/download/lxlovo-1.6.2.apk','auto',0,'用户主页、发帖与签到体验更新。\n\n- 邮箱已验证标签改为独立一行\n- 用户主页显示 ID，点赞仅保留按钮与总获赞\n- 发帖快捷工具栏修复\n- 正文图片支持多选上传并显示进度\n- 今日签到页使用排行榜样式',1,NOW());