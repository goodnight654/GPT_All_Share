<?php
/**
 * 注册页面
 *
 * GPT Share - 课题组 ChatGPT 共享平台
 */

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

// 如果已登录，跳转到首页
if (isLoggedIn()) {
    redirect(url('/'));
}

// 检查是否允许注册
$registrationEnabled = getConfig('registration_enabled', '1');
if ($registrationEnabled !== '1') {
    setFlash('error', '系统暂不开放注册');
    redirect(url('/login.php'));
}

$error = getFlash('error');
$success = getFlash('success');
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>注册 - <?php echo escape(APP_NAME); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .register-card {
            background: white;
            border-radius: 16px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            overflow: hidden;
            width: 100%;
            max-width: 480px;
        }
        .register-header {
            background: linear-gradient(135deg, #10a37f 0%, #0d8c6d 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }
        .register-header h1 {
            margin: 0;
            font-size: 24px;
            font-weight: 600;
        }
        .register-header p {
            margin: 10px 0 0;
            opacity: 0.9;
            font-size: 14px;
        }
        .register-body {
            padding: 30px;
        }
        .form-floating {
            margin-bottom: 16px;
        }
        .btn-register {
            background: linear-gradient(135deg, #10a37f 0%, #0d8c6d 100%);
            border: none;
            padding: 12px;
            font-weight: 600;
            font-size: 16px;
            border-radius: 8px;
            width: 100%;
            transition: transform 0.2s, box-shadow 0.2s;
        }
        .btn-register:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(16, 163, 127, 0.3);
            background: linear-gradient(135deg, #0d8c6d 0%, #0a7560 100%);
        }
        .register-footer {
            text-align: center;
            padding: 20px 30px;
            background: #f8f9fa;
            border-top: 1px solid #eee;
        }
        .register-footer a {
            color: #10a37f;
            text-decoration: none;
            font-weight: 500;
        }
        .register-footer a:hover {
            text-decoration: underline;
        }
        .alert {
            border-radius: 8px;
            margin-bottom: 20px;
        }
        .logo-icon {
            font-size: 48px;
            margin-bottom: 10px;
        }
        .password-strength {
            height: 4px;
            border-radius: 2px;
            margin-top: 8px;
            transition: all 0.3s;
        }
        .password-strength.weak { background: #dc3545; width: 33%; }
        .password-strength.medium { background: #ffc107; width: 66%; }
        .password-strength.strong { background: #198754; width: 100%; }
        .password-feedback {
            font-size: 12px;
            margin-top: 4px;
            color: #6c757d;
        }
    </style>
</head>
<body>
    <div class="register-card">
        <div class="register-header">
            <div class="logo-icon">
                <i class="fas fa-user-plus"></i>
            </div>
            <h1>注册 <?php echo escape(APP_NAME); ?></h1>
            <p>创建您的账号，开始使用 ChatGPT</p>
        </div>

        <div class="register-body">
            <?php if ($error): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="fas fa-exclamation-circle me-2"></i>
                    <?php echo escape($error); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="fas fa-check-circle me-2"></i>
                    <?php echo escape($success); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <form id="registerForm" method="POST" action="<?php echo url('/api/auth.php?action=register'); ?>">
                <div class="form-floating">
                    <input type="text" class="form-control" id="username" name="username" placeholder="用户名" required autofocus
                           pattern="[a-zA-Z0-9_]{3,50}" title="3-50个字符，只能包含字母、数字和下划线">
                    <label for="username"><i class="fas fa-user me-2"></i>用户名</label>
                    <div class="form-text">3-50个字符，只能包含字母、数字和下划线</div>
                </div>

                <div class="form-floating">
                    <input type="text" class="form-control" id="display_name" name="display_name" placeholder="显示名称（可选）">
                    <label for="display_name"><i class="fas fa-id-card me-2"></i>显示名称（可选）</label>
                </div>

                <div class="form-floating">
                    <input type="email" class="form-control" id="email" name="email" placeholder="邮箱（可选）">
                    <label for="email"><i class="fas fa-envelope me-2"></i>邮箱（可选）</label>
                </div>

                <div class="form-floating">
                    <textarea class="form-control" id="note" name="note" placeholder="申请理由" required
                              style="height: 100px; resize: vertical;"></textarea>
                    <label for="note"><i class="fas fa-comment-dots me-2"></i>申请理由 <span class="text-danger">*</span></label>
                    <div class="form-text">请简要说明您的身份和使用目的，以便管理员审核</div>
                </div>

                <div class="alert alert-info small mb-3">
                    <i class="fas fa-info-circle me-2"></i>
                    <strong>注意：</strong>注册后需要管理员审核通过才能使用，审核结果将通过邮件或站内通知告知。
                </div>

                <div class="form-floating">
                    <input type="password" class="form-control" id="password" name="password" placeholder="密码" required
                           minlength="8">
                    <label for="password"><i class="fas fa-lock me-2"></i>密码</label>
                    <div class="password-strength" id="passwordStrength"></div>
                    <div class="password-feedback" id="passwordFeedback">至少8个字符</div>
                </div>

                <div class="form-floating">
                    <input type="password" class="form-control" id="password_confirm" name="password_confirm" placeholder="确认密码" required>
                    <label for="password_confirm"><i class="fas fa-lock me-2"></i>确认密码</label>
                </div>

                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" id="agree" required>
                    <label class="form-check-label" for="agree">
                        我已阅读并同意 <a href="#" data-bs-toggle="modal" data-bs-target="#termsModal">使用条款</a>
                    </label>
                </div>

                <button type="submit" class="btn btn-primary btn-register">
                    <i class="fas fa-user-plus me-2"></i>注 册
                </button>
            </form>
        </div>

        <div class="register-footer">
            已有账号？<a href="<?php echo url('/login.php'); ?>">立即登录</a>
        </div>
    </div>

    <!-- 使用条款模态框 -->
    <div class="modal fade" id="termsModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">使用条款</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <h6>1. 服务说明</h6>
                    <p>本平台为课题组内部 ChatGPT 共享服务，仅供学术研究使用。</p>

                    <h6>2. 使用规范</h6>
                    <ul>
                        <li>请勿用于商业用途</li>
                        <li>请勿滥用服务资源</li>
                        <li>请遵守学术诚信规范</li>
                        <li>请勿传播违法违规内容</li>
                    </ul>

                    <h6>3. 额度限制</h6>
                    <p>每位用户有每日和每月的消息额度限制，超出限制将无法使用服务。</p>

                    <h6>4. 免责声明</h6>
                    <p>本平台不对 AI 生成内容的准确性和合法性负责，请用户自行判断。</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-primary" data-bs-dismiss="modal">我已了解</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // 密码强度检测
        const passwordInput = document.getElementById('password');
        const strengthBar = document.getElementById('passwordStrength');
        const feedback = document.getElementById('passwordFeedback');

        passwordInput.addEventListener('input', function() {
            const password = this.value;
            let strength = 0;

            if (password.length >= 8) strength++;
            if (/[A-Z]/.test(password)) strength++;
            if (/[a-z]/.test(password)) strength++;
            if (/[0-9]/.test(password)) strength++;
            if (/[^A-Za-z0-9]/.test(password)) strength++;

            strengthBar.className = 'password-strength';
            if (password.length === 0) {
                feedback.textContent = '至少8个字符';
            } else if (strength <= 2) {
                strengthBar.classList.add('weak');
                feedback.textContent = '密码强度：弱';
                feedback.style.color = '#dc3545';
            } else if (strength <= 3) {
                strengthBar.classList.add('medium');
                feedback.textContent = '密码强度：中';
                feedback.style.color = '#ffc107';
            } else {
                strengthBar.classList.add('strong');
                feedback.textContent = '密码强度：强';
                feedback.style.color = '#198754';
            }
        });

        // 表单提交
        document.getElementById('registerForm').addEventListener('submit', async function(e) {
            e.preventDefault();

            const form = this;
            const submitBtn = form.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;

            // 验证密码
            const password = document.getElementById('password').value;
            const passwordConfirm = document.getElementById('password_confirm').value;

            if (password !== passwordConfirm) {
                showError('两次输入的密码不一致');
                return;
            }

            // 禁用按钮
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>注册中...';

            try {
                const formData = new FormData(form);
                const response = await fetch(form.action, {
                    method: 'POST',
                    body: formData
                });

                const result = await response.json();

                if (result.success) {
                    showSuccess('注册成功！正在跳转到登录页面...');
                    setTimeout(() => {
                        window.location.href = '<?php echo url('/login.php'); ?>';
                    }, 1500);
                } else {
                    showError(result.message);
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = originalText;
                }
            } catch (error) {
                showError('网络错误，请稍后再试');
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalText;
            }
        });

        function showError(message) {
            const existingAlert = document.querySelector('.alert');
            if (existingAlert) {
                existingAlert.remove();
            }

            const alertDiv = document.createElement('div');
            alertDiv.className = 'alert alert-danger alert-dismissible fade show';
            alertDiv.role = 'alert';
            alertDiv.innerHTML = `
                <i class="fas fa-exclamation-circle me-2"></i>
                ${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            `;

            const form = document.getElementById('registerForm');
            form.parentNode.insertBefore(alertDiv, form);
        }

        function showSuccess(message) {
            const existingAlert = document.querySelector('.alert');
            if (existingAlert) {
                existingAlert.remove();
            }

            const alertDiv = document.createElement('div');
            alertDiv.className = 'alert alert-success alert-dismissible fade show';
            alertDiv.role = 'alert';
            alertDiv.innerHTML = `
                <i class="fas fa-check-circle me-2"></i>
                ${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            `;

            const form = document.getElementById('registerForm');
            form.parentNode.insertBefore(alertDiv, form);
        }
    </script>
</body>
</html>
