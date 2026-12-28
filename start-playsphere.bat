@echo off
rem Starts PlaySphere on this computer. Close this window to stop it.
cd /d "%~dp0"
if not exist ".env" (echo PlaySphere is not set up yet. See docs\INSTALLATION_GUIDE.md & pause & exit /b 1)
where php >nul 2>nul
if errorlevel 1 (echo PHP was not found. Open the terminal of Laragon and start this file there. & pause & exit /b 1)
echo.
echo   PlaySphere:  http://127.0.0.1:8001
echo   Admin side:  http://127.0.0.1:8001/admin
echo.
echo   Close this window to stop PlaySphere.
echo.
cd public
rem opcache keeps the program in memory, which makes every page several times faster
php -d zend_extension=opcache -d opcache.enable_cli=1 -S 127.0.0.1:8001 ..\vendor\laravel\framework\src\Illuminate\Foundation\resources\server.php
pause
