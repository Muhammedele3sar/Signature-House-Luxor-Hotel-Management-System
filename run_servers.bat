@echo off
title Signature House Luxor - Local Web & PMS Launcher
echo ========================================================
echo   SIGNATURE HOUSE LUXOR - STARTING LOCAL ENVIRONMENT
echo ========================================================
echo.

echo [1/3] Starting Public Website on http://127.0.0.1:8080 ...
start "Website Server (Port 8080)" /D "c:\Users\mohamed_nor\OneDrive\Desktop\Signature Guest House\public_html WEBSITE\public_html" "D:\xampp\php\php.exe" -S 127.0.0.1:8080 router.php

echo [2/3] Starting PMS Backend API on http://127.0.0.1:8000 ...
start "PMS Backend API (Port 8000)" /D "c:\Users\mohamed_nor\OneDrive\Desktop\Signature Guest House\backend\public" "D:\xampp\php\php.exe" -S 127.0.0.1:8000 index.php

echo [3/3] Starting PMS Dashboard on http://127.0.0.1:5173 ...
start "PMS Frontend (Port 5173)" /D "c:\Users\mohamed_nor\OneDrive\Desktop\Signature Guest House\frontend" cmd /c npm run dev -- --host 127.0.0.1 --port 5173

timeout /t 4 >nul

echo.
echo ========================================================
echo   SYSTEMS ARE RUNNING!
echo.
echo   - Public Website: http://127.0.0.1:8080
echo   - PMS Backend:    http://127.0.0.1:8000
echo   - PMS Dashboard:  http://127.0.0.1:5173/website-management
echo ========================================================
echo.
echo Opening in default browser...
start http://127.0.0.1:8080
start http://127.0.0.1:5173/website-management
pause
