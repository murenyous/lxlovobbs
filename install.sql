-- lxlovo 社区 · MySQL 安装文件
-- 适用：MySQL 5.7+ / MySQL 8.0 / MariaDB 10.4+
-- 数据库：bbs_lxlovo_top
-- 默认管理员：admin / lxlovo@2026（登录后请立即修改密码）

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;
USE `bbs_lxlovo_top`;

DROP TABLE IF EXISTS `announcement_views`;
DROP TABLE IF EXISTS `announcements`;
DROP TABLE IF EXISTS `app_releases`;
DROP TABLE IF EXISTS `app_tokens`;
DROP TABLE IF EXISTS `appeals`;
DROP TABLE IF EXISTS `audit_logs`;
DROP TABLE IF EXISTS `board_moderators`;
DROP TABLE IF EXISTS `boards`;
DROP TABLE IF EXISTS `carousels`;
DROP TABLE IF EXISTS `certifications`;
DROP TABLE IF EXISTS `checkin_rewards`;
DROP TABLE IF EXISTS `checkins`;
DROP TABLE IF EXISTS `comment_likes`;
DROP TABLE IF EXISTS `comments`;
DROP TABLE IF EXISTS `email_codes`;
DROP TABLE IF EXISTS `friend_links`;
DROP TABLE IF EXISTS `levels`;
DROP TABLE IF EXISTS `market_orders`;
DROP TABLE IF EXISTS `market_products`;
DROP TABLE IF EXISTS `market_reports`;
DROP TABLE IF EXISTS `membership_prices`;
DROP TABLE IF EXISTS `membership_tiers`;
DROP TABLE IF EXISTS `messages`;
DROP TABLE IF EXISTS `nav_links`;
DROP TABLE IF EXISTS `notifications`;
DROP TABLE IF EXISTS `post_favorites`;
DROP TABLE IF EXISTS `post_likes`;
DROP TABLE IF EXISTS `post_rewards`;
DROP TABLE IF EXISTS `posts`;
DROP TABLE IF EXISTS `profile_likes`;
DROP TABLE IF EXISTS `reports`;
DROP TABLE IF EXISTS `settings`;
DROP TABLE IF EXISTS `user_certifications`;
DROP TABLE IF EXISTS `user_follows`;
DROP TABLE IF EXISTS `users`;
DROP TABLE IF EXISTS `verify_applications`;

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*M!100616 SET @OLD_NOTE_VERBOSITY=@@NOTE_VERBOSITY, NOTE_VERBOSITY=0 */;
DROP TABLE IF EXISTS `announcement_views`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `announcement_views` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `announcement_id` int(10) unsigned NOT NULL,
  `user_id` int(10) unsigned NOT NULL,
  `last_seen_date` date NOT NULL,
  `seen_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_ann_user` (`announcement_id`,`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `announcements`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `announcements` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(120) NOT NULL,
  `content` text NOT NULL,
  `display_mode` enum('every','daily','once') NOT NULL DEFAULT 'daily',
  `enabled` tinyint(1) NOT NULL DEFAULT 1,
  `sort` int(11) NOT NULL DEFAULT 0,
  `starts_at` datetime DEFAULT NULL,
  `ends_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_active` (`enabled`,`sort`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `app_releases`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `app_releases` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `version_name` varchar(40) NOT NULL,
  `version_code` int(10) unsigned NOT NULL,
  `download_url` varchar(1000) NOT NULL DEFAULT '',
  `download_mode` enum('auto','direct','page') NOT NULL DEFAULT 'auto',
  `is_forced` tinyint(1) NOT NULL DEFAULT 0,
  `changelog` text DEFAULT NULL,
  `is_enabled` tinyint(1) NOT NULL DEFAULT 1,
  `published_at` datetime NOT NULL DEFAULT current_timestamp(),
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_version_code` (`version_code`),
  KEY `idx_enabled_code` (`is_enabled`,`version_code`)
) ENGINE=InnoDB AUTO_INCREMENT=21 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `app_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `app_tokens` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL,
  `token_hash` char(64) NOT NULL,
  `device_name` varchar(120) NOT NULL DEFAULT '',
  `last_used_at` datetime DEFAULT NULL,
  `expires_at` datetime NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_token_hash` (`token_hash`),
  KEY `idx_user` (`user_id`),
  KEY `idx_expires` (`expires_at`)
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `appeals`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `appeals` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL,
  `reason` text DEFAULT NULL,
  `status` enum('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `handled_by` int(10) unsigned DEFAULT NULL,
  `handled_at` datetime DEFAULT NULL,
  `note` varchar(500) NOT NULL DEFAULT '',
  PRIMARY KEY (`id`),
  KEY `idx_status` (`status`,`created_at`),
  KEY `idx_user` (`user_id`,`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `audit_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `audit_logs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `category` varchar(32) NOT NULL DEFAULT 'system',
  `action` varchar(64) NOT NULL DEFAULT '',
  `user_id` int(10) unsigned DEFAULT NULL,
  `target_type` varchar(32) NOT NULL DEFAULT '',
  `target_id` bigint(20) unsigned DEFAULT NULL,
  `summary` varchar(500) NOT NULL DEFAULT '',
  `ip` varchar(64) NOT NULL DEFAULT '',
  `user_agent` varchar(255) NOT NULL DEFAULT '',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_category` (`category`,`created_at`),
  KEY `idx_created` (`created_at`),
  KEY `idx_user` (`user_id`,`created_at`)
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `board_moderators`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `board_moderators` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `board_id` int(10) unsigned NOT NULL,
  `user_id` int(10) unsigned NOT NULL,
  `role` enum('owner','coowner') NOT NULL DEFAULT 'owner',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_board_user` (`board_id`,`user_id`),
  KEY `idx_user` (`user_id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `boards`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `boards` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(40) NOT NULL,
  `slug` varchar(60) NOT NULL,
  `description` varchar(255) NOT NULL DEFAULT '',
  `icon` varchar(40) NOT NULL DEFAULT 'board',
  `color` varchar(20) NOT NULL DEFAULT '#6750A4',
  `sort` int(11) NOT NULL DEFAULT 0,
  `status` enum('active','hidden') NOT NULL DEFAULT 'active',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_slug` (`slug`),
  KEY `idx_sort` (`sort`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `carousels`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `carousels` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(100) NOT NULL,
  `subtitle` varchar(200) NOT NULL DEFAULT '',
  `image` varchar(500) NOT NULL,
  `link` varchar(500) NOT NULL DEFAULT '',
  `sort` int(11) NOT NULL DEFAULT 0,
  `enabled` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_sort` (`sort`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `certifications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `certifications` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(40) NOT NULL,
  `name` varchar(40) NOT NULL,
  `type` enum('official','user','sponsor') NOT NULL DEFAULT 'official',
  `color` varchar(20) NOT NULL DEFAULT '#1A73E8',
  `description` varchar(255) NOT NULL DEFAULT '',
  `conditions` text DEFAULT NULL,
  `enabled` tinyint(1) NOT NULL DEFAULT 1,
  `sort` int(11) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_code` (`code`),
  KEY `idx_type` (`type`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `checkin_rewards`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `checkin_rewards` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `streak_days` int(10) unsigned NOT NULL,
  `exp` int(10) unsigned NOT NULL DEFAULT 0,
  `coins` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_streak` (`streak_days`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `checkins`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `checkins` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL,
  `checkin_date` date NOT NULL,
  `streak` int(10) unsigned NOT NULL DEFAULT 1,
  `exp` int(10) unsigned NOT NULL DEFAULT 0,
  `coins` int(10) unsigned NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_user_date` (`user_id`,`checkin_date`),
  KEY `idx_date` (`checkin_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `comment_likes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `comment_likes` (
  `comment_id` bigint(20) unsigned NOT NULL,
  `user_id` int(10) unsigned NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`comment_id`,`user_id`),
  KEY `idx_user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `comments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `comments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `post_id` bigint(20) unsigned NOT NULL,
  `user_id` int(10) unsigned NOT NULL,
  `parent_id` bigint(20) unsigned DEFAULT NULL,
  `reply_to_user_id` int(10) unsigned DEFAULT NULL,
  `content` text NOT NULL,
  `is_pinned` tinyint(1) NOT NULL DEFAULT 0,
  `likes_count` int(10) unsigned NOT NULL DEFAULT 0,
  `status` enum('published','deleted') NOT NULL DEFAULT 'published',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_post` (`post_id`,`status`,`created_at`),
  KEY `idx_parent` (`parent_id`),
  KEY `idx_user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `email_codes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `email_codes` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL,
  `email` varchar(190) NOT NULL DEFAULT '',
  `purpose` varchar(32) NOT NULL DEFAULT 'username',
  `code_hash` char(64) NOT NULL,
  `attempts` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `expires_at` datetime NOT NULL,
  `used_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_user_purpose` (`user_id`,`purpose`,`created_at`),
  KEY `idx_expires` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `friend_links`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `friend_links` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(60) NOT NULL,
  `url` varchar(500) NOT NULL,
  `description` varchar(255) NOT NULL DEFAULT '',
  `logo` varchar(500) NOT NULL DEFAULT '',
  `tag` varchar(30) NOT NULL DEFAULT '',
  `sort` int(11) NOT NULL DEFAULT 0,
  `enabled` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `levels`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `levels` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `level` tinyint(3) unsigned NOT NULL,
  `name` varchar(40) NOT NULL,
  `min_exp` int(10) unsigned NOT NULL DEFAULT 0,
  `max_exp` int(10) unsigned DEFAULT NULL,
  `color` varchar(20) NOT NULL DEFAULT '#6750A4',
  `sort` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_level` (`level`)
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `market_orders`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `market_orders` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `product_id` bigint(20) unsigned NOT NULL,
  `buyer_id` int(10) unsigned NOT NULL,
  `seller_id` int(10) unsigned NOT NULL DEFAULT 0,
  `quantity` int(10) unsigned NOT NULL DEFAULT 1,
  `unit_price` int(10) unsigned NOT NULL DEFAULT 0,
  `total` int(10) unsigned NOT NULL DEFAULT 0,
  `buyer_name` varchar(80) NOT NULL DEFAULT '',
  `buyer_phone` varchar(40) NOT NULL DEFAULT '',
  `buyer_address` varchar(255) NOT NULL DEFAULT '',
  `note` varchar(255) NOT NULL DEFAULT '',
  `status` enum('pending','shipped','completed','cancelled') NOT NULL DEFAULT 'pending',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_buyer` (`buyer_id`,`created_at`),
  KEY `idx_seller` (`seller_id`,`created_at`),
  KEY `idx_product` (`product_id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `market_products`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `market_products` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `seller_id` int(10) unsigned NOT NULL DEFAULT 0,
  `official` tinyint(1) NOT NULL DEFAULT 0,
  `title` varchar(120) NOT NULL,
  `description` text DEFAULT NULL,
  `price` int(10) unsigned NOT NULL DEFAULT 0,
  `stock` int(10) unsigned NOT NULL DEFAULT 1,
  `image` varchar(255) NOT NULL DEFAULT '',
  `requires_name` tinyint(1) NOT NULL DEFAULT 0,
  `requires_phone` tinyint(1) NOT NULL DEFAULT 0,
  `requires_address` tinyint(1) NOT NULL DEFAULT 0,
  `ai_status` enum('pending','approved','rejected','error') NOT NULL DEFAULT 'pending',
  `ai_reason` varchar(500) NOT NULL DEFAULT '',
  `status` enum('pending','active','rejected','removed','soldout') NOT NULL DEFAULT 'pending',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_status` (`status`,`official`,`created_at`),
  KEY `idx_seller` (`seller_id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `market_reports`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `market_reports` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `product_id` bigint(20) unsigned NOT NULL,
  `reporter_id` int(10) unsigned NOT NULL,
  `reason` varchar(500) NOT NULL DEFAULT '',
  `status` enum('pending','resolved','rejected') NOT NULL DEFAULT 'pending',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_product` (`product_id`),
  KEY `idx_status` (`status`,`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `membership_prices`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `membership_prices` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `tier_code` varchar(40) NOT NULL,
  `days` int(10) unsigned NOT NULL DEFAULT 0,
  `price` int(10) unsigned NOT NULL DEFAULT 0,
  `label` varchar(40) NOT NULL DEFAULT '',
  `sort` int(11) NOT NULL DEFAULT 0,
  `enabled` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  KEY `idx_tier` (`tier_code`,`sort`)
) ENGINE=InnoDB AUTO_INCREMENT=19 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `membership_tiers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `membership_tiers` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(40) NOT NULL,
  `name` varchar(40) NOT NULL,
  `badge_color` varchar(20) NOT NULL DEFAULT '#C62828',
  `name_color` varchar(20) NOT NULL DEFAULT '#C62828',
  `multiplier` int(10) unsigned NOT NULL DEFAULT 2,
  `sort` int(11) NOT NULL DEFAULT 0,
  `enabled` tinyint(1) NOT NULL DEFAULT 1,
  `rank` int(11) NOT NULL DEFAULT 10,
  `purchasable` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_code` (`code`)
) ENGINE=InnoDB AUTO_INCREMENT=121 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `messages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `messages` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `sender_id` int(10) unsigned NOT NULL,
  `receiver_id` int(10) unsigned NOT NULL,
  `content` text NOT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_receiver` (`receiver_id`,`is_read`,`created_at`),
  KEY `idx_sender` (`sender_id`,`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `nav_links`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `nav_links` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `label` varchar(30) NOT NULL,
  `url` varchar(500) NOT NULL,
  `icon` varchar(40) NOT NULL DEFAULT 'link',
  `sort` int(11) NOT NULL DEFAULT 0,
  `enabled` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `notifications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `notifications` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL,
  `actor_id` int(10) unsigned DEFAULT NULL,
  `type` varchar(32) NOT NULL DEFAULT 'system',
  `title` varchar(120) NOT NULL DEFAULT '',
  `content` text DEFAULT NULL,
  `message` varchar(500) NOT NULL,
  `link` varchar(500) NOT NULL DEFAULT '',
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `email_sent` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_user_read` (`user_id`,`is_read`,`created_at`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `post_favorites`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `post_favorites` (
  `post_id` bigint(20) unsigned NOT NULL,
  `user_id` int(10) unsigned NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`post_id`,`user_id`),
  KEY `idx_user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `post_likes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `post_likes` (
  `post_id` bigint(20) unsigned NOT NULL,
  `user_id` int(10) unsigned NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`post_id`,`user_id`),
  KEY `idx_user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `post_rewards`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `post_rewards` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `post_id` bigint(20) unsigned NOT NULL,
  `user_id` int(10) unsigned NOT NULL,
  `amount` int(10) unsigned NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_post` (`post_id`),
  KEY `idx_user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `posts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `posts` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `board_id` int(10) unsigned NOT NULL,
  `user_id` int(10) unsigned NOT NULL,
  `title` varchar(120) NOT NULL,
  `content` longtext NOT NULL,
  `content_text` longtext NOT NULL,
  `cover` varchar(500) NOT NULL DEFAULT '',
  `status` enum('published','draft','deleted') NOT NULL DEFAULT 'published',
  `is_pinned` tinyint(1) NOT NULL DEFAULT 0,
  `is_featured` tinyint(1) NOT NULL DEFAULT 0,
  `featured_by` int(10) unsigned DEFAULT NULL,
  `views` int(10) unsigned NOT NULL DEFAULT 0,
  `likes_count` int(10) unsigned NOT NULL DEFAULT 0,
  `favorites_count` int(10) unsigned NOT NULL DEFAULT 0,
  `comments_count` int(10) unsigned NOT NULL DEFAULT 0,
  `rewards_coins` int(10) unsigned NOT NULL DEFAULT 0,
  `ai_status` varchar(16) NOT NULL DEFAULT 'none',
  `ai_reason` varchar(500) NOT NULL DEFAULT '',
  `ai_model` varchar(80) NOT NULL DEFAULT '',
  `ai_reviewed_at` datetime DEFAULT NULL,
  `needs_manual_review` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_board` (`board_id`,`status`),
  KEY `idx_user` (`user_id`),
  KEY `idx_created` (`created_at`),
  KEY `idx_pinned` (`is_pinned`,`created_at`),
  KEY `idx_featured` (`is_featured`,`created_at`),
  FULLTEXT KEY `ft_search` (`title`,`content_text`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `profile_likes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `profile_likes` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL,
  `target_user_id` int(10) unsigned NOT NULL,
  `like_date` date NOT NULL,
  `likes_count` int(10) unsigned NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_like_day` (`user_id`,`target_user_id`,`like_date`),
  KEY `idx_target` (`target_user_id`,`like_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `reports`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `reports` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `reporter_id` int(10) unsigned NOT NULL,
  `type` enum('post','user') NOT NULL DEFAULT 'post',
  `target_id` bigint(20) unsigned NOT NULL,
  `reason` text DEFAULT NULL,
  `contact` varchar(190) NOT NULL DEFAULT '',
  `ai_status` enum('pending','approved','rejected','error') NOT NULL DEFAULT 'pending',
  `ai_reason` varchar(500) NOT NULL DEFAULT '',
  `status` enum('pending','ai_rejected','human_pending','resolved','rejected') NOT NULL DEFAULT 'pending',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `reviewed_by` int(10) unsigned DEFAULT NULL,
  `reviewed_at` datetime DEFAULT NULL,
  `resolution` varchar(500) NOT NULL DEFAULT '',
  `appeal_reason` varchar(500) NOT NULL DEFAULT '',
  `appealed_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_status` (`status`,`created_at`),
  KEY `idx_target` (`type`,`target_id`),
  KEY `idx_reporter` (`reporter_id`,`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `settings` (
  `skey` varchar(80) NOT NULL,
  `svalue` longtext DEFAULT NULL,
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`skey`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `user_certifications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `user_certifications` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL,
  `cert_id` int(10) unsigned NOT NULL,
  `granted_by` int(10) unsigned DEFAULT NULL,
  `granted_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_user_cert` (`user_id`,`cert_id`),
  KEY `idx_cert` (`cert_id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `user_follows`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `user_follows` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `follower_id` int(10) unsigned NOT NULL,
  `following_id` int(10) unsigned NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_follow` (`follower_id`,`following_id`),
  KEY `idx_following` (`following_id`,`created_at`),
  KEY `idx_follower` (`follower_id`,`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `username` varchar(32) NOT NULL,
  `email` varchar(190) DEFAULT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('user','admin') NOT NULL DEFAULT 'user',
  `status` enum('active','banned') NOT NULL DEFAULT 'active',
  `avatar` varchar(255) NOT NULL DEFAULT '',
  `bio` varchar(500) NOT NULL DEFAULT '',
  `exp` int(10) unsigned NOT NULL DEFAULT 0,
  `coins` int(10) unsigned NOT NULL DEFAULT 0,
  `level` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `checkin_streak` int(10) unsigned NOT NULL DEFAULT 0,
  `last_checkin_date` date DEFAULT NULL,
  `email_verified_at` datetime DEFAULT NULL,
  `email_verify_token` char(64) DEFAULT NULL,
  `email_verify_expires` datetime DEFAULT NULL,
  `reset_token` char(64) DEFAULT NULL,
  `reset_expires` datetime DEFAULT NULL,
  `show_official_badge` tinyint(1) NOT NULL DEFAULT 1,
  `notify_comment` tinyint(1) NOT NULL DEFAULT 1,
  `notify_mention` tinyint(1) NOT NULL DEFAULT 1,
  `notify_message` tinyint(1) NOT NULL DEFAULT 1,
  `notify_system` tinyint(1) NOT NULL DEFAULT 1,
  `notify_email` tinyint(1) NOT NULL DEFAULT 1,
  `show_following` tinyint(1) NOT NULL DEFAULT 1,
  `show_followers` tinyint(1) NOT NULL DEFAULT 1,
  `show_favorites` tinyint(1) NOT NULL DEFAULT 1,
  `muted_until` datetime DEFAULT NULL,
  `banned_reason` varchar(500) NOT NULL DEFAULT '',
  `vip_type` varchar(40) NOT NULL DEFAULT 'none',
  `vip_expires_at` datetime DEFAULT NULL,
  `vip_started_at` datetime DEFAULT NULL,
  `app_version` varchar(32) NOT NULL DEFAULT '',
  `app_version_code` int(10) unsigned NOT NULL DEFAULT 0,
  `app_last_seen` datetime DEFAULT NULL,
  `last_active_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `invite_code` varchar(16) NOT NULL DEFAULT '',
  `invited_by` int(10) unsigned NOT NULL DEFAULT 0,
  `display_cert_id` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_username` (`username`),
  UNIQUE KEY `uniq_email` (`email`),
  KEY `idx_level` (`level`),
  KEY `idx_active` (`last_active_at`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `verify_applications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `verify_applications` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL,
  `type` enum('user','sponsor') NOT NULL,
  `reason` text DEFAULT NULL,
  `proof` varchar(500) NOT NULL DEFAULT '',
  `status` enum('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `admin_note` varchar(500) NOT NULL DEFAULT '',
  `reviewed_by` int(10) unsigned DEFAULT NULL,
  `reviewed_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_user` (`user_id`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*M!100616 SET NOTE_VERBOSITY=@OLD_NOTE_VERBOSITY */;




CREATE TABLE IF NOT EXISTS `message_remarks` (
  `user_id` INT UNSIGNED NOT NULL,
  `target_id` INT UNSIGNED NOT NULL,
  `remark` VARCHAR(60) NOT NULL DEFAULT '',
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`user_id`,`target_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `message_reports` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `reporter_id` INT UNSIGNED NOT NULL,
  `target_id` INT UNSIGNED NOT NULL,
  `message_ids` TEXT,
  `reason` VARCHAR(1000) NOT NULL DEFAULT '',
  `ai_status` ENUM('pending','approved','rejected','error') NOT NULL DEFAULT 'pending',
  `ai_reason` VARCHAR(500) NOT NULL DEFAULT '',
  `status` ENUM('pending','human_pending','resolved','rejected') NOT NULL DEFAULT 'human_pending',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `reviewed_by` INT UNSIGNED DEFAULT NULL,
  `reviewed_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_status` (`status`,`created_at`),
  KEY `idx_target` (`target_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


/*M!999999\- enable the sandbox mode */ 

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*M!100616 SET @OLD_NOTE_VERBOSITY=@@NOTE_VERBOSITY, NOTE_VERBOSITY=0 */;

/*!40000 ALTER TABLE `levels` DISABLE KEYS */;
INSERT INTO `levels` (`id`, `level`, `name`, `min_exp`, `max_exp`, `color`, `sort`) VALUES (1,0,'初来乍到',0,0,'#79747E',0);
INSERT INTO `levels` (`id`, `level`, `name`, `min_exp`, `max_exp`, `color`, `sort`) VALUES (2,1,'新星',1,10,'#4F5BD5',1);
INSERT INTO `levels` (`id`, `level`, `name`, `min_exp`, `max_exp`, `color`, `sort`) VALUES (3,2,'探索者',11,30,'#386A20',2);
INSERT INTO `levels` (`id`, `level`, `name`, `min_exp`, `max_exp`, `color`, `sort`) VALUES (4,3,'活跃分子',31,50,'#006A6A',3);
INSERT INTO `levels` (`id`, `level`, `name`, `min_exp`, `max_exp`, `color`, `sort`) VALUES (5,4,'常驻居民',51,100,'#7D5260',4);
INSERT INTO `levels` (`id`, `level`, `name`, `min_exp`, `max_exp`, `color`, `sort`) VALUES (6,5,'社区骨干',101,200,'#8A5100',5);
INSERT INTO `levels` (`id`, `level`, `name`, `min_exp`, `max_exp`, `color`, `sort`) VALUES (7,6,'资深玩家',201,500,'#6750A4',6);
INSERT INTO `levels` (`id`, `level`, `name`, `min_exp`, `max_exp`, `color`, `sort`) VALUES (8,7,'意见领袖',501,1000,'#0061A4',7);
INSERT INTO `levels` (`id`, `level`, `name`, `min_exp`, `max_exp`, `color`, `sort`) VALUES (9,8,'荣誉会员',1001,2000,'#B3261E',8);
INSERT INTO `levels` (`id`, `level`, `name`, `min_exp`, `max_exp`, `color`, `sort`) VALUES (10,9,'传奇先锋',2001,5000,'#7A5900',9);
INSERT INTO `levels` (`id`, `level`, `name`, `min_exp`, `max_exp`, `color`, `sort`) VALUES (11,10,'社区之光',5001,10000,'#4A5BD8',10);
INSERT INTO `levels` (`id`, `level`, `name`, `min_exp`, `max_exp`, `color`, `sort`) VALUES (12,11,'殿堂成员',10001,50000,'#8B3A62',11);
INSERT INTO `levels` (`id`, `level`, `name`, `min_exp`, `max_exp`, `color`, `sort`) VALUES (13,12,'永恒传说',50000,NULL,'#3F2B96',12);
/*!40000 ALTER TABLE `levels` ENABLE KEYS */;

/*!40000 ALTER TABLE `certifications` DISABLE KEYS */;
INSERT INTO `certifications` (`id`, `code`, `name`, `type`, `color`, `description`, `conditions`, `enabled`, `sort`, `created_at`) VALUES (1,'official','官方认证','official','#1A73E8','由 lxlovo 官方授予的认证身份','仅可由后台授予',1,10,'2026-10-25 23:06:45');
INSERT INTO `certifications` (`id`, `code`, `name`, `type`, `color`, `description`, `conditions`, `enabled`, `sort`, `created_at`) VALUES (2,'user','用户认证','user','#F9AB00','社区认可的优秀创作者','等级达到 Lv.2，并在社区保持良好表现',1,20,'2026-10-25 23:06:45');
INSERT INTO `certifications` (`id`, `code`, `name`, `type`, `color`, `description`, `conditions`, `enabled`, `sort`, `created_at`) VALUES (3,'sponsor','赞助认证','sponsor','#D93025','支持 lxlovo 持续运营的赞助者','完成赞助并联系管理员登记账号 ID',1,30,'2026-10-25 23:06:45');
INSERT INTO `certifications` (`id`, `code`, `name`, `type`, `color`, `description`, `conditions`, `enabled`, `sort`, `created_at`) VALUES (4,'beta','内测用户','user','#7C4DFF','满足邮箱验证、头像和等级条件后自动获得的内测认证',NULL,1,0,'2026-10-30 19:44:00');
/*!40000 ALTER TABLE `certifications` ENABLE KEYS */;

/*!40000 ALTER TABLE `boards` DISABLE KEYS */;
INSERT INTO `boards` (`id`, `name`, `slug`, `description`, `icon`, `color`, `sort`, `status`, `created_at`) VALUES (1,'综合讨论','general','什么都可以聊，保持友善与好奇。','forum','#4F5BD5',10,'active','2026-10-25 23:06:45');
INSERT INTO `boards` (`id`, `name`, `slug`, `description`, `icon`, `color`, `sort`, `status`, `created_at`) VALUES (2,'技术分享','tech','代码、产品、设计与一切硬核知识。','code','#006A6A',20,'active','2026-10-25 23:06:45');
INSERT INTO `boards` (`id`, `name`, `slug`, `description`, `icon`, `color`, `sort`, `status`, `created_at`) VALUES (3,'生活日常','life','记录生活里细碎而明亮的部分。','coffee','#8A5100',30,'active','2026-10-25 23:06:45');
INSERT INTO `boards` (`id`, `name`, `slug`, `description`, `icon`, `color`, `sort`, `status`, `created_at`) VALUES (4,'站务公告','notice','lxlovo 的公告、规则与更新日志。','campaign','#B3261E',40,'active','2026-10-25 23:06:45');
/*!40000 ALTER TABLE `boards` ENABLE KEYS */;

/*!40000 ALTER TABLE `settings` DISABLE KEYS */;
INSERT INTO `settings` (`skey`, `svalue`, `updated_at`) VALUES ('about_content','<h2>关于 lxlovo</h2><p>lxlovo 是一个开放、自由、原创的中文社区。</p><p>我们希望这里能容纳技术、生活、灵感与认真而友善的交流。论坛程序本身完全开源免费，未来也会提供同样免费的 Android 客户端。</p><h3>我们的原则</h3><ul><li>尊重每一个人，也尊重不同的声音。</li><li>鼓励原创，注明引用。</li><li>保持好奇，允许犯错。</li></ul><p>感谢你来到这里。</p>','2026-10-25 23:06:45');
INSERT INTO `settings` (`skey`, `svalue`, `updated_at`) VALUES ('about_updated_at','2026-10-25 23:06:45','2026-10-25 23:06:45');
INSERT INTO `settings` (`skey`, `svalue`, `updated_at`) VALUES ('ai_api_key','','2026-10-25 23:06:45');
INSERT INTO `settings` (`skey`, `svalue`, `updated_at`) VALUES ('ai_api_url','https://api.deepseek.com/chat/completions','2026-10-25 23:06:45');
INSERT INTO `settings` (`skey`, `svalue`, `updated_at`) VALUES ('ai_auto_post_enabled','0','2026-10-25 23:06:45');
INSERT INTO `settings` (`skey`, `svalue`, `updated_at`) VALUES ('ai_comment_enabled','0','2026-10-25 23:06:45');
INSERT INTO `settings` (`skey`, `svalue`, `updated_at`) VALUES ('ai_comment_max_chars','120','2026-10-25 23:06:45');
INSERT INTO `settings` (`skey`, `svalue`, `updated_at`) VALUES ('ai_comment_prompt','你是 lxlovo 社区里友善、自然的 AI 助手。阅读文章和当前评论，写一句简短、有信息量、尊重他人的中文回复。不要使用 Markdown，不要输出引号或解释，不要声称自己拥有真实情感。','2026-10-25 23:06:45');
INSERT INTO `settings` (`skey`, `svalue`, `updated_at`) VALUES ('ai_enabled','0','2026-10-25 23:06:45');
INSERT INTO `settings` (`skey`, `svalue`, `updated_at`) VALUES ('ai_last_auto_post','','2026-10-25 23:06:45');
INSERT INTO `settings` (`skey`, `svalue`, `updated_at`) VALUES ('ai_link_policy','allow','2026-10-25 23:06:45');
INSERT INTO `settings` (`skey`, `svalue`, `updated_at`) VALUES ('ai_model','deepseek-chat','2026-10-25 23:06:45');
INSERT INTO `settings` (`skey`, `svalue`, `updated_at`) VALUES ('ai_post_board_id','0','2026-10-25 23:06:45');
INSERT INTO `settings` (`skey`, `svalue`, `updated_at`) VALUES ('ai_post_interval','3600','2026-10-25 23:06:45');
INSERT INTO `settings` (`skey`, `svalue`, `updated_at`) VALUES ('ai_post_max_chars','50','2026-10-25 23:06:45');
INSERT INTO `settings` (`skey`, `svalue`, `updated_at`) VALUES ('ai_post_prompt','你是 lxlovo 社区里友善、自然的 AI 成员。写一条简短、有内容、适合社区讨论的中文帖子。不要提及自己是 AI，不要广告、政治、色情、暴力或引战。只返回严格 JSON：{\"title\":\"不超过20字的标题\",\"content\":\"不超过50字的正文\"}。','2026-10-25 23:06:45');
INSERT INTO `settings` (`skey`, `svalue`, `updated_at`) VALUES ('ai_prompt','你是 lxlovo 社区的内容审核员。判断文章是否适合公开发布。拒绝违法、色情、暴力、仇恨、骚扰、诈骗、广告引流、侵权、恶意攻击和明显无意义灌水；正常技术、生活、问答和观点讨论应通过。只返回严格 JSON，不要 Markdown，不要额外解释：{\"approved\":true或false,\"reason\":\"不超过120字的中文原因\"}','2026-10-25 23:06:45');
INSERT INTO `settings` (`skey`, `svalue`, `updated_at`) VALUES ('ai_report_prompt','你是 lxlovo 社区的举报初审员。判断举报是否成立：违法信息、色情低俗、暴力血腥、仇恨歧视、骚扰辱骂、诈骗赌博、广告引流、侵权盗版、恶意刷屏、冒充他人、泄露隐私等属于违规；理由含糊、证据不足或正常讨论被误报则判定不成立。只返回严格 JSON：{\"valid\":true或false,\"reason\":\"不超过120字的中文原因\"}','2026-10-25 23:06:45');
INSERT INTO `settings` (`skey`, `svalue`, `updated_at`) VALUES ('ai_timeout','15','2026-10-25 23:06:45');
INSERT INTO `settings` (`skey`, `svalue`, `updated_at`) VALUES ('ai_user_avatar','assets/img/ai-avatar.svg','2026-10-25 23:06:45');
INSERT INTO `settings` (`skey`, `svalue`, `updated_at`) VALUES ('ai_user_bio','社区 AI 助手，负责文章审核与日常互动。','2026-10-25 23:06:45');
INSERT INTO `settings` (`skey`, `svalue`, `updated_at`) VALUES ('ai_user_name','异小芊','2026-10-25 23:06:45');
INSERT INTO `settings` (`skey`, `svalue`, `updated_at`) VALUES ('announcement_enabled','1','2026-10-25 23:06:45');
INSERT INTO `settings` (`skey`, `svalue`, `updated_at`) VALUES ('app_inapp_browser_default','1','2026-10-25 23:06:45');
INSERT INTO `settings` (`skey`, `svalue`, `updated_at`) VALUES ('audit_last_prune','','2026-10-25 23:06:45');
INSERT INTO `settings` (`skey`, `svalue`, `updated_at`) VALUES ('audit_retention_days','180','2026-10-25 23:06:45');
INSERT INTO `settings` (`skey`, `svalue`, `updated_at`) VALUES ('avatar_max_kb','300','2026-10-25 23:06:45');
INSERT INTO `settings` (`skey`, `svalue`, `updated_at`) VALUES ('avatar_max_width','512','2026-10-25 23:06:45');
INSERT INTO `settings` (`skey`, `svalue`, `updated_at`) VALUES ('carousel_max_kb','500','2026-10-25 23:06:45');
INSERT INTO `settings` (`skey`, `svalue`, `updated_at`) VALUES ('checkin_enabled','1','2026-10-25 23:06:45');
INSERT INTO `settings` (`skey`, `svalue`, `updated_at`) VALUES ('disclaimer_content','<h2>免责声明</h2><p>lxlovo 是一个开放社区，用户发布的内容仅代表作者个人观点，不代表本站立场，也不构成任何专业建议。</p><p>本站不对用户内容的真实性、完整性、合法性或适用性作出保证。因使用或采信用户内容产生的直接或间接损失，本站不承担责任。</p><h3>第三方链接责任</h3><p>帖子、评论与个人资料中可能包含站外链接，这些链接由用户或第三方提供。本站不对链接指向内容的准确性、可用性、合法性与安全性负责，也不对其中的交易与承诺作任何担保；点击访问或据此交易的风险由你自行判断和承担，因访问第三方链接产生的损失本站不承担责任。</p><h3>服务可用性</h3><p>本站按现状提供服务，可能因维护、网络故障或不可抗力中断，我们会尽力提前公告。</p><h3>赞助与广告披露</h3><p>页面中的赞助标识仅用于披露支持关系，不构成对赞助者产品、服务或言论的推荐与担保。</p><p>如发现侵权、违法或不当内容，请通过帖子与用户主页的举报入口或联系管理员反馈，我们会依规处理。</p>','2026-10-25 23:06:45');
INSERT INTO `settings` (`skey`, `svalue`, `updated_at`) VALUES ('email_notify_enabled','1','2026-10-25 23:06:45');
INSERT INTO `settings` (`skey`, `svalue`, `updated_at`) VALUES ('email_verify_required','0','2026-10-25 23:06:45');
INSERT INTO `settings` (`skey`, `svalue`, `updated_at`) VALUES ('filing_info','','2026-10-25 23:06:45');
INSERT INTO `settings` (`skey`, `svalue`, `updated_at`) VALUES ('footer_extra','','2026-10-25 23:06:45');
INSERT INTO `settings` (`skey`, `svalue`, `updated_at`) VALUES ('legal_updated_at','2026-10-25 23:06:45','2026-10-25 23:06:45');
INSERT INTO `settings` (`skey`, `svalue`, `updated_at`) VALUES ('legal_version','1.2.2','2026-10-25 23:06:45');
INSERT INTO `settings` (`skey`, `svalue`, `updated_at`) VALUES ('official_badge_enabled','1','2026-10-25 23:06:45');
INSERT INTO `settings` (`skey`, `svalue`, `updated_at`) VALUES ('official_card_enabled','1','2026-10-25 23:06:45');
INSERT INTO `settings` (`skey`, `svalue`, `updated_at`) VALUES ('online_minutes','15','2026-10-25 23:06:45');
INSERT INTO `settings` (`skey`, `svalue`, `updated_at`) VALUES ('privacy_content','<h2>隐私政策</h2><p>lxlovo 重视你的隐私。本政策说明我们收集哪些信息、如何使用与保存，以及你可以行使的权利。</p><h3>我们收集的信息</h3><ul><li>注册时提供的用户名、邮箱与加密后的密码（不可逆向还原）。</li><li>你主动发布的文章、评论、私信、头像、简介与举报记录。</li><li>为保障安全与体验所需的登录状态、IP 地址、浏览器标识与操作日志。</li></ul><h3>数据存储地点</h3><p>本站数据存储在部署本程序的服务器及其数据库实例中，物理位置由站点运营者所在机房决定，本站不使用境外第三方数据仓库。邮件服务商等必要第三方仅接收完成投递所需的最少信息。</p><h3>保存期限</h3><p>账号信息保存至账号注销；操作日志默认保留 180 天并定期清理；举报与处罚记录在处理完毕后最多保存 2 年，用于复核与申诉。</p><h3>信息如何使用</h3><p>用于身份验证、内容展示、互动通知、违规处理与服务改进。我们不会出售你的个人信息，也不会将其用于与社区无关的广告投放。</p><h3>你的权利</h3><p>你可以修改个人资料、邮箱、用户名与密码，并调整关注、粉丝与收藏的隐私开关；也可以联系管理员申请删除账号与相关内容。</p><h3>未成年人</h3><p>未成年人应在监护人指导下使用本站，并避免公开真实姓名、住址、学校等敏感信息。</p>','2026-10-25 23:06:45');
INSERT INTO `settings` (`skey`, `svalue`, `updated_at`) VALUES ('profile_like_daily_limit','10','2026-10-25 23:06:45');
INSERT INTO `settings` (`skey`, `svalue`, `updated_at`) VALUES ('profile_verify_password','1','2026-10-25 23:06:45');
INSERT INTO `settings` (`skey`, `svalue`, `updated_at`) VALUES ('profile_verify_username','1','2026-10-25 23:06:45');
INSERT INTO `settings` (`skey`, `svalue`, `updated_at`) VALUES ('punish_mute_days','7','2026-10-25 23:06:45');
INSERT INTO `settings` (`skey`, `svalue`, `updated_at`) VALUES ('register_enabled','1','2026-10-25 23:06:45');
INSERT INTO `settings` (`skey`, `svalue`, `updated_at`) VALUES ('report_ai_enabled','1','2026-10-25 23:06:45');
INSERT INTO `settings` (`skey`, `svalue`, `updated_at`) VALUES ('seo_auto_submit','0','2026-10-25 23:06:45');
INSERT INTO `settings` (`skey`, `svalue`, `updated_at`) VALUES ('seo_baidu_enabled','0','2026-10-25 23:06:45');
INSERT INTO `settings` (`skey`, `svalue`, `updated_at`) VALUES ('seo_baidu_site_url','','2026-10-25 23:06:45');
INSERT INTO `settings` (`skey`, `svalue`, `updated_at`) VALUES ('seo_baidu_token','','2026-10-25 23:06:45');
INSERT INTO `settings` (`skey`, `svalue`, `updated_at`) VALUES ('seo_bing_api_key','','2026-10-25 23:06:45');
INSERT INTO `settings` (`skey`, `svalue`, `updated_at`) VALUES ('seo_bing_enabled','0','2026-10-25 23:06:45');
INSERT INTO `settings` (`skey`, `svalue`, `updated_at`) VALUES ('seo_bing_site_url','','2026-10-25 23:06:45');
INSERT INTO `settings` (`skey`, `svalue`, `updated_at`) VALUES ('seo_last_submit','','2026-10-25 23:06:45');
INSERT INTO `settings` (`skey`, `svalue`, `updated_at`) VALUES ('show_online_users','1','2026-10-25 23:06:45');
INSERT INTO `settings` (`skey`, `svalue`, `updated_at`) VALUES ('site_description','lxlovo 是一个开放、自由、原创的中文社区。分享技术、记录生活、认识同频的人。','2026-10-25 23:06:45');
INSERT INTO `settings` (`skey`, `svalue`, `updated_at`) VALUES ('site_keywords','lxlovo,论坛,社区,中文社区,开源论坛','2026-10-25 23:06:45');
INSERT INTO `settings` (`skey`, `svalue`, `updated_at`) VALUES ('site_name','lxlovo','2026-10-25 23:06:45');
INSERT INTO `settings` (`skey`, `svalue`, `updated_at`) VALUES ('site_tagline','让每一次交流，都值得被看见','2026-10-25 23:06:45');
INSERT INTO `settings` (`skey`, `svalue`, `updated_at`) VALUES ('site_url','','2026-10-25 23:06:45');
INSERT INTO `settings` (`skey`, `svalue`, `updated_at`) VALUES ('smtp_from','','2026-10-25 23:06:45');
INSERT INTO `settings` (`skey`, `svalue`, `updated_at`) VALUES ('smtp_from_name','lxlovo','2026-10-25 23:06:45');
INSERT INTO `settings` (`skey`, `svalue`, `updated_at`) VALUES ('smtp_host','smtp.qq.com','2026-10-25 23:06:45');
INSERT INTO `settings` (`skey`, `svalue`, `updated_at`) VALUES ('smtp_pass','','2026-10-25 23:06:45');
INSERT INTO `settings` (`skey`, `svalue`, `updated_at`) VALUES ('smtp_port','465','2026-10-25 23:06:45');
INSERT INTO `settings` (`skey`, `svalue`, `updated_at`) VALUES ('smtp_secure','ssl','2026-10-25 23:06:45');
INSERT INTO `settings` (`skey`, `svalue`, `updated_at`) VALUES ('smtp_user','','2026-10-25 23:06:45');
INSERT INTO `settings` (`skey`, `svalue`, `updated_at`) VALUES ('sponsor_note','完成赞助后，请在本页提交申请并留下你的账号 ID。我们会核对赞助记录，并在 3 天内为你添加赞助认证。','2026-10-25 23:06:45');
INSERT INTO `settings` (`skey`, `svalue`, `updated_at`) VALUES ('sponsor_url','https://bbs.lxlovo.top','2026-10-25 23:06:45');
INSERT INTO `settings` (`skey`, `svalue`, `updated_at`) VALUES ('terms_content','<h2>用户协议</h2><p>欢迎使用 lxlovo。注册或使用本社区即表示你已阅读并同意本协议与社区规则。</p><h3>禁止内容清单</h3><ul><li>违反法律法规、危害国家安全与社会稳定的内容。</li><li>色情低俗、暴力血腥、恐怖或虐待内容。</li><li>针对民族、种族、宗教、性别、地域、残障的仇恨与歧视言论。</li><li>骚扰、辱骂、人肉搜索、威胁与恶意曝光他人隐私。</li><li>诈骗、赌博、传销、非法集资与虚假中奖信息。</li><li>未经许可的广告、引流、刷单、拉群与批量营销。</li><li>侵犯著作权、商标权、肖像权等他人合法权益的盗版与搬运内容。</li><li>冒充官方、管理员、认证用户或他人身份。</li><li>恶意刷屏、机器灌水、刷赞刷粉等破坏社区秩序的行为。</li><li>传播恶意软件、钓鱼链接、破解工具与账号交易信息。</li><li>泄露他人身份证件、住址、电话、聊天记录等个人信息。</li><li>其他明显违背公序良俗或社区氛围的内容。</li></ul><h3>阶梯式违约后果</h3><ol><li>警告：首次轻微违规，站内提醒并删除违规内容。</li><li>删除内容：违规内容直接删除，可同时发出警告。</li><li>禁言 7 天：多次违规、发布广告引流或恶意刷屏。</li><li>禁言 30 天：严重违规、持续骚扰或屡教不改。</li><li>封禁账号：极端违规、组织性违规或造成重大影响。</li><li>移交：涉嫌违法犯罪的，固定证据并依法移交相关部门。</li></ol><p>管理员与官方认证账号的处罚豁免仅用于避免误伤社区运营账号，不代表其可以违规；如运营账号违规，将由其他管理员从重处理。</p><h3>审核机制公示</h3><p>文章发布后先经 AI 初审，命中风险、包含外部链接或被举报的内容会转人工复核。举报同样先由 AI 判断是否成立，成立的举报进入人工处理队列。链接策略分为允许、人工重点审核与禁止三档，管理员与官方认证账号始终允许携带链接。</p><h3>申诉渠道</h3><p>举报被 AI 初审驳回后，可在「我的举报」提交申诉转人工复核；账号被禁言或封禁后，可在「设置 → 举报与申诉」提交解封申诉，我们会在 7 个工作日内复核并答复。</p><h3>账号与内容</h3><p>请妥善保管账号与密码，因保管不当造成的损失由账号使用者承担。原创内容版权归作者所有，发布即授权本站展示与分发；转载须注明来源。</p><h3>赞助性质披露</h3><p>本站接受赞助以覆盖服务器、域名与运维开销。赞助属于自愿赠与，不构成购买服务、投资、分红或股权，也不影响内容审核标准。赞助者可申请赞助认证标识，该标识仅表示对本站的支持，不代表本站为其言论、产品或服务背书。</p><h3>协议变更</h3><p>协议更新后会在本页公示并更新版本号，继续使用即视为接受更新后的协议。</p>','2026-10-25 23:06:45');
INSERT INTO `settings` (`skey`, `svalue`, `updated_at`) VALUES ('theme_default','light','2026-10-25 23:06:45');
INSERT INTO `settings` (`skey`, `svalue`, `updated_at`) VALUES ('upload_enabled','1','2026-10-25 23:06:45');
INSERT INTO `settings` (`skey`, `svalue`, `updated_at`) VALUES ('upload_max_kb','100','2026-10-25 23:06:45');
INSERT INTO `settings` (`skey`, `svalue`, `updated_at`) VALUES ('upload_max_width','1600','2026-10-25 23:06:45');
INSERT INTO `settings` (`skey`, `svalue`, `updated_at`) VALUES ('upload_roles','all','2026-10-31 20:19:06');
INSERT INTO `settings` (`skey`, `svalue`, `updated_at`) VALUES ('user_verify_min_level','2','2026-10-25 23:06:45');
INSERT INTO `settings` (`skey`, `svalue`, `updated_at`) VALUES ('user_verify_note','申请用户认证需要达到 Lv.2，并在社区保持友善、原创与活跃。管理员会根据近期表现进行审核。','2026-10-25 23:06:45');
/*!40000 ALTER TABLE `settings` ENABLE KEYS */;

/*!40000 ALTER TABLE `app_releases` DISABLE KEYS */;
INSERT INTO `app_releases` (`id`, `version_name`, `version_code`, `download_url`, `download_mode`, `is_forced`, `changelog`, `is_enabled`, `published_at`, `created_at`, `updated_at`) VALUES (1,'1.0.5',105,'https://bbs.lxlovo.top/download/lxlovo-1.0.5.apk','auto',0,'首个 Android 客户端版本。\n\n- 使用 Material Design 3 组件构建\n- 支持应用内更新检测、强制更新与下载进度\n- 支持内置浏览器与更新日志',1,'2026-10-25 23:06:45','2026-10-25 23:06:45','2026-10-25 23:06:45');
INSERT INTO `app_releases` (`id`, `version_name`, `version_code`, `download_url`, `download_mode`, `is_forced`, `changelog`, `is_enabled`, `published_at`, `created_at`, `updated_at`) VALUES (2,'1.0.6',106,'https://bbs.lxlovo.top/download/lxlovo-1.0.6.apk','auto',0,'原生 Android 重写版本。\n\n- 移除论坛网页套壳，全部页面改为原生 Jetpack Compose\n- 原生首页、文章列表、文章详情、评论、发帖与搜索\n- 原生登录注册、个人主页、签到、通知与私信\n- 原生设置、更新日志、内置浏览器与下载进度\n- 保留后台 App 版本管理',1,'2026-10-25 23:06:45','2026-10-25 23:06:45','2026-10-25 23:06:45');
INSERT INTO `app_releases` (`id`, `version_name`, `version_code`, `download_url`, `download_mode`, `is_forced`, `changelog`, `is_enabled`, `published_at`, `created_at`, `updated_at`) VALUES (3,'1.0.7',107,'https://bbs.lxlovo.top/download/lxlovo-1.0.7.apk','auto',0,'原生功能补齐与体验升级。\n\n- 新增账号与安全：头像上传、修改密码、更换邮箱、邮箱验证状态、通知偏好\n- 新增认证中心：用户认证、赞助认证申请与申请记录\n- 新增帖子编辑、删除、封面图、精华设置\n- 新增评论置顶与评论删除\n- 新增我的收藏、我的文章、板块列表、在线用户、关于页面\n- 新增随机推荐、轮播自动播放、骨架屏与页面转场动画\n- 优化点赞动效、评论回复动画与整体交互',1,'2026-10-25 23:06:45','2026-10-25 23:06:45','2026-10-25 23:06:45');
INSERT INTO `app_releases` (`id`, `version_name`, `version_code`, `download_url`, `download_mode`, `is_forced`, `changelog`, `is_enabled`, `published_at`, `created_at`, `updated_at`) VALUES (4,'1.0.8',108,'https://bbs.lxlovo.top/download/lxlovo-1.0.8.apk','auto',0,'社交、编辑器与体验更新。\n\n- 新增关注 / 粉丝系统，网页端与 App 同步\n- 新增关注列表与粉丝列表隐私开关\n- 新增隐私政策、用户协议与免责声明，后台可编辑\n- App 新增后台消息轮询与提示音\n- App 发帖页新增原生富文本工具栏：加粗、斜体、下划线、删除线、标题、引用、列表、链接、颜色、封面\n- 修复轮播图 SVG 不显示\n- 优化页面状态保留，返回列表不再重新加载\n- 移除顶部重复入口，头像可点击进入主页\n- 重构首页 MD3 板块卡片与整体视觉',1,'2026-10-25 23:06:45','2026-10-25 23:06:45','2026-10-25 23:06:45');
INSERT INTO `app_releases` (`id`, `version_name`, `version_code`, `download_url`, `download_mode`, `is_forced`, `changelog`, `is_enabled`, `published_at`, `created_at`, `updated_at`) VALUES (5,'1.0.9',109,'https://bbs.lxlovo.top/download/lxlovo-1.0.9.apk','auto',0,'注册、消息与签到体验更新。\n\n- 注册页新增用户协议、隐私政策、免责声明快捷入口，必须勾选后注册\n- 注册后自动发送邮箱验证邮件，用户主页展示邮箱已验证\n- 后台官方消息支持标题与完整内容，App 点击通知可查看全文\n- 修复后台用户列表单发消息无效\n- 签到页新增当月签到日历，展示已签 / 漏签日期\n- 修复 App 发帖时键盘遮挡正文输入\n- App 文章页与发帖页 MD3E 视觉优化',1,'2026-10-25 23:06:45','2026-10-25 23:06:45','2026-10-25 23:06:45');
INSERT INTO `app_releases` (`id`, `version_name`, `version_code`, `download_url`, `download_mode`, `is_forced`, `changelog`, `is_enabled`, `published_at`, `created_at`, `updated_at`) VALUES (6,'1.0.10',110,'https://bbs.lxlovo.top/download/lxlovo-1.0.10.apk','auto',0,'图片与版本信息更新。\n\n- 修复网页端图片链接无法显示，支持协议相对地址与图片单独成文\n- App 发帖页新增插入图片功能，支持图片地址与预览\n- 网页页脚显示当前站点版本号',1,'2026-10-25 23:06:45','2026-10-25 23:06:45','2026-10-25 23:06:45');
INSERT INTO `app_releases` (`id`, `version_name`, `version_code`, `download_url`, `download_mode`, `is_forced`, `changelog`, `is_enabled`, `published_at`, `created_at`, `updated_at`) VALUES (7,'1.1.0',111,'https://bbs.lxlovo.top/download/lxlovo-1.1.0.apk','auto',0,'搜索引擎收录与搜索体验更新。\n\n- 后台新增搜索引擎收录管理，支持 Bing 与百度主动推送\n- 发布或更新文章后自动提交收录\n- 后台可手动提交最新文章并查看接口返回\n- App 搜索页 MD3E 视觉重构，新增最近搜索与结果分类筛选',1,'2026-10-25 23:06:45','2026-10-25 23:06:45','2026-10-25 23:06:45');
INSERT INTO `app_releases` (`id`, `version_name`, `version_code`, `download_url`, `download_mode`, `is_forced`, `changelog`, `is_enabled`, `published_at`, `created_at`, `updated_at`) VALUES (8,'1.1.1',112,'https://bbs.lxlovo.top/download/lxlovo-1.1.1.apk','auto',0,'更新下载稳定性修复。\n\n- 下载更新时增加 APK 版本校验，防止把当前版本当成新版本\n- 更新下载增加缓存绕过与唯一临时文件名\n- 下载到旧版本时直接提示，不再进入反复安装循环',1,'2026-10-25 23:06:45','2026-10-25 23:06:45','2026-10-25 23:06:45');
INSERT INTO `app_releases` (`id`, `version_name`, `version_code`, `download_url`, `download_mode`, `is_forced`, `changelog`, `is_enabled`, `published_at`, `created_at`, `updated_at`) VALUES (9,'1.2.0',113,'https://bbs.lxlovo.top/download/lxlovo-1.2.0.apk','auto',0,'AI 审核与内容标签更新。\n\n- 后台新增 AI 审核，默认接入 DeepSeek deepseek-chat\n- 支持自定义 OpenAI 兼容接口、模型、提示词与超时\n- 新发布 / 更新文章自动审核，可关闭\n- 审核通过的文章在网页与 App 展示“AI 已审”标签\n- 后台支持批量 / 单篇重新审核并查看原因',1,'2026-10-25 23:06:45','2026-10-25 23:06:45','2026-10-25 23:06:45');
INSERT INTO `app_releases` (`id`, `version_name`, `version_code`, `download_url`, `download_mode`, `is_forced`, `changelog`, `is_enabled`, `published_at`, `created_at`, `updated_at`) VALUES (10,'1.2.1',114,'https://bbs.lxlovo.top/download/lxlovo-1.2.1.apk','auto',0,'AI 审核、AI 账号与自动互动。\n\n- 审核未通过自动转草稿并通知作者，验证邮箱用户会收到邮件\n- 作者重新编辑后自动复审，通过后恢复公开\n- 新增用户 ID 0 的 AI 账号，名称和头像可在后台设置\n- AI 自动回复每条评论，并可继续回复对 AI 的回复\n- AI 每小时自动发帖，可通过计划任务或后台手动执行',1,'2026-10-25 23:06:45','2026-10-25 23:06:45','2026-10-25 23:06:45');
INSERT INTO `app_releases` (`id`, `version_name`, `version_code`, `download_url`, `download_mode`, `is_forced`, `changelog`, `is_enabled`, `published_at`, `created_at`, `updated_at`) VALUES (11,'1.2.2',115,'https://bbs.lxlovo.top/download/lxlovo-1.2.2.apk','auto',0,'1.2.2 体验与社区治理更新。\n\n- App 首页、文章筛选、板块页、发帖页、签到、私信、通知和设置重构\n- 新增个人资料编辑、邮箱验证码、用户主页点赞、举报与申诉、后台操作日志\n- 内置浏览器扩展菜单、下拉刷新、分享与复制设置\n- 完善隐私、条款与免责声明合规内容',1,'2026-10-25 23:06:45','2026-10-25 23:06:45','2026-10-25 23:06:45');
INSERT INTO `app_releases` (`id`, `version_name`, `version_code`, `download_url`, `download_mode`, `is_forced`, `changelog`, `is_enabled`, `published_at`, `created_at`, `updated_at`) VALUES (12,'1.2.3',116,'https://bbs.lxlovo.top/download/lxlovo-1.2.3.apk','auto',0,'1.2.3 UI 修复。\n\n- 优化 App 与手机网页的个人主页点赞布局\n- 签到月视图增加 MD3E 展开/收起动画\n- 发帖编辑器修复键盘遮挡与文字颜色\n- 列表与动画细节优化，减少掉帧',1,'2026-10-25 23:06:45','2026-10-25 23:06:45','2026-10-25 23:06:45');
INSERT INTO `app_releases` (`id`, `version_name`, `version_code`, `download_url`, `download_mode`, `is_forced`, `changelog`, `is_enabled`, `published_at`, `created_at`, `updated_at`) VALUES (13,'1.2.4',117,'https://bbs.lxlovo.top/download/lxlovo-1.2.4.apk','auto',0,'1.2.4 会员与体验更新。\n\n- 新增 VIP / SVIP 会员，后台可设时长或永久\n- VIP 红色标识、2 倍签到奖励；SVIP 蓝色标识、4 倍奖励\n- 用户主页、文章与评论展示会员标签和名字颜色\n- 签到页本月视图与评论快捷 @异小芊\n- 修复手机网页用户主页布局',1,'2026-10-25 23:06:45','2026-10-25 23:06:45','2026-10-25 23:06:45');
INSERT INTO `app_releases` (`id`, `version_name`, `version_code`, `download_url`, `download_mode`, `is_forced`, `changelog`, `is_enabled`, `published_at`, `created_at`, `updated_at`) VALUES (14,'1.2.5',118,'https://bbs.lxlovo.top/download/lxlovo-1.2.5.apk','auto',0,'1.2.5 修复与排行更新。\n\n- AI 仅在评论 @异小芊 时回复\n- App 签到改为单击签到并显示已签到\n- 认证 V 标识、会员标签优化\n- 修复发帖输入框显示与 @ 高亮、提及通知\n- 后台 App 版本分布与每日趋势\n- 新增连续签到、等级、金币排行榜',1,'2026-10-25 23:06:45','2026-10-25 23:06:45','2026-10-25 23:06:45');
INSERT INTO `app_releases` (`id`, `version_name`, `version_code`, `download_url`, `download_mode`, `is_forced`, `changelog`, `is_enabled`, `published_at`, `created_at`, `updated_at`) VALUES (16,'1.3.0',123,'https://bbs.lxlovo.top/download/lxlovo-1.3.0.apk','auto',0,'1.3.0 邀请码页面与认证展示。\n\n- App 新增独立邀请码页面，支持复制与重新生成\n- 重新生成后旧邀请码立即失效\n- 认证中心支持选择名字旁展示的单个认证\n- 内测用户认证保持自动授予，其他认证由后台提交\n- 会员商城购买界面重做为 MD3E 质感\n- 修复邮箱已验证标签被用户名挤压消失的问题\n- 更新日志补齐每个版本的具体改动',1,'2026-10-30 20:09:44','2026-10-30 20:09:44','2026-10-30 20:09:44');
INSERT INTO `app_releases` (`id`, `version_name`, `version_code`, `download_url`, `download_mode`, `is_forced`, `changelog`, `is_enabled`, `published_at`, `created_at`, `updated_at`) VALUES (17,'1.2.6',119,'https://bbs.lxlovo.top/download/lxlovo-1.2.6.apk','auto',0,'1.2.6 会员体系与后台统计。\n\n- 新增 LVIP：淡蓝色标签、蓝色名字、签到 8 倍\n- SVIP 标签改为黄色\n- 新增会员商城，金币购买 VIP / SVIP / LVIP\n- 后台支持自定义会员颜色、倍率与价格\n- 后台新增 App 版本分布与近 7 天趋势\n- 新增连续签到、等级、金币排行榜',1,'2026-10-30 20:09:44','2026-10-30 20:09:44','2026-10-30 20:09:44');
INSERT INTO `app_releases` (`id`, `version_name`, `version_code`, `download_url`, `download_mode`, `is_forced`, `changelog`, `is_enabled`, `published_at`, `created_at`, `updated_at`) VALUES (18,'1.2.7',120,'https://bbs.lxlovo.top/download/lxlovo-1.2.7.apk','auto',0,'1.2.7 会员商城入口修复。\n\n- 我的页面排行榜下方新增固定会员商城入口\n- 修复会员商城页面存在但入口不明显的问题',1,'2026-10-30 20:09:44','2026-10-30 20:09:44','2026-10-30 20:09:44');
INSERT INTO `app_releases` (`id`, `version_name`, `version_code`, `download_url`, `download_mode`, `is_forced`, `changelog`, `is_enabled`, `published_at`, `created_at`, `updated_at`) VALUES (19,'1.2.8',121,'https://bbs.lxlovo.top/download/lxlovo-1.2.8.apk','auto',0,'1.2.8 商城分类与集市订单。\n\n- 新增集市、会员商城、官方售卖和我的订单\n- 支持用户发布商品、AI 审核、下单托管金币\n- 支持卖家发货、买家确认收货和取消退款\n- 后台支持官方商品、订单和举报管理',1,'2026-10-30 20:09:44','2026-10-30 20:09:44','2026-10-30 20:09:44');
INSERT INTO `app_releases` (`id`, `version_name`, `version_code`, `download_url`, `download_mode`, `is_forced`, `changelog`, `is_enabled`, `published_at`, `created_at`, `updated_at`) VALUES (20,'1.2.9',122,'https://bbs.lxlovo.top/download/lxlovo-1.2.9.apk','auto',0,'1.2.9 邀请码、随机帖子与等级页。\n\n- 新增邀请码注册，新账号赠一个月 VIP，邀请人得 20 金币\n- 新增随机帖子页面与 App 随机排序\n- 支持管理员/官方账号在帖子页置顶\n- 新增内测用户自动认证，后台可关闭\n- 页脚新增可配置的 App 下载入口\n- App 新增用户等级说明页和搜索页在线用户\n- 商城缩减为金币兑换会员页面',1,'2026-10-30 20:09:44','2026-10-30 20:09:44','2026-10-30 20:09:44');
/*!40000 ALTER TABLE `app_releases` ENABLE KEYS */;

/*!40000 ALTER TABLE `checkin_rewards` DISABLE KEYS */;
INSERT INTO `checkin_rewards` (`id`, `streak_days`, `exp`, `coins`) VALUES (1,1,3,1);
INSERT INTO `checkin_rewards` (`id`, `streak_days`, `exp`, `coins`) VALUES (2,2,5,1);
INSERT INTO `checkin_rewards` (`id`, `streak_days`, `exp`, `coins`) VALUES (3,3,6,1);
INSERT INTO `checkin_rewards` (`id`, `streak_days`, `exp`, `coins`) VALUES (4,4,7,1);
INSERT INTO `checkin_rewards` (`id`, `streak_days`, `exp`, `coins`) VALUES (5,5,8,2);
INSERT INTO `checkin_rewards` (`id`, `streak_days`, `exp`, `coins`) VALUES (6,6,9,3);
INSERT INTO `checkin_rewards` (`id`, `streak_days`, `exp`, `coins`) VALUES (7,7,10,5);
INSERT INTO `checkin_rewards` (`id`, `streak_days`, `exp`, `coins`) VALUES (8,15,50,10);
INSERT INTO `checkin_rewards` (`id`, `streak_days`, `exp`, `coins`) VALUES (9,30,100,20);
/*!40000 ALTER TABLE `checkin_rewards` ENABLE KEYS */;

/*!40000 ALTER TABLE `nav_links` DISABLE KEYS */;
INSERT INTO `nav_links` (`id`, `label`, `url`, `icon`, `sort`, `enabled`, `created_at`) VALUES (1,'首页','index.php?r=home','home',10,1,'2026-10-25 23:06:45');
INSERT INTO `nav_links` (`id`, `label`, `url`, `icon`, `sort`, `enabled`, `created_at`) VALUES (2,'文章','index.php?r=posts','article',20,1,'2026-10-25 23:06:45');
INSERT INTO `nav_links` (`id`, `label`, `url`, `icon`, `sort`, `enabled`, `created_at`) VALUES (3,'板块','index.php?r=boards','board',30,1,'2026-10-25 23:06:45');
INSERT INTO `nav_links` (`id`, `label`, `url`, `icon`, `sort`, `enabled`, `created_at`) VALUES (4,'友链','index.php?r=links','link',40,1,'2026-10-25 23:06:45');
INSERT INTO `nav_links` (`id`, `label`, `url`, `icon`, `sort`, `enabled`, `created_at`) VALUES (5,'关于','index.php?r=about','info',50,1,'2026-10-25 23:06:45');
/*!40000 ALTER TABLE `nav_links` ENABLE KEYS */;

/*!40000 ALTER TABLE `membership_tiers` DISABLE KEYS */;
INSERT INTO `membership_tiers` (`id`, `code`, `name`, `badge_color`, `name_color`, `multiplier`, `sort`, `enabled`, `rank`, `purchasable`) VALUES (1,'vip','VIP','#C62828','#C62828',2,10,1,10,1);
INSERT INTO `membership_tiers` (`id`, `code`, `name`, `badge_color`, `name_color`, `multiplier`, `sort`, `enabled`, `rank`, `purchasable`) VALUES (2,'svip','SVIP','#F9A825','#F9A825',4,20,1,20,1);
INSERT INTO `membership_tiers` (`id`, `code`, `name`, `badge_color`, `name_color`, `multiplier`, `sort`, `enabled`, `rank`, `purchasable`) VALUES (3,'lvip','LVIP','#4FC3F7','#1565C0',8,30,1,30,1);
INSERT INTO `membership_tiers` (`id`, `code`, `name`, `badge_color`, `name_color`, `multiplier`, `sort`, `enabled`, `rank`, `purchasable`) VALUES (109,'vippro','VIPPRO','#7B1FA2','#7B1FA2',12,40,1,40,0);
INSERT INTO `membership_tiers` (`id`, `code`, `name`, `badge_color`, `name_color`, `multiplier`, `sort`, `enabled`, `rank`, `purchasable`) VALUES (110,'lvippro','LVIPPRO','#26A69A','#00695C',16,50,1,50,0);
/*!40000 ALTER TABLE `membership_tiers` ENABLE KEYS */;

/*!40000 ALTER TABLE `membership_prices` DISABLE KEYS */;
INSERT INTO `membership_prices` (`id`, `tier_code`, `days`, `price`, `label`, `sort`, `enabled`) VALUES (1,'vip',1,1,'1 天',1,1);
INSERT INTO `membership_prices` (`id`, `tier_code`, `days`, `price`, `label`, `sort`, `enabled`) VALUES (2,'vip',7,5,'7 天',2,1);
INSERT INTO `membership_prices` (`id`, `tier_code`, `days`, `price`, `label`, `sort`, `enabled`) VALUES (3,'vip',30,15,'30 天',3,1);
INSERT INTO `membership_prices` (`id`, `tier_code`, `days`, `price`, `label`, `sort`, `enabled`) VALUES (4,'vip',90,40,'90 天',4,1);
INSERT INTO `membership_prices` (`id`, `tier_code`, `days`, `price`, `label`, `sort`, `enabled`) VALUES (5,'vip',360,150,'360 天',5,1);
INSERT INTO `membership_prices` (`id`, `tier_code`, `days`, `price`, `label`, `sort`, `enabled`) VALUES (6,'vip',3650,1000,'十年',6,1);
INSERT INTO `membership_prices` (`id`, `tier_code`, `days`, `price`, `label`, `sort`, `enabled`) VALUES (7,'svip',1,2,'1 天',1,1);
INSERT INTO `membership_prices` (`id`, `tier_code`, `days`, `price`, `label`, `sort`, `enabled`) VALUES (8,'svip',7,10,'7 天',2,1);
INSERT INTO `membership_prices` (`id`, `tier_code`, `days`, `price`, `label`, `sort`, `enabled`) VALUES (9,'svip',30,30,'30 天',3,1);
INSERT INTO `membership_prices` (`id`, `tier_code`, `days`, `price`, `label`, `sort`, `enabled`) VALUES (10,'svip',90,80,'90 天',4,1);
INSERT INTO `membership_prices` (`id`, `tier_code`, `days`, `price`, `label`, `sort`, `enabled`) VALUES (11,'svip',360,300,'360 天',5,1);
INSERT INTO `membership_prices` (`id`, `tier_code`, `days`, `price`, `label`, `sort`, `enabled`) VALUES (12,'svip',3650,2000,'十年',6,1);
INSERT INTO `membership_prices` (`id`, `tier_code`, `days`, `price`, `label`, `sort`, `enabled`) VALUES (13,'lvip',1,4,'1 天',1,1);
INSERT INTO `membership_prices` (`id`, `tier_code`, `days`, `price`, `label`, `sort`, `enabled`) VALUES (14,'lvip',7,20,'7 天',2,1);
INSERT INTO `membership_prices` (`id`, `tier_code`, `days`, `price`, `label`, `sort`, `enabled`) VALUES (15,'lvip',30,60,'30 天',3,1);
INSERT INTO `membership_prices` (`id`, `tier_code`, `days`, `price`, `label`, `sort`, `enabled`) VALUES (16,'lvip',90,160,'90 天',4,1);
INSERT INTO `membership_prices` (`id`, `tier_code`, `days`, `price`, `label`, `sort`, `enabled`) VALUES (17,'lvip',360,600,'360 天',5,1);
INSERT INTO `membership_prices` (`id`, `tier_code`, `days`, `price`, `label`, `sort`, `enabled`) VALUES (18,'lvip',3650,4000,'十年',6,1);
/*!40000 ALTER TABLE `membership_prices` ENABLE KEYS */;

/*!40000 ALTER TABLE `announcements` DISABLE KEYS */;
INSERT INTO `announcements` (`id`, `title`, `content`, `display_mode`, `enabled`, `sort`, `starts_at`, `ends_at`, `created_at`) VALUES (1,'欢迎来到 lxlovo','lxlovo 社区正式启程。请友善交流、尊重原创，一起把这里变成值得停留的地方。','daily',1,10,NULL,NULL,'2026-10-25 23:06:45');
/*!40000 ALTER TABLE `announcements` ENABLE KEYS */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*M!100616 SET NOTE_VERBOSITY=@OLD_NOTE_VERBOSITY */;




INSERT INTO `users` (`id`,`username`,`email`,`password_hash`,`role`,`email_verified_at`,`bio`,`show_official_badge`) VALUES
(1,'admin','admin@lxlovo.top','$2y$10$43fkR34op1U8r0K7YqCYOeX2ESNa43x8lTQJFZgcLBfFfLCNsyAvS','admin',NOW(),'lxlovo 社区管理员。','1');

SET @old_sql_mode = @@SESSION.sql_mode;
SET SESSION sql_mode = CONCAT_WS(',', NULLIF(@@SESSION.sql_mode, ''), 'NO_AUTO_VALUE_ON_ZERO');
INSERT INTO `users` (`id`,`username`,`email`,`password_hash`,`role`,`status`,`avatar`,`bio`,`exp`,`coins`,`level`) VALUES
(0,'异小芊',NULL,'$2y$10$43fkR34op1U8r0K7YqCYOeX2ESNa43x8lTQJFZgcLBfFfLCNsyAvS','user','active','assets/img/ai-avatar.svg','社区 AI 助手，负责文章审核与日常互动。',0,0,0);
SET SESSION sql_mode = @old_sql_mode;

ALTER TABLE `users` AUTO_INCREMENT = 2;
INSERT IGNORE INTO `user_certifications` (`user_id`,`cert_id`,`granted_by`) VALUES (1,1,1);
INSERT IGNORE INTO `board_moderators` (`board_id`,`user_id`,`role`) SELECT b.id,1,'owner' FROM boards b;


CREATE TABLE IF NOT EXISTS `sites` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(80) NOT NULL,
  `domain` VARCHAR(190) NOT NULL,
  `description` VARCHAR(255) NOT NULL DEFAULT '',
  `logo` VARCHAR(255) NOT NULL DEFAULT '',
  `verified` TINYINT(1) NOT NULL DEFAULT 0,
  `enabled` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_domain` (`domain`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `app_icons` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(60) NOT NULL,
  `image` VARCHAR(255) NOT NULL,
  `alias` VARCHAR(40) NOT NULL DEFAULT '',
  `is_default` TINYINT(1) NOT NULL DEFAULT 0,
  `enabled` TINYINT(1) NOT NULL DEFAULT 1,
  `sort` INT NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `app_releases` (`id`,`version_name`,`version_code`,`download_url`,`download_mode`,`is_forced`,`changelog`,`is_enabled`,`published_at`) VALUES
(21,'1.5.1',131,'https://bbs.lxlovo.top/download/lxlovo-1.5.1.apk','auto',0,'私信与页面体验完善。\n\n- 私信支持备注、聊天记录举报\n- 聊天举报先 AI 审核，再进入后台聊天举报页\n- 修复正文图片小方框，图片全屏缩放\n- 返回动画不再重复播放打开动画\n- 通知使用 post_id 打开正确文章\n- 用户等级增加升级进度\n- 其他用户头像放大与下载\n- 网页文章灯箱与首页封面固定比例\n- App 继续使用 Material 3 与 MD3E 动效',1,NOW());

INSERT INTO `app_releases` (`id`,`version_name`,`version_code`,`download_url`,`download_mode`,`is_forced`,`changelog`,`is_enabled`,`published_at`) VALUES
(22,'1.5.2',132,'https://bbs.lxlovo.top/download/lxlovo-1.5.2.apk','auto',0,'消息与签到体验更新。\n\n- 设置页新增独立消息设置入口\n- 新增每日签到提醒，可设时间并同时开启软件/邮箱提醒\n- 文章内链接高亮并支持内置浏览器打开\n- 签到日历支持按月查看与切换\n- 更新日志支持折叠与逐版本下载\n- 后台聊天举报入口\n- 图片查看与页面细节优化',1,NOW());

ALTER TABLE `app_icons` ADD COLUMN `limited` TINYINT(1) NOT NULL DEFAULT 0;
ALTER TABLE `app_icons` ADD COLUMN `available_until` DATETIME DEFAULT NULL;
ALTER TABLE `app_icons` ADD COLUMN `keep_if_used` TINYINT(1) NOT NULL DEFAULT 1;
CREATE TABLE IF NOT EXISTS `user_app_icons` (
  `user_id` INT UNSIGNED NOT NULL,
  `icon_id` INT UNSIGNED NOT NULL,
  `used_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `kept` TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`user_id`,`icon_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `app_icons` (`name`,`image`,`alias`,`is_default`,`enabled`,`sort`,`limited`,`available_until`,`keep_if_used`) VALUES
('默认图标','assets/img/logo.png','default',1,1,0,0,NULL,1),
('紫色图标','assets/img/apple-touch-icon.png','alt',0,1,10,0,NULL,1);

INSERT INTO `app_releases` (`id`,`version_name`,`version_code`,`download_url`,`download_mode`,`is_forced`,`changelog`,`is_enabled`,`published_at`) VALUES
(23,'1.5.3',133,'https://bbs.lxlovo.top/download/lxlovo-1.5.3.apk','auto',0,'多站点与首次引导更新。\n\n- 设置最下方新增切换对接站点\n- 支持搜索站点名或域名并切换\n- 首次启动新增欢迎引导，可登录、注册或跳过\n- 后台新增子站点管理，认证后同步到 App\n- 后台新增软件图标管理\n- 更新检测始终固定主站\n- 对接源切换后自动清除旧站点登录状态',1,NOW());


UPDATE membership_tiers SET rank = 10 WHERE code = 'vip';
UPDATE membership_tiers SET rank = 20 WHERE code = 'svip';
UPDATE membership_tiers SET rank = 30 WHERE code = 'lvip';
UPDATE membership_tiers SET rank = 40 WHERE code = 'vippro';
INSERT INTO membership_tiers (code, name, badge_color, name_color, multiplier, sort, purchasable, rank)
VALUES ('svippro', 'SVIPPRO', '#F57C00', '#E65100', 20, 50, 0, 50)
ON DUPLICATE KEY UPDATE name = VALUES(name), rank = 50, purchasable = 0, multiplier = 20;
UPDATE membership_tiers SET rank = 60 WHERE code = 'lvippro';

UPDATE levels SET min_exp = 0, max_exp = 49 WHERE level = 1;
UPDATE levels SET min_exp = 50, max_exp = 149 WHERE level = 2;
UPDATE levels SET min_exp = 150, max_exp = 349 WHERE level = 3;
UPDATE levels SET min_exp = 350, max_exp = 699 WHERE level = 4;
UPDATE levels SET min_exp = 700, max_exp = 1199 WHERE level = 5;
UPDATE levels SET min_exp = 1200, max_exp = 1999 WHERE level = 6;
UPDATE levels SET min_exp = 2000, max_exp = 3199 WHERE level = 7;
UPDATE levels SET min_exp = 3200, max_exp = 4999 WHERE level = 8;
UPDATE levels SET min_exp = 5000, max_exp = 7499 WHERE level = 9;
UPDATE levels SET min_exp = 7500, max_exp = 10999 WHERE level = 10;
UPDATE levels SET min_exp = 11000, max_exp = 15999 WHERE level = 11;
UPDATE levels SET min_exp = 16000, max_exp = NULL WHERE level = 12;

INSERT INTO `app_releases` (`id`,`version_name`,`version_code`,`download_url`,`download_mode`,`is_forced`,`changelog`,`is_enabled`,`published_at`) VALUES
(24,'1.5.4',134,'https://bbs.lxlovo.top/download/lxlovo-1.5.4.apk','auto',0,'图标系统与限定图标更新。\n\n- 后台可管理全部 App 图标，包括默认与内置图标\n- 支持图标名称、排序、启用、上传替换\n- 新增限定图标，可设置领取截止时间\n- 使用过的限定图标会永久保留\n- App 图标设置显示在线图标并记录使用\n- 后台可查看每个图标使用人数',1,NOW());

INSERT INTO `app_releases` (`id`,`version_name`,`version_code`,`download_url`,`download_mode`,`is_forced`,`changelog`,`is_enabled`,`published_at`) VALUES
(25,'1.5.5',135,'https://bbs.lxlovo.top/download/lxlovo-1.5.5.apk','auto',0,'商城、签到排行与等级体系更新。\n\n- 会员购买前新增确认弹窗\n- 会员等级调整为 VIP < SVIP < LVIP < VIPPRO < SVIPPRO < LVIPPRO\n- 新增今日签到排行榜并设为默认\n- 刷新首页完成后播放提示音\n- 等级经验区间重新调整\n- 发帖与评论新增经验奖励\n- 签到日历与关于页体验优化',1,NOW());

ALTER TABLE `app_releases` AUTO_INCREMENT = 26;
SET FOREIGN_KEY_CHECKS = 1;
