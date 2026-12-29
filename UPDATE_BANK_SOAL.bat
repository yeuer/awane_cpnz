@echo off
setlocal EnableExtensions DisableDelayedExpansion
cd /d "%~dp0"
title Awane CPNZ - Update Kisi-kisi SKD 2026
echo ==================================================
echo    AWANE CPNZ - BANK SOAL BARU - KISI-KISI SKD 2026
echo ==================================================
echo Pastikan MySQL aktif, database awane_cpnz telah di-backup
echo dan tidak ada peserta atau installer lain yang sedang memakai aplikasi.
echo SELURUH soal lama akan diarsipkan, termasuk soal buatan admin.
echo Akun, riwayat, .env dan APP_KEY dipertahankan. Soal lama tidak muncul pada bank atau CAT baru.
choice /C YN /M "Sudah backup dan tidak ada peserta yang sedang mengerjakan? Lanjut"
if errorlevel 2 exit /b 0
set "STEP=Periksa instalasi sebelumnya"
if not exist .env (
  echo Belum ada .env. Gunakan INSTALL.bat untuk instalasi pertama.
  goto fail
)
if not exist vendor\autoload.php (
  echo Dependency belum tersedia. Jalankan INSTALL.bat.
  goto fail
)
if not exist database\seeders\bank_import_2026\questions.json goto fail
set "LARAGONPHP="
for /f "delims=" %%P in ('dir /b /ad /o-n "C:\laragon\bin\php\php-8.5*" 2^>nul') do if not defined LARAGONPHP if exist "C:\laragon\bin\php\%%P\php.exe" set "LARAGONPHP=C:\laragon\bin\php\%%P"
if defined LARAGONPHP set "PATH=%LARAGONPHP%;%PATH%"
set "STEP=Periksa PHP"
where php >nul 2>&1 || goto fail
php scripts\check_php.php || goto fail
set "STEP=Hapus cache konfigurasi"
php artisan config:clear || goto fail
php artisan route:clear || goto fail
set "STEP=Validasi koneksi database dan APP_KEY"
php artisan cpnz:prepare-install --no-interaction || goto fail
set "STEP=Migration biasa"
php artisan migrate --force || goto fail
set "STEP=Ganti bank soal lama dengan bank kurasi 2026"
php artisan db:seed --force || goto fail
set "STEP=Segarkan view"
php artisan view:clear || goto fail
php artisan view:cache || goto fail
echo.
echo [BERHASIL] Bank soal kisi-kisi SKD 2026 telah diproses.
echo Bank lama diarsipkan. Bank baru berisi 1854 soal pada pemasangan awal.
echo Selesaikan sesi ujian lama, kemudian mulai CAT baru.
echo Buka http://awane_cpnz.test dan menu Simulasi CAT.
echo Jalankan START_SCHEDULER.bat bila scheduler belum berjalan.
pause
exit /b 0
:fail
echo.
echo [GAGAL] Tahap: %STEP%
echo Periksa pesan di atas. Update tidak menggunakan perintah reset database.
pause
exit /b 1
