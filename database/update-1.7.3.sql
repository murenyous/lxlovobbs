-- lxlovo 1.7.3 升级脚本
USE `bbs_lxlovo_top`;
ALTER TABLE `messages` ADD COLUMN `type` ENUM('text','image','voice','call') NOT NULL DEFAULT 'text';
ALTER TABLE `messages` ADD COLUMN `media` VARCHAR(500) NOT NULL DEFAULT '';
ALTER TABLE `messages` ADD COLUMN `duration` INT NOT NULL DEFAULT 0;
DELETE FROM `app_releases` WHERE version_name = '1.7.3';
INSERT INTO `app_releases` (`version_name`,`version_code`,`download_url`,`download_mode`,`is_forced`,`changelog`,`is_enabled`,`published_at`)
VALUES ('1.7.3',149,'https://bbs.lxlovo.top/download/lxlovo-1.7.3.apk','auto',0,'私信图片、语音与通话更新。\n\n- 私信输入框左侧新增更多功能\n- 支持发送图片\n- 支持录制并发送语音\n- 语音消息可播放\n- 支持发起语音/视频通话\n- 固定竖屏、MD3 评论与侧边栏保留',1,NOW());
