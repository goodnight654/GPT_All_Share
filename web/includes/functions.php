<?php
/**
 * 工具函数库
 *
 * GPT Share - 课题组 ChatGPT 共享平台
 */

// 加载配置
require_once __DIR__ . '/../config/app.php';

/**
 * 安全输出 HTML
 *
 * @param string $str
 * @return string
 */
function escape(string $str): string
{
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}

/**
 * 验证输入
 *
 * @param string $input
 * @return string
 */
function sanitize(string $input): string
{
    return trim(htmlspecialchars($input, ENT_QUOTES, 'UTF-8'));
}

/**
 * 验证用户名
 *
 * @param string $username
 * @return bool
 */
function validateUsername(string $username): bool
{
    return strlen($username) >= 3
        && strlen($username) <= 50
        && preg_match('/^[a-zA-Z0-9_]+$/', $username);
}

/**
 * 验证邮箱
 *
 * @param string $email
 * @return bool
 */
function validateEmail(string $email): bool
{
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * 验证密码强度
 *
 * @param string $password
 * @return array ['valid' => bool, 'message' => string]
 */
function validatePassword(string $password): array
{
    if (strlen($password) < PASSWORD_MIN_LENGTH) {
        return ['valid' => false, 'message' => '密码长度不能少于 ' . PASSWORD_MIN_LENGTH . ' 个字符'];
    }

    return ['valid' => true, 'message' => '密码强度合格'];
}

/**
 * 生成随机字符串
 *
 * @param int $length
 * @return string
 */
function generateRandomString(int $length = 32): string
{
    return bin2hex(random_bytes($length / 2));
}

/**
 * 格式化日期
 *
 * @param string $datetime
 * @param string $format
 * @return string
 */
function formatDate(string $datetime, string $format = 'Y-m-d H:i:s'): string
{
    return date($format, strtotime($datetime));
}

/**
 * 格式化文件大小
 *
 * @param int $bytes
 * @return string
 */
function formatFileSize(int $bytes): string
{
    $units = ['B', 'KB', 'MB', 'GB', 'TB'];
    $bytes = max($bytes, 0);
    $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
    $pow = min($pow, count($units) - 1);
    $bytes /= pow(1024, $pow);

    return round($bytes, 2) . ' ' . $units[$pow];
}

/**
 * 生成分页 HTML
 *
 * @param int $currentPage 当前页码
 * @param int $totalPages 总页数
 * @param string $baseUrl 基础 URL
 * @return string
 */
function generatePagination(int $currentPage, int $totalPages, string $baseUrl): string
{
    if ($totalPages <= 1) {
        return '';
    }

    $html = '<nav><ul class="pagination justify-content-center">';

    // 上一页
    if ($currentPage > 1) {
        $html .= '<li class="page-item"><a class="page-link" href="' . $baseUrl . '?page=' . ($currentPage - 1) . '">上一页</a></li>';
    }

    // 页码
    $start = max(1, $currentPage - 2);
    $end = min($totalPages, $currentPage + 2);

    if ($start > 1) {
        $html .= '<li class="page-item"><a class="page-link" href="' . $baseUrl . '?page=1">1</a></li>';
        if ($start > 2) {
            $html .= '<li class="page-item disabled"><span class="page-link">...</span></li>';
        }
    }

    for ($i = $start; $i <= $end; $i++) {
        $active = $i === $currentPage ? ' active' : '';
        $html .= '<li class="page-item' . $active . '"><a class="page-link" href="' . $baseUrl . '?page=' . $i . '">' . $i . '</a></li>';
    }

    if ($end < $totalPages) {
        if ($end < $totalPages - 1) {
            $html .= '<li class="page-item disabled"><span class="page-link">...</span></li>';
        }
        $html .= '<li class="page-item"><a class="page-link" href="' . $baseUrl . '?page=' . $totalPages . '">' . $totalPages . '</a></li>';
    }

    // 下一页
    if ($currentPage < $totalPages) {
        $html .= '<li class="page-item"><a class="page-link" href="' . $baseUrl . '?page=' . ($currentPage + 1) . '">下一页</a></li>';
    }

    $html .= '</ul></nav>';

    return $html;
}

/**
 * 记录日志
 *
 * @param string $level 日志级别
 * @param string $message 日志消息
 * @param array $context 上下文
 * @return void
 */
function logMessage(string $level, string $message, array $context = []): void
{
    $levels = ['DEBUG', 'INFO', 'WARNING', 'ERROR', 'CRITICAL'];
    $levelIndex = array_search(strtoupper($level), $levels);
    $configLevelIndex = array_search(LOG_LEVEL, $levels);

    if ($levelIndex === false || $levelIndex < $configLevelIndex) {
        return;
    }

    $logDir = LOG_PATH;
    if (!is_dir($logDir)) {
        mkdir($logDir, 0755, true);
    }

    $logFile = $logDir . date('Y-m-d') . '.log';
    $timestamp = date('Y-m-d H:i:s');
    $contextStr = !empty($context) ? ' ' . json_encode($context, JSON_UNESCAPED_UNICODE) : '';
    $logEntry = "[{$timestamp}] [{$level}] {$message}{$contextStr}" . PHP_EOL;

    file_put_contents($logFile, $logEntry, FILE_APPEND | LOCK_EX);
}

/**
 * 发送 JSON 响应
 *
 * @param mixed $data
 * @param int $statusCode
 * @return void
 */
function jsonResponse($data, int $statusCode = 200): void
{
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/**
 * 发送成功响应
 *
 * @param mixed $data
 * @param string $message
 * @return void
 */
function jsonSuccess($data = null, string $message = 'success'): void
{
    jsonResponse(['success' => true, 'message' => $message, 'data' => $data]);
}

/**
 * 发送错误响应
 *
 * @param string $message
 * @param int $statusCode
 * @return void
 */
function jsonError(string $message, int $statusCode = 400): void
{
    jsonResponse(['success' => false, 'message' => $message], $statusCode);
}

/**
 * 获取客户端 IP 地址
 *
 * @return string
 */
function getClientIp(): string
{
    $ipKeys = ['HTTP_X_FORWARDED_FOR', 'HTTP_X_REAL_IP', 'HTTP_CLIENT_IP', 'REMOTE_ADDR'];

    foreach ($ipKeys as $key) {
        if (!empty($_SERVER[$key])) {
            $ip = explode(',', $_SERVER[$key])[0];
            $ip = trim($ip);
            if (filter_var($ip, FILTER_VALIDATE_IP)) {
                return $ip;
            }
        }
    }

    return '0.0.0.0';
}

/**
 * 重定向到指定 URL
 *
 * @param string $url
 * @return void
 */
function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

/**
 * 获取 Flash 消息
 *
 * @param string $key
 * @return mixed
 */
function getFlash(string $key)
{
    initSession();
    $value = $_SESSION['flash'][$key] ?? null;
    unset($_SESSION['flash'][$key]);
    return $value;
}

/**
 * 设置 Flash 消息
 *
 * @param string $key
 * @param mixed $value
 * @return void
 */
function setFlash(string $key, $value): void
{
    initSession();
    $_SESSION['flash'][$key] = $value;
}

/**
 * 检查请求是否是 POST
 *
 * @return bool
 */
function isPost(): bool
{
    return $_SERVER['REQUEST_METHOD'] === 'POST';
}

/**
 * 检查请求是否是 AJAX
 *
 * @return bool
 */
function isAjax(): bool
{
    return !empty($_SERVER['HTTP_X_REQUESTED_WITH'])
        && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
}

/**
 * 获取 POST 数据
 *
 * @param string $key
 * @param mixed $default
 * @return mixed
 */
function input(string $key, $default = null)
{
    return $_POST[$key] ?? $default;
}

/**
 * 获取 GET 数据
 *
 * @param string $key
 * @param mixed $default
 * @return mixed
 */
function query(string $key, $default = null)
{
    return $_GET[$key] ?? $default;
}

/**
 * 获取请求数据
 *
 * @param string $key
 * @param mixed $default
 * @return mixed
 */
function request(string $key, $default = null)
{
    return $_REQUEST[$key] ?? $default;
}

/**
 * 截断字符串
 *
 * @param string $str
 * @param int $length
 * @param string $suffix
 * @return string
 */
function truncate(string $str, int $length = 100, string $suffix = '...'): string
{
    if (mb_strlen($str) <= $length) {
        return $str;
    }
    return mb_substr($str, 0, $length) . $suffix;
}

/**
 * 生成 URL
 *
 * @param string $path
 * @param array $params
 * @return string
 */
function url(string $path = '', array $params = []): string
{
    $url = APP_URL . '/' . ltrim($path, '/');
    if (!empty($params)) {
        $url .= '?' . http_build_query($params);
    }
    return $url;
}

/**
 * 获取静态资源 URL
 *
 * @param string $path
 * @return string
 */
function asset(string $path): string
{
    return APP_URL . '/assets/' . ltrim($path, '/');
}

/**
 * 加载视图
 *
 * @param string $view 视图名称
 * @param array $data 数据
 * @return void
 */
function view(string $view, array $data = []): void
{
    $viewPath = APP_BASE_PATH . '/views/' . str_replace('.', '/', $view) . '.php';

    if (!file_exists($viewPath)) {
        throw new RuntimeException("View [{$view}] not found");
    }

    extract($data);
    require $viewPath;
}

/**
 * 获取系统配置
 *
 * @param string $key
 * @param mixed $default
 * @return mixed
 */
function getConfig(string $key, $default = null)
{
    $config = Database::fetchOne(
        "SELECT config_value FROM system_config WHERE config_key = ?",
        [$key]
    );

    return $config ? $config['config_value'] : $default;
}

/**
 * 设置系统配置
 *
 * @param string $key
 * @param mixed $value
 * @return void
 */
function setConfig(string $key, $value): void
{
    $exists = Database::exists('system_config', 'config_key = ?', [$key]);

    if ($exists) {
        Database::update('system_config', ['config_value' => $value], 'config_key = ?', [$key]);
    } else {
        Database::insert('system_config', [
            'config_key'   => $key,
            'config_value' => $value,
        ]);
    }
}
