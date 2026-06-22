<?php
/**
 * 认证函数库
 *
 * GPT Share - 课题组 ChatGPT 共享平台
 */

// 加载依赖
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/database.php';

/**
 * 初始化会话
 */
function initSession(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_name(SESSION_NAME);
        session_set_cookie_params([
            'lifetime' => SESSION_LIFETIME,
            'path'     => SESSION_PATH,
            'domain'   => SESSION_DOMAIN,
            'secure'   => SESSION_SECURE,
            'httponly'  => SESSION_HTTP_ONLY,
        ]);
        session_start();
    }
}

/**
 * 用户登录
 *
 * @param string $username 用户名
 * @param string $password 密码
 * @return array ['success' => bool, 'message' => string, 'user' => array|null]
 */
function loginUser(string $username, string $password): array
{
    // 查询用户
    $user = Database::fetchOne(
        "SELECT * FROM users WHERE username = ? AND is_active = TRUE",
        [$username]
    );

    if (!$user) {
        return ['success' => false, 'message' => '用户名或密码错误', 'user' => null];
    }

    // 检查审核状态
    if ($user['approval_status'] === 'pending') {
        return ['success' => false, 'message' => '您的账号正在等待管理员审核，请耐心等待', 'user' => null];
    }

    if ($user['approval_status'] === 'rejected') {
        $reason = !empty($user['approval_reason']) ? "，原因：{$user['approval_reason']}" : '';
        return ['success' => false, 'message' => "您的注册申请已被拒绝{$reason}", 'user' => null];
    }

    // 检查是否被锁定
    if ($user['locked_until'] && strtotime($user['locked_until']) > time()) {
        $remaining = ceil((strtotime($user['locked_until']) - time()) / 60);
        return ['success' => false, 'message' => "账号已锁定，请 {$remaining} 分钟后再试", 'user' => null];
    }

    // 验证密码
    if (!password_verify($password, $user['password_hash'])) {
        // 增加登录失败次数
        $attempts = $user['login_attempts'] + 1;
        $lockedUntil = null;

        if (LOGIN_MAX_ATTEMPTS > 0 && $attempts >= LOGIN_MAX_ATTEMPTS) {
            $lockedUntil = date('Y-m-d H:i:s', time() + LOGIN_LOCKOUT_TIME);
        }

        Database::update('users', [
            'login_attempts' => $attempts,
            'locked_until'   => $lockedUntil,
        ], 'id = ?', [$user['id']]);

        if ($lockedUntil) {
            return ['success' => false, 'message' => '登录失败次数过多，账号已锁定15分钟', 'user' => null];
        }

        return ['success' => false, 'message' => '用户名或密码错误', 'user' => null];
    }

    // 登录成功，重置失败次数
    Database::update('users', [
        'login_attempts' => 0,
        'locked_until'   => null,
        'last_login'     => date('Y-m-d H:i:s'),
    ], 'id = ?', [$user['id']]);

    // 设置会话
    initSession();
    session_regenerate_id(true);

    $_SESSION['user_id'] = $user['id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['role'] = $user['role'];
    $_SESSION['login_time'] = time();
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

    // 移除敏感信息
    unset($user['password_hash']);
    unset($user['login_attempts']);
    unset($user['locked_until']);

    return ['success' => true, 'message' => '登录成功', 'user' => $user];
}

/**
 * 用户注册（需要管理员审核）
 *
 * @param string $username 用户名
 * @param string $password 密码
 * @param string $email 邮箱
 * @param string $displayName 显示名称
 * @param string $note 注册备注/申请理由
 * @return array ['success' => bool, 'message' => string, 'user_id' => int|null]
 */
function registerUser(string $username, string $password, string $email = '', string $displayName = '', string $note = ''): array
{
    // 验证用户名
    if (strlen($username) < 3 || strlen($username) > 50) {
        return ['success' => false, 'message' => '用户名长度应为 3-50 个字符', 'user_id' => null];
    }

    if (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
        return ['success' => false, 'message' => '用户名只能包含字母、数字和下划线', 'user_id' => null];
    }

    // 检查用户名是否已存在
    if (Database::exists('users', 'username = ?', [$username])) {
        return ['success' => false, 'message' => '用户名已存在', 'user_id' => null];
    }

    // 检查是否有待审核的同名申请
    if (Database::exists('users', 'username = ? AND approval_status = ?', [$username, 'pending'])) {
        return ['success' => false, 'message' => '该用户名已有待审核的申请', 'user_id' => null];
    }

    // 验证密码
    if (strlen($password) < PASSWORD_MIN_LENGTH) {
        return ['success' => false, 'message' => '密码长度不能少于 ' . PASSWORD_MIN_LENGTH . ' 个字符', 'user_id' => null];
    }

    // 验证邮箱
    if (!empty($email)) {
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'message' => '邮箱格式不正确', 'user_id' => null];
        }

        if (Database::exists('users', 'email = ?', [$email])) {
            return ['success' => false, 'message' => '邮箱已被注册', 'user_id' => null];
        }
    }

    // 创建用户（默认待审核状态）
    $userId = Database::insert('users', [
        'username'          => $username,
        'password_hash'     => password_hash($password, PASSWORD_ALGO, PASSWORD_OPTIONS),
        'email'             => $email ?: null,
        'display_name'      => $displayName ?: $username,
        'role'              => 'user',
        'daily_limit'       => DEFAULT_DAILY_LIMIT,
        'monthly_limit'     => DEFAULT_MONTHLY_LIMIT,
        'is_active'         => FALSE,
        'approval_status'   => 'pending',
        'registration_ip'   => getClientIp(),
        'registration_note' => $note,
    ]);

    // 创建审核通知
    Database::insert('registration_notifications', [
        'user_id' => $userId,
        'is_read' => FALSE,
    ]);

    // 记录日志
    logMessage('INFO', "新用户注册申请: {$username} (ID: {$userId})", [
        'ip'   => getClientIp(),
        'note' => $note,
    ]);

    return [
        'success'  => true,
        'message'  => '注册申请已提交，请等待管理员审核',
        'user_id'  => $userId,
    ];
}

