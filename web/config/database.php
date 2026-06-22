<?php
/**
 * 数据库配置文件
 *
 * GPT Share - 课题组 ChatGPT 共享平台
 */

// 数据库连接配置
define('DB_HOST', 'localhost');
define('DB_PORT', 3306);
define('DB_NAME', 'gpt_share');
define('DB_USER', 'root');
define('DB_PASS', '');  // XAMPP 默认无密码
define('DB_CHARSET', 'utf8mb4');

// PDO 连接选项
define('DB_OPTIONS', [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
    PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci"
]);

// 连接 DSN
define('DB_DSN', sprintf(
    'mysql:host=%s;port=%d;dbname=%s;charset=%s',
    DB_HOST,
    DB_PORT,
    DB_NAME,
    DB_CHARSET
));
