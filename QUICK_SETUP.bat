@echo off
chcp 65001 >nul
title Quick Setup - Web8s Project
color 0A

echo ============================================
echo       QUICK SETUP - WEB8S PROJECT
echo ============================================
echo.

:: Check if running from correct directory
if not exist "composer.json" (
    echo [ERROR] Vui long chay file nay tu thu muc web8s!
    echo         VD: C:\xampp\htdocs\web8s
    pause
    exit /b 1
)

echo [1/5] Kiem tra file .env...
if not exist ".env" (
    if exist ".env.example" (
        copy ".env.example" ".env" >nul
        echo       Da tao file .env tu .env.example
        echo       [!] Vui long kiem tra lai thong tin database trong file .env
    ) else (
        echo [ERROR] Khong tim thay file .env.example
    )
) else (
    echo       File .env da ton tai - OK
)
echo.

echo [2/5] Cai dat Composer dependencies...
where composer >nul 2>&1
if %errorlevel% equ 0 (
    call composer install --no-dev --optimize-autoloader
    echo       Composer install - DONE
) else (
    echo [SKIP] Composer khong duoc cai dat, bo qua...
    echo        Neu can, tai Composer tai: https://getcomposer.org/
)
echo.

echo [3/5] Tao thu muc can thiet...
if not exist "storage\cache" mkdir storage\cache
if not exist "storage\logs" mkdir storage\logs
if not exist "uploads" mkdir uploads
echo       Cac thu muc da duoc tao - OK
echo.

echo [4/5] Kiem tra XAMPP...
echo       Dam bao Apache va MySQL dang chay trong XAMPP Control Panel
echo.

echo [5/5] Huong dan tiep theo:
echo.
echo ============================================
echo    BUOC TIEP THEO - SETUP DATABASE
echo ============================================
echo.
echo  1. Mo phpMyAdmin: http://localhost/phpmyadmin
echo  2. Tao database moi ten: icogroup_db
echo     - Collation: utf8mb4_unicode_ci
echo.
echo  3. CACH 1 (De nhat - Khuyen dung):
echo     Mo trinh duyet va truy cap:
echo     http://localhost/web8s/install.php
echo.
echo  4. CACH 2 (Thu cong):
echo     Import file: backend_api/database/full_database_migration.sql
echo.
echo ============================================
echo    TRUY CAP WEBSITE
echo ============================================
echo.
echo  Frontend:  http://localhost/web8s/frontend/
echo  Admin:     http://localhost/web8s/admin/
echo.
echo  Tai khoan Admin mac dinh:
echo    Username: admin
echo    Password: cris123
echo.
echo ============================================
echo.

:: Open browser options
set /p choice="Mo trinh duyet de cai dat? (Y/N): "
if /i "%choice%"=="Y" (
    start "" "http://localhost/web8s/install.php"
)

echo.
echo Setup hoan tat! Nhan phim bat ky de dong cua so nay...
pause >nul
