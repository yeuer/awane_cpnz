@echo off
setlocal EnableExtensions DisableDelayedExpansion
cd /d "%~dp0"
title Awane CPNZ - Update Tampilan Hasil Ujian
echo ==================================================
echo    AWANE CPNZ - UPDATE TAMPILAN PEMBAHASAN
echo ==================================================
echo Update ini tidak menjalankan migration atau seeder.
echo Database, akun, hasil ujian, dan APP_KEY tidak diubah.
set "STEP=Periksa instalasi dan aset frontend"
if not exist .env (
  echo Belum ada .env. Gunakan INSTALL.bat untuk instalasi pertama.
  goto fail
)
if not exist vendor\autoload.php (
  echo Dependency belum tersedia. Jalankan INSTALL.bat.
  goto fail
)
if not exist resources\views\exam\result.blade.php goto fail
if not exist public\build\app.css goto fail
if not exist public\build\result.js goto fail
set "LARAGONPHP="
for /f "delims=" %%P in ('dir /b /ad /o-n "C:\laragon\bin\php\php-8.5*" 2^>nul') do if not defined LARAGONPHP if exist "C:\laragon\bin\php\%%P\php.exe" set "LARAGONPHP=C:\laragon\bin\php\%%P"
if defined LARAGONPHP set "PATH=%LARAGONPHP%;%PATH%"
set "STEP=Periksa PHP"
where php >nul 2>&1 || goto fail
php scripts\check_php.php || goto fail
set "STEP=Segarkan cache tampilan Blade"
php artisan view:clear || goto fail
php artisan view:cache || goto fail
echo.
echo [BERHASIL] Tampilan hasil ujian sudah diperbarui.
echo Buka kembali hasil ujian melalui Riwayat saya atau Riwayat ujian.
echo Tekan Ctrl+F5 untuk memuat ulang CSS dan JavaScript.
echo Jika bank soal kisi-kisi 2026 belum di-update, jalankan UPDATE_BANK_SOAL.bat.
pause
exit /b 0
:fail
echo.
echo [GAGAL] Tahap: %STEP%
echo Silakan periksa pesan di atas. Database tidak direset.
pause
exit /b 1
