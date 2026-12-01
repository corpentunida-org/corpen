#!/usr/bin/env bash
# ──────────────────────────────────────────────────────────────────────────────
# Copias (volcados SQL comprimidos) de las bases de datos del proyecto.
#
# Desde Windows (cualquier carpeta, o doble clic):   scripts\copia-bd.cmd
# Desde Ubuntu/WSL o Git Bash:                       bash scripts/copia-bd.sh
#
#   copia-bd               # MENÚ: 1) producción 2) desarrollo 3) backup 4) listar 5) abrir carpeta
#                          #   (sin terminal interactiva muestra esta ayuda: indica el entorno)
#   copia-bd produccion    # copia de producción, sin menú
#   copia-bd desarrollo
#   copia-bd backup
#   copia-bd listar        # copias guardadas y verificación de su huella (sha256)
#   copia-bd ayuda
#
# Qué hace una copia:
#   - Lee la conexión de .env.<entorno> (no cambia el .env activo ni reinicia contenedores).
#   - Ejecuta mysqldump con --single-transaction: SOLO LECTURA, no bloquea las tablas ni
#     interrumpe a los usuarios (todas las tablas son InnoDB).
#   - Guarda <base>-<entorno>-AAAAMMDD-HHMMSS.sql.gz y su .sha256 EN EL PC (Windows:
#     C:\Users\<usuario>\RespaldosBD; ver destino_por_defecto) y verifica que el archivo esté
#     completo (gzip íntegro y marca «Dump completed» al final).
#
# Requisitos: Docker encendido (usa la imagen mysql/mysql-server:8.0; si no está, la descarga)
# y acceso de red al servidor de la base (oficina o VPN).
#
# La contraseña nunca se muestra ni va en la línea de comandos: viaja en la variable MYSQL_PWD
# del contenedor temporal. Los volcados tienen datos personales: NO se suben a git (respaldos/
# está en .gitignore), ni a OneDrive, ni se comparten por chat.
# ──────────────────────────────────────────────────────────────────────────────
set -euo pipefail

PROYECTO="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$PROYECTO"

IMAGEN="mysql/mysql-server:8.0"

# Dónde quedan las copias:
#   - COPIA_BD_DESTINO si está definida (ruta de Linux/WSL, p. ej. /mnt/d/Respaldos).
#   - En Windows (WSL): C:\Users\<usuario>\RespaldosBD, en el disco del PC (fuera de WSL).
#     No se usa Documentos ni Escritorio porque OneDrive puede subirlos a la nube.
#   - Fuera de WSL: respaldos/ dentro del proyecto (ignorada por git).
destino_por_defecto() {
    if [[ -n "${COPIA_BD_DESTINO:-}" ]]; then
        printf '%s' "$COPIA_BD_DESTINO"; return
    fi
    if command -v cmd.exe >/dev/null 2>&1 && command -v wslpath >/dev/null 2>&1; then
        local perfil
        perfil="$(cd /mnt/c 2>/dev/null && cmd.exe /c 'echo %USERPROFILE%' 2>/dev/null | tr -d '\r')" || true
        if [[ -n "$perfil" && "$perfil" != *"%USERPROFILE%"* ]]; then
            printf '%s/RespaldosBD' "$(wslpath -u "$perfil")"; return
        fi
    fi
    printf '%s/respaldos' "$PROYECTO"
}
DESTINO="$(destino_por_defecto)"
ENTORNOS=(produccion desarrollo backup)

if [[ -t 1 ]]; then
    VERDE=$'\e[1;32m'; AMARILLO=$'\e[1;33m'; AZUL=$'\e[1;36m'; ROJO=$'\e[1;41;97m'; NORMAL=$'\e[0m'
else
    VERDE=""; AMARILLO=""; AZUL=""; ROJO=""; NORMAL=""
fi
error() { echo "${AMARILLO}✖ $*${NORMAL}" >&2; exit 1; }
aviso() { echo "${AMARILLO}! $*${NORMAL}"; }
paso()  { echo "${AZUL}→ $*${NORMAL}"; }

ayuda() { awk 'NR > 1 && /^#/ { sub(/^# ?/, ""); print; next } NR > 1 { exit }' "${BASH_SOURCE[0]}"; }

