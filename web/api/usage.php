<?php
/**
 * 用量 API
 *
 * GPT Share - 课题组 ChatGPT 共享平台
 */

// 加载依赖
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

// 检查登录状态
if (!isLoggedIn()) {
    jsonError('请先登录', 401);
}

// 获取操作类型
$action = query('action', '');
$userId = getCurrentUserId();

// 根据操作类型处理请求
switch ($action) {
    case 'today':
        handleToday($userId);
        break;

    case 'month':
        handleMonth($userId);
        break;

    case 'history':
        handleHistory($userId);
        break;

    case 'check':
        handleCheck($userId);
        break;

    default:
        jsonError('未知操作', 404);
}

/**
 * 处理今日用量查询
 */
function handleToday(int $userId): void
{
    $user = Database::fetchOne(
        "SELECT daily_limit FROM users WHERE id = ?",
        [$userId]
    );

    $todayUsage = getTodayUsage($userId);

    jsonSuccess([
        'used'  => $todayUsage,
        'limit' => $user['daily_limit'],
        'remaining' => $user['daily_limit'] > 0 ? max(0, $user['daily_limit'] - $todayUsage) : -1,
    ]);
}

/**
 * 处理本月用量查询
 */
function handleMonth(int $userId): void
{
    $user = Database::fetchOne(
        "SELECT monthly_limit FROM users WHERE id = ?",
        [$userId]
    );

    $monthUsage = getMonthUsage($userId);

    jsonSuccess([
        'used'  => $monthUsage,
        'limit' => $user['monthly_limit'],
        'remaining' => $user['monthly_limit'] > 0 ? max(0, $user['monthly_limit'] - $monthUsage) : -1,
    ]);
}

/**
 * 处理历史记录查询
 */
function handleHistory(int $userId): void
{
    $page = max(1, (int) query('page', 1));
    $perPage = 20;
    $offset = ($page - 1) * $perPage;

    // 获取总数
    $total = Database::count('usage_logs', 'user_id = ?', [$userId]);

    // 获取记录
    $logs = Database::fetchAll(
        "SELECT action_type, tokens_used, created_at FROM usage_logs WHERE user_id = ? ORDER BY created_at DESC LIMIT ? OFFSET ?",
        [$userId, $perPage, $offset]
    );

    jsonSuccess([
        'logs'       => $logs,
        'total'      => $total,
        'page'       => $page,
        'per_page'   => $perPage,
        'total_pages' => ceil($total / $perPage),
    ]);
}

/**
 * 处理额度检查
 */
function handleCheck(int $userId): void
{
    $result = checkUsageLimit($userId);

    $user = Database::fetchOne(
        "SELECT daily_limit, monthly_limit FROM users WHERE id = ?",
        [$userId]
    );

    $todayUsage = getTodayUsage($userId);
    $monthUsage = getMonthUsage($userId);

    jsonSuccess([
        'can_send' => $result['can_send'],
        'reason'   => $result['reason'],
        'today'    => [
            'used'  => $todayUsage,
            'limit' => $user['daily_limit'],
        ],
        'month'    => [
            'used'  => $monthUsage,
            'limit' => $user['monthly_limit'],
        ],
    ]);
}
