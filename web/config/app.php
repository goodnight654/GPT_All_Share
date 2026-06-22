<?php
/**
 * 应用配置文件
 *
 * GPT Share - 课题组 ChatGPT 共享平台
 */

// ============================================================
// 基本配置
// ============================================================

// 应用名称
define('APP_NAME', 'GPT Share');
define('APP_VERSION', '1.0.0');
define('APP_DESCRIPTION', '课题组 ChatGPT 共享平台');

// 应用 URL
define('APP_URL', '/gptall');
define('APP_BASE_PATH', __DIR__ . '/..');

// ============================================================
// Python 后端配置
// ============================================================

// Python 后端地址（web_server.py 运行端口）
define('PYTHON_BACKEND_URL', 'http://127.0.0.1:8501');

// API 请求超时时间（秒）
define('API_TIMEOUT', 300);  // 5 分钟，ChatGPT 响应可能较慢

// ============================================================
// 用户额度配置
// ============================================================

// 默认每日消息限制
define('DEFAULT_DAILY_LIMIT', 50);

// 默认每月消息限制
define('DEFAULT_MONTHLY_LIMIT', 1000);

// 管理员每日消息限制（0 = 无限制）
define('ADMIN_DAILY_LIMIT', 0);

// 管理员每月消息限制（0 = 无限制）
define('ADMIN_MONTHLY_LIMIT', 0);

// ============================================================
// 会话配置
// ============================================================

// 会话有效期（秒）
define('SESSION_LIFETIME', 3600);  // 1 小时

// 会话名称
define('SESSION_NAME', 'GPT_SHARE_SESSION');

// 会话 Cookie 路径
define('SESSION_PATH', '/gptall');

// 会话 Cookie 域名
define('SESSION_DOMAIN', '');

// 是否仅 HTTPS 传输会话（生产环境设为 true）
define('SESSION_SECURE', false);

// 是否仅 HTTP 访问（防止 XSS）
define('SESSION_HTTP_ONLY', true);

// ============================================================
// 安全配置
// ============================================================

// CSRF Token 名称
define('CSRF_TOKEN_NAME', 'csrf_token');

// 密码最小长度
define('PASSWORD_MIN_LENGTH', 8);

// 密码加密算法
define('PASSWORD_ALGO', PASSWORD_BCRYPT);
define('PASSWORD_OPTIONS', ['cost' => 12]);

// 登录失败锁定次数（0 = 不锁定）
define('LOGIN_MAX_ATTEMPTS', 5);

// 登录锁定时间（秒）
define('LOGIN_LOCKOUT_TIME', 900);  // 15 分钟

// ============================================================
// 日志配置
// ============================================================

// 日志路径
define('LOG_PATH', APP_BASE_PATH . '/logs/');

// 日志级别：DEBUG, INFO, WARNING, ERROR, CRITICAL
define('LOG_LEVEL', 'INFO');

// 是否记录 API 请求日志
define('LOG_API_REQUESTS', true);

// ============================================================
// 管理员配置
// ============================================================

// 默认管理员账号
define('DEFAULT_ADMIN_USERNAME', 'admin');
define('DEFAULT_ADMIN_PASSWORD', 'CHANGE_ME_ON_FIRST_LOGIN');  // 首次登录后请务必修改
define('DEFAULT_ADMIN_EMAIL', 'admin@example.com');

// ============================================================
// 缓存配置
// ============================================================

// 缓存路径
define('CACHE_PATH', APP_BASE_PATH . '/cache/');

// 缓存有效期（秒）
define('CACHE_TTL', 3600);  // 1 小时

// ============================================================
// 邮件配置（用于注册验证等，可选）
// ============================================================

define('MAIL_ENABLED', false);
define('MAIL_HOST', '');
define('MAIL_PORT', 587);
define('MAIL_USERNAME', '');
define('MAIL_PASSWORD', '');
define('MAIL_FROM_ADDRESS', '');
define('MAIL_FROM_NAME', APP_NAME);

// ============================================================
// 其他配置
// ============================================================

// 时区
date_default_timezone_set('Asia/Shanghai');

// 错误报告（生产环境应关闭）
define('APP_DEBUG', true);

if (APP_DEBUG) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}

// 上传文件配置
define('UPLOAD_MAX_SIZE', 10 * 1024 * 1024);  // 10MB
define('UPLOAD_ALLOWED_TYPES', [
    'image/jpeg',
    'image/png',
    'image/gif',
    'image/webp',
    'application/pdf',
    'text/plain',
    'application/msword',
    'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
]);
