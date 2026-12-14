@echo off
setlocal
cd /d "%~dp0"
title BHWMS - Setup & Run (Local Development)

echo =====================================================================
echo  BHWMS - Barangay Health Worker Management System
echo  Automatic Local Setup ^& Launcher (XAMPP / PHP + MySQL)
echo =====================================================================
echo.

:: 1. Locate PHP executable
set "PHP_BIN="
where php >nul 2>nul && set "PHP_BIN=php"
if not defined PHP_BIN if exist "C:\xampp\php\php.exe" set "PHP_BIN=C:\xampp\php\php.exe"
if not defined PHP_BIN if exist "D:\xampp\php\php.exe" set "PHP_BIN=D:\xampp\php\php.exe"
if not defined PHP_BIN if exist "E:\xampp\php\php.exe" set "PHP_BIN=E:\xampp\php\php.exe"

if not defined PHP_BIN (
    echo [ERROR] PHP was not found in PATH or standard XAMPP folders.
    echo         Please install XAMPP ^(https://www.apachefriends.org^) and try again.
    echo.
    pause
    exit /b 1
)

echo [1/3] Using PHP: %PHP_BIN%

:: 2. Ensure MySQL is running (auto-start XAMPP MySQL if needed)
"%PHP_BIN%" -r "$s = @fsockopen('127.0.0.1', 3306, $e, $s2, 1); if ($s) { fclose($s); exit(0); } exit(1);" >nul 2>nul
if not errorlevel 1 goto mysql_ready

echo [2/3] MySQL is not running yet. Attempting to start XAMPP MySQL...
set "MYSQLD_BIN="
if exist "C:\xampp\mysql\bin\mysqld.exe" set "MYSQLD_BIN=C:\xampp\mysql\bin\mysqld.exe"
if not defined MYSQLD_BIN if exist "D:\xampp\mysql\bin\mysqld.exe" set "MYSQLD_BIN=D:\xampp\mysql\bin\mysqld.exe"
if not defined MYSQLD_BIN if exist "E:\xampp\mysql\bin\mysqld.exe" set "MYSQLD_BIN=E:\xampp\mysql\bin\mysqld.exe"

if not defined MYSQLD_BIN goto mysql_ready

set "MYSQL_INI=%MYSQLD_BIN:\bin\mysqld.exe=\bin\my.ini%"
start "" /B "%MYSQLD_BIN%" --defaults-file="%MYSQL_INI%"

for /L %%i in (1,1,10) do (
    "%PHP_BIN%" -r "$s = @fsockopen('127.0.0.1', 3306, $e, $s2, 1); if ($s) { fclose($s); exit(0); } exit(1);" >nul 2>nul
    if not errorlevel 1 goto mysql_ready
    timeout /t 1 /nobreak >nul
)

:mysql_ready

:: 3. Setup / verify database (creates `bhwms` & imports `bhwms_database.sql` if needed)
echo [2/3] Checking and setting up local MySQL database...
"%PHP_BIN%" database\setup_local.php
if errorlevel 1 (
    echo.
    echo [ACTION REQUIRED] Please open XAMPP Control Panel, click "Start" next to MySQL,
    echo                   then double-click setuprun.bat again.
    echo.
    pause
    exit /b 1
)

:: 4. Launch browser and local PHP server
echo.
echo [3/3] Starting BHWMS local server at http://localhost:8000
echo       Press Ctrl+C in this window to stop the server anytime.
echo =====================================================================
start "" http://localhost:8000
"%PHP_BIN%" -S localhost:8000
