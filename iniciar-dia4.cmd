@echo off
cd /d "%~dp0"
set PREVERIX_DB_NAME=preverix_motor_dia4_v2
echo Motor: http://127.0.0.1:8004/extraer.php
echo Mantenga esta ventana abierta y MariaDB activo en XAMPP.
C:\xampp\php\php.exe -S 127.0.0.1:8004 -t app\public
pause
