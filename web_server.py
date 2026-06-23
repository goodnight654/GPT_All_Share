"""
GPT Share — Python HTTP server (port 8501).

Provides:
- Static file serving (static/ directory)
- Chat API (proxy to Chrome CDP via Playwright)
- User authentication (cookie-based sessions)
- Usage tracking and limits
- Admin management API
"""

import os
import json
import base64
import logging
import asyncio
import threading
import time
from http.server import ThreadingHTTPServer, SimpleHTTPRequestHandler
from urllib.parse import urlparse, parse_qs

import config
import database as db
import auth
from chatgpt_browser import ChatGPTBrowser

# Ensure localhost CDP connections bypass any configured proxy
os.environ['NO_PROXY'] = '127.0.0.1,localhost'
os.environ['no_proxy'] = '127.0.0.1,localhost'

# Logger configuration
logging.basicConfig(
    level=logging.INFO,
    format='%(asctime)s - %(levelname)s - %(message)s',
    handlers=[
        logging.FileHandler("web_server.log", encoding="utf-8"),
        logging.StreamHandler()
    ],
    force=True
)
logger = logging.getLogger(__name__)

# Shared asyncio event loop running in a background thread
loop = asyncio.new_event_loop()

def start_event_loop(loop_obj):
    asyncio.set_event_loop(loop_obj)
    loop_obj.run_forever()

loop_thread = threading.Thread(target=start_event_loop, args=(loop,), daemon=True)
loop_thread.start()

# Initialize ChatGPT browser
browser = ChatGPTBrowser(cdp_url=config.CDP_URL, temp_dir=config.TEMP_DIR)

# Connect to browser asynchronously on startup
startup_future = asyncio.run_coroutine_threadsafe(browser.start(), loop)
try:
    startup_future.result(timeout=15)
    logger.info("Successfully connected to ChatGPT browser instance on startup.")
except Exception as ex:
    logger.error(f"Failed to connect to browser on startup: {ex}")

# ============================================================
# Request handler
# ============================================================

