@echo off
setlocal
echo Starting SBM Weighbridge Bridge Service...
cd /d "C:\xampp\htdocs\SBM\weighbridge-bridge"

:loop
node index.js
echo [WARN] Weighbridge bridge exited (%ERRORLEVEL%). Restarting in 5 seconds...
timeout /t 5 /nobreak >nul
goto loop
