@echo off
REM Run Laravel's scheduler once. Point Windows Task Scheduler at this file
REM (trigger: every 1 minute) so qa:dispatch-due-schedules can fire.
setlocal
cd /d "%~dp0.."

REM Prefer WinGet PHP 8.3, then Laragon php on PATH.
where php >nul 2>&1
if errorlevel 1 (
  echo PHP not found on PATH. Install PHP 8.3 or add it to PATH.
  exit /b 1
)

php artisan schedule:run
exit /b %ERRORLEVEL%
