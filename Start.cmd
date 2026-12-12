@echo off
setlocal
chcp 65001 >nul
pushd "%~dp0" || exit /b 1
echo XMU DOMjudge
wsl.exe -d Ubuntu-24.04 --exec /bin/bash ./scripts/start.sh
if errorlevel 1 goto failed
popd
if /i "%~1"=="--no-open" exit /b 0
start "" "http://127.0.0.1:3188/public/contests"
exit /b 0

:failed
popd
echo 启动未完成。请检查上方提示和 WSL 中的 Ubuntu-24.04 环境。
if /i not "%~1"=="--no-open" pause
exit /b 1
