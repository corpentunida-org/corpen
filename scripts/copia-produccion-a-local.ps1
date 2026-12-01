<#
.SYNOPSIS
    Copia la base de PRODUCCIÓN (RDS) a una base NUEVA en el MySQL de este equipo (192.168.10.13).

.DESCRIPTION
    Se ejecuta EN EL SERVIDOR 192.168.10.13 (el que tiene acceso a RDS), por escritorio remoto:
        doble clic en copia-produccion-a-local.cmd
    o en PowerShell:
        powershell -ExecutionPolicy Bypass -File .\copia-produccion-a-local.ps1

    Pasos:
      1. Prueba la conexión a producción (RDS) y al MySQL local.
      2. Vuelca producción con mysqldump --single-transaction: SOLO LECTURA, no bloquea ni
         modifica la base de producción.
      3. Verifica que el volcado esté completo (marca «Dump completed»).
      4. Crea la base NUEVA corpen_copia_AAAAMMDD (o _AAAAMMDD_HHMM si ya existe la del día)
         y carga el volcado. Nunca escribe en una base existente: ni en «corpen» (backup) ni
         en «desarrolloappcorpen».
      5. Compara el número de tablas y guarda el volcado comprimido (.zip) en C:\RespaldosBD.

    Credenciales: si junto a este script están .env.produccion y .env.destino (copias de los
    .env del proyecto, ver más abajo), las toma de ahí; si no, las pregunta. Las contraseñas no
    se muestran ni se pasan en la línea de comandos (viajan en la variable MYSQL_PWD del proceso).

    .env.destino = la conexión al MySQL de ESTE equipo con un usuario que pueda crear bases
    (p. ej. una copia de .env.desarrollo con DB_HOST=127.0.0.1).

.PARAMETER Carpeta
    Dónde guardar los volcados (por defecto C:\RespaldosBD).

.PARAMETER ConservarSql
    Conserva el .sql sin comprimir además del .zip.
#>
[CmdletBinding()]
param(
    [string] $Carpeta = 'C:\RespaldosBD',
    [switch] $ConservarSql
)

$ErrorActionPreference = 'Stop'
Set-StrictMode -Version Latest

function Paso([string] $t)  { Write-Host "-> $t" -ForegroundColor Cyan }
function Ok([string] $t)    { Write-Host "OK $t" -ForegroundColor Green }
function Falla([string] $t) { Write-Host "X  $t" -ForegroundColor Yellow; throw $t }

# ── Herramientas de MySQL ────────────────────────────────────────────────────
function Buscar-Exe([string] $nombre) {
    $enPath = Get-Command $nombre -ErrorAction SilentlyContinue
    if ($enPath) { return $enPath.Source }
    $candidatos = @(
        Get-ChildItem 'C:\Program Files\MySQL\*\bin', 'C:\Program Files (x86)\MySQL\*\bin', 'C:\xampp\mysql\bin', 'C:\wamp64\bin\mysql\*\bin' -ErrorAction SilentlyContinue |
            ForEach-Object { Join-Path $_.FullName $nombre } | Where-Object { Test-Path $_ }
    )
    if ($candidatos.Count -gt 0) { return ($candidatos | Sort-Object -Descending | Select-Object -First 1) }
    Falla "No se encontró $nombre. Instala el cliente de MySQL 8 o agrega su carpeta bin al PATH."
}

# ── Credenciales ─────────────────────────────────────────────────────────────
function Leer-Env([string] $archivo) {
    $vars = @{}
    foreach ($linea in Get-Content -LiteralPath $archivo -Encoding UTF8) {
        if ($linea -match '^\s*([A-Z_][A-Z0-9_]*)\s*=\s*(.*)$') {
            $v = $Matches[2].Trim()
            if ($v.Length -ge 2 -and (($v[0] -eq '"' -and $v[-1] -eq '"') -or ($v[0] -eq "'" -and $v[-1] -eq "'"))) {
                $v = $v.Substring(1, $v.Length - 2)
            }
            $vars[$Matches[1]] = $v
        }
    }
    return $vars
}

