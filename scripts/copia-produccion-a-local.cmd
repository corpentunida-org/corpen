@echo off
rem Lanzador de copia-produccion-a-local.ps1 (doble clic en el servidor 192.168.10.13).
rem Copia produccion (RDS) a una base NUEVA corpen_copia_AAAAMMDD en el MySQL de este equipo.
powershell.exe -NoProfile -ExecutionPolicy Bypass -File "%~dp0copia-produccion-a-local.ps1" %*
echo.
pause
