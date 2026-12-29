@echo off
setlocal EnableExtensions DisableDelayedExpansion
cd /d "%~dp0"
set "LARAGONPHP="
for /f "delims=" %%P in ('dir /b /ad /o-n "C:\laragon\bin\php\php-8.5*" 2^>nul') do if not defined LARAGONPHP if exist "C:\laragon\bin\php\%%P\php.exe" set "LARAGONPHP=C:\laragon\bin\php\%%P"
if defined LARAGONPHP set "PATH=%LARAGONPHP%;%PATH%"
title Awane CPNZ - Scheduler
echo Scheduler menyelesaikan CAT yang telah kedaluwarsa.
php artisan schedule:work
pause
