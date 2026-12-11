-- lxlovo 1.7.4 升级脚本
USE `bbs_lxlovo_top`;
DELETE FROM `app_releases` WHERE version_name = '1.7.4';
INSERT INTO `app_releases` (`version_name`,`version_code`,`download_url`,`download_mode`,`is_forced`,`changelog`,`is_enabled`,`published_at`)
VALUES ('1.7.4',150,'https://bbs.lxlovo.top/download/lxlovo-1.7.4.apk','auto',0,'私信语音与通话优化。\n\n- 私信切换语音输入模式\n- 录音最长 60 秒并发送\n- 语音消息可播放\n- 语音通话与视频通话分开\n- 网页私信附件面板与浏览器录音\n- 自建 WebRTC 通话仍需独立信令服务',1,NOW());
