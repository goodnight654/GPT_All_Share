<?php
/**
 * 用户管理页面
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
    <title>用户管理 - <?php echo escape(APP_NAME); ?> 管理后台</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">
    <style>
        :root {
            --sidebar-width: 250px;
            --header-height: 60px;
            --primary-color: #10a37f;
        }
        body { background: #f5f5f5; min-height: 100vh; }
        .sidebar {
            position: fixed; top: 0; left: 0;
            width: var(--sidebar-width); height: 100vh;
            background: linear-gradient(180deg, #1a1a2e 0%, #16213e 100%);
            color: white; z-index: 1000; overflow-y: auto;
        }
        .sidebar-header { padding: 20px; text-align: center; border-bottom: 1px solid rgba(255,255,255,0.1); }
        .sidebar-menu { padding: 20px 0; }
        .sidebar-menu .nav-link {
            color: rgba(255,255,255,0.7); padding: 12px 20px;
            display: flex; align-items: center; transition: all 0.3s; text-decoration: none;
        }
        .sidebar-menu .nav-link:hover, .sidebar-menu .nav-link.active {
            color: white; background: rgba(255,255,255,0.1);
        }
        .sidebar-menu .nav-link i { width: 24px; margin-right: 10px; text-align: center; }
        .sidebar-menu .badge { margin-left: auto; }
        .main-content { margin-left: var(--sidebar-width); min-height: 100vh; }
        .top-header {
            background: white; height: var(--header-height);
            display: flex; align-items: center; justify-content: space-between;
            padding: 0 30px; box-shadow: 0 2px 4px rgba(0,0,0,0.05);
            position: sticky; top: 0; z-index: 999;
        }
        .content-area { padding: 30px; }
        .table-card {
            background: white; border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05); overflow: hidden;
        }
        .table-card .card-header {
            background: white; border-bottom: 1px solid #eee;
            padding: 16px 20px; font-weight: 600;
            display: flex; justify-content: space-between; align-items: center;
        }
        .table { margin-bottom: 0; }
        .table th { background: #f8f9fa; font-weight: 600; font-size: 13px; text-transform: uppercase; color: #6c757d; }
        .badge { font-weight: 500; padding: 6px 10px; }
        .btn-action { padding: 4px 8px; font-size: 12px; margin: 0 2px; }
        .search-box { max-width: 300px; }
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
            <a href="<?php echo url('/admin/'); ?>" class="nav-link">
                <i class="fas fa-tachometer-alt"></i><span>仪表盘</span>
            </a>
            <a href="<?php echo url('/admin/approvals.php'); ?>" class="nav-link">
                <i class="fas fa-user-check"></i><span>注册审核</span>
                <?php if ($unreadCount > 0): ?>
                    <span class="badge bg-danger"><?php echo $unreadCount; ?></span>
                <?php endif; ?>
            </a>
            <a href="<?php echo url('/admin/users.php'); ?>" class="nav-link active">
                <i class="fas fa-users"></i><span>用户管理</span>
            </a>
            <a href="<?php echo url('/admin/stats.php'); ?>" class="nav-link">
                <i class="fas fa-chart-bar"></i><span>使用统计</span>
            </a>
            <hr class="text-white-50 mx-3">
            <a href="<?php echo url('/'); ?>" class="nav-link">
                <i class="fas fa-arrow-left"></i><span>返回前台</span>
            </a>
            <a href="<?php echo url('/logout.php'); ?>" class="nav-link">
                <i class="fas fa-sign-out-alt"></i><span>退出登录</span>
            </a>
        </div>
    </div>

    <!-- 主内容区 -->
    <div class="main-content">
        <div class="top-header">
            <h5 class="mb-0"><i class="fas fa-users me-2"></i>用户管理</h5>
            <div class="d-flex align-items-center gap-3">
                <span class="text-muted">欢迎，<?php echo escape($currentUser['display_name']); ?></span>
            </div>
        </div>

        <div class="content-area">
            <!-- 搜索和筛选 -->
            <div class="table-card mb-4">
                <div class="card-header">
                    <div class="d-flex align-items-center gap-3">
                        <div class="input-group search-box">
                            <input type="text" class="form-control" id="searchInput" placeholder="搜索用户名/邮箱...">
                            <button class="btn btn-outline-secondary" type="button" onclick="loadUsers()">
                                <i class="fas fa-search"></i>
                            </button>
                        </div>
                        <select class="form-select" style="width: auto;" id="statusFilter" onchange="loadUsers()">
                            <option value="all">全部状态</option>
                            <option value="approved">已审核</option>
                            <option value="pending">待审核</option>
                            <option value="rejected">已拒绝</option>
                        </select>
                    </div>
                    <button class="btn btn-primary btn-sm" onclick="loadUsers()">
                        <i class="fas fa-sync-alt me-1"></i>刷新
                    </button>
                </div>
            </div>

            <!-- 用户列表 -->
            <div class="table-card">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>用户名</th>
                                <th>显示名称</th>
                                <th>邮箱</th>
                                <th>状态</th>
                                <th>每日限额</th>
                                <th>每月限额</th>
                                <th>最后登录</th>
                                <th>操作</th>
                            </tr>
                        </thead>
                        <tbody id="usersTableBody">
                            <tr>
                                <td colspan="9" class="text-center py-4">
                                    <i class="fas fa-spinner fa-spin me-2"></i>加载中...
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div class="p-3 border-top">
                    <div id="pagination"></div>
                </div>
            </div>
        </div>
    </div>

    <!-- 编辑用户模态框 -->
    <div class="modal fade" id="editUserModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">编辑用户</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" id="editUserId">
                    <div class="mb-3">
                        <label class="form-label">显示名称</label>
                        <input type="text" class="form-control" id="editDisplayName">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">邮箱</label>
                        <input type="email" class="form-control" id="editEmail">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">每日消息限额</label>
                        <input type="number" class="form-control" id="editDailyLimit" min="0">
                        <div class="form-text">0 表示无限制</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">每月消息限额</label>
                        <input type="number" class="form-control" id="editMonthlyLimit" min="0">
                        <div class="form-text">0 表示无限制</div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">取消</button>
                    <button type="button" class="btn btn-primary" onclick="saveUser()">保存</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        let currentPage = 1;
        const perPage = 20;

        // 加载用户列表
        async function loadUsers(page = 1) {
            currentPage = page;
            const search = document.getElementById('searchInput').value;
            const status = document.getElementById('statusFilter').value;

            try {
                const response = await fetch(`<?php echo url('/api/admin.php?action=users'); ?>&page=${page}&per_page=${perPage}&search=${encodeURIComponent(search)}&status=${status}`);
                const result = await response.json();

                if (result.success) {
                    renderUsers(result.data.users);
                    renderPagination(result.data.page, result.data.total_pages);
                } else {
                    showError(result.message);
                }
            } catch (error) {
                console.error('加载用户失败:', error);
                showError('加载失败');
            }
        }

        // 渲染用户列表
        function renderUsers(users) {
            const tbody = document.getElementById('usersTableBody');

            if (users.length === 0) {
                tbody.innerHTML = '<tr><td colspan="9" class="text-center py-4 text-muted">暂无用户</td></tr>';
                return;
            }

            tbody.innerHTML = users.map(user => {
                let statusBadge = '';
                if (user.approval_status === 'approved') {
                    statusBadge = '<span class="badge bg-success">已审核</span>';
                } else if (user.approval_status === 'pending') {
                    statusBadge = '<span class="badge bg-warning">待审核</span>';
                } else {
                    statusBadge = '<span class="badge bg-danger">已拒绝</span>';
                }

                const activeBadge = user.is_active ? '' : ' <span class="badge bg-secondary">已禁用</span>';
                const lastLogin = user.last_login ? formatDate(user.last_login) : '从未登录';

                return `
                    <tr>
                        <td>${user.id}</td>
                        <td><strong>${escapeHtml(user.username)}</strong></td>
                        <td>${escapeHtml(user.display_name || '-')}</td>
                        <td>${escapeHtml(user.email || '-')}</td>
                        <td>${statusBadge}${activeBadge}</td>
                        <td>${user.daily_limit || '无限制'}</td>
                        <td>${user.monthly_limit || '无限制'}</td>
                        <td>${lastLogin}</td>
                        <td>
                            <button class="btn btn-outline-primary btn-action" onclick="editUser(${user.id}, '${escapeHtml(user.display_name || '')}', '${escapeHtml(user.email || '')}', ${user.daily_limit}, ${user.monthly_limit})" title="编辑">
                                <i class="fas fa-edit"></i>
                            </button>
                            <button class="btn btn-outline-${user.is_active ? 'danger' : 'success'} btn-action" onclick="toggleUser(${user.id}, ${user.is_active})" title="${user.is_active ? '禁用' : '启用'}">
                                <i class="fas fa-${user.is_active ? 'ban' : 'check'}"></i>
                            </button>
                        </td>
                    </tr>
                `;
            }).join('');
        }

        // 渲染分页
        function renderPagination(currentPage, totalPages) {
            const container = document.getElementById('pagination');
            if (totalPages <= 1) { container.innerHTML = ''; return; }

            let html = '<nav><ul class="pagination justify-content-center mb-0">';
            if (currentPage > 1) {
                html += `<li class="page-item"><a class="page-link" href="#" onclick="loadUsers(${currentPage - 1}); return false;">上一页</a></li>`;
            }
            for (let i = 1; i <= totalPages; i++) {
                if (i === currentPage) {
                    html += `<li class="page-item active"><span class="page-link">${i}</span></li>`;
                } else if (Math.abs(i - currentPage) <= 2 || i === 1 || i === totalPages) {
                    html += `<li class="page-item"><a class="page-link" href="#" onclick="loadUsers(${i}); return false;">${i}</a></li>`;
                }
            }
            if (currentPage < totalPages) {
                html += `<li class="page-item"><a class="page-link" href="#" onclick="loadUsers(${currentPage + 1}); return false;">下一页</a></li>`;
            }
            html += '</ul></nav>';
            container.innerHTML = html;
        }

        // 编辑用户
        function editUser(id, displayName, email, dailyLimit, monthlyLimit) {
            document.getElementById('editUserId').value = id;
            document.getElementById('editDisplayName').value = displayName;
            document.getElementById('editEmail').value = email;
            document.getElementById('editDailyLimit').value = dailyLimit;
            document.getElementById('editMonthlyLimit').value = monthlyLimit;
            new bootstrap.Modal(document.getElementById('editUserModal')).show();
        }

        // 保存用户
        async function saveUser() {
            const userId = document.getElementById('editUserId').value;
            const data = {
                user_id: userId,
                display_name: document.getElementById('editDisplayName').value,
                email: document.getElementById('editEmail').value,
                daily_limit: document.getElementById('editDailyLimit').value,
                monthly_limit: document.getElementById('editMonthlyLimit').value
            };

            try {
                const response = await fetch('<?php echo url('/api/admin.php?action=update_user'); ?>', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: new URLSearchParams(data)
                });
                const result = await response.json();

                if (result.success) {
                    bootstrap.Modal.getInstance(document.getElementById('editUserModal')).hide();
                    Swal.fire({ title: '成功', text: '用户信息已更新', icon: 'success', timer: 1500 });
                    loadUsers(currentPage);
                } else {
                    showError(result.message);
                }
            } catch (error) {
                showError('操作失败');
            }
        }

        // 切换用户状态
        async function toggleUser(userId, isActive) {
            const action = isActive ? '禁用' : '启用';
            const result = await Swal.fire({
                title: `确认${action}？`,
                text: `确定要${action}该用户吗？`,
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: '确认',
                cancelButtonText: '取消'
            });

            if (!result.isConfirmed) return;

            try {
                const response = await fetch('<?php echo url('/api/admin.php?action=toggle_user'); ?>', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: `user_id=${userId}`
                });
                const data = await response.json();

                if (data.success) {
                    Swal.fire({ title: '成功', text: `用户已${action}`, icon: 'success', timer: 1500 });
                    loadUsers(currentPage);
                } else {
                    showError(data.message);
                }
            } catch (error) {
                showError('操作失败');
            }
        }

        // 工具函数
        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        function formatDate(dateStr) {
            const date = new Date(dateStr);
            return date.toLocaleString('zh-CN');
        }

        function showError(message) {
            Swal.fire('错误', message, 'error');
        }

        // 回车搜索
        document.getElementById('searchInput').addEventListener('keypress', function(e) {
            if (e.key === 'Enter') loadUsers();
        });

        // 页面加载
        document.addEventListener('DOMContentLoaded', () => loadUsers());
    </script>
</body>
</html>
