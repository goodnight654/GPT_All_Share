<?php
/**
 * 管理员 API
 *
 * GPT Share - 课题组 ChatGPT 共享平台
 */

// 加载依赖
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

// 检查管理员权限
if (!isAdmin()) {
    jsonError('无权限访问', 403);
}

$adminId = getCurrentUserId();
$action = query('action', '');

// 根据操作类型处理请求
switch ($action) {
    // 审核相关
    case 'pending_users':
        handlePendingUsers();
        break;

    case 'approve_user':
        handleApproveUser($adminId);
        break;

    case 'reject_user':
        handleRejectUser($adminId);
        break;

    case 'notifications':
        handleNotifications();
        break;

    // 用户管理
    case 'users':
        handleUsers();
        break;

    case 'update_user':
        handleUpdateUser($adminId);
        break;

    case 'toggle_user':
        handleToggleUser($adminId);
        break;

    // 统计
    case 'stats':
        handleStats();
        break;

    default:
        jsonError('未知操作', 404);
}

/**
 * 获取待审核用户列表
 */
function handlePendingUsers(): void
{
    $page = max(1, (int) query('page', 1));
    $result = getPendingUsers($page);
    jsonSuccess($result);
}

/**
 * 审核通过用户
 */
function handleApproveUser(int $adminId): void
{
    if (!isPost()) {
        jsonError('请求方法不正确');
    }

    $userId = (int) input('user_id');
    $reason = input('reason', '');

    if (!$userId) {
        jsonError('缺少用户 ID');
    }

    $result = approveUser($adminId, $userId, 'approved', $reason);

    if ($result['success']) {
        jsonSuccess(null, $result['message']);
    } else {
        jsonError($result['message']);
    }
}

/**
 * 审核拒绝用户
 */
function handleRejectUser(int $adminId): void
{
    if (!isPost()) {
        jsonError('请求方法不正确');
    }

    $userId = (int) input('user_id');
    $reason = input('reason', '');

    if (!$userId) {
        jsonError('缺少用户 ID');
    }

    if (empty($reason)) {
        jsonError('拒绝时必须填写原因');
    }

    $result = approveUser($adminId, $userId, 'rejected', $reason);

    if ($result['success']) {
        jsonSuccess(null, $result['message']);
    } else {
        jsonError($result['message']);
    }
}

/**
 * 获取审核通知
 */
function handleNotifications(): void
{
    $count = getUnreadNotificationCount();
    jsonSuccess(['unread_count' => $count]);
}

/**
 * 获取用户列表
 */
function handleUsers(): void
{
    $page = max(1, (int) query('page', 1));
    $perPage = 20;
    $search = query('search', '');
    $status = query('status', 'all');  // all, active, pending, rejected

    $offset = ($page - 1) * $perPage;
    $where = '1=1';
    $params = [];

    // 搜索条件
    if (!empty($search)) {
        $where .= " AND (username LIKE ? OR email LIKE ? OR display_name LIKE ?)";
        $searchParam = "%{$search}%";
        $params = array_merge($params, [$searchParam, $searchParam, $searchParam]);
    }

    // 状态筛选
    if ($status !== 'all') {
        $where .= " AND approval_status = ?";
        $params[] = $status;
    }

    // 排除管理员
    $where .= " AND role != 'admin'";

    $total = Database::count('users', $where, $params);

    $users = Database::fetchAll(
        "SELECT id, username, email, display_name, role, daily_limit, monthly_limit,
                is_active, approval_status, approval_reason, approved_by, approved_at,
                registration_ip, registration_note, last_login, created_at
         FROM users
         WHERE {$where}
         ORDER BY created_at DESC
         LIMIT ? OFFSET ?",
        array_merge($params, [$perPage, $offset])
    );

    jsonSuccess([
        'users'       => $users,
        'total'       => $total,
        'page'        => $page,
        'per_page'    => $perPage,
        'total_pages' => ceil($total / $perPage),
    ]);
}

/**
 * 更新用户信息
 */
