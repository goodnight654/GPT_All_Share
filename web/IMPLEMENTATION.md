# GPT Share 实施计划文档

## 项目概述

本项目旨在将 ChatGPT-Share-Gate 集成到 XAMPP 环境中，通过 PHP + MySQL 实现用户认证和额度管理，最终通过 `https://siliconrf.sjtu.edu.cn/gptall` 提供服务。

---

## 实施阶段

### 第一阶段：基础设施搭建 (Day 1)

#### 1.1 项目目录结构 ✅

```
C:\xampp\htdocs\gptall\
├── config/          # 配置文件
├── includes/        # PHP 函数库
├── api/             # API 接口
├── admin/           # 管理后台
├── assets/          # 静态资源
├── static/          # 聊天界面
└── docs/            # 文档
```

#### 1.2 数据库设计

**用户表 (users)**
```sql
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    email VARCHAR(100),
    display_name VARCHAR(100),
    role ENUM('user', 'admin') DEFAULT 'user',
    daily_limit INT DEFAULT 50,
    monthly_limit INT DEFAULT 1000,
    is_active BOOLEAN DEFAULT TRUE,
    last_login TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);
```

**对话表 (conversations)**
```sql
CREATE TABLE conversations (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    title VARCHAR(255),
    python_session_id VARCHAR(100),
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
```

**消息表 (messages)**
```sql
CREATE TABLE messages (
    id INT PRIMARY KEY AUTO_INCREMENT,
    conversation_id INT NOT NULL,
    role ENUM('user', 'assistant') NOT NULL,
    content TEXT NOT NULL,
    has_images BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (conversation_id) REFERENCES conversations(id) ON DELETE CASCADE
);
```

**使用记录表 (usage_logs)**
```sql
CREATE TABLE usage_logs (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    action_type VARCHAR(50) NOT NULL,
    tokens_used INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
```

**每日统计表 (daily_stats)**
```sql
CREATE TABLE daily_stats (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    stat_date DATE NOT NULL,
    message_count INT DEFAULT 0,
    UNIQUE KEY unique_user_date (user_id, stat_date),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
```

---

### 第二阶段：PHP 后端开发 (Day 2-3)

#### 2.1 数据库连接类

**文件**: `includes/database.php`

功能：
- PDO 连接管理
- 预处理语句支持
- 错误处理
- 事务支持

#### 2.2 认证系统

**文件**: `includes/auth.php`

功能：
- 用户注册（密码加密）
- 用户登录（Session 管理）
- 用户退出
- 权限检查
- CSRF Token

#### 2.3 工具函数

**文件**: `includes/functions.php`

功能：
- 输入验证
- 输出转义
- 日期处理
- 分页辅助
- 日志记录

---

### 第三阶段：API 接口开发 (Day 3-4)

#### 3.1 认证 API

**文件**: `api/auth.php`

接口列表：
- `POST ?action=login` - 用户登录
- `POST ?action=register` - 用户注册
- `GET ?action=logout` - 用户退出
- `GET ?action=status` - 登录状态

#### 3.2 聊天 API（代理层）

**文件**: `api/chat.php`

功能：
- 代理请求到 Python 后端
- 记录使用量
- 检查额度限制
- 错误处理

接口列表：
- `POST ?action=new_chat` - 新建对话
- `POST ?action=send` - 发送消息
- `GET ?action=status` - 浏览器状态

#### 3.3 用量 API

**文件**: `api/usage.php`

接口列表：
- `GET ?action=today` - 今日用量
- `GET ?action=month` - 本月用量
- `GET ?action=history` - 历史记录
- `GET ?action=check` - 额度检查

---

### 第四阶段：前端页面开发 (Day 4-5)

#### 4.1 登录页面

**文件**: `login.php`

功能：
- 登录表单
- 表单验证
- 错误提示
- 记住登录状态

#### 4.2 注册页面

**文件**: `register.php`

功能：
- 注册表单
- 用户名/邮箱验证
- 密码强度检查
- 注册成功提示

#### 4.3 主页面（聊天界面）

**文件**: `index.php`

功能：
- 集成 ChatGPT-Share-Gate 前端
- 用户信息显示
- 用量统计显示
- 会话管理

#### 4.4 退出页面

**文件**: `logout.php`

功能：
- 清除 Session
- 重定向到登录页

---

