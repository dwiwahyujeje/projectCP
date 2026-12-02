@echo off
cd /d "%~dp0"
echo Menyiapkan database...
php artisan migrate --force
php artisan optimize:clear
echo.
echo Buka http://localhost:8000 di browser. Tutup jendela ini untuk berhenti.
php artisan serve
pause
