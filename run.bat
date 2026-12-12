@echo off
setlocal
title BHWMS - Barangay Health Worker Management System
echo =====================================================================
echo  BHWMS - Barangay Pasil, New Lucena, Iloilo (Native PHP)
echo =====================================================================

set "PHP_BIN="
where php >nul 2>nul && set "PHP_BIN=php"
if not defined PHP_BIN if exist "C:\xampp\php\php.exe" set "PHP_BIN=C:\xampp\php\php.exe"
if not defined PHP_BIN if exist "D:\xampp\php\php.exe" set "PHP_BIN=D:\xampp\php\php.exe"
if not defined PHP_BIN if exist "E:\xampp\php\php.exe" set "PHP_BIN=E:\xampp\php\php.exe"

if not defined PHP_BIN (
    echo [ERROR] PHP executable not found in PATH or standard XAMPP folders.
    echo Please start Apache and MySQL from XAMPP Control Panel and open:
    echo   http://localhost/BHWMS/
    pause
    exit /b 1
)

echo  Using PHP: %PHP_BIN%
echo  Starting local development server at: http://localhost:8000
echo  Make sure MySQL is running in XAMPP and `bhwms_database.sql` is imported.
echo  Press Ctrl+C to stop the server anytime.
echo =====================================================================
"%PHP_BIN%" -S localhost:8000
