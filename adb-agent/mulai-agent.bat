@echo off
title Agen ADB - Samawi Phone
cd /d "%~dp0.."

set PHP=
if exist "D:\xampp\php\php.exe" set PHP=D:\xampp\php\php.exe
if "%PHP%"=="" if exist "C:\xampp\php\php.exe" set PHP=C:\xampp\php\php.exe
if "%PHP%"=="" set PHP=php

echo ==================================================
echo  Agen ADB berjalan di http://127.0.0.1:8765
echo  PHP yang dipakai: %PHP%
echo  Biarkan jendela ini terbuka selama memakai ADB Tools.
echo  Tutup jendela ini untuk menghentikan agen.
echo ==================================================
"%PHP%" -d upload_max_filesize=300M -d post_max_size=310M -d memory_limit=512M -d max_execution_time=300 -S 127.0.0.1:8765 adb-agent\router.php
pause