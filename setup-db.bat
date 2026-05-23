@echo off
REM InnSync Database Setup Script for Windows
REM This script initializes the database and seeds it with test data

echo ========================================
echo InnSync Database Setup
echo ========================================
echo.

REM Check if MySQL is running
mysql -u root -e "SELECT 1" >nul 2>&1
if %errorlevel% neq 0 (
    echo ERROR: MySQL is not running or root user has no password
    echo Please start MySQL/MariaDB and try again
    pause
    exit /b 1
)

echo Creating database schema...
mysql -u root < database\innsync_db.sql
if %errorlevel% neq 0 (
    echo ERROR: Failed to create database schema
    pause
    exit /b 1
)
echo [OK] Database schema created

echo.
echo Seeding admin user...
mysql -u root < database\seed_admin.sql
if %errorlevel% neq 0 (
    echo ERROR: Failed to seed admin user
    pause
    exit /b 1
)
echo [OK] Admin user created

echo.
echo ========================================
echo Setup Complete!
echo ========================================
echo.
echo Default Admin Credentials:
echo   Email: admin@innsync.local
echo   Password: Admin@12345
echo.
echo To run the application in Laragon, open:
echo   http://localhost/InnSync/
echo.
echo Optional built-in PHP server:
echo   php -S localhost:3000 -t public
echo.
echo Then open your browser to: http://localhost/InnSync/
echo.
pause
