<?php
/**
 * 注册审核页面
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
    <title>注册审核 - <?php echo escape(APP_NAME); ?> 管理后台</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">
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
        }

        .sidebar-header {
            padding: 20px;
            text-align: center;
            border-bottom: 1px solid rgba(255,255,255,0.1);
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

        .content-area {
            padding: 30px;
        }

        /* 审核卡片 */
        .approval-card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
            margin-bottom: 20px;
            overflow: hidden;
            transition: all 0.3s;
        }

        .approval-card:hover {
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }

        .approval-card .card-body {
            padding: 20px;
        }

        .user-info-section {
            display: flex;
            align-items: flex-start;
            gap: 16px;
        }

        .user-avatar-lg {
            width: 56px;
            height: 56px;
            border-radius: 12px;
            background: linear-gradient(135deg, var(--primary-color), #0d8c6d);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            font-weight: 600;
            flex-shrink: 0;
        }

        .user-details h5 {
            margin: 0 0 4px;
            font-weight: 600;
        }

        .user-meta {
            font-size: 13px;
            color: #6c757d;
        }

        .user-meta i {
            width: 16px;
            margin-right: 4px;
        }

        .user-note {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 12px;
            margin-top: 12px;
            font-size: 14px;
            border-left: 3px solid var(--primary-color);
        }

        .user-note .note-label {
            font-weight: 600;
            color: #495057;
            margin-bottom: 4px;
        }

        .action-buttons {
            display: flex;
            gap: 10px;
            margin-top: 16px;
        }

        .btn-approve {
            background: linear-gradient(135deg, #10a37f, #0d8c6d);
            border: none;
            color: white;
            padding: 8px 20px;
            border-radius: 8px;
            font-weight: 500;
            transition: all 0.2s;
        }

        .btn-approve:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(16, 163, 127, 0.3);
            color: white;
        }

        .btn-reject {
            background: white;
            border: 2px solid #dc3545;
            color: #dc3545;
            padding: 8px 20px;
            border-radius: 8px;
            font-weight: 500;
            transition: all 0.2s;
        }

        .btn-reject:hover {
            background: #dc3545;
            color: white;
            transform: translateY(-1px);
        }

        /* 空状态 */
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #6c757d;
        }

        .empty-state i {
            font-size: 48px;
            margin-bottom: 16px;
            opacity: 0.5;
        }

        .empty-state h5 {
            margin-bottom: 8px;
        }

        /* 分页 */
        .pagination-wrapper {
            display: flex;
            justify-content: center;
            margin-top: 20px;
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
            <a href="<?php echo url('/admin/'); ?>" class="nav-link">
                <i class="fas fa-tachometer-alt"></i>
                <span>仪表盘</span>
            </a>
            <a href="<?php echo url('/admin/approvals.php'); ?>" class="nav-link active">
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
            <h5 class="mb-0"><i class="fas fa-user-check me-2"></i>注册审核</h5>
            <div class="d-flex align-items-center gap-3">
                <span class="text-muted" id="pendingCount">加载中...</span>
                <button class="btn btn-outline-primary btn-sm" onclick="loadPendingUsers()">
                    <i class="fas fa-sync-alt me-1"></i>刷新
                </button>
            </div>
        </div>

        <!-- 内容区域 -->
        <div class="content-area">
            <div id="approvalList">
                <div class="text-center py-5">
                    <i class="fas fa-spinner fa-spin fa-2x text-muted"></i>
                    <p class="mt-2 text-muted">加载中...</p>
                </div>
            </div>

            <div class="pagination-wrapper" id="pagination"></div>
        </div>
    </div>

    <!-- 审核模态框 -->
    <div class="modal fade" id="rejectModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">拒绝原因</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" id="rejectUserId">
                    <div class="mb-3">
                        <label class="form-label">请填写拒绝原因 <span class="text-danger">*</span></label>
                        <textarea class="form-control" id="rejectReason" rows="3" placeholder="请说明拒绝原因..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">取消</button>
                    <button type="button" class="btn btn-danger" onclick="confirmReject()">确认拒绝</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        let currentPage = 1;
        const perPage = 10;

        // 加载待审核用户
        async function loadPendingUsers(page = 1) {
            currentPage = page;

            try {
                const response = await fetch(`<?php echo url('/api/admin.php?action=pending_users'); ?>&page=${page}&per_page=${perPage}`);
                const result = await response.json();

                if (result.success) {
                    const data = result.data;
                    renderApprovalList(data.users);
                    renderPagination(data.page, data.total_pages);
                    document.getElementById('pendingCount').textContent = `共 ${data.total} 个待审核`;
                } else {
                    showError(result.message);
                }
            } catch (error) {
                console.error('加载失败:', error);
                showError('加载失败，请稍后再试');
            }
        }

        // 渲染审核列表
        function renderApprovalList(users) {
            const container = document.getElementById('approvalList');

            if (users.length === 0) {
                container.innerHTML = `
                    <div class="empty-state">
                        <i class="fas fa-check-circle"></i>
                        <h5>暂无待审核申请</h5>
                        <p>所有注册申请都已处理完毕</p>
                    </div>
                `;
                return;
            }

            container.innerHTML = users.map(user => `
                <div class="approval-card" id="user-${user.id}">
                    <div class="card-body">
                        <div class="user-info-section">
                            <div class="user-avatar-lg">
                                ${(user.display_name || user.username).charAt(0).toUpperCase()}
                            </div>
                            <div class="user-details flex-grow-1">
                                <h5>${escapeHtml(user.display_name || user.username)}</h5>
                                <div class="user-meta">
                                    <div><i class="fas fa-user"></i> ${escapeHtml(user.username)}</div>
                                    ${user.email ? `<div><i class="fas fa-envelope"></i> ${escapeHtml(user.email)}</div>` : ''}
                                    <div><i class="fas fa-clock"></i> 申请时间：${formatDate(user.created_at)}</div>
                                    <div><i class="fas fa-globe"></i> 注册 IP：${user.registration_ip || '未知'}</div>
                                </div>
                                ${user.registration_note ? `
                                    <div class="user-note">
                                        <div class="note-label"><i class="fas fa-comment-dots me-1"></i>申请理由</div>
                                        ${escapeHtml(user.registration_note)}
                                    </div>
                                ` : ''}
                                <div class="action-buttons">
                                    <button class="btn btn-approve" onclick="approveUser(${user.id})">
                                        <i class="fas fa-check me-1"></i>通过
                                    </button>
                                    <button class="btn btn-reject" onclick="showRejectModal(${user.id})">
                                        <i class="fas fa-times me-1"></i>拒绝
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            `).join('');
        }

        // 渲染分页
        function renderPagination(currentPage, totalPages) {
            const container = document.getElementById('pagination');

            if (totalPages <= 1) {
                container.innerHTML = '';
                return;
            }

            let html = '<nav><ul class="pagination">';

            // 上一页
            if (currentPage > 1) {
                html += `<li class="page-item"><a class="page-link" href="#" onclick="loadPendingUsers(${currentPage - 1}); return false;">上一页</a></li>`;
            }

            // 页码
            for (let i = 1; i <= totalPages; i++) {
                if (i === currentPage) {
                    html += `<li class="page-item active"><span class="page-link">${i}</span></li>`;
                } else if (Math.abs(i - currentPage) <= 2 || i === 1 || i === totalPages) {
                    html += `<li class="page-item"><a class="page-link" href="#" onclick="loadPendingUsers(${i}); return false;">${i}</a></li>`;
                } else if (Math.abs(i - currentPage) === 3) {
                    html += `<li class="page-item disabled"><span class="page-link">...</span></li>`;
                }
            }

            // 下一页
            if (currentPage < totalPages) {
                html += `<li class="page-item"><a class="page-link" href="#" onclick="loadPendingUsers(${currentPage + 1}); return false;">下一页</a></li>`;
            }

            html += '</ul></nav>';
            container.innerHTML = html;
        }

        // 审核通过
        async function approveUser(userId) {
            const result = await Swal.fire({
                title: '确认通过？',
                text: '确定要通过该用户的注册申请吗？',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#10a37f',
                cancelButtonColor: '#6c757d',
                confirmButtonText: '确认通过',
                cancelButtonText: '取消'
            });

            if (!result.isConfirmed) return;

            try {
                const response = await fetch('<?php echo url('/api/admin.php?action=approve_user'); ?>', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: `user_id=${userId}`
                });

                const data = await response.json();

                if (data.success) {
                    Swal.fire({
                        title: '审核通过',
                        text: '用户已成功通过审核',
                        icon: 'success',
                        timer: 1500
                    });

                    // 移除卡片
                    const card = document.getElementById(`user-${userId}`);
                    if (card) {
                        card.style.opacity = '0';
                        card.style.transform = 'translateX(100px)';
                        setTimeout(() => card.remove(), 300);
                    }

                    // 重新加载列表
                    setTimeout(() => loadPendingUsers(currentPage), 500);
                } else {
                    Swal.fire('错误', data.message, 'error');
                }
            } catch (error) {
                Swal.fire('错误', '操作失败，请稍后再试', 'error');
            }
        }

        // 显示拒绝模态框
        function showRejectModal(userId) {
            document.getElementById('rejectUserId').value = userId;
            document.getElementById('rejectReason').value = '';
            new bootstrap.Modal(document.getElementById('rejectModal')).show();
        }

        // 确认拒绝
        async function confirmReject() {
            const userId = document.getElementById('rejectUserId').value;
            const reason = document.getElementById('rejectReason').value.trim();

            if (!reason) {
                Swal.fire('提示', '请填写拒绝原因', 'warning');
                return;
            }

            try {
                const response = await fetch('<?php echo url('/api/admin.php?action=reject_user'); ?>', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: `user_id=${userId}&reason=${encodeURIComponent(reason)}`
                });

                const data = await response.json();

                if (data.success) {
                    bootstrap.Modal.getInstance(document.getElementById('rejectModal')).hide();

                    Swal.fire({
                        title: '已拒绝',
                        text: '用户注册申请已拒绝',
                        icon: 'info',
                        timer: 1500
                    });

                    // 移除卡片
                    const card = document.getElementById(`user-${userId}`);
                    if (card) {
                        card.style.opacity = '0';
                        card.style.transform = 'translateX(100px)';
                        setTimeout(() => card.remove(), 300);
                    }

                    // 重新加载列表
                    setTimeout(() => loadPendingUsers(currentPage), 500);
                } else {
                    Swal.fire('错误', data.message, 'error');
                }
            } catch (error) {
                Swal.fire('错误', '操作失败，请稍后再试', 'error');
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

        // 页面加载
        document.addEventListener('DOMContentLoaded', () => {
            loadPendingUsers();
        });
    </script>
</body>
</html>
