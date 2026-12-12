-- lxlovo 1.8.3 升级脚本
USE `bbs_lxlovo_top`;
DELETE FROM `app_releases` WHERE version_name = '1.8.3';
INSERT INTO `app_releases` (`version_name`,`version_code`,`download_url`,`download_mode`,`is_forced`,`changelog`,`is_enabled`,`published_at`)
VALUES ('1.8.3',154,'https://bbs.lxlovo.top/download/lxlovo-1.8.3.apk','auto',0,'信息流与交互更新。\n\n- 信息流骨架屏与 1.5 秒斜向光带\n- 卡片 60ms 错峰淡入上移\n- 点赞爆裂动画与点赞数滚动\n- 图片上传进度环\n- 网页端同步点赞爆裂与渐入动画',1,NOW());
