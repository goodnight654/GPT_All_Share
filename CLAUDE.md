# CLAUDE.md — ChatGPT-Share-Gate

## 项目概述

课题组 ChatGPT 共享平台，通过 Playwright 自动化接管本地已登录的 ChatGPT 浏览器，
为多人提供独立的聊天界面，对话内容完全隔离。

## 项目结构

```
ChatGPT-Share-Gate/
├── web_server.py           # Python HTTP 服务 (端口 8501)
├── chatgpt_browser.py      # Playwright 浏览器驱动
├── bot.py                  # Telegram 机器人
├── app_streamlit.py        # Streamlit 管理界面
├── config.py               # Python 全局配置
├── requirements.txt
├── start_all.bat           # 原始一键启动脚本
├── static/index.html       # 原始 Vue.js 前端 (独立版)
│
├── web/                    # PHP Web 应用 (XAMPP 部署)
│   ├── index.php           # 主聊天页面
│   ├── login.php           # 登录
│   ├── register.php        # 注册 (需审核)
│   ├── profile.php         # 个人资料
│   ├── logout.php
│   ├── .htaccess           # Apache 重写规则
│   ├── config/
│   │   ├── app.php         # 应用配置
│   │   └── database.php    # 数据库配置
│   ├── includes/
│   │   ├── auth.php        # 认证函数库
│   │   ├── database.php    # PDO 数据库类
│   │   └── functions.php   # 工具函数库
│   ├── api/
│   │   ├── auth.php        # 认证 API
│   │   ├── chat.php        # 聊天 API (代理到 Python)
│   │   ├── usage.php       # 用量 API
│   │   └── admin.php       # 管理员 API
│   ├── admin/
│   │   ├── index.php       # 管理后台首页
│   │   ├── approvals.php   # 注册审核
│   │   ├── users.php       # 用户管理
│   │   └── stats.php       # 使用统计
│   └── docs/
│       ├── database.sql        # 数据库初始化
│       └── database_update.sql # 审核功能更新
│
├── sql/                    # (保留) 数据库脚本副本
├── 启动系统.bat             # Windows 一键启动
├── start-chrome.bat        # 启动 Chrome 调试模式
└── start-python.bat        # 启动 Python 后端
```

## 技术栈

| 层级 | 技术 |
|------|------|
| 浏览器自动化 | Python + Playwright |
| 后端 API | Python http.server (端口 8501) |
| 前端 UI | Vue 3 + Tailwind CSS (CDN) |
| PHP 层 | PHP 8+ PDO, Session 认证 |
| 数据库 | MySQL (XAMPP) |
| Web 服务器 | Apache (XAMPP) |

## 常用命令

```bash
# 启动 Python 后端
cd ChatGPT-Share-Gate
python web_server.py

# 启动 Chrome 调试模式
chrome.exe --remote-debugging-port=9222

# 访问系统 (Apache 端口取决于 XAMPP 配置，常见为 6501 或 80)
# http://localhost:6501/gptall/
```

## 数据库

- 数据库名: `gpt_share`
- 默认管理员: `admin`（密码见 `web/config/app.php`，首次登录后请修改）
- 初始化脚本: `web/docs/database.sql` + `web/docs/database_update.sql`

## 关键 API 端点

| PHP 端点 | 作用 | 代理到 Python |
|----------|------|---------------|
| `api/chat.php?action=status` | 浏览器状态 | `/api/status` |
| `api/chat.php?action=new_chat` | 新建对话 | `/api/new_chat` |
| `api/chat.php?action=send` | 发送消息 | `/api/chat` |
| `api/auth.php?action=login` | 用户登录 | — |
| `api/admin.php?action=stats` | 管理统计 | — |

## 开发注意事项

1. **Python 后端必须运行** — PHP 层通过 cURL 代理到 `http://127.0.0.1:8501`
2. **Chrome 调试模式必须开启** — `--remote-debugging-port=9222`
3. **XAMPP MySQL** — 默认无密码，端口 3306
4. **文件锁** — `chatgpt_browser.py` 使用跨进程文件锁防止并发冲突
5. **中文文件名** — `启动系统.bat` 等文件使用中文名，提交时注意编码
