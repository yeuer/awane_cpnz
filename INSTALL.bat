@echo off
setlocal EnableExtensions DisableDelayedExpansion
cd /d "%~dp0"
title Awane CPNZ - Installer
echo ==================================================
echo   AWANE CPNZ - INSTALASI AMAN
echo ==================================================
echo Pastikan Laragon dan MySQL aktif, serta database awane_cpnz sudah ada.
echo Jika database sudah berisi soal lama, bank tersebut akan diarsipkan saat seed.
echo Backup database terlebih dahulu sebelum melanjutkan.
choice /C YN /M "Lanjut instalasi"
if errorlevel 2 exit /b 0
call :paths
set "STEP=Periksa PHP"
where php >nul 2>&1 || goto fail
php scripts\check_php.php || goto fail
set "STEP=Periksa Composer"
where composer >nul 2>&1 || goto fail
call composer --version || goto fail
set "STEP=Periksa Node.js dan npm"
where node >nul 2>&1 || goto fail
node -e "if(Number(process.versions.node.split('.')[0]) < 20) process.exit(1); console.log(process.version)" || goto fail
where npm >nul 2>&1 || goto fail
call npm --version || goto fail
set "STEP=Periksa source Laravel"
if not exist artisan goto fail
if not exist bootstrap\app.php goto fail
if not exist composer.json goto fail
if not exist composer.lock goto fail
if not exist package-lock.json goto fail
if not exist database\seeders\bank_import_2026\questions.json goto fail
set "STEP=Siapkan konfigurasi"
if exist .env (
  echo .env sudah tersedia - tidak ditimpa.
) else (
  if not exist .env.example goto fail
  copy /y .env.example .env >nul || goto fail
  echo .env dibuat. Jika password MySQL berbeda, edit .env dan jalankan installer ulang.
)
set "STEP=Install dependency Composer"
call composer install --prefer-dist --no-interaction --no-progress || goto fail
set "STEP=Clearkan cache konfigurasi"
php artisan config:clear || goto fail
php artisan route:clear || goto fail
php artisan view:clear || goto fail
set "STEP=Periksa database dan APP_KEY"
php artisan cpnz:prepare-install --no-interaction || goto fail
set "STEP=Install dependency npm"
call npm ci --no-audit --no-fund || goto fail
set "STEP=Migration aman"
php artisan migrate --force || goto fail
set "STEP=Seed bank kurasi 2026 (mengarsipkan soal lama jika database sudah ada)"
php artisan db:seed --force || goto fail
set "STEP=Build frontend"
call npm run build || goto fail
set "STEP=Cache view"
php artisan view:cache || goto fail
set "STEP=Admin awal"
php artisan cpnz:admin --if-missing || goto fail
echo.
echo ==================================================
echo   INSTALASI BERHASIL
echo ==================================================
echo Buka http://awane_cpnz.test setelah Reload Laragon.
echo Jika domain belum tersedia, cek README.md.
echo Scheduler akan dibuka pada jendela terpisah.
echo Jaga scheduler tetap berjalan selama penggunaan; setelah restart,
echo jalankan START_SCHEDULER.bat kembali.
start "Awane CPNZ Scheduler" /min php artisan schedule:work
echo.
pause
exit /b 0

:paths
rem Prefer PHP 8.5 and bundled tools if installed by Laragon.
set "LARAGONPHP="
for /f "delims=" %%P in ('dir /b /ad /o-n "C:\laragon\bin\php\php-8.5*" 2^>nul') do if not defined LARAGONPHP if exist "C:\laragon\bin\php\%%P\php.exe" set "LARAGONPHP=C:\laragon\bin\php\%%P"
if defined LARAGONPHP set "PATH=%LARAGONPHP%;%PATH%"
if exist "C:\laragon\bin\composer\composer.bat" set "PATH=C:\laragon\bin\composer;%PATH%"
set "LARAGONNODE="
for /f "delims=" %%N in ('dir /b /ad /o-n "C:\laragon\bin\nodejs\*" 2^>nul') do if not defined LARAGONNODE if exist "C:\laragon\bin\nodejs\%%N\node.exe" set "LARAGONNODE=C:\laragon\bin\nodejs\%%N"
if defined LARAGONNODE set "PATH=%LARAGONNODE%;%PATH%"
exit /b 0

:fail
echo.
echo [GAGAL] Tahap: %STEP%
echo Periksa pesan kesalahan di atas. Data pengguna tidak direset.
echo Bila konfigurasi database salah, edit .env lalu jalankan INSTALL.bat lagi.
pause
exit /b 1
