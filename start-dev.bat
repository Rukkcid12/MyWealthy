@echo off
echo === Menjalankan Laravel + Vite Dev ===

REM Jalankan Laravel server
start cmd /k "php artisan serve"

REM Jalankan Vite/Tailwind
start cmd /k "npm run dev"

echo === Semua service sudah jalan ===
pause