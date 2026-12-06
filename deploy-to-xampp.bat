@echo off
setlocal
echo ============================================
echo   SBM Stone Crusher ERP - XAMPP Deployment
echo ============================================

set ROOT_DIR=%~dp0
cd /d "%ROOT_DIR%frontend"

echo [1/2] Building Astro static frontend...
set ASTRO_TELEMETRY_DISABLED=1
call npm run build
if errorlevel 1 (
    echo [ERROR] Frontend build failed. Deployment aborted.
    exit /b 1
)

echo [2/2] Copying built static files to %ROOT_DIR% ...
xcopy /E /I /Y "%ROOT_DIR%frontend\dist\*" "%ROOT_DIR%" >nul
if errorlevel 1 (
    echo [ERROR] Failed to copy build output.
    exit /b 1
)

echo.
echo [SUCCESS] Deployment complete!
echo Open: http://localhost/SBM/
endlocal