function Pedir-Conexion([string] $nombre, [string] $archivoEnv, [hashtable] $defectos) {
    $ruta = Join-Path $PSScriptRoot $archivoEnv
    if (Test-Path -LiteralPath $ruta) {
        $e = Leer-Env $ruta
        $c = @{
            Host = $e['DB_HOST']; Puerto = $(if ($e['DB_PORT']) { $e['DB_PORT'] } else { '3306' })
            Usuario = $e['DB_USERNAME']; Clave = $e['DB_PASSWORD']; Base = $e['DB_DATABASE']
        }
        Write-Host "  $nombre`: tomado de $archivoEnv ($($c.Usuario) @ $($c.Host):$($c.Puerto))"
        return $c
    }
    Write-Host "  $nombre`: no está $archivoEnv junto al script; escribe los datos (Enter = valor entre corchetes)."
    $c = @{}
    foreach ($k in 'Host', 'Puerto', 'Usuario', 'Base') {
        $d = $defectos[$k]
        $r = Read-Host ("    {0}{1}" -f $k, $(if ($d) { " [$d]" } else { '' }))
        $c[$k] = $(if ($r) { $r } else { $d })
    }
    $seguro = Read-Host '    Contraseña' -AsSecureString
    $c['Clave'] = [Runtime.InteropServices.Marshal]::PtrToStringAuto([Runtime.InteropServices.Marshal]::SecureStringToBSTR($seguro))
    return $c
}

# Ejecuta un exe de MySQL con la contraseña en MYSQL_PWD (no en la línea de comandos).
function Ejecutar-MySql([string] $exe, [hashtable] $c, [string[]] $argumentos) {
    $env:MYSQL_PWD = $c.Clave
    try {
        $salida = & $exe "--host=$($c.Host)" "--port=$($c.Puerto)" "--user=$($c.Usuario)" @argumentos 2>&1
        $codigo = $LASTEXITCODE
    } finally {
        Remove-Item Env:\MYSQL_PWD -ErrorAction SilentlyContinue
    }
    $texto = ($salida | ForEach-Object { "$_" } | Where-Object { $_ -notmatch 'Using a password on the command line' }) -join "`n"
    return @{ Codigo = $codigo; Texto = $texto }
}

function Consulta([string] $mysql, [hashtable] $c, [string] $sql) {
    $r = Ejecutar-MySql $mysql $c @('--batch', '--skip-column-names', '--default-character-set=utf8mb4', "--execute=$sql")
    if ($r.Codigo -ne 0) { Falla "MySQL ($($c.Host)): $($r.Texto)" }
    return $r.Texto.Trim()
}

