@echo off
setlocal DisableDelayedExpansion
chcp 65001 >nul
cd /d "%~dp0" || goto fail
title Khách Hàng 360 - Máy chủ BTL
echo === QUẢN LÝ KHÁCH HÀNG ^& BÁN HÀNG ===

rem Ưu tiên XAMPP_HOME, sau đó tìm XAMPP trên các ổ đĩa.
if defined XAMPP_HOME goto found
for %%D in (C D E F G H I J K L M N O P Q R S T U V W X Y Z) do (
    if exist "%%D:\xampp\php\php.exe" (
        set "XAMPP_HOME=%%D:\xampp"
        goto found
    )
)
if exist "%~dp0xampp\php\php.exe" set "XAMPP_HOME=%~dp0xampp"
:found
set "PHP_BIN=%XAMPP_HOME%\php\php.exe"
if exist "%PHP_BIN%" goto ready
where php.exe >nul 2>&1
if errorlevel 1 (
    echo Không tìm thấy PHP. Hãy cài XAMPP 8.2 hoặc đặt XAMPP_HOME tới thư mục XAMPP.
    goto fail
)
set "PHP_BIN=php.exe"

:ready
"%PHP_BIN%" includes\diagnostics\startup.php
if "%errorlevel%"=="10" goto mysql
goto done

:mysql
if not exist "%XAMPP_HOME%\mysql\bin\mysqld.exe" goto manual
if not exist "%XAMPP_HOME%\mysql\bin\my.ini" goto manual
echo Đang bật MySQL của XAMPP...
start "MySQL - BTL" /min /d "%XAMPP_HOME%" "%XAMPP_HOME%\mysql\bin\mysqld.exe" --defaults-file=mysql\bin\my.ini --standalone
"%PHP_BIN%" includes\diagnostics\startup.php --wait
:done
if errorlevel 1 goto fail
exit /b 0

:manual
echo Hãy bật MySQL trong XAMPP Control Panel rồi chạy lại.
:fail
pause
exit /b 1
