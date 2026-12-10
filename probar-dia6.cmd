@echo off
cd /d "%~dp0"
C:\xampp\php\php.exe .tools\phpunit\phpunit.phar --testdox
exit /b %ERRORLEVEL%