class ChatGPTWebHandler(SimpleHTTPRequestHandler):

    # --- Static file serving ---

    def translate_path(self, path):
        if not path.startswith('/api/'):
            clean_path = path.split('?')[0].split('#')[0]
            rel_path = clean_path.lstrip('/')
            if not rel_path or rel_path == '/':
                rel_path = 'index.html'
            return os.path.join(os.getcwd(), 'static', rel_path)
        return super().translate_path(path)

    def end_headers(self):
        self.send_header('Access-Control-Allow-Origin', '*')
        self.send_header('Access-Control-Allow-Methods', 'GET, POST, OPTIONS')
        self.send_header('Access-Control-Allow-Headers', 'Content-Type, Authorization')
        if self.path.startswith('/api/'):
            self.send_header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            self.send_header('Pragma', 'no-cache')
            self.send_header('Expires', '0')
        super().end_headers()

    def do_OPTIONS(self):
        self.send_response(200)
        self.end_headers()

    # --- Routing ---

    def do_GET(self):
        parsed = urlparse(self.path)
        path = parsed.path.rstrip('/')
        params = parse_qs(parsed.query)

        # Public endpoints
        if path == '/api/status':
            return self.handle_status()
        if path == '/api/auth/status':
            return self.handle_auth_status()

        # Protected endpoints (require login)
        if path == '/api/usage/today':
            return self._with_login(self.handle_usage_today)
        if path == '/api/usage/month':
            return self._with_login(self.handle_usage_month)
        if path == '/api/conversations':
            return self._with_login(self.handle_get_conversations)
        if path == '/api/messages':
            return self._with_login(self.handle_get_messages, params)
        if path == '/api/profile':
            return self._with_login(self.handle_get_profile)

        # Admin endpoints
        if path == '/api/admin/stats':
            return self._with_admin(self.handle_admin_stats)
        if path == '/api/admin/users':
            return self._with_admin(self.handle_admin_users, params)
        if path == '/api/admin/pending':
            return self._with_admin(self.handle_admin_pending, params)
        if path == '/api/admin/config':
            return self._with_admin(self.handle_admin_get_config)

        # Static files
        super().do_GET()

    def do_POST(self):
        parsed = urlparse(self.path)
        path = parsed.path.rstrip('/')

        # Public endpoints
        if path == '/api/auth/login':
            return self.handle_login()
        if path == '/api/auth/register':
            return self.handle_register()

        # Protected endpoints (require login)
        if path == '/api/chat':
            return self._with_login(self.handle_chat)
        if path == '/api/new_chat':
            return self._with_login(self.handle_new_chat)
        if path == '/api/auth/logout':
            return self._with_login(self.handle_logout)
        if path == '/api/profile':
            return self._with_login(self.handle_update_profile)
        if path == '/api/change-password':
            return self._with_login(self.handle_change_password)
        if path == '/api/conversations':
            return self._with_login(self.handle_create_conversation)
        if path == '/api/conversations/delete':
            return self._with_login(self.handle_delete_conversation)

        # Admin endpoints
        if path == '/api/admin/approve':
            return self._with_admin(self.handle_admin_approve)
        if path == '/api/admin/reject':
            return self._with_admin(self.handle_admin_reject)
        if path == '/api/admin/toggle-user':
            return self._with_admin(self.handle_admin_toggle_user)
        if path == '/api/admin/update-user':
            return self._with_admin(self.handle_admin_update_user)
        if path == '/api/admin/config':
            return self._with_admin(self.handle_admin_set_config)

        self.send_json_response({"success": False, "message": "API endpoint not found"}, status_code=404)

    # --- Auth helpers ---

    def _with_login(self, handler_fn, *args):
        """Check login and call handler. Returns 401 if not logged in."""
        token = auth.get_session_token_from_request(self)
        session = auth.validate_session(token)
        if not session:
            self.send_json_response({"success": False, "message": "请先登录"}, status_code=401)
            return
        self.current_user = session
        return handler_fn(*args)

    def _with_admin(self, handler_fn, *args):
        """Check admin role and call handler."""
        token = auth.get_session_token_from_request(self)
        session = auth.validate_session(token)
        if not session:
            self.send_json_response({"success": False, "message": "请先登录"}, status_code=401)
            return
        if session['role'] != 'admin':
            self.send_json_response({"success": False, "message": "需要管理员权限"}, status_code=403)
            return
        self.current_user = session
        return handler_fn(*args)

    def _read_json_body(self) -> dict:
        """Read and parse JSON request body."""
        content_length = int(self.headers.get('Content-Length', 0))
        raw = self.rfile.read(content_length)
        try:
            return json.loads(raw.decode('utf-8'))
        except Exception:
            return {}

    def _client_ip(self) -> str:
        """Get client IP address."""
        for header in ('X-Forwarded-For', 'X-Real-IP'):
            val = self.headers.get(header)
            if val:
                return val.split(',')[0].strip()
        return self.client_address[0]

    # ============================================================
    # Public API endpoints
    # ============================================================

    def handle_status(self):
        """GET /api/status — Browser connection status (public)."""
        future = asyncio.run_coroutine_threadsafe(browser.get_status(), loop)
        try:
            status = future.result(timeout=5)
            self.send_json_response(status)
        except Exception as e:
            logger.error(f"Error fetching status: {e}")
            self.send_json_response({"status": "error", "message": str(e)}, status_code=500)

    def handle_auth_status(self):
        """GET /api/auth/status — Current login status."""
        token = auth.get_session_token_from_request(self)
        session = auth.validate_session(token)
        if session:
            user = db.get_user_by_id(session['user_id'])
            usage = db.check_usage_limit(session['user_id'])
            self.send_json_response({
                "success": True,
                "data": {
                    "logged_in": True,
                    "user": {
                        "id": user['id'],
                        "username": user['username'],
                        "display_name": user['display_name'],
                        "role": user['role'],
                        "daily_limit": user['daily_limit'],
                        "monthly_limit": user['monthly_limit'],
                    },
                    "is_admin": session['role'] == 'admin',
                    "usage": usage,
                }
            })
        else:
            self.send_json_response({"success": True, "data": {"logged_in": False, "user": None, "is_admin": False}})

    # ============================================================
    # Auth API endpoints
    # ============================================================

    def handle_login(self):
        """POST /api/auth/login."""
        body = self._read_json_body()
        username = body.get('username', '').strip()
        password = body.get('password', '')
        if not username or not password:
            self.send_json_response({"success": False, "message": "请输入用户名和密码"}, status_code=400)
            return

        result = auth.login(username, password)
        if result['success']:
            cookie_header = auth.get_set_cookie_header(result['token'])
            self.send_json_response(
                {"success": True, "message": result['message'], "data": result['user']},
                extra_headers={"Set-Cookie": cookie_header}
            )
        else:
            self.send_json_response({"success": False, "message": result['message']}, status_code=400)

    def handle_register(self):
        """POST /api/auth/register."""
        body = self._read_json_body()
        result = auth.register(
            username=body.get('username', '').strip(),
            password=body.get('password', ''),
            password_confirm=body.get('password_confirm', ''),
            email=body.get('email', '').strip() or None,
            note=body.get('note', '').strip(),
            ip=self._client_ip(),
        )
        status = 200 if result['success'] else 400
        self.send_json_response(result, status_code=status)

    def handle_logout(self):
        """POST /api/auth/logout."""
        token = auth.get_session_token_from_request(self)
        if token:
            auth.destroy_session(token)
        self.send_json_response(
            {"success": True, "message": "已退出登录"},
            extra_headers={"Set-Cookie": auth.get_clear_cookie_header()}
        )

    def handle_get_profile(self):
        """GET /api/profile."""
        user = db.get_user_by_id(self.current_user['user_id'])
        self.send_json_response({"success": True, "data": {
            "id": user['id'], "username": user['username'],
            "display_name": user['display_name'], "email": user['email'],
            "role": user['role'], "daily_limit": user['daily_limit'],
            "monthly_limit": user['monthly_limit'], "last_login": user['last_login'],
            "created_at": user['created_at'],
        }})

    def handle_update_profile(self):
        """POST /api/profile."""
        body = self._read_json_body()
        db.update_user_profile(
            self.current_user['user_id'],
            display_name=body.get('display_name'),
            email=body.get('email'),
        )
        self.send_json_response({"success": True, "message": "个人资料已更新"})

    def handle_change_password(self):
        """POST /api/change-password."""
        body = self._read_json_body()
        current_pw = body.get('current_password', '')
        new_pw = body.get('new_password', '')
        if not current_pw or not new_pw:
            self.send_json_response({"success": False, "message": "请输入当前密码和新密码"}, status_code=400)
            return
        if len(new_pw) < config.PASSWORD_MIN_LENGTH:
            self.send_json_response({"success": False, "message": f"新密码长度不能少于 {config.PASSWORD_MIN_LENGTH} 个字符"}, status_code=400)
            return
        user = db.get_user_by_id(self.current_user['user_id'])
        if not db.verify_password(current_pw, user['password_hash']):
            self.send_json_response({"success": False, "message": "当前密码错误"}, status_code=400)
            return
        db.change_user_password(self.current_user['user_id'], new_pw)
        self.send_json_response({"success": True, "message": "密码已修改"})

    # ============================================================
    # Usage API endpoints
    # ============================================================

    def handle_usage_today(self):
        """GET /api/usage/today."""
        usage = db.check_usage_limit(self.current_user['user_id'])
        self.send_json_response({"success": True, "data": usage['today']})

    def handle_usage_month(self):
        """GET /api/usage/month."""
        usage = db.check_usage_limit(self.current_user['user_id'])
        self.send_json_response({"success": True, "data": usage['month']})

    # ============================================================
    # Conversation API endpoints
    # ============================================================

    def handle_get_conversations(self):
        """GET /api/conversations."""
        convs = db.get_user_conversations(self.current_user['user_id'])
        self.send_json_response({"success": True, "data": convs})

    def handle_create_conversation(self):
        """POST /api/conversations."""
        body = self._read_json_body()
        title = body.get('title', '新对话')
        conv_id = db.create_conversation(self.current_user['user_id'], title)
        self.send_json_response({"success": True, "data": {"id": conv_id, "title": title}})

    def handle_delete_conversation(self):
        """POST /api/conversations/delete."""
        body = self._read_json_body()
        conv_id = body.get('conversation_id')
        if not conv_id:
            self.send_json_response({"success": False, "message": "缺少对话 ID"}, status_code=400)
            return
        db.delete_conversation(self.current_user['user_id'], conv_id)
        self.send_json_response({"success": True, "message": "对话已删除"})

    def handle_get_messages(self, params=None):
        """GET /api/messages?conversation_id=X."""
        if params is None:
            params = {}
        conv_id = params.get('conversation_id', [None])[0]
        if not conv_id:
            self.send_json_response({"success": False, "message": "缺少对话 ID"}, status_code=400)
            return
        messages = db.get_conversation_messages(int(conv_id), self.current_user['user_id'])
        if messages is None:
            self.send_json_response({"success": False, "message": "对话不存在或无权限"}, status_code=403)
            return
        self.send_json_response({"success": True, "data": messages})

    # ============================================================
    # Chat API endpoints (protected + usage check)
    # ============================================================

    def handle_new_chat(self):
        """POST /api/new_chat."""
        future = asyncio.run_coroutine_threadsafe(browser.new_chat(), loop)
        try:
            result = future.result(timeout=20)
            self.send_json_response(result)
        except Exception as e:
            logger.error(f"Error resetting session: {e}")
            self.send_json_response({"status": "error", "message": str(e)}, status_code=500)

    def handle_chat(self):
        """POST /api/chat — Main chat endpoint with usage tracking."""
        # Check usage limit
        usage = db.check_usage_limit(self.current_user['user_id'])
        if not usage['can_send']:
            self.send_json_response({
                "status": "error",
                "message": usage['reason'],
                "usage": usage,
            }, status_code=403)
            return

        body = self._read_json_body()
        prompt = body.get('prompt', '')
        files = body.get('files', [])
        features = body.get('features', {})
        conversation_id = body.get('conversation_id')
        temp_files = []

        # Auto-create conversation if needed
        if not conversation_id:
            title = (prompt[:30] if prompt else '新对话')
            conversation_id = db.create_conversation(self.current_user['user_id'], title)

        try:
            # Save user message to DB
            if prompt:
                db.save_message(conversation_id, 'user', prompt, has_images=bool(files))

            # Decode base64 attachments
            for f in files:
                name = f.get('name', 'file')
                data = f.get('data', '')
                if ',' in data:
                    data = data.split(',', 1)[1]
                file_bytes = base64.b64decode(data)
                safe_name = os.path.basename(name)
                temp_filename = f"web_{int(time.time())}_{safe_name}"
                temp_path = os.path.join(config.TEMP_DIR, temp_filename)
                with open(temp_path, "wb") as fh:
                    fh.write(file_bytes)
                temp_files.append(temp_path)

            logger.info(f"Chat request from user {self.current_user['user_id']}: prompt='{prompt[:60]}', files={len(temp_files)}, conv={conversation_id}")

            # Execute browser message send
            future = asyncio.run_coroutine_threadsafe(
                browser.send_message(prompt, file_paths=temp_files, features=features),
                loop
            )
            result = future.result(timeout=360)

            # Convert image paths to base64
            if result.get("status") == "success":
                base64_images = []
                for img_path in result.get("images", []):
                    if os.path.exists(img_path):
                        try:
                            with open(img_path, "rb") as image_file:
                                encoded = base64.b64encode(image_file.read()).decode('utf-8')
                                base64_images.append(encoded)
                            os.remove(img_path)
                        except Exception as img_err:
                            logger.error(f"Error encoding image {img_path}: {img_err}")
                result["images"] = base64_images

                # Record usage and save assistant reply
                db.record_usage(self.current_user['user_id'], conversation_id)
                db.save_message(conversation_id, 'assistant', result.get('text', ''),
                                has_images=bool(base64_images),
                                image_data=json.dumps(base64_images) if base64_images else None)

                # Update conversation title from first message
                if prompt:
                    title = prompt[:30]
                    db.update_conversation_title(conversation_id, title)

                # Attach updated usage info
                usage = db.check_usage_limit(self.current_user['user_id'])
                result['usage'] = usage
                result['conversation_id'] = conversation_id

            http_status = 200 if result.get("status") == "success" else 500
            self.send_json_response(result, status_code=http_status)

        except Exception as e:
            logger.error(f"Error handling chat request: {e}")
            self.send_json_response({"status": "error", "message": str(e)}, status_code=500)
        finally:
            for path in temp_files:
                if os.path.exists(path):
                    try:
                        os.remove(path)
                    except Exception:
                        pass

    # ============================================================
    # Admin API endpoints
    # ============================================================

    def handle_admin_stats(self):
        """GET /api/admin/stats."""
        stats = db.get_admin_stats()
        self.send_json_response({"success": True, "data": stats})

    def handle_admin_users(self, params=None):
        """GET /api/admin/users?page=1&search=&status=all."""
        if params is None:
            params = {}
        page = int(params.get('page', ['1'])[0])
        search = params.get('search', [None])[0]
        status = params.get('status', ['all'])[0]
        result = db.get_users_list(page=page, search=search, status=status)
        self.send_json_response({"success": True, "data": result})

    def handle_admin_pending(self, params=None):
        """GET /api/admin/pending?page=1."""
        if params is None:
            params = {}
        page = int(params.get('page', ['1'])[0])
        result = db.get_pending_users(page=page)
        self.send_json_response({"success": True, "data": result})

    def handle_admin_approve(self):
        """POST /api/admin/approve."""
        body = self._read_json_body()
        user_id = body.get('user_id')
        reason = body.get('reason', '')
        if not user_id:
            self.send_json_response({"success": False, "message": "缺少用户 ID"}, status_code=400)
            return
        try:
            db.approve_user(self.current_user['user_id'], user_id, 'approved', reason, self._client_ip())
            self.send_json_response({"success": True, "message": "用户已批准"})
        except ValueError as e:
            self.send_json_response({"success": False, "message": str(e)}, status_code=400)

    def handle_admin_reject(self):
        """POST /api/admin/reject."""
        body = self._read_json_body()
        user_id = body.get('user_id')
        reason = body.get('reason', '')
        if not user_id:
            self.send_json_response({"success": False, "message": "缺少用户 ID"}, status_code=400)
            return
        if not reason:
            self.send_json_response({"success": False, "message": "请填写拒绝理由"}, status_code=400)
            return
        try:
            db.approve_user(self.current_user['user_id'], user_id, 'rejected', reason, self._client_ip())
            self.send_json_response({"success": True, "message": "用户已拒绝"})
        except ValueError as e:
            self.send_json_response({"success": False, "message": str(e)}, status_code=400)

    def handle_admin_toggle_user(self):
        """POST /api/admin/toggle-user."""
        body = self._read_json_body()
        user_id = body.get('user_id')
        if not user_id:
            self.send_json_response({"success": False, "message": "缺少用户 ID"}, status_code=400)
            return
        try:
            new_state = db.toggle_user_active(self.current_user['user_id'], user_id, self._client_ip())
            state_text = "启用" if new_state else "禁用"
            self.send_json_response({"success": True, "message": f"用户已{state_text}"})
        except ValueError as e:
            self.send_json_response({"success": False, "message": str(e)}, status_code=400)

    def handle_admin_update_user(self):
        """POST /api/admin/update-user."""
        body = self._read_json_body()
        user_id = body.get('user_id')
        if not user_id:
            self.send_json_response({"success": False, "message": "缺少用户 ID"}, status_code=400)
            return
        db.update_user_limits(
            admin_id=self.current_user['user_id'],
            user_id=user_id,
            daily_limit=body.get('daily_limit'),
            monthly_limit=body.get('monthly_limit'),
            display_name=body.get('display_name'),
            email=body.get('email'),
            ip=self._client_ip(),
        )
        self.send_json_response({"success": True, "message": "用户信息已更新"})

    def handle_admin_get_config(self):
        """GET /api/admin/config."""
        keys = ['registration_enabled', 'default_daily_limit', 'default_monthly_limit']
        data = {}
        for k in keys:
            data[k] = db.get_config(k, '')
        self.send_json_response({"success": True, "data": data})

    def handle_admin_set_config(self):
        """POST /api/admin/config."""
        body = self._read_json_body()
        for key in ('registration_enabled', 'default_daily_limit', 'default_monthly_limit'):
            if key in body:
                db.set_config(key, str(body[key]))
        self.send_json_response({"success": True, "message": "配置已更新"})

    # ============================================================
    # Response helper
    # ============================================================

    def send_json_response(self, data, status_code=200, extra_headers=None):
        self.send_response(status_code)
        self.send_header('Content-Type', 'application/json; charset=utf-8')
        if extra_headers:
            for k, v in extra_headers.items():
                self.send_header(k, v)
        response_bytes = json.dumps(data, ensure_ascii=False).encode('utf-8')
        self.send_header('Content-Length', str(len(response_bytes)))
        self.end_headers()
        self.wfile.write(response_bytes)

# ============================================================
# Server entry point
# ============================================================

def run_server(port=8501):
    server_address = ('', port)
    httpd = ThreadingHTTPServer(server_address, ChatGPTWebHandler)
    logger.info(f"Starting Web Server on port {port}...")
    try:
        httpd.serve_forever()
    except KeyboardInterrupt:
        logger.info("Shutting down Web Server...")
    finally:
        httpd.server_close()

if __name__ == "__main__":
    os.makedirs(config.TEMP_DIR, exist_ok=True)
    db.init_db()
    run_server(port=8501)
