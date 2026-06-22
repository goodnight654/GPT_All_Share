-- ============================================================
-- GPT Share 数据库结构
-- 课题组 ChatGPT 共享平台
-- ============================================================

-- 创建数据库
CREATE DATABASE IF NOT EXISTS gpt_share
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE gpt_share;

-- ============================================================
-- 用户表
-- ============================================================
CREATE TABLE IF NOT EXISTS users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL COMMENT '用户名',
    password_hash VARCHAR(255) NOT NULL COMMENT '密码哈希',
    email VARCHAR(100) UNIQUE COMMENT '邮箱',
    display_name VARCHAR(100) COMMENT '显示名称',
    role ENUM('user', 'admin') DEFAULT 'user' COMMENT '用户角色',
    daily_limit INT DEFAULT 50 COMMENT '每日消息限制',
    monthly_limit INT DEFAULT 1000 COMMENT '每月消息限制',
    is_active BOOLEAN DEFAULT TRUE COMMENT '是否启用',
    last_login TIMESTAMP NULL COMMENT '最后登录时间',
    login_attempts INT DEFAULT 0 COMMENT '登录失败次数',
    locked_until TIMESTAMP NULL COMMENT '锁定到期时间',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',

    INDEX idx_username (username),
    INDEX idx_email (email),
    INDEX idx_role (role),
    INDEX idx_is_active (is_active)
) ENGINE=InnoDB COMMENT='用户表';

