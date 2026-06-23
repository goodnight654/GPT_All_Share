"""
Authentication and session management for GPT Share.

Provides cookie-based session tokens stored in a server-side dict.
No external dependencies — uses standard library only.
"""

import secrets
import time
import logging
from functools import wraps
from http.cookies import SimpleCookie

import config
import database as db

logger = logging.getLogger(__name__)

# In-memory session store: {token: {user_id, username, role, created_at}}
_sessions: dict = {}

# ============================================================
# Session management
# ============================================================

def create_session(user_id: int, username: str, role: str) -> str:
    """Create a new session and return the token."""
    # Clean expired sessions periodically
    _clean_expired()
    token = secrets.token_hex(32)
    _sessions[token] = {
        "user_id": user_id,
        "username": username,
        "role": role,
        "created_at": time.time(),
    }
    logger.info(f"Session created for user '{username}' (id={user_id})")
    return token

def validate_session(token: str) -> dict | None:
    """Validate a session token. Returns user info dict or None."""
    if not token or token not in _sessions:
        return None
    session = _sessions[token]
    if time.time() - session["created_at"] > config.SESSION_LIFETIME:
        del _sessions[token]
        return None
    return session

def destroy_session(token: str):
    """Destroy a session."""
    if token in _sessions:
        user = _sessions[token]
        logger.info(f"Session destroyed for user '{user['username']}'")
        del _sessions[token]

def _clean_expired():
    """Remove expired sessions."""
    now = time.time()
    expired = [t for t, s in _sessions.items() if now - s["created_at"] > config.SESSION_LIFETIME]
    for t in expired:
        del _sessions[t]

# ============================================================
# Cookie helpers
# ============================================================

SESSION_COOKIE = "gpt_session"

def parse_cookies(cookie_header: str) -> dict:
    """Parse Cookie header string into a dict."""
    cookies = {}
    if not cookie_header:
        return cookies
    for pair in cookie_header.split(";"):
        pair = pair.strip()
        if "=" in pair:
            k, v = pair.split("=", 1)
            cookies[k.strip()] = v.strip()
    return cookies

def get_session_token_from_request(handler) -> str | None:
    """Extract session token from request cookies."""
    cookie_header = handler.headers.get("Cookie", "")
    cookies = parse_cookies(cookie_header)
    return cookies.get(SESSION_COOKIE)

def set_session_cookie(handler, token: str):
    """Set the session cookie on the response."""
    handler.send_header("Set-Cookie",
        f"{SESSION_COOKIE}={token}; Path=/; HttpOnly; SameSite=Lax; Max-Age={config.SESSION_LIFETIME}")

def clear_session_cookie(handler):
    """Clear the session cookie."""
    handler.send_header("Set-Cookie", f"{SESSION_COOKIE}=; Path=/; HttpOnly; Max-Age=0")

def get_set_cookie_header(token: str) -> str:
    """Return a Set-Cookie header value string (for use with send_json_response extra_headers)."""
    return f"{SESSION_COOKIE}={token}; Path=/; HttpOnly; SameSite=Lax; Max-Age={config.SESSION_LIFETIME}"

def get_clear_cookie_header() -> str:
    """Return a Set-Cookie header value string to clear the session."""
    return f"{SESSION_COOKIE}=; Path=/; HttpOnly; Max-Age=0"

# ============================================================
# Auth decorators for request handlers
# ============================================================

def login_required(handler_method):
    """Decorator: require logged-in user. Sets handler.current_user on success."""
    @wraps(handler_method)
    def wrapper(handler, *args, **kwargs):
        token = get_session_token_from_request(handler)
        session = validate_session(token)
        if not session:
            handler.send_json_response({"success": False, "message": "请先登录"}, status_code=401)
            return
        handler.current_user = session
        return handler_method(handler, *args, **kwargs)
    return wrapper

def admin_required(handler_method):
    """Decorator: require admin role."""
    @wraps(handler_method)
    def wrapper(handler, *args, **kwargs):
        token = get_session_token_from_request(handler)
        session = validate_session(token)
        if not session:
            handler.send_json_response({"success": False, "message": "请先登录"}, status_code=401)
            return
        if session["role"] != "admin":
            handler.send_json_response({"success": False, "message": "需要管理员权限"}, status_code=403)
            return
        handler.current_user = session
        return handler_method(handler, *args, **kwargs)
    return wrapper

