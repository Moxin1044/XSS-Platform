<?php
// Docker环境下的配置文件
// 定义应用根目录
if (!defined('APP_ROOT')) {
    define('APP_ROOT', __DIR__ . '/..');
}

// 会话配置
if (!defined('SESSION_NAME')) {
    define('SESSION_NAME', 'XSS_PLATFORM_SESSION');
}

// 数据库配置 - 使用Docker Compose中的服务名
define('DB_HOST', getenv('DB_HOST') ?: 'db');
define('DB_PORT', getenv('DB_PORT') ?: 3306);
define('DB_USER', getenv('DB_USER') ?: 'xss');
define('DB_PASS', getenv('DB_PASS') ?: '12345678');
define('DB_NAME', getenv('DB_NAME') ?: 'xss_platform');

// 安全密钥
if (!defined('SECRET_KEY')) {
    define('SECRET_KEY', bin2hex(random_bytes(32)));
}

// 其他配置
define('SITE_NAME', 'XSS Platform');
define('SITE_URL', 'http://localhost:8080');
?>