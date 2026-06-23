"""
SQLite database layer for GPT Share.

Provides thread-safe access to all tables, user management,
usage tracking, and admin operations.
"""

import sqlite3
import os
import hashlib
import secrets
import logging
from datetime import datetime, date
from contextlib import contextmanager

import config

logger = logging.getLogger(__name__)

# ============================================================
# Connection helpers
# ============================================================

def _get_conn():
    """Get a thread-local SQLite connection with WAL mode."""
    conn = sqlite3.connect(config.DB_PATH, timeout=10)
    conn.row_factory = sqlite3.Row
    conn.execute("PRAGMA journal_mode=WAL")
    conn.execute("PRAGMA foreign_keys=ON")
    return conn

@contextmanager
def get_db():
    """Context manager for database operations with auto-commit/rollback."""
    conn = _get_conn()
    try:
        yield conn
        conn.commit()
    except Exception:
        conn.rollback()
        raise
    finally:
        conn.close()

# ============================================================
# Initialization
# ============================================================

def init_db():
    """Create all tables and seed default admin if not exists."""
    with get_db() as db:
        db.executescript("""
            CREATE TABLE IF NOT EXISTS users (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                username VARCHAR(50) UNIQUE NOT NULL,
                password_hash VARCHAR(255) NOT NULL,
                email VARCHAR(100) UNIQUE,
                display_name VARCHAR(100),
                role TEXT NOT NULL DEFAULT 'user' CHECK(role IN ('user','admin')),
                daily_limit INTEGER NOT NULL DEFAULT 50,
                monthly_limit INTEGER NOT NULL DEFAULT 1000,
                is_active INTEGER NOT NULL DEFAULT 0,
                approval_status TEXT NOT NULL DEFAULT 'pending'
                    CHECK(approval_status IN ('pending','approved','rejected')),
                approval_reason TEXT,
                approved_by INTEGER,
                approved_at TEXT,
                registration_ip VARCHAR(45),
                registration_note TEXT,
                last_login TEXT,
                login_attempts INTEGER NOT NULL DEFAULT 0,
                locked_until TEXT,
                created_at TEXT NOT NULL DEFAULT (datetime('now','localtime')),
                updated_at TEXT NOT NULL DEFAULT (datetime('now','localtime')),
                FOREIGN KEY (approved_by) REFERENCES users(id) ON DELETE SET NULL
            );

            CREATE TABLE IF NOT EXISTS conversations (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER NOT NULL,
                title VARCHAR(255) NOT NULL DEFAULT '新对话',
                is_active INTEGER NOT NULL DEFAULT 1,
                created_at TEXT NOT NULL DEFAULT (datetime('now','localtime')),
                updated_at TEXT NOT NULL DEFAULT (datetime('now','localtime')),
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
            );

            CREATE TABLE IF NOT EXISTS messages (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                conversation_id INTEGER NOT NULL,
                role TEXT NOT NULL CHECK(role IN ('user','assistant')),
                content TEXT,
                has_images INTEGER NOT NULL DEFAULT 0,
                image_data TEXT,
                created_at TEXT NOT NULL DEFAULT (datetime('now','localtime')),
                FOREIGN KEY (conversation_id) REFERENCES conversations(id) ON DELETE CASCADE
            );

            CREATE TABLE IF NOT EXISTS usage_logs (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER NOT NULL,
                conversation_id INTEGER,
                action_type VARCHAR(50) NOT NULL DEFAULT 'message',
                created_at TEXT NOT NULL DEFAULT (datetime('now','localtime')),
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                FOREIGN KEY (conversation_id) REFERENCES conversations(id) ON DELETE SET NULL
            );

            CREATE TABLE IF NOT EXISTS daily_stats (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER NOT NULL,
                stat_date TEXT NOT NULL,
                message_count INTEGER NOT NULL DEFAULT 0,
                UNIQUE(user_id, stat_date),
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
            );

            CREATE TABLE IF NOT EXISTS monthly_stats (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER NOT NULL,
                stat_year INTEGER NOT NULL,
                stat_month INTEGER NOT NULL,
                message_count INTEGER NOT NULL DEFAULT 0,
                UNIQUE(user_id, stat_year, stat_month),
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
            );

            CREATE TABLE IF NOT EXISTS admin_logs (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                admin_id INTEGER NOT NULL,
                action VARCHAR(100) NOT NULL,
                target_type VARCHAR(50),
                target_id INTEGER,
                details TEXT,
                ip_address VARCHAR(45),
                created_at TEXT NOT NULL DEFAULT (datetime('now','localtime')),
                FOREIGN KEY (admin_id) REFERENCES users(id) ON DELETE CASCADE
            );

            CREATE TABLE IF NOT EXISTS system_config (
                config_key VARCHAR(100) PRIMARY KEY,
                config_value TEXT,
                description VARCHAR(255),
                updated_at TEXT NOT NULL DEFAULT (datetime('now','localtime'))
            );

            CREATE INDEX IF NOT EXISTS idx_users_username ON users(username);
            CREATE INDEX IF NOT EXISTS idx_users_role ON users(role);
            CREATE INDEX IF NOT EXISTS idx_users_approval ON users(approval_status);
            CREATE INDEX IF NOT EXISTS idx_conversations_user ON conversations(user_id);
            CREATE INDEX IF NOT EXISTS idx_messages_conv ON messages(conversation_id);
            CREATE INDEX IF NOT EXISTS idx_usage_user ON usage_logs(user_id);
            CREATE INDEX IF NOT EXISTS idx_daily_user ON daily_stats(user_id, stat_date);
            CREATE INDEX IF NOT EXISTS idx_monthly_user ON monthly_stats(user_id, stat_year, stat_month);
        """)

        # Seed default admin if not exists
        admin = db.execute("SELECT id FROM users WHERE username = 'admin'").fetchone()
        if not admin:
            pw_hash = hash_password("admin123")
            db.execute("""
                INSERT INTO users (username, password_hash, email, display_name, role,
                    daily_limit, monthly_limit, is_active, approval_status)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            """, ("admin", pw_hash, "admin@example.com", "系统管理员", "admin",
                  0, 0, 1, "approved"))
            logger.info("Default admin user created (admin / admin123)")

        # Seed default system config
        defaults = {
            "registration_enabled": ("true", "是否允许新用户注册"),
            "default_daily_limit": (str(config.DEFAULT_DAILY_LIMIT), "新用户默认每日消息限制"),
            "default_monthly_limit": (str(config.DEFAULT_MONTHLY_LIMIT), "新用户默认每月消息限制"),
        }
        for key, (val, desc) in defaults.items():
            existing = db.execute("SELECT config_key FROM system_config WHERE config_key = ?", (key,)).fetchone()
            if not existing:
                db.execute("INSERT INTO system_config (config_key, config_value, description) VALUES (?, ?, ?)",
                           (key, val, desc))

    logger.info(f"Database initialized at {config.DB_PATH}")