### 第五阶段：管理后台开发 (Day 5-6)

#### 5.1 管理后台首页

**文件**: `admin/index.php`

功能：
- 统计概览
- 快速操作入口
- 系统状态

#### 5.2 用户管理

**文件**: `admin/users.php`

功能：
- 用户列表（分页、搜索）
- 添加用户
- 编辑用户信息
- 启用/禁用用户
- 重置密码
- 分配额度

#### 5.3 统计报表

**文件**: `admin/stats.php`

功能：
- 使用趋势图表
- 用户使用排行
- 系统负载统计

---

### 第六阶段：Apache 配置 (Day 6)

#### 6.1 反向代理配置

编辑 `httpd-vhosts.conf`：

```apache
# 启用代理模块
LoadModule proxy_module modules/mod_proxy.so
LoadModule proxy_http_module modules/mod_proxy_http.so

# 虚拟主机配置
<VirtualHost *:80>
    ServerName localhost
    
    # GPT Share 代理配置
    ProxyPreserveHost On
    ProxyPass /gptall/api/proxy http://127.0.0.1:8501/api/
    ProxyPassReverse /gptall/api/proxy http://127.0.0.1:8501/api/
</VirtualHost>
```

#### 6.2 .htaccess 配置

**文件**: `gptall/.htaccess`

```apache
RewriteEngine On
RewriteBase /gptall/

# 强制 HTTPS（生产环境）
# RewriteCond %{HTTPS} off
# RewriteRule ^(.*)$ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]

# 防止目录浏览
Options -Indexes

# 防止访问配置文件
<FilesMatch "\.(php|sql|md)$">
    Order allow,deny
    Deny from all
</FilesMatch>
```

---

### 第七阶段：集成测试 (Day 7)

#### 7.1 功能测试清单

- [ ] 用户注册流程
- [ ] 用户登录流程
- [ ] 用户退出流程
- [ ] 聊天消息发送
- [ ] 聊天消息接收
- [ ] 文件上传
- [ ] 图片生成
- [ ] 额度限制检查
- [ ] 管理员功能
- [ ] 并发访问测试

#### 7.2 性能测试

- [ ] 响应时间测试
- [ ] 并发用户测试
- [ ] 数据库性能测试

#### 7.3 安全测试

- [ ] SQL 注入测试
- [ ] XSS 攻击测试
- [ ] CSRF 攻击测试
- [ ] 会话安全测试

---

### 第八阶段：部署上线 (Day 8)

#### 8.1 生产环境配置

1. 配置 HTTPS 证书
2. 配置域名解析
3. 优化数据库配置
4. 配置日志轮转
5. 设置自动备份

#### 8.2 监控配置

1. 服务器监控
2. 应用监控
3. 日志监控
4. 告警配置

#### 8.3 文档完善

1. 用户使用手册
2. 管理员手册
3. API 文档
4. 故障排查手册

---

## 技术栈

### 后端
- **PHP 8.0+** - 主要后端语言
- **MySQL 5.7+** - 数据库
- **PDO** - 数据库访问层
- **Apache** - Web 服务器

### 前端
- **Vue.js 3** - 前端框架
- **Tailwind CSS** - CSS 框架
- **Marked.js** - Markdown 渲染
- **Font Awesome** - 图标库

### 自动化
- **Python 3.8+** - 浏览器自动化
- **Playwright** - 浏览器控制
- **Chrome CDP** - 远程调试协议

---

## 依赖项

### PHP 扩展
- pdo_mysql
- session
- json
- mbstring
- openssl

### Python 包
- playwright
- python-dotenv
- pillow

### 系统要求
- XAMPP (Apache + PHP + MySQL)
- Python 3.8+
- Chrome/Edge 浏览器

---

## 配置参数

### 应用配置

```php
// config/app.php

// Python 后端地址
define('PYTHON_BACKEND_URL', 'http://127.0.0.1:8501');

// 默认用户额度
define('DEFAULT_DAILY_LIMIT', 50);
define('DEFAULT_MONTHLY_LIMIT', 1000);

// 会话配置
define('SESSION_LIFETIME', 3600);
define('SESSION_NAME', 'GPT_SHARE_SESSION');

// 安全配置
define('CSRF_TOKEN_NAME', 'csrf_token');
define('PASSWORD_MIN_LENGTH', 8);

// 日志配置
define('LOG_PATH', __DIR__ . '/../logs/');
define('LOG_LEVEL', 'INFO');
```