-- ============================================================
-- 对话表
-- ============================================================
CREATE TABLE IF NOT EXISTS conversations (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL COMMENT '用户 ID',
    title VARCHAR(255) COMMENT '对话标题',
    python_session_id VARCHAR(100) COMMENT 'Python 端会话 ID',
    is_active BOOLEAN DEFAULT TRUE COMMENT '是否活跃',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',

    INDEX idx_user_id (user_id),
    INDEX idx_is_active (is_active),
    INDEX idx_created_at (created_at),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB COMMENT='对话表';

-- ============================================================
-- 消息表
-- ============================================================
CREATE TABLE IF NOT EXISTS messages (
    id INT PRIMARY KEY AUTO_INCREMENT,
    conversation_id INT NOT NULL COMMENT '对话 ID',
    role ENUM('user', 'assistant') NOT NULL COMMENT '角色',
    content TEXT NOT NULL COMMENT '消息内容',
    has_images BOOLEAN DEFAULT FALSE COMMENT '是否包含图片',
    image_data LONGTEXT COMMENT '图片数据（Base64）',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',

    INDEX idx_conversation_id (conversation_id),
    INDEX idx_role (role),
    INDEX idx_created_at (created_at),
    FOREIGN KEY (conversation_id) REFERENCES conversations(id) ON DELETE CASCADE
) ENGINE=InnoDB COMMENT='消息表';

-- ============================================================
-- 使用记录表
-- ============================================================
CREATE TABLE IF NOT EXISTS usage_logs (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL COMMENT '用户 ID',
    conversation_id INT COMMENT '对话 ID',
    action_type VARCHAR(50) NOT NULL COMMENT '操作类型',
    tokens_used INT DEFAULT 0 COMMENT '使用的 Token 数',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',

    INDEX idx_user_id (user_id),
    INDEX idx_action_type (action_type),
    INDEX idx_created_at (created_at),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (conversation_id) REFERENCES conversations(id) ON DELETE SET NULL
) ENGINE=InnoDB COMMENT='使用记录表';

-- ============================================================
-- 每日统计表
-- ============================================================
CREATE TABLE IF NOT EXISTS daily_stats (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL COMMENT '用户 ID',
    stat_date DATE NOT NULL COMMENT '统计日期',
    message_count INT DEFAULT 0 COMMENT '消息数量',
    tokens_used INT DEFAULT 0 COMMENT '使用的 Token 数',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',

    UNIQUE KEY unique_user_date (user_id, stat_date),
    INDEX idx_stat_date (stat_date),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB COMMENT='每日统计表';

-- ============================================================
-- 每月统计表
-- ============================================================
CREATE TABLE IF NOT EXISTS monthly_stats (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL COMMENT '用户 ID',
    stat_year INT NOT NULL COMMENT '统计年份',
    stat_month INT NOT NULL COMMENT '统计月份',
    message_count INT DEFAULT 0 COMMENT '消息数量',
    tokens_used INT DEFAULT 0 COMMENT '使用的 Token 数',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',

    UNIQUE KEY unique_user_month (user_id, stat_year, stat_month),
    INDEX idx_stat_year_month (stat_year, stat_month),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB COMMENT='每月统计表';

-- ============================================================
-- 系统配置表
-- ============================================================
CREATE TABLE IF NOT EXISTS system_config (
    id INT PRIMARY KEY AUTO_INCREMENT,
    config_key VARCHAR(100) UNIQUE NOT NULL COMMENT '配置键',
    config_value TEXT COMMENT '配置值',
    description VARCHAR(255) COMMENT '配置说明',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',

    INDEX idx_config_key (config_key)
) ENGINE=InnoDB COMMENT='系统配置表';

-- ============================================================
-- 操作日志表
-- ============================================================
CREATE TABLE IF NOT EXISTS admin_logs (
    id INT PRIMARY KEY AUTO_INCREMENT,
    admin_id INT NOT NULL COMMENT '管理员 ID',
    action VARCHAR(100) NOT NULL COMMENT '操作类型',
    target_type VARCHAR(50) COMMENT '目标类型',
    target_id INT COMMENT '目标 ID',
    details TEXT COMMENT '操作详情',
    ip_address VARCHAR(45) COMMENT 'IP 地址',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',

    INDEX idx_admin_id (admin_id),
    INDEX idx_action (action),
    INDEX idx_created_at (created_at),
    FOREIGN KEY (admin_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB COMMENT='操作日志表';

-- ============================================================
-- 初始数据
-- ============================================================

-- 插入默认管理员账号
-- 默认密码哈希 (bcrypt)，请在首次登录后修改密码
INSERT INTO users (username, password_hash, email, display_name, role, daily_limit, monthly_limit, is_active)
VALUES (
    'admin',
    '$2y$12$LJ3m4ys3Lg7J8eYK5q5q5O5q5q5q5q5q5q5q5q5q5q5q5q5q5q',
    'admin@example.com',
    '系统管理员',
    'admin',
    0,  -- 无限制
    0,  -- 无限制
    TRUE
);

-- 插入默认系统配置
INSERT INTO system_config (config_key, config_value, description) VALUES
('app_name', 'GPT Share', '应用名称'),
('app_version', '1.0.0', '应用版本'),
('default_daily_limit', '50', '默认每日消息限制'),
('default_monthly_limit', '1000', '默认每月消息限制'),
('registration_enabled', '1', '是否允许注册（1=允许，0=禁止）'),
('maintenance_mode', '0', '维护模式（1=开启，0=关闭）'),
('python_backend_url', 'http://127.0.0.1:8501', 'Python 后端地址');

-- ============================================================
-- 创建视图
-- ============================================================

-- 用户今日使用量视图
CREATE OR REPLACE VIEW v_user_today_usage AS
SELECT
    u.id AS user_id,
    u.username,
    u.daily_limit,
    COALESCE(ds.message_count, 0) AS today_messages,
    CASE
        WHEN u.daily_limit = 0 THEN TRUE  -- 无限制
        WHEN COALESCE(ds.message_count, 0) < u.daily_limit THEN TRUE
        ELSE FALSE
    END AS can_send_today
FROM users u
LEFT JOIN daily_stats ds ON u.id = ds.user_id AND ds.stat_date = CURDATE()
WHERE u.is_active = TRUE;

-- 用户本月使用量视图
CREATE OR REPLACE VIEW v_user_month_usage AS
SELECT
    u.id AS user_id,
    u.username,
    u.monthly_limit,
    COALESCE(ms.message_count, 0) AS month_messages,
    CASE
        WHEN u.monthly_limit = 0 THEN TRUE  -- 无限制
        WHEN COALESCE(ms.message_count, 0) < u.monthly_limit THEN TRUE
        ELSE FALSE
    END AS can_send_month
FROM users u
LEFT JOIN monthly_stats ms ON u.id = ms.user_id
    AND ms.stat_year = YEAR(CURDATE())
    AND ms.stat_month = MONTH(CURDATE())
WHERE u.is_active = TRUE;

-- ============================================================
-- 创建存储过程
-- ============================================================

DELIMITER //

-- 记录消息使用量
CREATE PROCEDURE IF NOT EXISTS sp_record_usage(
    IN p_user_id INT,
    IN p_conversation_id INT
)
BEGIN
    DECLARE v_today DATE;
    DECLARE v_year INT;
    DECLARE v_month INT;

    SET v_today = CURDATE();
    SET v_year = YEAR(v_today);
    SET v_month = MONTH(v_today);

    -- 记录使用日志
    INSERT INTO usage_logs (user_id, conversation_id, action_type, tokens_used)
    VALUES (p_user_id, p_conversation_id, 'message', 1);

    -- 更新每日统计
    INSERT INTO daily_stats (user_id, stat_date, message_count, tokens_used)
    VALUES (p_user_id, v_today, 1, 1)
    ON DUPLICATE KEY UPDATE
        message_count = message_count + 1,
        tokens_used = tokens_used + 1;

    -- 更新每月统计
    INSERT INTO monthly_stats (user_id, stat_year, stat_month, message_count, tokens_used)
    VALUES (p_user_id, v_year, v_month, 1, 1)
    ON DUPLICATE KEY UPDATE
        message_count = message_count + 1,
        tokens_used = tokens_used + 1;
END //

-- 检查用户是否可以发送消息
CREATE PROCEDURE IF NOT EXISTS sp_check_usage_limit(
    IN p_user_id INT,
    OUT p_can_send BOOLEAN,
    OUT p_reason VARCHAR(255)
)
BEGIN
    DECLARE v_daily_limit INT;
    DECLARE v_monthly_limit INT;
    DECLARE v_today_count INT;
    DECLARE v_month_count INT;

    -- 获取用户限额
    SELECT daily_limit, monthly_limit
    INTO v_daily_limit, v_monthly_limit
    FROM users
    WHERE id = p_user_id AND is_active = TRUE;

    -- 用户不存在或已禁用
    IF v_daily_limit IS NULL THEN
        SET p_can_send = FALSE;
        SET p_reason = '用户不存在或已禁用';
    ELSE
        -- 获取今日使用量
        SELECT COALESCE(message_count, 0)
        INTO v_today_count
        FROM daily_stats
        WHERE user_id = p_user_id AND stat_date = CURDATE();

        -- 获取本月使用量
        SELECT COALESCE(message_count, 0)
        INTO v_month_count
        FROM monthly_stats
        WHERE user_id = p_user_id
            AND stat_year = YEAR(CURDATE())
            AND stat_month = MONTH(CURDATE());

        -- 检查每日限制
        IF v_daily_limit > 0 AND v_today_count >= v_daily_limit THEN
            SET p_can_send = FALSE;
            SET p_reason = CONCAT('今日消息已达上限（', v_daily_limit, '条）');
        -- 检查每月限制
        ELSEIF v_monthly_limit > 0 AND v_month_count >= v_monthly_limit THEN
            SET p_can_send = FALSE;
            SET p_reason = CONCAT('本月消息已达上限（', v_monthly_limit, '条）');
        ELSE
            SET p_can_send = TRUE;
            SET p_reason = '可以发送';
        END IF;
    END IF;
END //

DELIMITER ;

-- ============================================================
-- 完成
-- ============================================================