# ============================================================
# Password hashing (PBKDF2-SHA256, no external deps)
# ============================================================

def hash_password(password: str) -> str:
    """Hash a password with PBKDF2-SHA256 and random salt."""
    salt = secrets.token_hex(16)
    dk = hashlib.pbkdf2_hmac('sha256', password.encode(), salt.encode(), 100000)
    return f"pbkdf2:sha256:100000${salt}${dk.hex()}"

def verify_password(password: str, pw_hash: str) -> bool:
    """Verify a password against a PBKDF2-SHA256 hash."""
    try:
        parts = pw_hash.split('$')
        salt = parts[1]
        stored_dk = parts[2]
        dk = hashlib.pbkdf2_hmac('sha256', password.encode(), salt.encode(), 100000)
        return secrets.compare_digest(dk.hex(), stored_dk)
    except Exception:
        return False

# ============================================================
# User operations
# ============================================================

def get_user_by_username(username: str):
    """Fetch a user by username."""
    with get_db() as db:
        return db.execute("SELECT * FROM users WHERE username = ?", (username,)).fetchone()

def get_user_by_id(user_id: int):
    """Fetch a user by ID."""
    with get_db() as db:
        return db.execute("SELECT * FROM users WHERE id = ?", (user_id,)).fetchone()

def create_user(username: str, password: str, email: str = None,
                display_name: str = None, note: str = None, ip: str = None) -> int:
    """Create a new user with pending approval status. Returns user ID."""
    pw_hash = hash_password(password)
    with get_db() as db:
        cursor = db.execute("""
            INSERT INTO users (username, password_hash, email, display_name,
                role, daily_limit, monthly_limit, is_active, approval_status,
                registration_ip, registration_note)
            VALUES (?, ?, ?, ?, 'user', ?, ?, 0, 'pending', ?, ?)
        """, (username, pw_hash, email, display_name or username,
              config.DEFAULT_DAILY_LIMIT, config.DEFAULT_MONTHLY_LIMIT, ip, note))
        return cursor.lastrowid

