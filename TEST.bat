@echo off
setlocal
cd /d "%~dp0"
echo Tes menggunakan database SQLite dalam memori, bukan database awane_cpnz.
php artisan config:clear || goto fail
php vendor/bin/phpunit --testdox || goto fail
call npm run test || goto fail
call npm run build || goto fail
echo Semua tes berhasil.
pause
exit /b 0
:fail
echo Tes gagal. Periksa pesan di atas.
pause
exit /b 1
