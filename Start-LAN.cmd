@echo off
setlocal
chcp 65001 >nul
pushd "%~dp0" || exit /b 1
powershell.exe -NoProfile -File ".\scripts\lan.ps1"
if errorlevel 1 goto failed
popd
if /i not "%~1"=="--no-open" pause
exit /b 0
:failed
popd
echo 校园网入口启动失败。请检查校园网连接和上方提示。
if /i not "%~1"=="--no-open" pause
exit /b 1