function handleUpdateUser(int $adminId): void
{
    if (!isPost()) {
        jsonError('请求方法不正确');
    }

    $userId = (int) input('user_id');
    $dailyLimit = (int) input('daily_limit');
    $monthlyLimit = (int) input('monthly_limit');
    $displayName = input('display_name', '');
    $email = input('email', '');

    if (!$userId) {
        jsonError('缺少用户 ID');
    }

    // 检查用户是否存在
    $user = Database::fetchOne("SELECT id, username FROM users WHERE id = ?", [$userId]);
    if (!$user) {
        jsonError('用户不存在');
    }

    // 更新用户信息
    $updateData = [];
    if ($dailyLimit >= 0) {
        $updateData['daily_limit'] = $dailyLimit;
    }
    if ($monthlyLimit >= 0) {
        $updateData['monthly_limit'] = $monthlyLimit;
    }
    if (!empty($displayName)) {
        $updateData['display_name'] = $displayName;
    }
    if (!empty($email)) {
        $updateData['email'] = $email;
    }

    if (!empty($updateData)) {
        Database::update('users', $updateData, 'id = ?', [$userId]);

        // 记录日志
        Database::insert('admin_logs', [
            'admin_id'    => $adminId,
            'action'      => 'update_user',
            'target_type' => 'user',
            'target_id'   => $userId,
            'details'     => "更新用户 {$user['username']} 信息",
            'ip_address'  => getClientIp(),
        ]);
    }

    jsonSuccess(null, '用户信息已更新');
}

/**
 * 切换用户状态
 */
function handleToggleUser(int $adminId): void
{
    if (!isPost()) {
        jsonError('请求方法不正确');
    }

    $userId = (int) input('user_id');

    if (!$userId) {
        jsonError('缺少用户 ID');
    }

    $user = Database::fetchOne("SELECT id, username, is_active FROM users WHERE id = ?", [$userId]);
    if (!$user) {
        jsonError('用户不存在');
    }

    // 不能禁用管理员
    if (Database::fetchOne("SELECT role FROM users WHERE id = ?", [$userId])['role'] === 'admin') {
        jsonError('不能禁用管理员账号');
    }

    $newStatus = !$user['is_active'];
    Database::update('users', ['is_active' => $newStatus], 'id = ?', [$userId]);

    // 记录日志
    $actionText = $newStatus ? '启用' : '禁用';
    Database::insert('admin_logs', [
        'admin_id'    => $adminId,
        'action'      => 'toggle_user',
        'target_type' => 'user',
        'target_id'   => $userId,
        'details'     => "{$actionText}用户 {$user['username']}",
        'ip_address'  => getClientIp(),
    ]);

    jsonSuccess(null, "用户已{$actionText}");
}

/**
 * 获取统计数据
 */
function handleStats(): void
{
    // 用户统计
    $totalUsers = Database::count('users', "role != 'admin'");
    $activeUsers = Database::count('users', "role != 'admin' AND is_active = TRUE AND approval_status = 'approved'");
    $pendingUsers = Database::count('users', "approval_status = 'pending'");
    $rejectedUsers = Database::count('users', "approval_status = 'rejected'");

    // 今日使用统计
    $todayMessages = Database::fetchColumn(
        "SELECT COALESCE(SUM(message_count), 0) FROM daily_stats WHERE stat_date = CURDATE()"
    );

    // 本月使用统计
    $monthMessages = Database::fetchColumn(
        "SELECT COALESCE(SUM(message_count), 0) FROM monthly_stats WHERE stat_year = YEAR(CURDATE()) AND stat_month = MONTH(CURDATE())"
    );

    // 活跃用户排行（本月）
    $topUsers = Database::fetchAll(
        "SELECT u.username, u.display_name, COALESCE(ms.message_count, 0) AS message_count
         FROM users u
         LEFT JOIN monthly_stats ms ON u.id = ms.user_id
             AND ms.stat_year = YEAR(CURDATE())
             AND ms.stat_month = MONTH(CURDATE())
         WHERE u.role != 'admin' AND u.approval_status = 'approved'
         ORDER BY ms.message_count DESC
         LIMIT 10"
    );

    jsonSuccess([
        'users' => [
            'total'   => $totalUsers,
            'active'  => $activeUsers,
            'pending' => $pendingUsers,
            'rejected' => $rejectedUsers,
        ],
        'messages' => [
            'today' => (int) $todayMessages,
            'month' => (int) $monthMessages,
        ],
        'top_users' => $topUsers,
    ]);
}
