@echo off
REM ============================================================
REM  NHAP database\bookstore_full.sql vao MySQL (sau khi git pull)
REM  CANH BAO: XOA database bookstore hien co roi tao lai tu file.
REM  Neu co du lieu rieng can giu, hay xuat/sao luu truoc.
REM ============================================================
set MYSQLBIN=C:\xampp\mysql\bin
echo Thao tac nay se XOA database "bookstore" tren may nay va nap lai tu bookstore_full.sql
set /p OK=Go YES de tiep tuc: 
if /i not "%OK%"=="YES" (echo Da huy. & pause & exit /b)
"%MYSQLBIN%\mysql.exe" -uroot --default-character-set=utf8mb4 -e "DROP DATABASE IF EXISTS bookstore; CREATE DATABASE bookstore CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
"%MYSQLBIN%\mysql.exe" -uroot --default-character-set=utf8mb4 bookstore < "%~dp0bookstore_full.sql"
if errorlevel 1 (echo NHAP THAT BAI) else (echo Nhap xong database bookstore)
pause
