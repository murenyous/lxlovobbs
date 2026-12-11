<?php
/**
 * lxlovo 论坛配置文件示例。
 * 复制为 config.php 后填写数据库信息。
 */
return [
    'db' => [
        'host' => '127.0.0.1',
        'port' => 3306,
        'name' => 'bbs_lxlovo_top',
        'user' => 'your_db_user',
        'pass' => 'your_db_password',
        'charset' => 'utf8mb4',
    ],
    'app' => [
        'debug' => false,
        'timezone' => 'Asia/Shanghai',
        'session_name' => 'lxlovo_session',
        'site_url' => 'https://bbs.lxlovo.top',
        'upload_dir' => __DIR__ . '/uploads',
        'upload_url' => 'uploads',
        'version' => '1.8.1',
    ],
];
