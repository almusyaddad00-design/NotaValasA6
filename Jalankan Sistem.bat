@echo off
title Money Changer - PT Kaylash Hifzil Valasindo
color 0A

REM Pindah ke folder project
cd /d "%~dp0"

echo ============================================
echo   SISTEM NOTA VALAS A6
echo   PT Kaylash Hifzil Valasindo
echo ============================================
echo.
echo Menjalankan optimasi sistem...
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache

echo.
echo Menjalankan server di http://127.0.0.1:9000
echo Silakan buka browser ke alamat di atas.
echo.
echo Tekan Ctrl+C untuk menghentikan server.
echo ============================================
echo.

REM Jalankan PHP built-in server dengan beberapa optimasi
set PHP_CLI_SERVER_WORKERS=4
php -d opcache.enable=1 -d opcache.enable_cli=1 -d opcache.jit_buffer_size=100M -S 127.0.0.1:9000 -t public

echo.
echo Server telah dihentikan.
echo Jika server gagal berjalan, pastikan:
echo  1. PHP sudah terinstall dan ada di PATH
echo  2. Port 9000 tidak digunakan aplikasi lain
echo  3. Antivirus tidak memblokir php.exe
echo.
pause