def update_user_login(user_id: int):
    """Update last_login and reset login_attempts on successful login."""
    with get_db() as db:
        db.execute("""
            UPDATE users SET last_login = datetime('now','localtime'),
                login_attempts = 0, locked_until = NULL,
                updated_at = datetime('now','localtime')
            WHERE id = ?
        """, (user_id,))

def increment_login_attempts(user_id: int) -> int:
    """Increment failed login attempts. Returns new count."""
    with get_db() as db:
        db.execute("""
            UPDATE users SET login_attempts = login_attempts + 1,
                updated_at = datetime('now','localtime')
            WHERE id = ?
        """, (user_id,))
        row = db.execute("SELECT login_attempts FROM users WHERE id = ?", (user_id,)).fetchone()
        return row['login_attempts'] if row else 0

def lock_user(user_id: int):
    """Lock user account for LOGIN_LOCKOUT_TIME seconds."""
    with get_db() as db:
        db.execute(f"""
            UPDATE users SET locked_until = datetime('now','localtime','+{config.LOGIN_LOCKOUT_TIME} seconds'),
                updated_at = datetime('now','localtime')
            WHERE id = ?
        """, (user_id,))

def update_user_profile(user_id: int, display_name: str = None, email: str = None):
    """Update user display_name and/or email."""
    fields, params = [], []
    if display_name is not None:
        fields.append("display_name = ?")
        params.append(display_name)
    if email is not None:
        fields.append("email = ?")
        params.append(email)
    if not fields:
        return
    fields.append("updated_at = datetime('now','localtime')")
    params.append(user_id)
    with get_db() as db:
        db.execute(f"UPDATE users SET {', '.join(fields)} WHERE id = ?", params)

def change_user_password(user_id: int, new_password: str):
    """Change user password."""
    pw_hash = hash_password(new_password)
    with get_db() as db:
        db.execute("UPDATE users SET password_hash = ?, updated_at = datetime('now','localtime') WHERE id = ?",
                   (pw_hash, user_id))

# ============================================================
# Admin user operations
# ============================================================

def get_pending_users(page: int = 1, per_page: int = 20):
    """Get paginated list of pending users."""
    offset = (page - 1) * per_page
    with get_db() as db:
        rows = db.execute("""
            SELECT id, username, email, display_name, registration_ip,
                   registration_note, created_at
            FROM users WHERE approval_status = 'pending'
            ORDER BY created_at DESC LIMIT ? OFFSET ?
        """, (per_page, offset)).fetchall()
        total = db.execute("SELECT COUNT(*) as c FROM users WHERE approval_status = 'pending'").fetchone()['c']
        return {"users": [dict(r) for r in rows], "total": total, "page": page, "per_page": per_page}

