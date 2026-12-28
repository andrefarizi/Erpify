@echo off
rem Klik dua kali dari File Explorer, atau jalankan di Terminal Laragon.
cd /d "%~dp0"
call composer install || goto gagal
if not exist .env copy .env.example .env >nul
php artisan key:generate --no-interaction || goto gagal
call npm install --no-audit --no-fund || goto gagal
call npm run build || goto gagal
php artisan erp:pasang --contoh || goto gagal
echo.
echo Buka http://sistem_erp.test di browser, atau jalankan: php artisan serve
pause
exit /b 0
:gagal
echo.
echo Pemasangan berhenti. Baca pesan di atas, perbaiki, lalu jalankan lagi.
pause
exit /b 1