/**
 * 审核用户（管理员操作）
 *
 * @param int $adminId 管理员 ID
 * @param int $userId 用户 ID
 * @param string $action 操作：approved/rejected
 * @param string $reason 原因（拒绝时必填）
 * @return array ['success' => bool, 'message' => string]
 */
function approveUser(int $adminId, int $userId, string $action, string $reason = ''): array
{
    // 验证操作
    if (!in_array($action, ['approved', 'rejected'])) {
        return ['success' => false, 'message' => '无效的操作类型'];
    }

    // 获取用户信息
    $user = Database::fetchOne(
        "SELECT id, username, approval_status FROM users WHERE id = ?",
        [$userId]
    );

    if (!$user) {
        return ['success' => false, 'message' => '用户不存在'];
    }

    if ($user['approval_status'] !== 'pending') {
        return ['success' => false, 'message' => '该用户已经审核过了'];
    }

    // 拒绝时必须填写原因
    if ($action === 'rejected' && empty($reason)) {
        return ['success' => false, 'message' => '拒绝时必须填写原因'];
    }

    try {
        Database::beginTransaction();

        // 更新用户状态
        Database::update('users', [
            'approval_status' => $action,
            'approval_reason' => $reason ?: null,
            'approved_by'     => $adminId,
            'approved_at'     => date('Y-m-d H:i:s'),
            'is_active'       => $action === 'approved' ? TRUE : FALSE,
        ], 'id = ?', [$userId]);

        // 标记通知为已读
        Database::update('registration_notifications', [
            'is_read' => TRUE,
        ], 'user_id = ?', [$userId]);

        // 记录管理员操作日志
        Database::insert('admin_logs', [
            'admin_id'    => $adminId,
            'action'      => $action === 'approved' ? 'approve_user' : 'reject_user',
            'target_type' => 'user',
            'target_id'   => $userId,
            'details'     => "审核用户: {$user['username']}" . ($reason ? ", 原因: {$reason}" : ''),
            'ip_address'  => getClientIp(),
        ]);

        Database::commit();

        $actionText = $action === 'approved' ? '通过' : '拒绝';
        logMessage('INFO', "管理员审核用户 {$user['username']}: {$actionText}", [
            'admin_id' => $adminId,
            'reason'   => $reason,
        ]);

        return ['success' => true, 'message' => "用户已{$actionText}"];
    } catch (Exception $e) {
        Database::rollBack();
        logMessage('ERROR', "审核用户失败: " . $e->getMessage());
        return ['success' => false, 'message' => '操作失败，请稍后再试'];
    }
}