def approve_user(admin_id: int, user_id: int, action: str, reason: str = None, ip: str = None):
    """Approve or reject a pending user."""
    if action not in ('approved', 'rejected'):
        raise ValueError("action must be 'approved' or 'rejected'")
    with get_db() as db:
        user = db.execute("SELECT id, approval_status FROM users WHERE id = ?", (user_id,)).fetchone()
        if not user:
            raise ValueError("用户不存在")
        if user['approval_status'] != 'pending':
            raise ValueError("该用户不在待审批状态")

        is_active = 1 if action == 'approved' else 0
        db.execute("""
            UPDATE users SET approval_status = ?, is_active = ?, approval_reason = ?,
                approved_by = ?, approved_at = datetime('now','localtime'),
                updated_at = datetime('now','localtime')
            WHERE id = ?
        """, (action, is_active, reason, admin_id, user_id))

        db.execute("""
            INSERT INTO admin_logs (admin_id, action, target_type, target_id, details, ip_address)
            VALUES (?, ?, 'user', ?, ?, ?)
        """, (admin_id, f"user_{action}", user_id, reason, ip))

def get_users_list(page: int = 1, per_page: int = 20, search: str = None, status: str = None):
    """Get paginated user list with optional search and status filter."""
    offset = (page - 1) * per_page
    conditions, params = ["role != 'admin'"], []
    if search:
        conditions.append("(username LIKE ? OR email LIKE ? OR display_name LIKE ?)")
        s = f"%{search}%"
        params.extend([s, s, s])
    if status and status != 'all':
        conditions.append("approval_status = ?")
        params.append(status)
    where = " AND ".join(conditions)
    with get_db() as db:
        rows = db.execute(f"""
            SELECT id, username, email, display_name, role, daily_limit, monthly_limit,
                   is_active, approval_status, last_login, created_at
            FROM users WHERE {where}
            ORDER BY created_at DESC LIMIT ? OFFSET ?
        """, params + [per_page, offset]).fetchall()
        total = db.execute(f"SELECT COUNT(*) as c FROM users WHERE {where}", params).fetchone()['c']
        return {"users": [dict(r) for r in rows], "total": total, "page": page, "per_page": per_page}

def toggle_user_active(admin_id: int, user_id: int, ip: str = None):
    """Toggle user is_active status."""
    with get_db() as db:
        user = db.execute("SELECT id, is_active, role FROM users WHERE id = ?", (user_id,)).fetchone()
        if not user:
            raise ValueError("用户不存在")
        if user['role'] == 'admin':
            raise ValueError("不能禁用管理员账号")
        new_state = 0 if user['is_active'] else 1
        db.execute("UPDATE users SET is_active = ?, updated_at = datetime('now','localtime') WHERE id = ?",
                   (new_state, user_id))
        action = "enable_user" if new_state else "disable_user"
        db.execute("INSERT INTO admin_logs (admin_id, action, target_type, target_id, ip_address) VALUES (?,?,?,?,?)",
                   (admin_id, action, "user", user_id, ip))
        return new_state

def update_user_limits(admin_id: int, user_id: int, daily_limit: int = None,
                       monthly_limit: int = None, display_name: str = None,
                       email: str = None, ip: str = None):
    """Admin update user limits and info."""
    fields, params = [], []
    if daily_limit is not None:
        fields.append("daily_limit = ?"); params.append(daily_limit)
    if monthly_limit is not None:
        fields.append("monthly_limit = ?"); params.append(monthly_limit)
    if display_name is not None:
        fields.append("display_name = ?"); params.append(display_name)
    if email is not None:
        fields.append("email = ?"); params.append(email)
    if not fields:
        return
    fields.append("updated_at = datetime('now','localtime')")
    params.append(user_id)
    with get_db() as db:
        db.execute(f"UPDATE users SET {', '.join(fields)} WHERE id = ?", params)
        db.execute("INSERT INTO admin_logs (admin_id, action, target_type, target_id, ip_address) VALUES (?,?,?,?,?)",
                   (admin_id, "update_user", "user", user_id, ip))

