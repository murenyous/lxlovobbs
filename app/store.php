<?php

function ensure_store_schema(): void
{
    static $done = false;
    if ($done) return;
    $done = true;
    db()->exec("CREATE TABLE IF NOT EXISTS apps (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT,
        user_id INT UNSIGNED NOT NULL,
        name VARCHAR(100) NOT NULL,
        icon VARCHAR(500) NOT NULL DEFAULT '',
        summary VARCHAR(255) NOT NULL DEFAULT '',
        description MEDIUMTEXT,
        category VARCHAR(40) NOT NULL DEFAULT '工具',
        size VARCHAR(40) NOT NULL DEFAULT '',
        downloads INT UNSIGNED NOT NULL DEFAULT 0,
        featured TINYINT(1) NOT NULL DEFAULT 0,
        status ENUM('published','hidden','removed') NOT NULL DEFAULT 'published',
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id), KEY idx_status (status, created_at), KEY idx_user (user_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    db()->exec("CREATE TABLE IF NOT EXISTS app_versions (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT,
        app_id INT UNSIGNED NOT NULL,
        version VARCHAR(40) NOT NULL,
        channel VARCHAR(40) NOT NULL DEFAULT '官方版',
        size VARCHAR(40) NOT NULL DEFAULT '',
        url VARCHAR(1000) NOT NULL,
        changelog TEXT,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id), KEY idx_app (app_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    db()->exec("CREATE TABLE IF NOT EXISTS app_reviews (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT,
        app_id INT UNSIGNED NOT NULL,
        user_id INT UNSIGNED NOT NULL,
        rating TINYINT UNSIGNED NOT NULL DEFAULT 0,
        content VARCHAR(1000) NOT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id), KEY idx_app (app_id), UNIQUE KEY uniq_review (app_id, user_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    db()->exec("CREATE TABLE IF NOT EXISTS app_favorites (
        user_id INT UNSIGNED NOT NULL, app_id INT UNSIGNED NOT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (user_id, app_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    db()->exec("CREATE TABLE IF NOT EXISTS lanzou_accounts (
        user_id INT UNSIGNED NOT NULL PRIMARY KEY,
        account VARCHAR(190) NOT NULL DEFAULT '',
        password VARCHAR(255) NOT NULL DEFAULT '',
        cookie TEXT,
        share_url VARCHAR(1000) NOT NULL DEFAULT '',
        updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    db()->exec("CREATE TABLE IF NOT EXISTS app_reports (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT, app_id INT UNSIGNED NOT NULL, user_id INT UNSIGNED NOT NULL,
        reason VARCHAR(500) NOT NULL, status ENUM('pending','resolved','rejected') NOT NULL DEFAULT 'pending',
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, PRIMARY KEY (id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
}
