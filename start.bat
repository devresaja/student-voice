@echo off
setlocal
set ROOT=%~dp0
set PHP=C:\laragon\bin\php\php-8.3.37-Win32-vs16-x64\php.exe
set MYSQLD=C:\laragon\bin\mysql\mysql-8.4.3-winx64\bin\mysqld.exe

echo Menyalakan MySQL...
start "MySQL" /min "%MYSQLD%" --datadir=C:\laragon\data\mysql --port=3306
timeout /t 8 /nobreak >nul

echo Menyalakan server...
start "Student Voice - Landing" /min "%PHP%" -S 0.0.0.0:8000 -t "%ROOT%landing" "%ROOT%landing\index.php"
start "Student Voice - Admin" /min "%PHP%" -S 0.0.0.0:8001 -t "%ROOT%admin" "%ROOT%admin\index.php"
start "Student Voice - API" /min "%PHP%" -S 0.0.0.0:8002 -t "%ROOT%api" "%ROOT%api\index.php"

timeout /t 4 /nobreak >nul

echo.
echo Alamat lokal:
echo   Landing : http://127.0.0.1:8000
echo   Admin   : http://127.0.0.1:8001
echo   API     : http://127.0.0.1:8002/v1/health
echo.
echo Alamat dari perangkat lain di jaringan yang sama:
for /f "tokens=2 delims=:" %%a in ('ipconfig ^| findstr /c:"IPv4"') do (
    for /f "tokens=* delims= " %%b in ("%%a") do echo   http://%%b:8000
)
echo.
echo Tutup jendela ini kalau server mau dimatikan manual.
pause
