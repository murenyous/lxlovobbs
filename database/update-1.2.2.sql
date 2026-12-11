-- lxlovo 1.2.2 升级脚本
-- 适用于已有 1.0.4 - 1.2.1 站点；全新安装直接导入 install.sql。
-- 本脚本可重复执行：新表使用 CREATE TABLE IF NOT EXISTS，新字段先查 information_schema，
-- 设置项使用 INSERT IGNORE，法律条款仅在版本标记落后或仍为旧默认内容时更新。

USE `bbs_lxlovo_top`;

-- ---------------------------------------------------------------------------
-- 1. 用户表：收藏隐私、禁言到期时间、封禁原因
-- ---------------------------------------------------------------------------

SET @has_show_favorites = (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'show_favorites'
);
SET @sql = IF(@has_show_favorites = 0,
  'ALTER TABLE users ADD COLUMN show_favorites TINYINT(1) NOT NULL DEFAULT 1',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @has_muted_until = (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'muted_until'
);
SET @sql = IF(@has_muted_until = 0,
  'ALTER TABLE users ADD COLUMN muted_until DATETIME NULL',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @has_banned_reason = (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'banned_reason'
);
SET @sql = IF(@has_banned_reason = 0,
  "ALTER TABLE users ADD COLUMN banned_reason VARCHAR(500) NOT NULL DEFAULT ''",
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ---------------------------------------------------------------------------
-- 2. 帖子表：人工重点审核标记（AI 链接策略 review 档使用）
-- ---------------------------------------------------------------------------

SET @has_needs_manual_review = (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'posts' AND COLUMN_NAME = 'needs_manual_review'
);
SET @sql = IF(@has_needs_manual_review = 0,
  'ALTER TABLE posts ADD COLUMN needs_manual_review TINYINT(1) NOT NULL DEFAULT 0',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ---------------------------------------------------------------------------
-- 3. 新表：主页点赞、举报、申诉、邮箱验证码、操作日志
-- ---------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `profile_likes` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `target_user_id` INT UNSIGNED NOT NULL,
  `like_date` DATE NOT NULL,
  `likes_count` INT UNSIGNED NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_like_day` (`user_id`,`target_user_id`,`like_date`),
  KEY `idx_target` (`target_user_id`,`like_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `reports` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `reporter_id` INT UNSIGNED NOT NULL,
  `type` ENUM('post','user') NOT NULL DEFAULT 'post',
  `target_id` BIGINT UNSIGNED NOT NULL,
  `reason` TEXT,
  `contact` VARCHAR(190) NOT NULL DEFAULT '',
  `ai_status` ENUM('pending','approved','rejected','error') NOT NULL DEFAULT 'pending',
  `ai_reason` VARCHAR(500) NOT NULL DEFAULT '',
  `status` ENUM('pending','ai_rejected','human_pending','resolved','rejected') NOT NULL DEFAULT 'pending',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `reviewed_by` INT UNSIGNED DEFAULT NULL,
  `reviewed_at` DATETIME DEFAULT NULL,
  `resolution` VARCHAR(500) NOT NULL DEFAULT '',
  `appeal_reason` VARCHAR(500) NOT NULL DEFAULT '',
  `appealed_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_status` (`status`,`created_at`),
  KEY `idx_target` (`type`,`target_id`),
  KEY `idx_reporter` (`reporter_id`,`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `appeals` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `reason` TEXT,
  `status` ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `handled_by` INT UNSIGNED DEFAULT NULL,
  `handled_at` DATETIME DEFAULT NULL,
  `note` VARCHAR(500) NOT NULL DEFAULT '',
  PRIMARY KEY (`id`),
  KEY `idx_status` (`status`,`created_at`),
  KEY `idx_user` (`user_id`,`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `email_codes` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `email` VARCHAR(190) NOT NULL DEFAULT '',
  `purpose` VARCHAR(32) NOT NULL DEFAULT 'username',
  `code_hash` CHAR(64) NOT NULL,
  `attempts` TINYINT UNSIGNED NOT NULL DEFAULT 0,
  `expires_at` DATETIME NOT NULL,
  `used_at` DATETIME DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_user_purpose` (`user_id`,`purpose`,`created_at`),
  KEY `idx_expires` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `audit_logs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `category` VARCHAR(32) NOT NULL DEFAULT 'system',
  `action` VARCHAR(64) NOT NULL DEFAULT '',
  `user_id` INT UNSIGNED DEFAULT NULL,
  `target_type` VARCHAR(32) NOT NULL DEFAULT '',
  `target_id` BIGINT UNSIGNED DEFAULT NULL,
  `summary` VARCHAR(500) NOT NULL DEFAULT '',
  `ip` VARCHAR(64) NOT NULL DEFAULT '',
  `user_agent` VARCHAR(255) NOT NULL DEFAULT '',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_category` (`category`,`created_at`),
  KEY `idx_created` (`created_at`),
  KEY `idx_user` (`user_id`,`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- 4. 新增设置项（不覆盖已有值）
-- ---------------------------------------------------------------------------

INSERT IGNORE INTO `settings` (`skey`,`svalue`) VALUES
('ai_link_policy','allow'),
('ai_report_prompt','你是 lxlovo 社区的举报初审员。判断举报是否成立：违法信息、色情低俗、暴力血腥、仇恨歧视、骚扰辱骂、诈骗赌博、广告引流、侵权盗版、恶意刷屏、冒充他人、泄露隐私等属于违规；理由含糊、证据不足或正常讨论被误报则判定不成立。只返回严格 JSON：{"valid":true或false,"reason":"不超过120字的中文原因"}'),
('report_ai_enabled','1'),
('profile_verify_username','1'),
('profile_verify_password','1'),
('profile_like_daily_limit','10'),
('punish_mute_days','7'),
('audit_retention_days','180'),
('audit_last_prune','');

-- ---------------------------------------------------------------------------
-- 5. 法律条款内容
-- 仅在 legal_version 落后，或从未标记过版本且内容仍是 1.2.1 旧默认文案时更新，
-- 避免覆盖站点自定义过的条款。
-- ---------------------------------------------------------------------------

SET @legal_ver = IFNULL((SELECT `svalue` FROM `settings` WHERE `skey` = 'legal_version'), '');
SET @legal_rows = (SELECT COUNT(*) FROM `settings` WHERE `skey` = 'privacy_content');
SET @legal_old = (
  SELECT COUNT(*) FROM `settings`
  WHERE `skey` = 'privacy_content' AND `svalue` LIKE '%我们仅收集提供服务所必需的账号信息%'
);
SET @need_legal = IF(@legal_ver <> '', IF(@legal_ver = '1.2.2', 0, 1), IF(@legal_rows = 0, 1, @legal_old));
INSERT INTO `settings` (`skey`,`svalue`) VALUES ('privacy_content','<h2>隐私政策</h2><p>lxlovo 重视你的隐私。本政策说明我们收集哪些信息、如何使用与保存，以及你可以行使的权利。</p><h3>我们收集的信息</h3><ul><li>注册时提供的用户名、邮箱与加密后的密码（不可逆向还原）。</li><li>你主动发布的文章、评论、私信、头像、简介与举报记录。</li><li>为保障安全与体验所需的登录状态、IP 地址、浏览器标识与操作日志。</li></ul><h3>数据存储地点</h3><p>本站数据存储在部署本程序的服务器及其数据库实例中，物理位置由站点运营者所在机房决定，本站不使用境外第三方数据仓库。邮件服务商等必要第三方仅接收完成投递所需的最少信息。</p><h3>保存期限</h3><p>账号信息保存至账号注销；操作日志默认保留 180 天并定期清理；举报与处罚记录在处理完毕后最多保存 2 年，用于复核与申诉。</p><h3>信息如何使用</h3><p>用于身份验证、内容展示、互动通知、违规处理与服务改进。我们不会出售你的个人信息，也不会将其用于与社区无关的广告投放。</p><h3>你的权利</h3><p>你可以修改个人资料、邮箱、用户名与密码，并调整关注、粉丝与收藏的隐私开关；也可以联系管理员申请删除账号与相关内容。</p><h3>未成年人</h3><p>未成年人应在监护人指导下使用本站，并避免公开真实姓名、住址、学校等敏感信息。</p>')
  ON DUPLICATE KEY UPDATE `svalue` = IF(@need_legal = 1, VALUES(`svalue`), `svalue`);
INSERT INTO `settings` (`skey`,`svalue`) VALUES ('terms_content','<h2>用户协议</h2><p>欢迎使用 lxlovo。注册或使用本社区即表示你已阅读并同意本协议与社区规则。</p><h3>禁止内容清单</h3><ul><li>违反法律法规、危害国家安全与社会稳定的内容。</li><li>色情低俗、暴力血腥、恐怖或虐待内容。</li><li>针对民族、种族、宗教、性别、地域、残障的仇恨与歧视言论。</li><li>骚扰、辱骂、人肉搜索、威胁与恶意曝光他人隐私。</li><li>诈骗、赌博、传销、非法集资与虚假中奖信息。</li><li>未经许可的广告、引流、刷单、拉群与批量营销。</li><li>侵犯著作权、商标权、肖像权等他人合法权益的盗版与搬运内容。</li><li>冒充官方、管理员、认证用户或他人身份。</li><li>恶意刷屏、机器灌水、刷赞刷粉等破坏社区秩序的行为。</li><li>传播恶意软件、钓鱼链接、破解工具与账号交易信息。</li><li>泄露他人身份证件、住址、电话、聊天记录等个人信息。</li><li>其他明显违背公序良俗或社区氛围的内容。</li></ul><h3>阶梯式违约后果</h3><ol><li>警告：首次轻微违规，站内提醒并删除违规内容。</li><li>删除内容：违规内容直接删除，可同时发出警告。</li><li>禁言 7 天：多次违规、发布广告引流或恶意刷屏。</li><li>禁言 30 天：严重违规、持续骚扰或屡教不改。</li><li>封禁账号：极端违规、组织性违规或造成重大影响。</li><li>移交：涉嫌违法犯罪的，固定证据并依法移交相关部门。</li></ol><p>管理员与官方认证账号的处罚豁免仅用于避免误伤社区运营账号，不代表其可以违规；如运营账号违规，将由其他管理员从重处理。</p><h3>审核机制公示</h3><p>文章发布后先经 AI 初审，命中风险、包含外部链接或被举报的内容会转人工复核。举报同样先由 AI 判断是否成立，成立的举报进入人工处理队列。链接策略分为允许、人工重点审核与禁止三档，管理员与官方认证账号始终允许携带链接。</p><h3>申诉渠道</h3><p>举报被 AI 初审驳回后，可在「我的举报」提交申诉转人工复核；账号被禁言或封禁后，可在「设置 → 举报与申诉」提交解封申诉，我们会在 7 个工作日内复核并答复。</p><h3>账号与内容</h3><p>请妥善保管账号与密码，因保管不当造成的损失由账号使用者承担。原创内容版权归作者所有，发布即授权本站展示与分发；转载须注明来源。</p><h3>赞助性质披露</h3><p>本站接受赞助以覆盖服务器、域名与运维开销。赞助属于自愿赠与，不构成购买服务、投资、分红或股权，也不影响内容审核标准。赞助者可申请赞助认证标识，该标识仅表示对本站的支持，不代表本站为其言论、产品或服务背书。</p><h3>协议变更</h3><p>协议更新后会在本页公示并更新版本号，继续使用即视为接受更新后的协议。</p>')
  ON DUPLICATE KEY UPDATE `svalue` = IF(@need_legal = 1, VALUES(`svalue`), `svalue`);
INSERT INTO `settings` (`skey`,`svalue`) VALUES ('disclaimer_content','<h2>免责声明</h2><p>lxlovo 是一个开放社区，用户发布的内容仅代表作者个人观点，不代表本站立场，也不构成任何专业建议。</p><p>本站不对用户内容的真实性、完整性、合法性或适用性作出保证。因使用或采信用户内容产生的直接或间接损失，本站不承担责任。</p><h3>第三方链接责任</h3><p>帖子、评论与个人资料中可能包含站外链接，这些链接由用户或第三方提供。本站不对链接指向内容的准确性、可用性、合法性与安全性负责，也不对其中的交易与承诺作任何担保；点击访问或据此交易的风险由你自行判断和承担，因访问第三方链接产生的损失本站不承担责任。</p><h3>服务可用性</h3><p>本站按现状提供服务，可能因维护、网络故障或不可抗力中断，我们会尽力提前公告。</p><h3>赞助与广告披露</h3><p>页面中的赞助标识仅用于披露支持关系，不构成对赞助者产品、服务或言论的推荐与担保。</p><p>如发现侵权、违法或不当内容，请通过帖子与用户主页的举报入口或联系管理员反馈，我们会依规处理。</p>')
  ON DUPLICATE KEY UPDATE `svalue` = IF(@need_legal = 1, VALUES(`svalue`), `svalue`);

INSERT INTO `settings` (`skey`,`svalue`) VALUES ('legal_updated_at', NOW())
  ON DUPLICATE KEY UPDATE `svalue` = IF(@need_legal = 1, VALUES(`svalue`), `svalue`);

INSERT INTO `settings` (`skey`,`svalue`) VALUES ('legal_version', '1.2.2')
  ON DUPLICATE KEY UPDATE `svalue` = '1.2.2';

INSERT IGNORE INTO `app_releases`
(`version_name`,`version_code`,`download_url`,`download_mode`,`is_forced`,`changelog`,`is_enabled`,`published_at`) VALUES
('1.2.2',115,'https://bbs.lxlovo.top/download/lxlovo-1.2.2.apk','auto',0,'1.2.2 体验与社区治理更新。\n\n- App 首页、文章筛选、板块页、发帖页、签到、私信、通知和设置重构\n- 个人资料编辑、邮箱验证码、用户主页点赞、举报与申诉、后台操作日志\n- 内置浏览器扩展菜单、下拉刷新、分享与复制设置\n- 完善隐私、条款与免责声明合规内容',1,NOW());
