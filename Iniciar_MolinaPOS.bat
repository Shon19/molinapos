@echo off
title Iniciar MolinaPOS
chcp 65001 >nul
set "XAMPP=C:\xampp1"
set "URL=http://localhost/molinapos/login.php"

echo ==========================================
echo         Iniciando MolinaPOS...
echo ==========================================

if not exist "%XAMPP%\apache\bin\httpd.exe" (
  echo No se encontro XAMPP en %XAMPP%
  echo Cambia la linea "set XAMPP=" con la carpeta correcta.
  pause
  exit /b 1
)

rem --- Apache ---
tasklist /FI "IMAGENAME eq httpd.exe" | find /I "httpd.exe" >nul
if errorlevel 1 (
  echo [1/3] Encendiendo Apache...
  start "Apache" /min /D "%XAMPP%\apache\bin" httpd.exe
) else (
  echo [1/3] Apache ya estaba encendido.
)

rem --- MySQL ---
tasklist /FI "IMAGENAME eq mysqld.exe" | find /I "mysqld.exe" >nul
if errorlevel 1 (
  echo [2/3] Encendiendo MySQL...
  start "MySQL" /min /D "%XAMPP%\mysql\bin" mysqld.exe --defaults-file="%XAMPP%\mysql\bin\my.ini" --standalone
) else (
  echo [2/3] MySQL ya estaba encendido.
)

echo Esperando a que arranquen los servicios...
timeout /t 5 /nobreak >nul

rem --- Abrir el punto de venta ---
echo [3/3] Abriendo MolinaPOS en Chrome...
if exist "%ProgramFiles%\Google\Chrome\Application\chrome.exe" (
  start "" "%ProgramFiles%\Google\Chrome\Application\chrome.exe" "%URL%"
) else (
  start "" "%URL%"
)

echo.
echo Listo. MolinaPOS esta abierto.
timeout /t 3 >nul
exit