def get_admin_stats():
    """Get dashboard statistics for admin."""
    with get_db() as db:
        today = date.today().isoformat()
        year, month = date.today().year, date.today().month
        total = db.execute("SELECT COUNT(*) as c FROM users WHERE role != 'admin'").fetchone()['c']
        active = db.execute("SELECT COUNT(*) as c FROM users WHERE role != 'admin' AND is_active = 1").fetchone()['c']
        pending = db.execute("SELECT COUNT(*) as c FROM users WHERE approval_status = 'pending'").fetchone()['c']
        rejected = db.execute("SELECT COUNT(*) as c FROM users WHERE approval_status = 'rejected'").fetchone()['c']
        today_msgs = db.execute("SELECT COALESCE(SUM(message_count),0) as c FROM daily_stats WHERE stat_date = ?", (today,)).fetchone()['c']
        month_msgs = db.execute("SELECT COALESCE(SUM(message_count),0) as c FROM monthly_stats WHERE stat_year = ? AND stat_month = ?", (year, month)).fetchone()['c']
        top_users = db.execute("""
            SELECT u.username, u.display_name, COALESCE(s.message_count, 0) as msg_count
            FROM users u LEFT JOIN monthly_stats s ON u.id = s.user_id AND s.stat_year = ? AND s.stat_month = ?
            WHERE u.role != 'admin' AND u.is_active = 1
            ORDER BY s.message_count DESC LIMIT 10
        """, (year, month)).fetchall()
        return {
            "total_users": total, "active_users": active,
            "pending_users": pending, "rejected_users": rejected,
            "today_messages": today_msgs, "month_messages": month_msgs,
            "top_users": [dict(r) for r in top_users],
        }

# ============================================================
# Usage tracking
# ============================================================

def check_usage_limit(user_id: int) -> dict:
    """Check if user can send more messages. Returns {can_send, reason, today, month}."""
    user = get_user_by_id(user_id)
    if not user:
        return {"can_send": False, "reason": "用户不存在"}
    if user['role'] == 'admin':
        return {"can_send": True, "reason": "", "today": {"used": 0, "limit": 0}, "month": {"used": 0, "limit": 0}}

    today = date.today().isoformat()
    year, month = date.today().year, date.today().month
    daily_limit = user['daily_limit']
    monthly_limit = user['monthly_limit']

    with get_db() as db:
        today_row = db.execute("SELECT COALESCE(message_count,0) as c FROM daily_stats WHERE user_id = ? AND stat_date = ?",
                               (user_id, today)).fetchone()
        today_used = today_row['c'] if today_row else 0
        month_row = db.execute("SELECT COALESCE(message_count,0) as c FROM monthly_stats WHERE user_id = ? AND stat_year = ? AND stat_month = ?",
                               (user_id, year, month)).fetchone()
        month_used = month_row['c'] if month_row else 0

    if daily_limit > 0 and today_used >= daily_limit:
        return {"can_send": False, "reason": f"今日消息已达上限 ({daily_limit} 条)",
                "today": {"used": today_used, "limit": daily_limit},
                "month": {"used": month_used, "limit": monthly_limit}}
    if monthly_limit > 0 and month_used >= monthly_limit:
        return {"can_send": False, "reason": f"本月消息已达上限 ({monthly_limit} 条)",
                "today": {"used": today_used, "limit": daily_limit},
                "month": {"used": month_used, "limit": monthly_limit}}
    return {"can_send": True, "reason": "",
            "today": {"used": today_used, "limit": daily_limit},
            "month": {"used": month_used, "limit": monthly_limit}}

