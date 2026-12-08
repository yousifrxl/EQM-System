@echo off
rem Daily backup of the database and photos. Run by hand or from Windows Task Scheduler.
cd /d "%~dp0.."
C:\xampp\php\php.exe artisan mems:backup
exit /b %errorlevel%
