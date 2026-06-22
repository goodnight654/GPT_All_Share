@echo off
chcp 65001 >nul
title GPT Share 启动向导

echo.
echo ╔══════════════════════════════════════════════════════════╗
echo ║           GPT Share - 课题组 ChatGPT 共享平台           ║
echo ╚══════════════════════════════════════════════════════════╝
echo.

echo [步骤 1/3] 检查 XAMPP 服务...
echo.

:: 检查 MySQL
netstat -ano | findstr ":3306" >nul
if errorlevel 1 (
    echo [警告] MySQL 未运行，请先启动 XAMPP 的 MySQL 服务
    echo        打开 XAMPP Control Panel，点击 MySQL 的 Start 按钮
    echo.
) else (
    echo [✓] MySQL 正在运行
)

:: 检查 Apache (XAMPP 默认端口 6501)
netstat -ano | findstr ":6501" >nul
if errorlevel 1 (
    echo [警告] Apache 未运行，请先启动 XAMPP 的 Apache 服务
    echo        打开 XAMPP Control Panel，点击 Apache 的 Start 按钮
    echo.
) else (
    echo [✓] Apache 正在运行
)

echo.
echo [步骤 2/3] 启动 Chrome 调试模式...
echo.

:: 检查 Chrome 调试端口
netstat -ano | findstr ":9222" >nul
if errorlevel 1 (
    echo [信息] Chrome 调试模式未启动
    echo [信息] 即将打开 Chrome 调试模式...
    echo.
    echo ╔══════════════════════════════════════════════════════════╗
    echo ║ 重要：Chrome 启动后，请手动登录 ChatGPT 账号！          ║
    echo ║ 访问 https://chatgpt.com 并登录                        ║
    echo ╚══════════════════════════════════════════════════════════╝
    echo.
    pause

    start "" "%~dp0start-chrome.bat"

    echo [信息] 等待 Chrome 启动...
    timeout /t 5 /nobreak >nul
) else (
    echo [✓] Chrome 调试模式已启动
)

echo.
echo [步骤 3/3] 启动 Python 后端...
echo.

:: 检查 Python 后端端口
netstat -ano | findstr ":8501" >nul
if errorlevel 1 (
    echo [信息] Python 后端未运行，正在启动...
    start "" "%~dp0start-python.bat"

    echo [信息] 等待 Python 后端启动...
    timeout /t 3 /nobreak >nul
) else (
    echo [✓] Python 后端已运行
)

echo.
echo ╔══════════════════════════════════════════════════════════╗
echo ║                     启动完成！                          ║
echo ╠══════════════════════════════════════════════════════════╣
echo ║                                                          ║
echo ║  访问地址: http://localhost:6501/gptall/                  ║
echo ║                                                          ║
echo ║  管理员账号:                                             ║
echo ║    请查看 web/config/app.php 中的默认配置                ║
echo ║    首次登录后请立即修改默认密码                          ║
echo ║                                                          ║
echo ║  注意事项:                                               ║
echo ║    1. 确保已在 Chrome 中登录 ChatGPT                     ║
echo ║    2. 保持此窗口和 Python 后端窗口打开                   ║
echo ║                                                          ║
echo ╚══════════════════════════════════════════════════════════╝
echo.

set /p OPEN_BROWSER="是否打开浏览器？(Y/N): "
if /i "%OPEN_BROWSER%"=="Y" (
    start http://localhost:6501/gptall/
)

echo.
echo 按任意键退出此窗口（后台服务继续运行）...
pause >nul