/**
 * 获取待审核用户列表
 *
 * @param int $page 页码
 * @param int $perPage 每页数量
 * @return array
 */
function getPendingUsers(int $page = 1, int $perPage = 20): array
{
    $offset = ($page - 1) * $perPage;

    $total = Database::count('users', 'approval_status = ?', ['pending']);

    $users = Database::fetchAll(
        "SELECT id, username, email, display_name, registration_ip, registration_note, created_at
         FROM users
         WHERE approval_status = 'pending'
         ORDER BY created_at DESC
         LIMIT ? OFFSET ?",
        [$perPage, $offset]
    );

    return [
        'users'       => $users,
        'total'       => $total,
        'page'        => $page,
        'per_page'    => $perPage,
        'total_pages' => ceil($total / $perPage),
    ];
}

/**
 * 获取未读审核通知数量
 *
 * @return int
 */
function getUnreadNotificationCount(): int
{
    return Database::count('registration_notifications', 'is_read = FALSE');
}

/**
 * 用户退出
 */
function logoutUser(): void
{
    initSession();

    // 清除会话数据
    $_SESSION = [];

    // 销毁会话 Cookie
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }

    // 销毁会话
    session_destroy();
}

/**
 * 检查用户是否已登录
 *
 * @return bool
 */
function isLoggedIn(): bool
{
    initSession();
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * 获取当前登录用户信息
 *
 * @return array|null
 */
function getCurrentUser(): ?array
{
    if (!isLoggedIn()) {
        return null;
    }

    $user = Database::fetchOne(
        "SELECT id, username, email, display_name, role, daily_limit, monthly_limit, is_active, last_login, created_at FROM users WHERE id = ?",
        [$_SESSION['user_id']]
    );

    return $user ?: null;
}

/**
 * 获取当前用户 ID
 *
 * @return int|null
 */
function getCurrentUserId(): ?int
{
    return isLoggedIn() ? (int) $_SESSION['user_id'] : null;
}

/**
 * 检查当前用户是否是管理员
 *
 * @return bool
 */
function isAdmin(): bool
{
    return isLoggedIn() && isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

/**
 * 要求用户登录（未登录则跳转）
 */
function requireLogin(): void
{
    if (!isLoggedIn()) {
        header('Location: ' . APP_URL . '/login.php');
        exit;
    }
}

/**
 * 要求管理员权限（非管理员则跳转）
 */
function requireAdmin(): void
{
    requireLogin();
    if (!isAdmin()) {
        header('Location: ' . APP_URL . '/');
        exit;
    }
}

/**
 * 生成 CSRF Token
 *
 * @return string
 */
function generateCsrfToken(): string
{
    initSession();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * 验证 CSRF Token
 *
 * @param string $token
 * @return bool
 */
function verifyCsrfToken(string $token): bool
{
    initSession();
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * 获取 CSRF 隐藏字段 HTML
 *
 * @return string
 */
function csrfField(): string
{
    $token = generateCsrfToken();
    return '<input type="hidden" name="' . CSRF_TOKEN_NAME . '" value="' . htmlspecialchars($token) . '">';
}

/**
 * 检查用户是否可以发送消息
 *
 * @param int $userId
 * @return array ['can_send' => bool, 'reason' => string]
 */
function checkUsageLimit(int $userId): array
{
    $user = Database::fetchOne(
        "SELECT daily_limit, monthly_limit FROM users WHERE id = ? AND is_active = TRUE",
        [$userId]
    );

    if (!$user) {
        return ['can_send' => false, 'reason' => '用户不存在或已禁用'];
    }

    // 获取今日使用量
    $todayCount = (int) Database::fetchColumn(
        "SELECT COALESCE(message_count, 0) FROM daily_stats WHERE user_id = ? AND stat_date = CURDATE()",
        [$userId]
    );

    // 获取本月使用量
    $monthCount = (int) Database::fetchColumn(
        "SELECT COALESCE(message_count, 0) FROM monthly_stats WHERE user_id = ? AND stat_year = YEAR(CURDATE()) AND stat_month = MONTH(CURDATE())",
        [$userId]
    );

    // 检查每日限制（0 表示无限制）
    if ($user['daily_limit'] > 0 && $todayCount >= $user['daily_limit']) {
        return ['can_send' => false, 'reason' => "今日消息已达上限（{$user['daily_limit']}条）"];
    }

    // 检查每月限制（0 表示无限制）
    if ($user['monthly_limit'] > 0 && $monthCount >= $user['monthly_limit']) {
        return ['can_send' => false, 'reason' => "本月消息已达上限（{$user['monthly_limit']}条）"];
    }

    return ['can_send' => true, 'reason' => '可以发送'];
}

/**
 * 记录消息使用量
 *
 * @param int $userId
 * @param int|null $conversationId
 * @return void
 */
function recordUsage(int $userId, ?int $conversationId = null): void
{
    $today = date('Y-m-d');
    $year = (int) date('Y');
    $month = (int) date('m');

    // 记录使用日志
    Database::insert('usage_logs', [
        'user_id'         => $userId,
        'conversation_id' => $conversationId,
        'action_type'     => 'message',
        'tokens_used'     => 1,
    ]);

    // 更新每日统计
    $dailyStat = Database::fetchOne(
        "SELECT id FROM daily_stats WHERE user_id = ? AND stat_date = ?",
        [$userId, $today]
    );

    if ($dailyStat) {
        Database::query(
            "UPDATE daily_stats SET message_count = message_count + 1, tokens_used = tokens_used + 1 WHERE id = ?",
            [$dailyStat['id']]
        );
    } else {
        Database::insert('daily_stats', [
            'user_id'       => $userId,
            'stat_date'     => $today,
            'message_count' => 1,
            'tokens_used'   => 1,
        ]);
    }

    // 更新每月统计
    $monthlyStat = Database::fetchOne(
        "SELECT id FROM monthly_stats WHERE user_id = ? AND stat_year = ? AND stat_month = ?",
        [$userId, $year, $month]
    );

    if ($monthlyStat) {
        Database::query(
            "UPDATE monthly_stats SET message_count = message_count + 1, tokens_used = tokens_used + 1 WHERE id = ?",
            [$monthlyStat['id']]
        );
    } else {
        Database::insert('monthly_stats', [
            'user_id'       => $userId,
            'stat_year'     => $year,
            'stat_month'    => $month,
            'message_count' => 1,
            'tokens_used'   => 1,
        ]);
    }
}

/**
 * 获取用户今日使用量
 *
 * @param int $userId
 * @return int
 */
function getTodayUsage(int $userId): int
{
    return (int) Database::fetchColumn(
        "SELECT COALESCE(message_count, 0) FROM daily_stats WHERE user_id = ? AND stat_date = CURDATE()",
        [$userId]
    );
}

/**
 * 获取用户本月使用量
 *
 * @param int $userId
 * @return int
 */
function getMonthUsage(int $userId): int
{
    return (int) Database::fetchColumn(
        "SELECT COALESCE(message_count, 0) FROM monthly_stats WHERE user_id = ? AND stat_year = YEAR(CURDATE()) AND stat_month = MONTH(CURDATE())",
        [$userId]
    );
}
