<?php
/**
 * 认证 API
 *
 * GPT Share - 课题组 ChatGPT 共享平台
 */

// 加载依赖
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

// 获取操作类型
$action = query('action', '');

// 根据操作类型处理请求
switch ($action) {
    case 'login':
        handleLogin();
        break;

    case 'register':
        handleRegister();
        break;

    case 'logout':
        handleLogout();
        break;

    case 'status':
        handleStatus();
        break;

    case 'update_profile':
        handleUpdateProfile();
        break;

    case 'change_password':
        handleChangePassword();
        break;

    default:
        jsonError('未知操作', 404);
}

/**
 * 处理登录请求
 */
function handleLogin(): void
{
    if (!isPost()) {
        jsonError('请求方法不正确');
    }

    $username = input('username', '');
    $password = input('password', '');

    if (empty($username) || empty($password)) {
        jsonError('用户名和密码不能为空');
    }

    $result = loginUser($username, $password);

    if ($result['success']) {
        logMessage('INFO', "用户登录成功: {$username}", ['ip' => getClientIp()]);
        jsonSuccess($result['user'], $result['message']);
    } else {
        logMessage('WARNING', "用户登录失败: {$username}", ['ip' => getClientIp(), 'reason' => $result['message']]);
        jsonError($result['message']);
    }
}

/**
 * 处理注册请求
 */
function handleRegister(): void
{
    if (!isPost()) {
        jsonError('请求方法不正确');
    }

    // 检查是否允许注册
    $registrationEnabled = getConfig('registration_enabled', '1');
    if ($registrationEnabled !== '1') {
        jsonError('系统暂不开放注册');
    }

    $username    = input('username', '');
    $password    = input('password', '');
    $password2   = input('password_confirm', '');
    $email       = input('email', '');
    $displayName = input('display_name', '');
    $note        = input('note', '');  // 申请理由

    // 验证输入
    if (empty($username) || empty($password)) {
        jsonError('用户名和密码不能为空');
    }

    if ($password !== $password2) {
        jsonError('两次输入的密码不一致');
    }

    // 申请理由必填
    if (empty($note)) {
        jsonError('请填写申请理由，以便管理员审核');
    }

    $result = registerUser($username, $password, $email, $displayName, $note);

    if ($result['success']) {
        logMessage('INFO', "新用户注册申请: {$username}", ['ip' => getClientIp(), 'user_id' => $result['user_id']]);
        jsonSuccess(['user_id' => $result['user_id']], $result['message']);
    } else {
        logMessage('WARNING', "用户注册失败: {$username}", ['ip' => getClientIp(), 'reason' => $result['message']]);
        jsonError($result['message']);
    }
}

/**
 * 处理退出请求
 */
function handleLogout(): void
{
    $username = $_SESSION['username'] ?? 'unknown';
    logoutUser();
    logMessage('INFO', "用户退出: {$username}", ['ip' => getClientIp()]);
    jsonSuccess(null, '退出成功');
}

/**
 * 处理状态查询
 */
function handleStatus(): void
{
    if (isLoggedIn()) {
        $user = getCurrentUser();
        jsonSuccess([
            'logged_in' => true,
            'user'      => $user,
            'is_admin'  => isAdmin(),
        ]);
    } else {
        jsonSuccess([
            'logged_in' => false,
            'user'      => null,
            'is_admin'  => false,
        ]);
    }
}

/**
 * 处理更新个人资料
 */
function handleUpdateProfile(): void
{
    if (!isPost()) {
        jsonError('请求方法不正确');
    }

    if (!isLoggedIn()) {
        jsonError('请先登录', 401);
    }

    $userId = getCurrentUserId();
    $displayName = input('display_name', '');
    $email = input('email', '');

    $updateData = [];

    if (!empty($displayName)) {
        if (strlen($displayName) > 100) {
            jsonError('显示名称不能超过 100 个字符');
        }
        $updateData['display_name'] = $displayName;
    }

    if (!empty($email)) {
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            jsonError('邮箱格式不正确');
        }
        // 检查邮箱是否已被其他用户使用
        $existing = Database::fetchOne("SELECT id FROM users WHERE email = ? AND id != ?", [$email, $userId]);
        if ($existing) {
            jsonError('该邮箱已被其他用户使用');
        }
        $updateData['email'] = $email;
    }

    if (empty($updateData)) {
        jsonError('没有需要更新的信息');
    }

    Database::update('users', $updateData, 'id = ?', [$userId]);

    // 更新 session 中的显示名称
    if (isset($updateData['display_name'])) {
        $_SESSION['display_name'] = $updateData['display_name'];
    }

    logMessage('INFO', "用户更新个人资料: ID {$userId}", ['ip' => getClientIp()]);
    jsonSuccess(null, '个人资料已更新');
}

/**
 * 处理修改密码
 */
function handleChangePassword(): void
{
    if (!isPost()) {
        jsonError('请求方法不正确');
    }

    if (!isLoggedIn()) {
        jsonError('请先登录', 401);
    }

    $userId = getCurrentUserId();
    $currentPassword = input('current_password', '');
    $newPassword = input('new_password', '');

    if (empty($currentPassword) || empty($newPassword)) {
        jsonError('当前密码和新密码不能为空');
    }

    if (strlen($newPassword) < PASSWORD_MIN_LENGTH) {
        jsonError('新密码长度不能少于 ' . PASSWORD_MIN_LENGTH . ' 个字符');
    }

    // 验证当前密码
    $user = Database::fetchOne("SELECT password_hash FROM users WHERE id = ?", [$userId]);
    if (!$user || !password_verify($currentPassword, $user['password_hash'])) {
        jsonError('当前密码不正确');
    }

    // 更新密码
    $newHash = password_hash($newPassword, PASSWORD_ALGO, PASSWORD_OPTIONS);
    Database::update('users', ['password_hash' => $newHash], 'id = ?', [$userId]);

    logMessage('INFO', "用户修改密码: ID {$userId}", ['ip' => getClientIp()]);
    jsonSuccess(null, '密码已修改');
}
