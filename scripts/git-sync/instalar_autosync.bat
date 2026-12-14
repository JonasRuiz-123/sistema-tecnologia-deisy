@echo off
setlocal
set "SYNC_DIR=%~dp0"
echo Configurando sincronizacion automatica con GitHub...
powershell.exe -NoProfile -ExecutionPolicy Bypass -File "%SYNC_DIR%control.ps1" -Action install-startup
powershell.exe -NoProfile -ExecutionPolicy Bypass -File "%SYNC_DIR%control.ps1" -Action start
powershell.exe -NoProfile -ExecutionPolicy Bypass -File "%SYNC_DIR%control.ps1" -Action status
echo.
echo Listo. Cada cambio se guardara y subira automaticamente a GitHub.
pause
