@echo off
title Remote Laptop Server
cd /d "%~dp0"

:: Bersihkan sisa proses di port 8000 & 8765 jika sebelumnya lupa dimatikan
for /f "tokens=5" %%a in ('netstat -ano ^| findstr ":8000 :8765" ^| findstr "LISTENING"') do (
    taskkill /F /PID %%a >nul 2>&1
)

:: Deteksi otomatis lokasi php.exe (Path, XAMPP, atau Laragon)
set "PHP_BIN="
where php >nul 2>&1 && set "PHP_BIN=php"
if not defined PHP_BIN if exist "C:\xampp\php\php.exe" set "PHP_BIN=C:\xampp\php\php.exe"
if not defined PHP_BIN (
    for /d %%D in ("C:\laragon\bin\php\php-*") do (
        if exist "%%D\php.exe" set "PHP_BIN=%%D\php.exe"
    )
)

if not defined PHP_BIN (
    echo [ERROR] php.exe tidak ditemukan. Pastikan PHP, XAMPP, atau Laragon terpasang.
    pause
    exit /b
)

:: Jalankan web server PHP di background
start /b "" "%PHP_BIN%" -S 0.0.0.0:8000 >nul 2>&1

:: Jalankan server Python di jendela ini agar IP dan PIN langsung tampil
py server.py
pause
