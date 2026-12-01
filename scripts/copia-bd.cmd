@echo off
rem ---------------------------------------------------------------------------
rem  Copias de base de datos - lanzador para Windows de scripts/copia-bd.sh.
rem
rem    Doble clic en este archivo        -> menu
rem    copia-bd.cmd produccion           -> copia de produccion sin menu
rem    copia-bd.cmd listar               -> copias guardadas
rem    copia-bd.cmd instalar             -> comando "copia-bd" en cualquier carpeta de
rem                                         PowerShell/CMD y acceso directo en el Escritorio
rem
rem  Ejecuta el script dentro de WSL (la distribucion donde esta el proyecto).
rem ---------------------------------------------------------------------------
setlocal
set "AQUI=%~dp0"

if /i "%~1"=="instalar" goto instalar

rem Si el proyecto esta dentro de WSL (\\wsl.localhost\<distro>\... o \\wsl$\<distro>\...),
rem se usa esa distribucion; si no, la de por defecto.
set "DISTRO="
for /f "tokens=1,2 delims=\" %%a in ("%AQUI%") do (
    if /i "%%a"=="wsl.localhost" set "DISTRO=%%b"
    if /i "%%a"=="wsl$" set "DISTRO=%%b"
)
if defined DISTRO (set "WSL=wsl.exe -d %DISTRO%") else (set "WSL=wsl.exe")

where wsl.exe >nul 2>&1 || (echo WSL no esta instalado. & pause & exit /b 1)

set "SCRIPT="
for /f "usebackq delims=" %%p in (`%WSL% -e wslpath -a "%AQUI%copia-bd.sh"`) do set "SCRIPT=%%p"
if not defined SCRIPT (
    echo No se pudo ubicar copia-bd.sh dentro de WSL.
    pause
    exit /b 1
)

%WSL% -e bash "%SCRIPT%" %*
set "CODIGO=%ERRORLEVEL%"
if not "%CODIGO%"=="0" if "%~1"=="" pause
exit /b %CODIGO%

:instalar
rem La carpeta WindowsApps del usuario ya esta en el PATH de Windows: un lanzador ahi deja
rem disponible "copia-bd" desde cualquier carpeta.
set "ATAJO=%LOCALAPPDATA%\Microsoft\WindowsApps\copia-bd.cmd"
> "%ATAJO%" echo @echo off
>> "%ATAJO%" echo call "%~f0" %%*
if errorlevel 1 (echo No se pudo crear %ATAJO% & exit /b 1)
echo Comando instalado: escribe  copia-bd  en PowerShell o CMD, desde cualquier carpeta.

powershell.exe -NoProfile -Command "$s = (New-Object -ComObject WScript.Shell).CreateShortcut([Environment]::GetFolderPath('Desktop') + '\Copias de base de datos.lnk'); $s.TargetPath = '%~f0'; $s.Description = 'Copias de base de datos (produccion, desarrollo, backup)'; $s.IconLocation = 'imageres.dll,30'; $s.Save()" && echo Acceso directo creado en el Escritorio: "Copias de base de datos".
exit /b 0