# ============================================================
# Login logic
# ============================================================

def login(username: str, password: str) -> dict:
    """
    Attempt login. Returns {success, message, token?, user?}.
    """
    user = db.get_user_by_username(username)
    if not user:
        return {"success": False, "message": "用户名或密码错误"}

    if not user['is_active']:
        if user['approval_status'] == 'pending':
            return {"success": False, "message": "您的账号正在等待管理员审批，请耐心等待"}
        elif user['approval_status'] == 'rejected':
            reason = user['approval_reason'] or "请联系管理员"
            return {"success": False, "message": f"您的注册申请已被拒绝：{reason}"}
        return {"success": False, "message": "账号已被禁用，请联系管理员"}

    # Check lockout
    if user['locked_until']:
        from datetime import datetime
        try:
            lock_time = datetime.fromisoformat(user['locked_until'])
            if datetime.now() < lock_time:
                return {"success": False, "message": f"账号已锁定，请在 {config.LOGIN_LOCKOUT_TIME // 60} 分钟后重试"}
        except ValueError:
            pass

    # Verify password
    if not db.verify_password(password, user['password_hash']):
        attempts = db.increment_login_attempts(user['id'])
        if attempts >= config.LOGIN_MAX_ATTEMPTS:
            db.lock_user(user['id'])
            return {"success": False, "message": f"登录失败次数过多，账号已锁定 {config.LOGIN_LOCKOUT_TIME // 60} 分钟"}
        remaining = config.LOGIN_MAX_ATTEMPTS - attempts
        return {"success": False, "message": f"用户名或密码错误（剩余 {remaining} 次尝试机会）"}

    # Success
    db.update_user_login(user['id'])
    token = create_session(user['id'], user['username'], user['role'])
    return {
        "success": True,
        "message": "登录成功",
        "token": token,
        "user": {
            "id": user['id'],
            "username": user['username'],
            "display_name": user['display_name'],
            "role": user['role'],
            "daily_limit": user['daily_limit'],
            "monthly_limit": user['monthly_limit'],
        }
    }

# ============================================================
# Registration logic
# ============================================================

def register(username: str, password: str, password_confirm: str,
             email: str = None, note: str = None, ip: str = None) -> dict:
    """
    Attempt registration. Returns {success, message, user_id?}.
    """
    import re

    # Validate username
    if not username or len(username) < 3 or len(username) > 50:
        return {"success": False, "message": "用户名长度需在 3-50 个字符之间"}
    if not re.match(r'^[a-zA-Z0-9_]+$', username):
        return {"success": False, "message": "用户名只能包含字母、数字和下划线"}

    # Check if registration is enabled
    reg_enabled = db.get_config("registration_enabled", "true")
    if reg_enabled.lower() != "true":
        return {"success": False, "message": "注册功能已暂时关闭，请联系管理员"}

    # Check duplicate username
    existing = db.get_user_by_username(username)
    if existing:
        if existing['approval_status'] == 'pending':
            return {"success": False, "message": "该用户名已有待审批的申请，请等待管理员审核"}
        return {"success": False, "message": "该用户名已被注册"}

    # Validate password
    if not password or len(password) < config.PASSWORD_MIN_LENGTH:
        return {"success": False, "message": f"密码长度不能少于 {config.PASSWORD_MIN_LENGTH} 个字符"}
    if password != password_confirm:
        return {"success": False, "message": "两次输入的密码不一致"}

    # Validate email (optional)
    if email:
        import re
        if not re.match(r'^[^@]+@[^@]+\.[^@]+$', email):
            return {"success": False, "message": "邮箱格式不正确"}

    # Validate note (required)
    if not note or len(note.strip()) < 1:
        return {"success": False, "message": "请填写申请理由"}

    try:
        user_id = db.create_user(username, password, email, username, note, ip)
        return {"success": True, "message": "注册申请已提交，请等待管理员审批", "user_id": user_id}
    except Exception as e:
        logger.error(f"Registration error: {e}")
        return {"success": False, "message": "注册失败，请稍后重试"}
