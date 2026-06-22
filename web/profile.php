<?php
/**
 * 个人资料页面
 *
 * GPT Share - 课题组 ChatGPT 共享平台
 */

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

// 要求登录
requireLogin();

$currentUser = getCurrentUser();
$todayUsage = getTodayUsage($currentUser['id']);
$monthUsage = getMonthUsage($currentUser['id']);

$success = getFlash('success');
$error = getFlash('error');
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>个人资料 - <?php echo escape(APP_NAME); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">
    <style>
        body { background: #f5f5f5; min-height: 100vh; }
        .profile-card {
            background: white; border-radius: 16px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
            overflow: hidden;
        }
        .profile-header {
            background: linear-gradient(135deg, #10a37f 0%, #0d8c6d 100%);
            color: white; padding: 40px; text-align: center;
        }
        .profile-avatar {
            width: 80px; height: 80px; border-radius: 50%;
            background: rgba(255,255,255,0.2);
            display: flex; align-items: center; justify-content: center;
            font-size: 36px; font-weight: 600; margin: 0 auto 16px;
            border: 3px solid rgba(255,255,255,0.3);
        }
        .profile-body { padding: 30px; }
        .stat-card {
            background: #f8f9fa; border-radius: 12px;
            padding: 20px; text-align: center;
        }
        .stat-value { font-size: 28px; font-weight: 700; color: #10a37f; }
        .stat-label { font-size: 14px; color: #6c757d; }
        .form-section {
            background: white; border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
            padding: 24px; margin-bottom: 20px;
        }
        .form-section h6 {
            font-weight: 600; margin-bottom: 20px;
            padding-bottom: 12px; border-bottom: 1px solid #eee;
        }
    </style>
</head>
<body>
    <div class="container py-4">
        <!-- 返回按钮 -->
        <div class="mb-4">
            <a href="<?php echo url('/'); ?>" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-left me-2"></i>返回聊天
            </a>
            <?php if ($currentUser['role'] === 'admin'): ?>
            <a href="<?php echo url('/admin/'); ?>" class="btn btn-outline-primary ms-2">
                <i class="fas fa-cog me-2"></i>管理后台
            </a>
            <?php endif; ?>
        </div>

        <div class="row">
            <!-- 左侧：个人信息卡片 -->
            <div class="col-md-4">
                <div class="profile-card mb-4">
                    <div class="profile-header">
                        <div class="profile-avatar">
                            <?php echo strtoupper(substr($currentUser['display_name'] ?? $currentUser['username'], 0, 1)); ?>
                        </div>
                        <h4 id="currentDisplayName"><?php echo escape($currentUser['display_name'] ?? $currentUser['username']); ?></h4>
                        <p class="mb-0 opacity-75">@<?php echo escape($currentUser['username']); ?></p>
                        <span class="badge bg-light text-dark mt-2">
                            <?php echo $currentUser['role'] === 'admin' ? '管理员' : '普通用户'; ?>
                        </span>
                    </div>
                    <div class="profile-body">
                        <div class="row g-3">
                            <div class="col-6">
                                <div class="stat-card">
                                    <div class="stat-value"><?php echo $todayUsage; ?></div>
                                    <div class="stat-label">今日消息</div>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="stat-card">
                                    <div class="stat-value"><?php echo $monthUsage; ?></div>
                                    <div class="stat-label">本月消息</div>
                                </div>
                            </div>
                        </div>
                        <div class="mt-3">
                            <small class="text-muted">
                                <i class="fas fa-clock me-1"></i>
                                注册时间：<?php echo date('Y-m-d', strtotime($currentUser['created_at'])); ?>
                            </small>
                            <?php if ($currentUser['last_login']): ?>
                            <br>
                            <small class="text-muted">
                                <i class="fas fa-sign-in-alt me-1"></i>
                                最后登录：<?php echo date('Y-m-d H:i', strtotime($currentUser['last_login'])); ?>
                            </small>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- 额度信息 -->
                <div class="form-section">
                    <h6><i class="fas fa-chart-line me-2"></i>额度信息</h6>
                    <div class="mb-3">
                        <label class="form-label text-muted">每日消息限额</label>
                        <div class="d-flex align-items-center">
                            <div class="progress flex-grow-1" style="height: 8px;">
                                <?php
                                $dailyPercent = $currentUser['daily_limit'] > 0 ? min(100, ($todayUsage / $currentUser['daily_limit']) * 100) : 0;
                                $dailyColor = $dailyPercent > 80 ? 'bg-danger' : ($dailyPercent > 50 ? 'bg-warning' : 'bg-success');
                                ?>
                                <div class="progress-bar <?php echo $dailyColor; ?>" style="width: <?php echo $dailyPercent; ?>%"></div>
                            </div>
                            <span class="ms-2 text-muted" style="white-space: nowrap;">
                                <?php echo $todayUsage; ?> / <?php echo $currentUser['daily_limit'] ?: '∞'; ?>
                            </span>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-muted">每月消息限额</label>
                        <div class="d-flex align-items-center">
                            <div class="progress flex-grow-1" style="height: 8px;">
                                <?php
                                $monthlyPercent = $currentUser['monthly_limit'] > 0 ? min(100, ($monthUsage / $currentUser['monthly_limit']) * 100) : 0;
                                $monthlyColor = $monthlyPercent > 80 ? 'bg-danger' : ($monthlyPercent > 50 ? 'bg-warning' : 'bg-success');
                                ?>
                                <div class="progress-bar <?php echo $monthlyColor; ?>" style="width: <?php echo $monthlyPercent; ?>%"></div>
                            </div>
                            <span class="ms-2 text-muted" style="white-space: nowrap;">
                                <?php echo $monthUsage; ?> / <?php echo $currentUser['monthly_limit'] ?: '∞'; ?>
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 右侧：编辑表单 -->
            <div class="col-md-8">
                <!-- 修改显示名称 -->
                <div class="form-section">
                    <h6><i class="fas fa-user-edit me-2"></i>修改显示名称</h6>
                    <form id="updateNameForm">
                        <div class="mb-3">
                            <label class="form-label">显示名称</label>
                            <input type="text" class="form-control" id="displayName"
                                   value="<?php echo escape($currentUser['display_name'] ?? ''); ?>"
                                   placeholder="输入您的显示名称" required>
                            <div class="form-text">其他用户将看到此名称</div>
                        </div>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-2"></i>保存名称
                        </button>
                    </form>
                </div>

                <!-- 修改密码 -->
                <div class="form-section">
                    <h6><i class="fas fa-lock me-2"></i>修改密码</h6>
                    <form id="updatePasswordForm">
                        <div class="mb-3">
                            <label class="form-label">当前密码</label>
                            <input type="password" class="form-control" id="currentPassword" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">新密码</label>
                            <input type="password" class="form-control" id="newPassword" minlength="8" required>
                            <div class="form-text">至少 8 个字符</div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">确认新密码</label>
                            <input type="password" class="form-control" id="confirmPassword" required>
                        </div>
                        <button type="submit" class="btn btn-warning">
                            <i class="fas fa-key me-2"></i>修改密码
                        </button>
                    </form>
                </div>

                <!-- 修改邮箱 -->
                <div class="form-section">
                    <h6><i class="fas fa-envelope me-2"></i>修改邮箱</h6>
                    <form id="updateEmailForm">
                        <div class="mb-3">
                            <label class="form-label">邮箱地址</label>
                            <input type="email" class="form-control" id="email"
                                   value="<?php echo escape($currentUser['email'] ?? ''); ?>"
                                   placeholder="输入邮箱地址">
                        </div>
                        <button type="submit" class="btn btn-info text-white">
                            <i class="fas fa-save me-2"></i>保存邮箱
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        const API_BASE = '<?php echo url("/api"); ?>';

        // 更新显示名称
        document.getElementById('updateNameForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            const displayName = document.getElementById('displayName').value.trim();

            if (!displayName) {
                Swal.fire('提示', '请输入显示名称', 'warning');
                return;
            }

            try {
                const response = await fetch(`${API_BASE}/auth.php?action=update_profile`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: `display_name=${encodeURIComponent(displayName)}`
                });
                const result = await response.json();

                if (result.success) {
                    document.getElementById('currentDisplayName').textContent = displayName;
                    Swal.fire({ title: '成功', text: '显示名称已更新', icon: 'success', timer: 1500 });
                } else {
                    Swal.fire('错误', result.message, 'error');
                }
            } catch (error) {
                Swal.fire('错误', '操作失败', 'error');
            }
        });

        // 修改密码
        document.getElementById('updatePasswordForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            const currentPassword = document.getElementById('currentPassword').value;
            const newPassword = document.getElementById('newPassword').value;
            const confirmPassword = document.getElementById('confirmPassword').value;

            if (newPassword !== confirmPassword) {
                Swal.fire('提示', '两次输入的密码不一致', 'warning');
                return;
            }

            try {
                const response = await fetch(`${API_BASE}/auth.php?action=change_password`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: `current_password=${encodeURIComponent(currentPassword)}&new_password=${encodeURIComponent(newPassword)}`
                });
                const result = await response.json();

                if (result.success) {
                    document.getElementById('currentPassword').value = '';
                    document.getElementById('newPassword').value = '';
                    document.getElementById('confirmPassword').value = '';
                    Swal.fire({ title: '成功', text: '密码已修改', icon: 'success', timer: 1500 });
                } else {
                    Swal.fire('错误', result.message, 'error');
                }
            } catch (error) {
                Swal.fire('错误', '操作失败', 'error');
            }
        });

        // 修改邮箱
        document.getElementById('updateEmailForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            const email = document.getElementById('email').value.trim();

            try {
                const response = await fetch(`${API_BASE}/auth.php?action=update_profile`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: `email=${encodeURIComponent(email)}`
                });
                const result = await response.json();

                if (result.success) {
                    Swal.fire({ title: '成功', text: '邮箱已更新', icon: 'success', timer: 1500 });
                } else {
                    Swal.fire('错误', result.message, 'error');
                }
            } catch (error) {
                Swal.fire('错误', '操作失败', 'error');
            }
        });
    </script>
</body>
</html>