### 数据库配置

```php
// config/database.php

define('DB_HOST', 'localhost');
define('DB_PORT', 3306);
define('DB_NAME', 'gpt_share');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');
define('DB_OPTIONS', [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
]);
```

---

## 文件清单

### 核心文件

| 文件路径 | 说明 | 状态 |
|----------|------|------|
| `config/database.php` | 数据库配置 | 待开发 |
| `config/app.php` | 应用配置 | 待开发 |
| `includes/database.php` | 数据库类 | 待开发 |
| `includes/auth.php` | 认证函数 | 待开发 |
| `includes/functions.php` | 工具函数 | 待开发 |
| `api/auth.php` | 认证 API | 待开发 |
| `api/chat.php` | 聊天 API | 待开发 |
| `api/usage.php` | 用量 API | 待开发 |

### 页面文件

| 文件路径 | 说明 | 状态 |
|----------|------|------|
| `login.php` | 登录页 | 待开发 |
| `register.php` | 注册页 | 待开发 |
| `index.php` | 主页面 | 待开发 |
| `logout.php` | 退出页 | 待开发 |
| `admin/index.php` | 管理首页 | 待开发 |
| `admin/users.php` | 用户管理 | 待开发 |
| `admin/stats.php` | 统计报表 | 待开发 |

### 静态资源

| 文件路径 | 说明 | 状态 |
|----------|------|------|
| `assets/css/style.css` | 自定义样式 | 待开发 |
| `assets/js/app.js` | 自定义脚本 | 待开发 |
| `static/index.html` | 聊天界面 | 已有 |

---

## 开发规范

### 代码规范

1. **PHP 代码**
   - 使用 PSR-12 编码规范
   - 使用命名空间
   - 添加类型声明
   - 编写文档注释

2. **JavaScript 代码**
   - 使用 ES6+ 语法
   - 模块化开发
   - 添加 JSDoc 注释

3. **SQL 代码**
   - 关键字大写
   - 添加注释
   - 使用预处理语句

### 版本控制

- 使用 Git 进行版本控制
- 遵循 Git Flow 工作流
- 编写规范的提交信息

### 测试要求

- 单元测试覆盖率 > 80%
- 集成测试覆盖核心功能
- 安全测试覆盖常见漏洞

---

## 风险与应对

| 风险 | 影响 | 应对措施 |
|------|------|----------|
| ChatGPT 账号被封 | 高 | 使用真实浏览器操作，降低频率 |
| Python 后端崩溃 | 高 | 进程守护，自动重启 |
| 数据库性能瓶颈 | 中 | 索引优化，查询缓存 |
| 并发访问冲突 | 中 | 队列机制，锁控制 |
| 安全漏洞 | 高 | 定期审计，及时更新 |

---

## 里程碑

| 阶段 | 目标 | 预计时间 | 状态 |
|------|------|----------|------|
| M1 | 基础设施搭建 | Day 1 | ✅ 完成 |
| M2 | PHP 后端开发 | Day 2-3 | 🔄 进行中 |
| M3 | API 接口开发 | Day 3-4 | ⏳ 待开始 |
| M4 | 前端页面开发 | Day 4-5 | ⏳ 待开始 |
| M5 | 管理后台开发 | Day 5-6 | ⏳ 待开始 |
| M6 | Apache 配置 | Day 6 | ⏳ 待开始 |
| M7 | 集成测试 | Day 7 | ⏳ 待开始 |
| M8 | 部署上线 | Day 8 | ⏳ 待开始 |

---

## 变更记录

### 2026-06-21
- 创建实施计划文档
- 定义项目架构
- 设计数据库结构
- 规划开发阶段

---

## 附录

### A. 参考资料

1. [ChatGPT-Share-Gate 项目](https://github.com/tfboy1/webgpt2api)
2. [PHP PDO 文档](https://www.php.net/manual/zh/book.pdo.php)
3. [Apache mod_proxy 文档](https://httpd.apache.org/docs/2.4/mod/mod_proxy.html)
4. [Vue.js 3 文档](https://vuejs.org/)

### B. 联系方式

- 项目负责人：[待填写]
- 技术支持：[待填写]

### C. 许可证

本项目基于 MIT 许可证开源。
