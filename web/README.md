# GPT Share - 课题组 ChatGPT 共享平台

<div align="center">

![GPT Share Banner](https://img.shields.io/badge/GPT--Share-课题组共享平台-blue?style=for-the-badge)
![Version](https://img.shields.io/badge/Version-1.0.0-green?style=for-the-badge)
![License](https://img.shields.io/badge/License-MIT-yellow?style=for-the-badge)

**基于 ChatGPT-Share-Gate 的多人共享 ChatGPT 解决方案**

</div>

## 📖 项目简介

GPT Share 是一个专为课题组设计的 ChatGPT 共享平台，允许课题组成员共享一个 GPT Pro 账号，同时保证：

- ✅ **对话隔离** - 每个用户有独立的对话空间
- ✅ **额度管理** - 可配置每日/每月消息限制
- ✅ **用户认证** - 安全的登录注册系统
- ✅ **管理后台** - 用户和用量管理

## 🏗️ 系统架构

```
┌─────────────────────────────────────────────────────────────────┐
│                        XAMPP 环境                               │
│  ┌───────────────────────────────────────────────────────────┐  │
│  │                    Apache + PHP + MySQL                   │  │
│  │                                                           │  │
│  │   /gptall/                                                │  │
│  │   ├── index.php           # 主页面入口                    │  │
│  │   ├── login.php           # 登录页                        │  │
│  │   ├── register.php        # 注册页                        │  │
│  │   ├── admin/              # 管理后台                      │  │
│  │   ├── api/                # PHP API 接口                  │  │
│  │   │   ├── auth.php        # 认证接口                      │  │
│  │   │   ├── chat.php        # 聊天代理                      │  │
│  │   │   └── usage.php       # 用量查询                      │  │
│  │   └── includes/           # PHP 函数库                    │  │
│  │       ├── database.php    # 数据库连接                    │  │
│  │       ├── auth.php        # 认证函数                      │  │
│  │       └── functions.php   # 工具函数                      │  │
│  └───────────────────────────────────────────────────────────┘  │
│                                                                 │
│  ┌───────────────────────────────────────────────────────────┐  │
│  │              Python 后端 (Port 8501)                      │  │
│  │   ChatGPT-Share-Gate                                     │  │
│  │   ├── web_server.py       # HTTP 服务                    │  │
│  │   ├── chatgpt_browser.py  # 浏览器自动化                 │  │
│  │   └── config.py           # 配置                         │  │
│  └───────────────────────────────────────────────────────────┘  │
└─────────────────────────────────────────────────────────────────┘
                              │
                              ▼
                    ┌──────────────────┐
                    │   Chrome 浏览器   │
                    │  (CDP Port 9222) │
                    │  已登录 ChatGPT  │
                    └──────────────────┘
```

## 🚀 快速开始

### 环境要求

- **XAMPP** (Apache + PHP 8.0+ + MySQL 5.7+)
- **Python** 3.8+
- **Chrome/Edge** 浏览器
- **ChatGPT Pro** 账号

### 安装步骤

#### 1. 克隆/复制项目

将项目文件复制到 XAMPP 的 htdocs 目录：
```
C:\xampp\htdocs\gptall\
```

#### 2. 配置 Python 后端

```bash
# 进入 ChatGPT-Share-Gate 目录
cd G:\wenlong\GPTALL\ChatGPT-Share-Gate

# 创建 .env 文件
cp .env.example .env

# 编辑 .env 配置（可选配置 Telegram Bot Token）
# 启动 Chrome 调试模式
chrome.exe --remote-debugging-port=9222

# 启动 Python 后端
python web_server.py
```

#### 3. 配置数据库

```bash
# 访问 phpMyAdmin
http://localhost/phpmyadmin

# 或使用命令行
mysql -u root -p

# 创建数据库
CREATE DATABASE gpt_share CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

# 导入数据库结构
mysql -u root -p gpt_share < C:/xampp/htdocs/gptall/docs/database.sql
```

#### 4. 配置 Apache 反向代理

编辑 `C:\xampp\apache\conf\extra\httpd-vhosts.conf`：

```apache
<VirtualHost *:80>
    ServerName localhost
    DocumentRoot C:/xampp/htdocs
    
    # GPT Share 反向代理配置
    ProxyPreserveHost On
    ProxyPass /gptall/api/proxy http://127.0.0.1:8501/api/
    ProxyPassReverse /gptall/api/proxy http://127.0.0.1:8501/api/
</VirtualHost>
```

同时确保 `httpd.conf` 中启用了以下模块：
```apache
LoadModule proxy_module modules/mod_proxy.so
LoadModule proxy_http_module modules/mod_proxy_http.so
```

#### 5. 修改配置文件

编辑 `C:\xampp\htdocs\gptall\config\database.php`：

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'gpt_share');
define('DB_USER', 'root');
define('DB_PASS', '');  // XAMPP 默认无密码
```

#### 6. 访问系统

打开浏览器访问：
```
http://localhost/gptall/
```

默认管理员账号（请在数据库导入后修改）：
- 用户名：`admin`
- 密码：`admin123`

## 📁 目录结构

```
gptall/
├── README.md               # 本说明文档
├── IMPLEMENTATION.md       # 实施计划文档
├── index.php               # 主页面（需登录）
├── login.php               # 登录页面
├── register.php            # 注册页面
├── logout.php              # 退出登录
├── config/
│   ├── database.php        # 数据库配置
│   └── app.php             # 应用配置
├── includes/
│   ├── database.php        # 数据库连接类
│   ├── auth.php            # 认证函数
│   └── functions.php       # 工具函数
├── api/
│   ├── auth.php            # 认证 API
│   ├── chat.php            # 聊天 API (代理)
│   └── usage.php           # 用量 API
├── admin/
│   ├── index.php           # 管理后台首页
│   ├── users.php           # 用户管理
│   └── stats.php           # 统计报表
├── assets/
│   ├── css/
│   │   └── style.css       # 自定义样式
│   └── js/
│       └── app.js          # 自定义脚本
├── static/
│   └── index.html          # 聊天界面（来自 ChatGPT-Share-Gate）
└── docs/
    ├── database.sql        # 数据库结构文件
    └── API.md              # API 文档
```

## 🔧 配置说明

### 应用配置 (config/app.php)

```php
// Python 后端地址
define('PYTHON_BACKEND_URL', 'http://127.0.0.1:8501');

// 默认用户额度
define('DEFAULT_DAILY_LIMIT', 50);    // 每日消息限制
define('DEFAULT_MONTHLY_LIMIT', 1000); // 每月消息限制

// 会话配置
define('SESSION_LIFETIME', 3600);  // 会话有效期（秒）
```

### 数据库配置 (config/database.php)

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'gpt_share');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');
```

## 👥 用户角色

### 普通用户
- 登录后访问聊天界面
- 查看个人使用量
- 受额度限制

### 管理员
- 管理用户账号
- 分配用户额度
- 查看系统统计
- 系统配置

## 📊 API 接口

### 认证接口

| 接口 | 方法 | 说明 |
|------|------|------|
| `/api/auth.php?action=login` | POST | 用户登录 |
| `/api/auth.php?action=register` | POST | 用户注册 |
| `/api/auth.php?action=logout` | GET | 用户退出 |
| `/api/auth.php?action=status` | GET | 登录状态 |

### 聊天接口

| 接口 | 方法 | 说明 |
|------|------|------|
| `/api/chat.php?action=new_chat` | POST | 新建对话 |
| `/api/chat.php?action=send` | POST | 发送消息 |
| `/api/chat.php?action=status` | GET | 浏览器状态 |

### 用量接口

| 接口 | 方法 | 说明 |
|------|------|------|
| `/api/usage.php?action=today` | GET | 今日用量 |
| `/api/usage.php?action=month` | GET | 本月用量 |
| `/api/usage.php?action=history` | GET | 历史记录 |

## 🛡️ 安全特性

- ✅ 密码使用 bcrypt 加密存储
- ✅ Session 安全管理
- ✅ CSRF Token 防护
- ✅ SQL 注入防护（PDO 预处理）
- ✅ XSS 防护（输出转义）
- ✅ API 认证检查

## 🔍 故障排查

### 问题：无法连接到 Python 后端

**解决方案：**
1. 确认 Python 后端已启动（端口 8501）
2. 检查 Apache 代理配置是否正确
3. 确认防火墙未阻止端口

### 问题：浏览器自动化失败

**解决方案：**
1. 确认 Chrome 已以调试模式启动
2. 检查 CDP 端口 9222 是否可用
3. 确认 ChatGPT 账号已登录

### 问题：数据库连接失败

**解决方案：**
1. 确认 MySQL 服务已启动
2. 检查数据库配置是否正确
3. 确认数据库已创建

## 📝 更新日志

### v1.0.0 (2026-06-21)
- ✨ 初始版本发布
- ✨ 用户认证系统
- ✨ 额度管理功能
- ✨ 管理后台

## 📄 许可证

本项目基于 MIT 许可证开源。

## 🙏 致谢

- [ChatGPT-Share-Gate](https://github.com/tfboy1/webgpt2api) - 核心浏览器自动化
- [Vue.js](https://vuejs.org/) - 前端框架
- [Tailwind CSS](https://tailwindcss.com/) - CSS 框架

## 📧 联系方式

如有问题或建议，请联系项目维护者。

---

<div align="center">

**[返回顶部](#gpt-share---课题组-chatgpt-共享平台)**

</div>
