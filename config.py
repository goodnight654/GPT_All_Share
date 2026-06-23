import os
from dotenv import load_dotenv

# Load environment variables from .env
load_dotenv()

# Project root directory
PROJECT_DIR = os.path.dirname(os.path.abspath(__file__))

TELEGRAM_BOT_TOKEN = os.getenv("TELEGRAM_BOT_TOKEN")
CDP_URL = os.getenv("CDP_URL", "http://127.0.0.1:9222")

# Proxy settings for requests/bot and playwright
HTTP_PROXY = os.getenv("HTTP_PROXY")
HTTPS_PROXY = os.getenv("HTTPS_PROXY")

PROXIES = {}
if HTTP_PROXY:
    PROXIES["http"] = HTTP_PROXY
if HTTPS_PROXY:
    PROXIES["https"] = HTTPS_PROXY

# Temp directory for image downloads/uploads
TEMP_DIR = os.path.join(PROJECT_DIR, "temp")
os.makedirs(TEMP_DIR, exist_ok=True)

# ============================================================
# Database configuration (SQLite)
# ============================================================
DB_DIR = os.path.join(PROJECT_DIR, "data")
DB_PATH = os.path.join(DB_DIR, "gpt_share.db")
os.makedirs(DB_DIR, exist_ok=True)

# ============================================================
# Session / Auth configuration
# ============================================================
SESSION_LIFETIME = int(os.getenv("SESSION_LIFETIME", "3600"))  # 1 hour
PASSWORD_MIN_LENGTH = 8
LOGIN_MAX_ATTEMPTS = 5
LOGIN_LOCKOUT_TIME = 900  # 15 minutes

# ============================================================
# Usage limits (defaults for new users)
# ============================================================
DEFAULT_DAILY_LIMIT = int(os.getenv("DEFAULT_DAILY_LIMIT", "50"))
DEFAULT_MONTHLY_LIMIT = int(os.getenv("DEFAULT_MONTHLY_LIMIT", "1000"))
