@echo off
REM ============================================================
REM  XUAT database bookstore ra database\bookstore_full.sql
REM  Chay tren may co du lieu chuan, roi git add / commit / push.
REM  (mysqldump cua XAMPP; doi duong dan neu XAMPP cai o cho khac)
REM ============================================================
set MYSQLBIN=C:\xampp\mysql\bin
"%MYSQLBIN%\mysqldump.exe" -uroot --default-character-set=utf8mb4 --skip-extended-insert --skip-comments --skip-dump-date --no-tablespaces bookstore > "%~dp0bookstore_full.sql"
if errorlevel 1 (echo XUAT THAT BAI - kiem tra MySQL da chay chua) else (echo Da xuat: %~dp0bookstore_full.sql)
pause
