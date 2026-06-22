-- ============================================================
-- 数据库更新：添加注册审核功能
-- ============================================================

USE gpt_share;

-- ============================================================
-- 修改用户表，添加审核状态字段
-- ============================================================
ALTER TABLE users
ADD COLUMN approval_status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending' COMMENT '审核状态' AFTER is_active,
ADD COLUMN approval_reason TEXT COMMENT '审核原因（拒绝时填写）' AFTER approval_status,
ADD COLUMN approved_by INT COMMENT '审核人 ID' AFTER approval_reason,
ADD COLUMN approved_at TIMESTAMP NULL COMMENT '审核时间' AFTER approved_by,
ADD COLUMN registration_ip VARCHAR(45) COMMENT '注册 IP 地址' AFTER approved_at,
ADD COLUMN registration_note TEXT COMMENT '注册备注（用户申请理由）' AFTER registration_ip;

-- 添加索引
ALTER TABLE users
ADD INDEX idx_approval_status (approval_status);

-- ============================================================
-- 创建注册审核通知表
-- ============================================================
CREATE TABLE IF NOT EXISTS registration_notifications (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL COMMENT '申请用户 ID',
    is_read BOOLEAN DEFAULT FALSE COMMENT '是否已读',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',

    INDEX idx_user_id (user_id),
    INDEX idx_is_read (is_read),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB COMMENT='注册审核通知表';

-- ============================================================
-- 修改默认管理员账号（更新密码哈希）
-- ============================================================
-- 更新密码哈希 (请在首次登录后修改密码)
UPDATE users SET
    password_hash = '$2y$12$LJ3m4ys3Lg7J8eYK5q5q5O5q5q5q5q5q5q5q5q5q5q5q5q5q5q',
    approval_status = 'approved',
    is_active = TRUE
WHERE username = 'admin';

-- 如果管理员不存在则插入
INSERT IGNORE INTO users (username, password_hash, email, display_name, role, daily_limit, monthly_limit, is_active, approval_status)
VALUES (
    'admin',
    '$2y$12$LJ3m4ys3Lg7J8eYK5q5q5O5q5q5q5q5q5q5q5q5q5q5q5q5q5q',
    'admin@example.com',
    '系统管理员',
    'admin',
    0,
    0,
    TRUE,
    'approved'
);

-- ============================================================
-- 创建视图：待审核用户列表
-- ============================================================
CREATE OR REPLACE VIEW v_pending_users AS
SELECT
    u.id,
    u.username,
    u.email,
    u.display_name,
    u.registration_ip,
    u.registration_note,
    u.created_at AS registration_time,
    CASE
        WHEN rn.id IS NOT NULL THEN TRUE
        ELSE FALSE
    END AS is_new
FROM users u
LEFT JOIN registration_notifications rn ON u.id = rn.user_id AND rn.is_read = FALSE
WHERE u.approval_status = 'pending'
ORDER BY u.created_at DESC;

-- ============================================================
-- 创建存储过程：审核用户
-- ============================================================
DELIMITER //

CREATE PROCEDURE IF NOT EXISTS sp_approve_user(
    IN p_admin_id INT,
    IN p_user_id INT,
    IN p_action ENUM('approved', 'rejected'),
    IN p_reason TEXT
)
BEGIN
    DECLARE v_username VARCHAR(50);

    -- 获取用户名
    SELECT username INTO v_username FROM users WHERE id = p_user_id;

    IF v_username IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '用户不存在';
    END IF;

    -- 更新用户状态
    UPDATE users SET
        approval_status = p_action,
        approval_reason = p_reason,
        approved_by = p_admin_id,
        approved_at = CURRENT_TIMESTAMP,
        is_active = IF(p_action = 'approved', TRUE, FALSE)
    WHERE id = p_user_id;

    -- 标记通知为已读
    UPDATE registration_notifications SET is_read = TRUE WHERE user_id = p_user_id;

    -- 记录管理员操作日志
    INSERT INTO admin_logs (admin_id, action, target_type, target_id, details, ip_address)
    VALUES (
        p_admin_id,
        IF(p_action = 'approved', 'approve_user', 'reject_user'),
        'user',
        p_user_id,
        CONCAT('审核用户: ', v_username, IF(p_reason IS NOT NULL, CONCAT(', 原因: ', p_reason), '')),
        NULL
    );
END //

DELIMITER ;
