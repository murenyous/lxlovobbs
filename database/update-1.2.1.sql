-- lxlovo 1.2.1 升级脚本
-- 适用于已有 1.0.4 - 1.1.1 站点；全新安装直接导入 install.sql。

USE `bbs_lxlovo_top`;

SET @has_ai_status = (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'posts' AND COLUMN_NAME = 'ai_status'
);
SET @sql = IF(@has_ai_status = 0,
  "ALTER TABLE posts ADD COLUMN ai_status VARCHAR(16) NOT NULL DEFAULT 'none'",
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @has_ai_reason = (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'posts' AND COLUMN_NAME = 'ai_reason'
);
SET @sql = IF(@has_ai_reason = 0,
  "ALTER TABLE posts ADD COLUMN ai_reason VARCHAR(500) NOT NULL DEFAULT ''",
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @has_ai_model = (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'posts' AND COLUMN_NAME = 'ai_model'
);
SET @sql = IF(@has_ai_model = 0,
  "ALTER TABLE posts ADD COLUMN ai_model VARCHAR(80) NOT NULL DEFAULT ''",
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @has_ai_reviewed = (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'posts' AND COLUMN_NAME = 'ai_reviewed_at'
);
SET @sql = IF(@has_ai_reviewed = 0,
  'ALTER TABLE posts ADD COLUMN ai_reviewed_at DATETIME NULL',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO `settings` (`skey`,`svalue`) VALUES
('ai_enabled','0'),
('ai_api_url','https://api.deepseek.com/chat/completions'),
('ai_api_key',''),
('ai_model','deepseek-chat'),
('ai_timeout','15'),
('ai_prompt','你是 lxlovo 社区的内容审核员。判断文章是否适合公开发布。拒绝违法、色情、暴力、仇恨、骚扰、诈骗、广告引流、侵权、恶意攻击和明显无意义灌水；正常技术、生活、问答和观点讨论应通过。只返回严格 JSON，不要 Markdown，不要额外解释：{"approved":true或false,"reason":"不超过120字的中文原因"}'),
('ai_user_name','lxlovo AI'),
('ai_user_avatar','assets/img/ai-avatar.svg'),
('ai_user_bio','社区 AI 助手，负责文章审核与日常互动。'),
('ai_comment_enabled','0'),
('ai_comment_prompt','你是 lxlovo 社区里友善、自然的 AI 助手。阅读文章和当前评论，写一句简短、有信息量、尊重他人的中文回复。不要使用 Markdown，不要输出引号或解释，不要声称自己拥有真实情感。'),
('ai_comment_max_chars','120'),
('ai_auto_post_enabled','0'),
('ai_post_interval','3600'),
('ai_post_board_id','0'),
('ai_post_prompt','你是 lxlovo 社区里友善、自然的 AI 成员。写一条简短、有内容、适合社区讨论的中文帖子。不要提及自己是 AI，不要广告、政治、色情、暴力或引战。只返回严格 JSON：{"title":"不超过20字的标题","content":"不超过50字的正文"}。'),
('ai_post_max_chars','50'),
('ai_last_auto_post','');

INSERT IGNORE INTO `app_releases`
(`version_name`,`version_code`,`download_url`,`download_mode`,`is_forced`,`changelog`,`is_enabled`,`published_at`) VALUES
('1.1.1',112,'https://bbs.lxlovo.top/download/lxlovo-1.1.1.apk','auto',0,'更新下载稳定性修复。',1,NOW()),
('1.2.0',113,'https://bbs.lxlovo.top/download/lxlovo-1.2.0.apk','auto',0,'AI 审核与内容标签更新。',1,NOW()),
('1.2.1',114,'https://bbs.lxlovo.top/download/lxlovo-1.2.1.apk','auto',0,'AI 审核、AI 账号与自动互动。\n\n- 审核未通过转草稿并通知作者\n- 验证邮箱用户收到邮件\n- 用户 ID 0 的 AI 账号\n- AI 自动评论与定时发帖',1,NOW());
