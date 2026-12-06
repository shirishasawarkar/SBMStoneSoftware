@echo off
REM Schedule daily at 9:00 PM: schtasks /create /tn "SBM_DB_Backup" /tr "C:\xampp\htdocs\SBM\scripts\backup-db.bat" /sc daily /st 21:00 /f
setlocal

set BACKUP_DIR=C:\xampp\htdocs\SBM\backups
if not exist "%BACKUP_DIR%" mkdir "%BACKUP_DIR%"

for /f "tokens=2 delims==" %%I in ('wmic os get localdatetime /value') do set DT=%%I
set STAMP=%DT:~0,4%-%DT:~4,2%-%DT:~6,2%_%DT:~8,2%%DT:~10,2%
set OUT_FILE=%BACKUP_DIR%\sbm_%STAMP%.sql

echo Backing up sbm_crusher_db to %OUT_FILE% ...
C:\xampp\mysql\bin\mysqldump.exe -u root --single-transaction --routines --triggers sbm_crusher_db > "%OUT_FILE%"
if errorlevel 1 (
    echo [ERROR] Database backup failed.
    exit /b 1
)

echo Cleaning up backups older than 30 days...
forfiles /p "%BACKUP_DIR%" /m *.sql /d -30 /c "cmd /c del @path" 2>nul

echo [SUCCESS] Backup saved: %OUT_FILE%
endlocal