# Lee una variable de un .env sin ejecutarlo: quita comillas, espacios finales y \r de Windows.
leer() {   # leer ARCHIVO VARIABLE
    local valor
    valor="$(grep -E "^$2=" "$1" | tail -n 1 | cut -d= -f2- | tr -d '\r')" || true
    valor="${valor%"${valor##*[![:space:]]}"}"
    valor="${valor#\"}"; valor="${valor%\"}"
    valor="${valor#\'}"; valor="${valor%\'}"
    printf '%s' "$valor"
}

# «base @ servidor» de un entorno, para el menú (sin contraseña).
describir() {
    local f="$PROYECTO/.env.$1"
    [[ -f "$f" ]] || { printf '(falta .env.%s)' "$1"; return; }
    printf '%s @ %s' "$(leer "$f" DB_DATABASE)" "$(leer "$f" DB_HOST)"
}

revisar_docker() {
    command -v docker >/dev/null 2>&1 || error "Docker no está instalado."
    docker info >/dev/null 2>&1 || error "Docker no está encendido. Abre Docker Desktop y vuelve a intentar."
    command -v gzip >/dev/null 2>&1 || error "Falta gzip."
    if ! docker image inspect "$IMAGEN" >/dev/null 2>&1; then
        paso "Descargando la imagen $IMAGEN (solo la primera vez)…"
        docker pull -q "$IMAGEN" >/dev/null
    fi
}

copiar() {   # copiar ENTORNO
    local entorno="$1" archivo_env="$PROYECTO/.env.$1"
    [[ -f "$archivo_env" ]] || error "No existe .env.$entorno en $PROYECTO (pídelo por un medio seguro)."

    local host puerto base usuario
    host="$(leer "$archivo_env" DB_HOST)"
    puerto="$(leer "$archivo_env" DB_PORT)"; puerto="${puerto:-3306}"
    base="$(leer "$archivo_env" DB_DATABASE)"
    usuario="$(leer "$archivo_env" DB_USERNAME)"
    [[ -n "$host" && -n "$base" && -n "$usuario" ]] \
        || error "Faltan DB_HOST, DB_DATABASE o DB_USERNAME en .env.$entorno."
    MYSQL_PWD="$(leer "$archivo_env" DB_PASSWORD)"
    export MYSQL_PWD

    revisar_docker
    mkdir -p "$DESTINO"
    local salida parcial inicio tablas
    salida="$DESTINO/${base}-${entorno}-$(date +%Y%m%d-%H%M%S).sql.gz"
    parcial="$salida.parcial"
    trap 'rm -f "'"$parcial"'"' EXIT

    echo
    echo "${VERDE}Copia de la base «$base» ($entorno) en $host:$puerto${NORMAL}"
    echo "  Solo lectura: no modifica ni bloquea la base."
    echo "  Destino: $salida"
    echo

    paso "Volcando la base (puede tardar varios minutos)…"
    inicio=$SECONDS
    # --single-transaction: copia consistente sin bloquear (InnoDB). --quick: fila a fila, poca
    # memoria. --set-gtid-purged=OFF y --no-tablespaces: restaurable en otro servidor y sin
    # exigir privilegios PROCESS/SUPER (RDS no los da).
    local errores
    errores="$(mktemp)"
    if ! docker run --rm -i -e MYSQL_PWD --entrypoint mysqldump "$IMAGEN" \
            --host="$host" --port="$puerto" --user="$usuario" \
            --single-transaction --quick --hex-blob \
            --set-gtid-purged=OFF --no-tablespaces --column-statistics=0 \
            --default-character-set=utf8mb4 --routines --triggers \
            "$base" 2>"$errores" | gzip -6 > "$parcial"; then
        unset MYSQL_PWD
        grep -v "Using a password" "$errores" >&2 || true
        if grep -q "1045" "$errores"; then
            rm -f "$errores"
            error "El servidor rechazó el usuario «$usuario» desde esta red. La contraseña de .env.$entorno está desactualizada o ese usuario no tiene permiso para conectarse desde tu IP: pide al administrador de la base que lo revise."
        fi
        rm -f "$errores"
        error "Falló la copia. Revisa la conexión (oficina o VPN), el usuario y la contraseña de .env.$entorno."
    fi
    grep -v "Using a password" "$errores" >&2 || true
    rm -f "$errores"
    unset MYSQL_PWD

    paso "Verificando la copia…"
    gzip -t "$parcial" || error "El archivo comprimido está dañado."
    gzip -dc "$parcial" | tail -n 1 | grep -q "Dump completed" \
        || error "La copia quedó incompleta (falta la marca «Dump completed»)."
    tablas="$(gzip -dc "$parcial" | grep -c '^CREATE TABLE' || true)"

    mv "$parcial" "$salida"
    trap - EXIT
    ( cd "$DESTINO" && sha256sum "$(basename "$salida")" > "$(basename "$salida").sha256" )

    echo
    echo "${VERDE}✔ Copia lista en $(( SECONDS - inicio )) s: $tablas tablas, $(du -h "$salida" | cut -f1) comprimido.${NORMAL}"
    echo "  $salida"
    if command -v wslpath >/dev/null 2>&1; then
        echo "  En Windows: $(wslpath -w "$salida")"
    fi
    echo
    echo "Para restaurarla en OTRA base (nunca sobre producción):"
    echo "  gzip -dc \"$salida\" | mysql -h <servidor> -u <usuario> -p <base_destino>"
}

listar() {
    shopt -s nullglob
    local copias=("$DESTINO"/*.sql.gz)
    shopt -u nullglob
    if (( ${#copias[@]} == 0 )); then
        echo "No hay copias guardadas en $DESTINO."
        return
    fi
    echo
    echo "${VERDE}Copias en $DESTINO${NORMAL}"
    printf '  %-62s %8s  %s\n' "Archivo" "Tamaño" "Huella"
    local c estado
    for c in $(ls -1t "${copias[@]}"); do
        if [[ ! -f "$c.sha256" ]]; then
            estado="${AMARILLO}sin .sha256${NORMAL}"
        elif ( cd "$DESTINO" && sha256sum -c --status "$(basename "$c").sha256" ); then
            estado="${VERDE}OK${NORMAL}"
        else
            estado="${ROJO} ALTERADA ${NORMAL}"
        fi
        printf '  %-62s %8s  %s\n' "$(basename "$c")" "$(du -h "$c" | cut -f1)" "$estado"
    done
    echo "  Total: $(du -ch "${copias[@]}" | tail -n 1 | cut -f1)"
}

abrir_carpeta() {
    mkdir -p "$DESTINO"
    if command -v wslpath >/dev/null 2>&1 && command -v explorer.exe >/dev/null 2>&1; then
        explorer.exe "$(wslpath -w "$DESTINO")" || true   # explorer.exe devuelve 1 aunque abra
        echo "Carpeta abierta en el Explorador: $(wslpath -w "$DESTINO")"
    else
        echo "Carpeta de copias: $DESTINO"
    fi
}

menu() {
    while true; do
        echo
        echo "${VERDE}══ Copias de base de datos ══${NORMAL}"
        echo "  1) Copia de PRODUCCIÓN   $(describir produccion)"
        echo "  2) Copia de DESARROLLO   $(describir desarrollo)"
        echo "  3) Copia de BACKUP       $(describir backup)"
        echo "  4) Ver copias guardadas"
        echo "  5) Abrir la carpeta de copias"
        echo "  0) Salir"
        if command -v wslpath >/dev/null 2>&1 && [[ "$DESTINO" == /mnt/* ]]; then
            echo "  Las copias se guardan en: $(wslpath -w "$DESTINO")"
        else
            echo "  Las copias se guardan en: $DESTINO"
        fi
        local opcion
        read -r -p "Elige una opción: " opcion || exit 0
        opcion="$(tr -d '\r[:space:]' <<<"$opcion")"
        case "$opcion" in
            1) ( copiar produccion ) || true ;;
            2) ( copiar desarrollo ) || true ;;
            3) ( copiar backup ) || true ;;
            4) listar ;;
            5) abrir_carpeta ;;
            0|q|salir|"") exit 0 ;;
            *) aviso "Opción no válida: $opcion" ;;
        esac
    done
}

case "${1:-}" in
    "")
        # Sin terminal (tarea programada, tubería) no hay menú: hay que decir qué copiar.
        if [[ -t 0 ]]; then menu; else ayuda; exit 2; fi ;;
    produccion|desarrollo|backup) copiar "$1" ;;
    producción) copiar produccion ;;
    listar|lista) listar ;;
    carpeta|abrir) abrir_carpeta ;;
    -h|--help|ayuda) ayuda ;;
    *) error "Opción desconocida «$1». Usa: produccion, desarrollo, backup, listar o ayuda." ;;
esac
