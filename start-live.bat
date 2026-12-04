@echo off
title AI Career Platform - Live Launcher
echo Starting MySQL 8.0.40...
start "AI Career - MySQL" cmd /k ""C:\Users\Acer\.gemini\antigravity\scratch\ai-career\mysql\mysql-8.0.40-winx64\bin\mysqld.exe" --basedir="C:\Users\Acer\.gemini\antigravity\scratch\ai-career\mysql\mysql-8.0.40-winx64" --datadir="C:\Users\Acer\.gemini\antigravity\scratch\ai-career\mysql\data" --port=3306 --console"
timeout /t 3 /nobreak >nul

echo Starting Laravel API (8000)...
start "AI Career - Laravel API" cmd /k "cd /d C:\Users\Acer\.gemini\antigravity\scratch\ai-career\backend && "C:\Users\Acer\AppData\Local\Microsoft\WinGet\Packages\PHP.PHP.8.3_Microsoft.Winget.Source_8wekyb3d8bbwe\php.exe" artisan serve --host=127.0.0.1 --port=8000"

echo Starting React Vite Frontend (5173)...
start "AI Career - React Frontend" cmd /k "cd /d C:\Users\Acer\.gemini\antigravity\scratch\ai-career\frontend && npm run dev -- --host 127.0.0.1 --port 5173"
timeout /t 3 /nobreak >nul

echo Starting Cloudflare Public HTTPS Tunnel...
start "AI Career - Public HTTPS Tunnel" cmd /k ""C:\Users\Acer\.gemini\antigravity\scratch\ai-career\bin\cloudflared.exe" tunnel --url http://127.0.0.1:5173 --no-autoupdate"

echo All 4 services launched! Check the Cloudflare Tunnel window for your https://...trycloudflare.com link.
pause
