@echo off
cd /d "%~dp0"
set PREVERIX_DB_NAME=preverix_motor_dia4_v2
echo PREVERIX Dia 5: http://127.0.0.1:8004/mapa.php
C:\xampp\php\php.exe -S 127.0.0.1:8004 -t app\public
pause