# ── Inicio ───────────────────────────────────────────────────────────────────
try {
    Write-Host ''
    Write-Host '== Copia de PRODUCCIÓN a una base nueva en este equipo ==' -ForegroundColor Green
    $mysqldump = Buscar-Exe 'mysqldump.exe'
    $mysql = Buscar-Exe 'mysql.exe'
    Write-Host "  Cliente: $mysqldump"

    Paso 'Credenciales'
    $prod = Pedir-Conexion 'Producción' '.env.produccion' @{ Host = 'new-app-corpen.c12i4ca2ibmi.us-east-1.rds.amazonaws.com'; Puerto = '3306'; Base = 'corpen' }
    $local = Pedir-Conexion 'MySQL local' '.env.destino' @{ Host = '127.0.0.1'; Puerto = '3308' }

    # Salvaguardas: el origen es producción (RDS) y el destino NO.
    if ($local.Host -match 'rds\.amazonaws\.com') { Falla 'El destino apunta a RDS (producción). El destino debe ser el MySQL de este equipo.' }
    if (-not $prod.Base) { Falla 'Falta el nombre de la base de producción (DB_DATABASE).' }

    Paso 'Probando conexiones'
    $versionProd = Consulta $mysql $prod 'SELECT VERSION()'
    Ok "Producción responde (MySQL $versionProd)"
    $versionLocal = Consulta $mysql $local 'SELECT VERSION()'
    Ok "MySQL local responde (MySQL $versionLocal)"
    $tablasProd = [int](Consulta $mysql $prod "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = '$($prod.Base)' AND table_type = 'BASE TABLE'")
    Write-Host "  Producción «$($prod.Base)»: $tablasProd tablas"

    # Base destino nueva: corpen_copia_AAAAMMDD, o con hora si ya existe.
    $destino = "{0}_copia_{1}" -f $prod.Base, (Get-Date -Format 'yyyyMMdd')
    if (Consulta $mysql $local "SHOW DATABASES LIKE '$destino'") {
        $destino = "{0}_copia_{1}" -f $prod.Base, (Get-Date -Format 'yyyyMMdd_HHmm')
    }
    if (Consulta $mysql $local "SHOW DATABASES LIKE '$destino'") { Falla "La base $destino ya existe; espera un minuto y vuelve a intentar." }
    Write-Host "  Base destino (nueva): $destino" -ForegroundColor Green

    New-Item -ItemType Directory -Force -Path $Carpeta | Out-Null
    $sql = Join-Path $Carpeta "$($prod.Base)-produccion-$(Get-Date -Format 'yyyyMMdd-HHmmss').sql"

    Paso "Volcando producción (solo lectura; puede tardar varios minutos) a $sql"
    $inicio = Get-Date
    # --result-file: escribe el archivo directo (sin pasar por PowerShell, que alteraría la codificación).
    $r = Ejecutar-MySql $mysqldump $prod @(
        '--single-transaction', '--quick', '--hex-blob', '--set-gtid-purged=OFF', '--no-tablespaces',
        '--column-statistics=0', '--default-character-set=utf8mb4', '--routines', '--triggers',
        "--result-file=$sql", $prod.Base
    )
    if ($r.Codigo -ne 0) {
        if (Test-Path -LiteralPath $sql) { Remove-Item -LiteralPath $sql -Force }
        Falla "Falló mysqldump: $($r.Texto)"
    }
    if ($r.Texto) { Write-Host $r.Texto -ForegroundColor DarkYellow }

    Paso 'Verificando el volcado'
    $ultima = Get-Content -LiteralPath $sql -Tail 1 -Encoding UTF8
    if ($ultima -notmatch 'Dump completed') {
        Falla "El volcado quedó incompleto (falta «Dump completed»). Archivo: $sql"
    }
    $tablasVolcado = (Select-String -LiteralPath $sql -Pattern '^CREATE TABLE' -SimpleMatch:$false).Count
    Ok ("Volcado completo: {0} tablas, {1:N0} MB, {2:N0} s" -f $tablasVolcado, ((Get-Item $sql).Length / 1MB), ((Get-Date) - $inicio).TotalSeconds)

    Paso "Creando la base $destino y cargando la copia"
    Consulta $mysql $local "CREATE DATABASE ``$destino`` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci" | Out-Null
    $cargaInicio = Get-Date
    $rutaSql = $sql -replace '\\', '/'
    $r = Ejecutar-MySql $mysql $local @('--default-character-set=utf8mb4', "--database=$destino", "--execute=source $rutaSql")
    if ($r.Codigo -ne 0) {
        Falla "Falló la carga en $destino (la base quedó a medias; puedes borrarla): $($r.Texto)"
    }
    $tablasLocal = [int](Consulta $mysql $local "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = '$destino' AND table_type = 'BASE TABLE'")
    if ($tablasLocal -ne $tablasProd) {
        Write-Host "!  Producción tiene $tablasProd tablas y la copia $tablasLocal. Revisa antes de usarla." -ForegroundColor Yellow
    } else {
        Ok ("Copia cargada: {0} tablas en {1:N0} s" -f $tablasLocal, ((Get-Date) - $cargaInicio).TotalSeconds)
    }

    Paso 'Comprimiendo el volcado'
    $zip = "$sql.zip"
    Compress-Archive -LiteralPath $sql -DestinationPath $zip -Force
    (Get-FileHash -LiteralPath $zip -Algorithm SHA256).Hash + '  ' + (Split-Path $zip -Leaf) | Set-Content -LiteralPath "$zip.sha256" -Encoding ASCII
    if (-not $ConservarSql) { Remove-Item -LiteralPath $sql -Force }

    Write-Host ''
    Write-Host '== Listo ==' -ForegroundColor Green
    Write-Host "  Base nueva en este equipo: $destino  ($($local.Host):$($local.Puerto))"
    Write-Host "  Volcado guardado:          $zip"
    Write-Host '  Producción no se modificó (copia de solo lectura).'
    exit 0
}
catch {
    Write-Host ''
    Write-Host "No se completó la copia: $($_.Exception.Message)" -ForegroundColor Red
    exit 1
}
