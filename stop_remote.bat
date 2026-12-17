@echo off
echo Mematikan server Remote Laptop...

for /f "tokens=5" %%a in ('netstat -ano ^| findstr ":8000 :8765" ^| findstr "LISTENING"') do (
    taskkill /F /PID %%a >nul 2>&1
)

taskkill /FI "WINDOWTITLE eq Remote Laptop Server*" /F >nul 2>&1

echo Kedua server (Python & PHP) berhasil dimatikan.
timeout /t 2 >nul
