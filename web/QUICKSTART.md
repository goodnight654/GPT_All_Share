# GPT Share 快速部署指南

## 🚀 5 分钟快速部署

### 步骤 1：导入数据库

打开 phpMyAdmin (http://localhost/phpmyadmin) 或命令行：

```sql
-- 创建数据库
CREATE DATABASE gpt_share CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE gpt_share;

-- 导入主结构
source C:/xampp/htdocs/gptall/docs/database.sql;

-- 导入审核功能更新
source C:/xampp/htdocs/gptall/docs/database_update.sql;
```

或者使用命令行一键导入：
```bash
mysql -u root -p < C:/xampp\htdocs\gptall\docs\database.sql
mysql -u root -p gpt_share < C:/xampp\htdocs\gptall\docs\database_update.sql
```

### 步骤 2：启动 Python 后端

1. **启动 Chrome 调试模式**：
```bash
# 方法 1：命令行启动
chrome.exe --remote-debugging-port=9222

# 方法 2：创建快捷方式，目标改为：
"C:\Program Files\Google\Chrome\Application\chrome.exe" --remote-debugging-port=9222
```

2. **在 Chrome 中登录 ChatGPT**：
   - 访问 https://chatgpt.com
   - 登录你的 ChatGPT Pro 账号

3. **启动 Python 后端**：
```bash
cd G:\wenlong\GPTALL\ChatGPT-Share-Gate
python web_server.py
```

   看到 `Starting Web Server on port 8501...` 表示启动成功

### 步骤 3：配置 Apache 代理

编辑 `C:\xampp\apache\conf\extra\httpd-vhosts.conf`，添加：

```apache
# 启用代理模块（确保 httpd.conf 中已启用）
LoadModule proxy_module modules/mod_proxy.so
LoadModule proxy_http_module modules/mod_proxy_http.so

<VirtualHost *:80>
    ServerName localhost
    
    # GPT Share 反向代理
    ProxyPreserveHost On
    ProxyPass /gptall/api/proxy http://127.0.0.1:8501/api/
    ProxyPassReverse /gptall/api/proxy http://127.0.0.1:8501/api/
</VirtualHost>
```

重启 Apache：
```bash
# 通过 XAMPP Control Panel 重启，或命令行：
net stop Apache2.4
net start Apache2.4
```

### 步骤 4：访问系统

打开浏览器访问：
```
http://localhost/gptall/
```

**默认管理员账号**：
- 用户名：`admin`
- 密码：`admin123`

⚠️ **请立即修改默认密码！**

---

## 📋 功能说明

### 用户注册流程
1. 访问 http://localhost/gptall/register.php
2. 填写注册信息和申请理由
3. 提交后等待管理员审核
4. 管理员在后台审核通过后即可登录

### 管理员审核
1. 管理员登录后访问 http://localhost/gptall/admin/
2. 点击"注册审核"查看待审核用户
3. 通过或拒绝（需填写原因）

### 使用 ChatGPT
1. 登录后进入聊天界面
2. 点击"新对话"开始
3. 输入消息按 Enter 发送
4. 支持 Markdown 渲染

---

## 🔧 常见问题

### Q: 无法连接到 Python 后端
**A:** 检查：
1. Python 后端是否启动（端口 8501）
2. Chrome 是否以调试模式启动（端口 9222）
3. ChatGPT 是否已登录

### Q: 数据库连接失败
**A:** 检查：
1. MySQL 服务是否启动
2. `config/database.php` 中的配置是否正确
3. 数据库 `gpt_share` 是否已创建

### Q: 注册后无法登录
**A:** 正常现象！需要管理员审核通过后才能登录

### Q: 消息发送失败
**A:** 检查：
1. 是否超出每日/每月额度限制
2. Python 后端是否正常运行
3. Chrome 中 ChatGPT 是否正常

---

## 📊 系统架构

```
用户浏览器
    ↓
XAMPP (Apache + PHP)
    ↓
PHP 后端 (认证 + 额度管理)
    ↓
Python 后端 (端口 8501)
    ↓
Chrome CDP (端口 9222)
    ↓
ChatGPT 网页
```

---

## 🔐 安全建议

1. **修改默认密码**：立即修改管理员默认密码
2. **启用 HTTPS**：生产环境配置 SSL 证书
3. **限制访问**：通过防火墙限制端口访问
4. **定期备份**：备份数据库和配置文件
5. **监控日志**：定期检查 `logs/` 目录

---

## 📞 获取帮助

- 查看 `README.md` - 详细项目说明
- 查看 `IMPLEMENTATION.md` - 实施计划
- 查看 `PROGRESS.md` - 开发进度
- 查看代码注释

---

## ✅ 部署检查清单

- [ ] 数据库已导入
- [ ] Python 后端已启动
- [ ] Chrome 调试模式已启动
- [ ] ChatGPT 已登录
- [ ] Apache 代理已配置
- [ ] 可以访问 http://localhost/gptall/
- [ ] 管理员密码已修改
- [ ] 注册审核流程正常

完成以上步骤，系统即可正常使用！
