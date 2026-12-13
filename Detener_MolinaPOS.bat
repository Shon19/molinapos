@echo off
title Detener MolinaPOS
chcp 65001 >nul
set "XAMPP=C:\xampp1"
echo Apagando MolinaPOS (Apache y MySQL)...

if exist "%XAMPP%\mysql\bin\mysqladmin.exe" (
  "%XAMPP%\mysql\bin\mysqladmin.exe" -u root -P 3307 shutdown >nul 2>&1
)
timeout /t 2 /nobreak >nul
taskkill /F /IM mysqld.exe >nul 2>&1
taskkill /F /IM httpd.exe >nul 2>&1

echo Listo, MolinaPOS esta apagado.
timeout /t 3 >nul
exit
