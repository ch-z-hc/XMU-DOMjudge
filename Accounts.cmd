@echo off
setlocal
chcp 65001 >nul
pushd "%~dp0" || exit /b 1
set "mode="
if /i "%~1"=="--admin" set "mode=--admin"
wsl.exe -d Ubuntu-24.04 --exec /bin/bash ./scripts/accounts.sh %mode%
set "result=%errorlevel%"
popd
pause
exit /b %result%
