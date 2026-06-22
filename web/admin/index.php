<?php
/**
 * 管理后台首页
 *
 * GPT Share - 课题组 ChatGPT 共享平台
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

// 要求管理员权限
requireAdmin();

$currentUser = getCurrentUser();
$unreadCount = getUnreadNotificationCount();
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>管理后台 - <?php echo escape(APP_NAME); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --sidebar-width: 250px;
            --header-height: 60px;
            --primary-color: #10a37f;
        }

        body {
            background: #f5f5f5;
            min-height: 100vh;
        }

        /* 侧边栏 */
        .sidebar {
            position: fixed;
            top: 0;
            left: 0;
            width: var(--sidebar-width);
            height: 100vh;
            background: linear-gradient(180deg, #1a1a2e 0%, #16213e 100%);
            color: white;
            z-index: 1000;
            overflow-y: auto;
            transition: all 0.3s;
        }

        .sidebar-header {
            padding: 20px;
            text-align: center;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }

        .sidebar-header h4 {
            margin: 0;
            font-weight: 600;
        }

        .sidebar-header small {
            opacity: 0.7;
        }

        .sidebar-menu {
            padding: 20px 0;
        }

        .sidebar-menu .nav-link {
            color: rgba(255,255,255,0.7);
            padding: 12px 20px;
            display: flex;
            align-items: center;
            transition: all 0.3s;
            text-decoration: none;
        }

        .sidebar-menu .nav-link:hover,
        .sidebar-menu .nav-link.active {
            color: white;
            background: rgba(255,255,255,0.1);
        }

        .sidebar-menu .nav-link i {
            width: 24px;
            margin-right: 10px;
            text-align: center;
        }

        .sidebar-menu .badge {
            margin-left: auto;
        }

        /* 主内容区 */
        .main-content {
            margin-left: var(--sidebar-width);
            min-height: 100vh;
        }

        /* 顶部导航 */
        .top-header {
            background: white;
            height: var(--header-height);
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 30px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
            position: sticky;
            top: 0;
            z-index: 999;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .user-avatar {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: var(--primary-color);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
        }

        /* 内容区域 */
        .content-area {
            padding: 30px;
        }

        /* 统计卡片 */
        .stat-card {
            background: white;
            border-radius: 12px;
            padding: 24px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
            transition: transform 0.2s, box-shadow 0.2s;
        }

        .stat-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }

        .stat-icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            margin-bottom: 16px;
        }

        .stat-icon.bg-primary { background: rgba(16, 163, 127, 0.1); color: #10a37f; }
        .stat-icon.bg-warning { background: rgba(255, 193, 7, 0.1); color: #ffc107; }
        .stat-icon.bg-danger { background: rgba(220, 53, 69, 0.1); color: #dc3545; }
        .stat-icon.bg-info { background: rgba(13, 202, 240, 0.1); color: #0dcaf0; }

        .stat-value {
            font-size: 28px;
            font-weight: 700;
            margin-bottom: 4px;
        }

        .stat-label {
            color: #6c757d;
            font-size: 14px;
        }

        /* 表格 */
        .table-card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
            overflow: hidden;
        }

        .table-card .card-header {
            background: white;
            border-bottom: 1px solid #eee;
            padding: 16px 20px;
            font-weight: 600;
        }

        .table {
            margin-bottom: 0;
        }

        .table th {
            background: #f8f9fa;
            font-weight: 600;
            font-size: 13px;
            text-transform: uppercase;
            color: #6c757d;
        }

        .badge {
            font-weight: 500;
            padding: 6px 10px;
        }

        /* 按钮 */
        .btn-action {
            padding: 4px 8px;
            font-size: 12px;
            margin: 0 2px;
        }
    </style>
</head>
<body>
    <!-- 侧边栏 -->
    <div class="sidebar">
        <div class="sidebar-header">
            <h4><i class="fas fa-robot me-2"></i><?php echo escape(APP_NAME); ?></h4>
            <small>管理后台</small>
        </div>

        <div class="sidebar-menu">
            <a href="<?php echo url('/admin/'); ?>" class="nav-link active">
                <i class="fas fa-tachometer-alt"></i>
                <span>仪表盘</span>
            </a>
            <a href="<?php echo url('/admin/approvals.php'); ?>" class="nav-link">
                <i class="fas fa-user-check"></i>
                <span>注册审核</span>
                <?php if ($unreadCount > 0): ?>
                    <span class="badge bg-danger"><?php echo $unreadCount; ?></span>
                <?php endif; ?>
            </a>
            <a href="<?php echo url('/admin/users.php'); ?>" class="nav-link">
                <i class="fas fa-users"></i>
                <span>用户管理</span>
            </a>
            <a href="<?php echo url('/admin/stats.php'); ?>" class="nav-link">
                <i class="fas fa-chart-bar"></i>
                <span>使用统计</span>
            </a>
            <hr class="text-white-50 mx-3">
            <a href="<?php echo url('/'); ?>" class="nav-link">
                <i class="fas fa-arrow-left"></i>
                <span>返回前台</span>
            </a>
            <a href="<?php echo url('/logout.php'); ?>" class="nav-link">
                <i class="fas fa-sign-out-alt"></i>
                <span>退出登录</span>
            </a>
        </div>
    </div>

    <!-- 主内容区 -->
    <div class="main-content">
        <!-- 顶部导航 -->
        <div class="top-header">
            <h5 class="mb-0">仪表盘</h5>
            <div class="user-info">
                <div class="user-avatar">
                    <?php echo strtoupper(substr($currentUser['display_name'] ?? $currentUser['username'], 0, 1)); ?>
                </div>
                <span><?php echo escape($currentUser['display_name'] ?? $currentUser['username']); ?></span>
            </div>
        </div>

        <!-- 内容区域 -->
        <div class="content-area">
            <!-- 统计卡片 -->
            <div class="row g-4 mb-4">
                <div class="col-md-3">
                    <div class="stat-card">
                        <div class="stat-icon bg-primary">
                            <i class="fas fa-users"></i>
                        </div>
                        <div class="stat-value" id="totalUsers">-</div>
                        <div class="stat-label">总用户数</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-card">
                        <div class="stat-icon bg-primary">
                            <i class="fas fa-user-check"></i>
                        </div>
                        <div class="stat-value" id="activeUsers">-</div>
                        <div class="stat-label">活跃用户</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-card">
                        <div class="stat-icon bg-warning">
                            <i class="fas fa-clock"></i>
                        </div>
                        <div class="stat-value" id="pendingUsers">-</div>
                        <div class="stat-label">待审核</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-card">
                        <div class="stat-icon bg-info">
                            <i class="fas fa-paper-plane"></i>
                        </div>
                        <div class="stat-value" id="todayMessages">-</div>
                        <div class="stat-label">今日消息</div>
                    </div>
                </div>
            </div>

            <div class="row g-4">
                <!-- 用户排行 -->
                <div class="col-md-8">
                    <div class="table-card">
                        <div class="card-header">
                            <i class="fas fa-trophy me-2"></i>本月活跃用户排行
                        </div>
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>排名</th>
                                        <th>用户</th>
                                        <th>消息数</th>
                                    </tr>
                                </thead>
                                <tbody id="topUsers">
                                    <tr>
                                        <td colspan="3" class="text-center text-muted py-4">加载中...</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- 待审核提醒 -->
                <div class="col-md-4">
                    <div class="table-card">
                        <div class="card-header">
                            <i class="fas fa-bell me-2"></i>待审核申请
                        </div>
                        <div id="pendingList" class="p-3">
                            <div class="text-center text-muted py-4">加载中...</div>
                        </div>
                        <div class="p-3 text-center border-top">
                            <a href="<?php echo url('/admin/approvals.php'); ?>" class="btn btn-outline-primary btn-sm">
                                查看全部 <i class="fas fa-arrow-right ms-1"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // 加载统计数据
        async function loadStats() {
            try {
                const response = await fetch('<?php echo url('/api/admin.php?action=stats'); ?>');
                const result = await response.json();

                if (result.success) {
                    const data = result.data;

                    // 更新统计卡片
                    document.getElementById('totalUsers').textContent = data.users.total;
                    document.getElementById('activeUsers').textContent = data.users.active;
                    document.getElementById('pendingUsers').textContent = data.users.pending;
                    document.getElementById('todayMessages').textContent = data.messages.today;

                    // 更新用户排行
                    const topUsersHtml = data.top_users.map((user, index) => `
                        <tr>
                            <td>
                                <span class="badge ${index < 3 ? 'bg-warning' : 'bg-secondary'}">${index + 1}</span>
                            </td>
                            <td>
                                <strong>${escapeHtml(user.display_name || user.username)}</strong>
                            </td>
                            <td>${user.message_count || 0}</td>
                        </tr>
                    `).join('');

                    document.getElementById('topUsers').innerHTML = topUsersHtml || '<tr><td colspan="3" class="text-center text-muted">暂无数据</td></tr>';
                }
            } catch (error) {
                console.error('加载统计数据失败:', error);
            }
        }

        // 加载待审核列表
        async function loadPendingUsers() {
            try {
                const response = await fetch('<?php echo url('/api/admin.php?action=pending_users&per_page=5'); ?>');
                const result = await response.json();

                if (result.success) {
                    const users = result.data.users;

                    if (users.length === 0) {
                        document.getElementById('pendingList').innerHTML = '<div class="text-center text-muted py-3">暂无待审核申请</div>';
                        return;
                    }

                    const html = users.map(user => `
                        <div class="d-flex align-items-center justify-content-between mb-2 p-2 bg-light rounded">
                            <div>
                                <strong>${escapeHtml(user.username)}</strong>
                                <br>
                                <small class="text-muted">${formatDate(user.created_at)}</small>
                            </div>
                            <a href="<?php echo url('/admin/approvals.php'); ?>" class="btn btn-outline-primary btn-sm">
                                审核
                            </a>
                        </div>
                    `).join('');

                    document.getElementById('pendingList').innerHTML = html;
                }
            } catch (error) {
                console.error('加载待审核列表失败:', error);
            }
        }

        // HTML 转义
        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        // 格式化日期
        function formatDate(dateStr) {
            const date = new Date(dateStr);
            return date.toLocaleString('zh-CN');
        }

        // 页面加载时获取数据
        document.addEventListener('DOMContentLoaded', () => {
            loadStats();
            loadPendingUsers();

            // 每 30 秒刷新一次
            setInterval(() => {
                loadStats();
                loadPendingUsers();
            }, 30000);
        });
    </script>
</body>
</html>
