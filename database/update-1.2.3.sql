-- lxlovo 1.2.3 升级脚本（仅发布 1.2.3 版本记录，无表结构变更）

USE `bbs_lxlovo_top`;

INSERT IGNORE INTO `app_releases`
(`version_name`,`version_code`,`download_url`,`download_mode`,`is_forced`,`changelog`,`is_enabled`,`published_at`) VALUES
('1.2.3',116,'https://bbs.lxlovo.top/download/lxlovo-1.2.3.apk','auto',0,'1.2.3 UI 修复。\n\n- 优化 App 与手机网页的个人主页点赞布局\n- 签到月视图增加 MD3E 展开/收起动画\n- 发帖编辑器修复键盘遮挡与文字颜色\n- 列表与动画细节优化，减少掉帧',1,NOW());
