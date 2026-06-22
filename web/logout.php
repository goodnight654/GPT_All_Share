<?php
/**
 * 退出登录
 *
 * GPT Share - 课题组 ChatGPT 共享平台
 */

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$username = $_SESSION['username'] ?? 'unknown';
logoutUser();

logMessage('INFO', "用户退出: {$username}", ['ip' => getClientIp()]);

setFlash('success', '已成功退出登录');
redirect(url('/login.php'));
