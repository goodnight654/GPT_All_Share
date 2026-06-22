<?php
/**
 * 使用统计页面
 *
 * GPT Share - 课题组 ChatGPT 共享平台
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireAdmin();

$currentUser = getCurrentUser();
$unreadCount = getUnreadNotificationCount();

// 获取统计数据
$todayMessages = Database::fetchColumn("SELECT COALESCE(SUM(message_count), 0) FROM daily_stats WHERE stat_date = CURDATE()");
$monthMessages = Database::fetchColumn("SELECT COALESCE(SUM(message_count), 0) FROM monthly_stats WHERE stat_year = YEAR(CURDATE()) AND stat_month = MONTH(CURDATE())");
$totalUsers = Database::count('users', "role != 'admin'");
$activeUsers = Database::count('users', "role != 'admin' AND is_active = TRUE AND approval_status = 'approved'");

// 今日活跃用户
$todayActiveUsers = Database::fetchColumn("SELECT COUNT(DISTINCT user_id) FROM daily_stats WHERE stat_date = CURDATE()");

// 最近 7 天数据
$weekData = Database::fetchAll(
    "SELECT stat_date, SUM(message_count) as count FROM daily_stats WHERE stat_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY) GROUP BY stat_date ORDER BY stat_date"
);
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>使用统计 - <?php echo escape(APP_NAME); ?> 管理后台</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        :root { --sidebar-width: 250px; --header-height: 60px; --primary-color: #10a37f; }
        body { background: #f5f5f5; min-height: 100vh; }
        .sidebar { position: fixed; top: 0; left: 0; width: var(--sidebar-width); height: 100vh; background: linear-gradient(180deg, #1a1a2e 0%, #16213e 100%); color: white; z-index: 1000; overflow-y: auto; }
        .sidebar-header { padding: 20px; text-align: center; border-bottom: 1px solid rgba(255,255,255,0.1); }
        .sidebar-menu { padding: 20px 0; }
        .sidebar-menu .nav-link { color: rgba(255,255,255,0.7); padding: 12px 20px; display: flex; align-items: center; transition: all 0.3s; text-decoration: none; }
        .sidebar-menu .nav-link:hover, .sidebar-menu .nav-link.active { color: white; background: rgba(255,255,255,0.1); }
        .sidebar-menu .nav-link i { width: 24px; margin-right: 10px; text-align: center; }
        .sidebar-menu .badge { margin-left: auto; }
        .main-content { margin-left: var(--sidebar-width); min-height: 100vh; }
        .top-header { background: white; height: var(--header-height); display: flex; align-items: center; justify-content: space-between; padding: 0 30px; box-shadow: 0 2px 4px rgba(0,0,0,0.05); position: sticky; top: 0; z-index: 999; }
        .content-area { padding: 30px; }
        .stat-card { background: white; border-radius: 12px; padding: 24px; box-shadow: 0 2px 8px rgba(0,0,0,0.05); transition: transform 0.2s; }
        .stat-card:hover { transform: translateY(-2px); }
        .stat-icon { width: 48px; height: 48px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 20px; margin-bottom: 16px; }
        .stat-icon.bg-primary { background: rgba(16,163,127,0.1); color: #10a37f; }
        .stat-icon.bg-info { background: rgba(13,202,240,0.1); color: #0dcaf0; }
        .stat-icon.bg-warning { background: rgba(255,193,7,0.1); color: #ffc107; }
        .stat-icon.bg-danger { background: rgba(220,53,69,0.1); color: #dc3545; }
        .stat-value { font-size: 28px; font-weight: 700; margin-bottom: 4px; }
        .stat-label { color: #6c757d; font-size: 14px; }
        .chart-card { background: white; border-radius: 12px; box-shadow: 0 2px 8px rgba(0,0,0,0.05); padding: 24px; }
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
            <a href="<?php echo url('/admin/'); ?>" class="nav-link"><i class="fas fa-tachometer-alt"></i><span>仪表盘</span></a>
            <a href="<?php echo url('/admin/approvals.php'); ?>" class="nav-link"><i class="fas fa-user-check"></i><span>注册审核</span><?php if ($unreadCount > 0): ?><span class="badge bg-danger"><?php echo $unreadCount; ?></span><?php endif; ?></a>
            <a href="<?php echo url('/admin/users.php'); ?>" class="nav-link"><i class="fas fa-users"></i><span>用户管理</span></a>
            <a href="<?php echo url('/admin/stats.php'); ?>" class="nav-link active"><i class="fas fa-chart-bar"></i><span>使用统计</span></a>
            <hr class="text-white-50 mx-3">
            <a href="<?php echo url('/'); ?>" class="nav-link"><i class="fas fa-arrow-left"></i><span>返回前台</span></a>
            <a href="<?php echo url('/logout.php'); ?>" class="nav-link"><i class="fas fa-sign-out-alt"></i><span>退出登录</span></a>
        </div>
    </div>

    <!-- 主内容区 -->
    <div class="main-content">
        <div class="top-header">
            <h5 class="mb-0"><i class="fas fa-chart-bar me-2"></i>使用统计</h5>
            <button class="btn btn-outline-primary btn-sm" onclick="location.reload()"><i class="fas fa-sync-alt me-1"></i>刷新</button>
        </div>

        <div class="content-area">
            <!-- 统计卡片 -->
            <div class="row g-4 mb-4">
                <div class="col-md-3">
                    <div class="stat-card">
                        <div class="stat-icon bg-primary"><i class="fas fa-users"></i></div>
                        <div class="stat-value"><?php echo $totalUsers; ?></div>
                        <div class="stat-label">总用户数</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-card">
                        <div class="stat-icon bg-info"><i class="fas fa-user-check"></i></div>
                        <div class="stat-value"><?php echo $activeUsers; ?></div>
                        <div class="stat-label">活跃用户</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-card">
                        <div class="stat-icon bg-warning"><i class="fas fa-paper-plane"></i></div>
                        <div class="stat-value"><?php echo $todayMessages; ?></div>
                        <div class="stat-label">今日消息</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-card">
                        <div class="stat-icon bg-danger"><i class="fas fa-calendar-alt"></i></div>
                        <div class="stat-value"><?php echo $monthMessages; ?></div>
                        <div class="stat-label">本月消息</div>
                    </div>
                </div>
            </div>

            <div class="row g-4">
                <!-- 近 7 天趋势图 -->
                <div class="col-md-8">
                    <div class="chart-card">
                        <h6 class="mb-4"><i class="fas fa-chart-line me-2"></i>近 7 天消息趋势</h6>
                        <canvas id="weekChart" height="250"></canvas>
                    </div>
                </div>

                <!-- 今日概况 -->
                <div class="col-md-4">
                    <div class="chart-card">
                        <h6 class="mb-4"><i class="fas fa-info-circle me-2"></i>今日概况</h6>
                        <div class="mb-3">
                            <div class="d-flex justify-content-between mb-1">
                                <span class="text-muted">今日活跃用户</span>
                                <strong><?php echo $todayActiveUsers; ?></strong>
                            </div>
                            <div class="progress" style="height: 8px;">
                                <?php $activePercent = $activeUsers > 0 ? ($todayActiveUsers / $activeUsers) * 100 : 0; ?>
                                <div class="progress-bar bg-success" style="width: <?php echo min(100, $activePercent); ?>%"></div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <div class="d-flex justify-content-between mb-1">
                                <span class="text-muted">人均消息数</span>
                                <strong><?php echo $todayActiveUsers > 0 ? round($todayMessages / $todayActiveUsers, 1) : 0; ?></strong>
                            </div>
                        </div>
                        <div class="mb-3">
                            <div class="d-flex justify-content-between mb-1">
                                <span class="text-muted">本月人均消息</span>
                                <strong><?php echo $activeUsers > 0 ? round($monthMessages / $activeUsers, 1) : 0; ?></strong>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // 近 7 天趋势图
        const weekData = <?php echo json_encode($weekData); ?>;
        const labels = weekData.map(d => d.stat_date);
        const data = weekData.map(d => parseInt(d.count));

        new Chart(document.getElementById('weekChart'), {
            type: 'line',
            data: {
                labels: labels,
                datasets: [{
                    label: '消息数',
                    data: data,
                    borderColor: '#10a37f',
                    backgroundColor: 'rgba(16,163,127,0.1)',
                    fill: true,
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    y: { beginAtZero: true, ticks: { precision: 0 } }
                }
            }
        });
    </script>
</body>
</html>
