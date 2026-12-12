@echo off
setlocal
chcp 65001 >nul
pushd "%~dp0" || exit /b 1
wsl.exe -d Ubuntu-24.04 --exec /bin/bash ./scripts/stop.sh
if errorlevel 1 goto failed
popd
exit /b 0

:failed
popd
echo 停止未完成。请检查上方提示。
pause
exit /b 1
