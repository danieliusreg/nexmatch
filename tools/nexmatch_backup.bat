@echo off
rem NexMatch DB atsarginė kopija (NFR-12: kas 24 val.). Paleidžiama per Windows Task Scheduler.
rem Kopijos: C:\xampp\nexmatch_backups\nexmatch_YYYY-MM-DD_HHMM.sql (atkūrimas: phpMyAdmin -> Import)
setlocal
set "XAMPP=C:\xampp"
set "OUT=%XAMPP%\nexmatch_backups"
set "KEEP_DAYS=14"

if not exist "%OUT%" mkdir "%OUT%"
for /f %%i in ('powershell -NoProfile -Command "Get-Date -Format yyyy-MM-dd_HHmm"') do set "STAMP=%%i"

"%XAMPP%\mysql\bin\mysqldump.exe" -u root --databases nexmatch --routines --single-transaction --default-character-set=utf8mb4 --result-file="%OUT%\nexmatch_%STAMP%.sql"
if errorlevel 1 (
  echo [%date% %time%] KLAIDA: kopija nesukurta (ar veikia MySQL?) >> "%OUT%\backup.log"
  exit /b 1
)
echo [%date% %time%] OK: nexmatch_%STAMP%.sql >> "%OUT%\backup.log"

rem senesnes nei KEEP_DAYS dienų kopijos trinamos
forfiles /p "%OUT%" /m nexmatch_*.sql /d -%KEEP_DAYS% /c "cmd /c del @path" 2>nul
exit /b 0
