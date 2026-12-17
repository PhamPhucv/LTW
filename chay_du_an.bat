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
rem Nhấn đúp luôn mở MariaDB riêng, kể cả khi cổng 3306 đã có MySQL.
if /i "%~1"=="--mysql" goto existing
echo Đang khởi động database riêng cho bài tập...
"%PHP_BIN%" includes\diagnostics\startup.php --rieng
if errorlevel 1 goto fail
exit /b 0

:existing
set "TRIES=0"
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
if "%errorlevel%"=="45" goto password
if errorlevel 1 goto fail
exit /b 0

:password
if %TRIES% GEQ 3 (
    echo Đã thử 3 lần. Hãy kiểm tra tài khoản MySQL, mật khẩu và cổng kết nối.
    goto fail
)
set /a TRIES+=1 >nul
echo Nhập mật khẩu MySQL của máy này ^(lần %TRIES%/3^). Nhấn Enter nếu mật khẩu trống.
echo Mật khẩu chỉ dùng trong lần chạy này. Nhấn Ctrl+C để hủy.
rem Đọc trong PowerShell để mật khẩu không đi qua lệnh CMD hay file tạm.
"%SystemRoot%\System32\WindowsPowerShell\v1.0\powershell.exe" -NoLogo -NoProfile -Command ^
  "$ErrorActionPreference='Stop'; $key=Read-Host 'MySQL password' -AsSecureString; if ($null -eq $key) {exit 1};" ^
  "$env:BTL_EMPTY_PASSWORD=if ($key.Length -eq 0) {'1'} else {'0'}; $env:DB_PASS=[System.Net.NetworkCredential]::new('', $key).Password;" ^
  "& $env:PHP_BIN 'includes/diagnostics/startup.php' '--wait'; exit $LASTEXITCODE"
goto done

:manual
echo Hãy bật MySQL trong XAMPP Control Panel rồi chạy lại.
:fail
pause
exit /b 1
