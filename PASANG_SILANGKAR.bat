@echo off
setlocal
powershell.exe -NoProfile -ExecutionPolicy Bypass -File "%~dp0PASANG_SILANGKAR.ps1"
set "status=%errorlevel%"
echo.
pause
exit /b %status%