def record_usage(user_id: int, conversation_id: int = None):
    """Record a message usage and update daily/monthly stats."""
    today = date.today().isoformat()
    year, month = date.today().year, date.today().month
    with get_db() as db:
        db.execute("INSERT INTO usage_logs (user_id, conversation_id, action_type) VALUES (?, ?, 'message')",
                   (user_id, conversation_id))
        db.execute("""
            INSERT INTO daily_stats (user_id, stat_date, message_count) VALUES (?, ?, 1)
            ON CONFLICT(user_id, stat_date) DO UPDATE SET message_count = message_count + 1
        """, (user_id, today))
        db.execute("""
            INSERT INTO monthly_stats (user_id, stat_year, stat_month, message_count) VALUES (?, ?, ?, 1)
            ON CONFLICT(user_id, stat_year, stat_month) DO UPDATE SET message_count = message_count + 1
        """, (user_id, year, month))

# ============================================================
# Conversation operations
# ============================================================

def create_conversation(user_id: int, title: str = "新对话") -> int:
    """Create a new conversation. Returns conversation ID."""
    with get_db() as db:
        cursor = db.execute("INSERT INTO conversations (user_id, title) VALUES (?, ?)", (user_id, title))
        return cursor.lastrowid

def get_user_conversations(user_id: int, limit: int = 50):
    """Get user's conversations."""
    with get_db() as db:
        rows = db.execute("""
            SELECT id, title, created_at, updated_at FROM conversations
            WHERE user_id = ? AND is_active = 1
            ORDER BY updated_at DESC LIMIT ?
        """, (user_id, limit)).fetchall()
        return [dict(r) for r in rows]

def update_conversation_title(conv_id: int, title: str):
    """Update conversation title."""
    with get_db() as db:
        db.execute("UPDATE conversations SET title = ?, updated_at = datetime('now','localtime') WHERE id = ?",
                   (title, conv_id))

def delete_conversation(user_id: int, conv_id: int):
    """Soft-delete a conversation."""
    with get_db() as db:
        db.execute("UPDATE conversations SET is_active = 0, updated_at = datetime('now','localtime') WHERE id = ? AND user_id = ?",
                   (conv_id, user_id))

# ============================================================
# Message operations
# ============================================================

def save_message(conversation_id: int, role: str, content: str, has_images: bool = False, image_data: str = None):
    """Save a message to a conversation."""
    with get_db() as db:
        db.execute("""
            INSERT INTO messages (conversation_id, role, content, has_images, image_data)
            VALUES (?, ?, ?, ?, ?)
        """, (conversation_id, role, content, 1 if has_images else 0, image_data))

def get_conversation_messages(conv_id: int, user_id: int):
    """Get messages for a conversation (with ownership check)."""
    with get_db() as db:
        conv = db.execute("SELECT id FROM conversations WHERE id = ? AND user_id = ? AND is_active = 1",
                          (conv_id, user_id)).fetchone()
        if not conv:
            return None
        rows = db.execute("""
            SELECT id, role, content, has_images, image_data, created_at
            FROM messages WHERE conversation_id = ?
            ORDER BY created_at ASC
        """, (conv_id,)).fetchall()
        return [dict(r) for r in rows]

# ============================================================
# System config
# ============================================================

def get_config(key: str, default=None):
    """Get a system config value."""
    with get_db() as db:
        row = db.execute("SELECT config_value FROM system_config WHERE config_key = ?", (key,)).fetchone()
        return row['config_value'] if row else default

def set_config(key: str, value: str):
    """Set a system config value."""
    with get_db() as db:
        db.execute("""
            INSERT INTO system_config (config_key, config_value, updated_at) VALUES (?, ?, datetime('now','localtime'))
            ON CONFLICT(config_key) DO UPDATE SET config_value = ?, updated_at = datetime('now','localtime')
        """, (key, value, value))
