<?php

namespace App\Services\Rsv;

use App\Models\Rsv\Reserva;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Módulo Rsv · permisos y roles (fuente única).
 *
 * Se apoya en Spatie (permisos directos de la Matriz + permisos que vienen por ROL). Los roles
 * rsv.* agrupan los permisos por perfil; a una persona se le puede dar un rol y/o permisos sueltos.
 * El ASOCIADO no necesita permiso: cualquier usuario autenticado, limitado a SUS reservas.
 *
 * Los permisos y roles se crean con: php artisan db:seed --class=RsvPermissionsSeeder
 */
class RsvAcceso
{
    // ── Permisos ──────────────────────────────────────────────────────────────
    public const MENU               = 'menu.rsv';                 // muestra "RSV" en el menú lateral
    public const PANEL              = 'rsv.panel.acceder';        // entrar a /rsv/admin
    public const INMUEBLES          = 'rsv.inmuebles.gestionar';  // crear/editar inmuebles, tarifas, galería, bloqueos
    public const RESERVAS_VER       = 'rsv.reservas.ver';         // ver todas las reservas
    public const RESERVAS_CREAR_OTRO = 'rsv.reservas.crear_otro'; // reservar a nombre de un asociado
    public const RESERVAS_GESTIONAR = 'rsv.reservas.gestionar';   // cambiar estado, editar, huéspedes ajenos
    public const RESERVAS_CANCELAR  = 'rsv.reservas.cancelar';    // pasar una reserva a Cancelada
    public const RESERVAS_EXCEPCION = 'rsv.reservas.excepcion';   // superar el límite anual (con justificación)
    public const PAGOS_VALIDAR      = 'rsv.pagos.validar';        // aprobar / rechazar / anular pagos
    public const FINANZAS_VER       = 'rsv.finanzas.ver';         // ver transacciones de todos
    public const SOPORTES_RESPONDER = 'rsv.soportes.responder';   // responder el chat de soporte
    public const REVIEWS_VER        = 'rsv.reviews.ver';          // ver calificaciones
    public const REPORTES_VER       = 'rsv.reportes.ver';         // auditoría / informes
    public const CONFIG             = 'rsv.config.gestionar';     // estados, orígenes, pasarelas, tipos de receptor
    // Encuestas de satisfacción y reseñas
    public const ENCUESTAS_VER      = 'rsv.encuestas.ver';        // indicadores, respuestas y exportación
    public const ENCUESTAS_CONFIG   = 'rsv.encuestas.configurar'; // preguntas de la encuesta
    public const RESENAS_MODERAR    = 'rsv.resenas.moderar';      // aprobar / rechazar / responder reseñas
    public const NOVEDADES_GESTIONAR = 'rsv.novedades.gestionar'; // daños reportados (y alertas si el inmueble no tiene responsable)
    // Hospedaje (control presencial de llegadas y salidas)
    public const HOSPEDAJE_OPERAR    = 'rsv.hospedaje.operar';    // ingreso, salida, incumplida, notas y novedades de SUS inmuebles
    public const HOSPEDAJE_AUTORIZAR = 'rsv.hospedaje.autorizar'; // todos los inmuebles, ingresos excepcionales y asignar hospedadores
    // Informes
    public const OCUPACION_VER       = 'rsv.ocupacion.ver';       // informe de ocupación de TODOS los inmuebles, con ingresos

    /** Roles del módulo → permisos. "Limitado" de la matriz se resuelve dejando fuera gestionar/cancelar. */
    public const ROLES = [
        'rsv.admin' => [
            self::MENU, self::PANEL, self::INMUEBLES, self::RESERVAS_VER, self::RESERVAS_CREAR_OTRO, self::RESERVAS_GESTIONAR,
            self::RESERVAS_CANCELAR, self::RESERVAS_EXCEPCION, self::PAGOS_VALIDAR, self::FINANZAS_VER,
            self::SOPORTES_RESPONDER, self::REVIEWS_VER, self::REPORTES_VER, self::CONFIG,
            self::ENCUESTAS_VER, self::ENCUESTAS_CONFIG, self::RESENAS_MODERAR, self::NOVEDADES_GESTIONAR,
            self::HOSPEDAJE_OPERAR, self::HOSPEDAJE_AUTORIZAR, self::OCUPACION_VER,
        ],
        'rsv.contabilidad' => [
            self::MENU, self::PANEL, self::RESERVAS_VER, self::PAGOS_VALIDAR, self::FINANZAS_VER, self::REPORTES_VER, self::OCUPACION_VER,
        ],
        'rsv.soporte' => [
            self::MENU, self::PANEL, self::RESERVAS_VER, self::RESERVAS_CREAR_OTRO, self::SOPORTES_RESPONDER, self::REVIEWS_VER,
            self::ENCUESTAS_VER, self::RESENAS_MODERAR, self::NOVEDADES_GESTIONAR,
        ],
        // Solo opera los inmuebles que tiene asignados (rsv_inmueble_hospedadores). No valida pagos.
        'rsv.hospedador' => [self::MENU, self::HOSPEDAJE_OPERAR],
    ];

    /** ¿El usuario autenticado tiene ALGUNO de los permisos (directo o por rol)? */
    public static function puede(string ...$permisos): bool
    {
        $user = Auth::user();
        if (!$user) {
            return false;
        }
        foreach ($permisos as $p) {
            try {
                if ($user->can($p)) {
                    return true;
                }
            } catch (\Throwable $e) {
                // permiso inexistente (seeder sin correr) = no lo tiene
            }
        }
        return false;
    }

    /**
     * Usuarios con el permiso (directo o por rol), ordenados por nombre.
     * Reemplaza User::permission(): su subconsulta correlacionada recorre la tabla de roles
     * `actions` (sin índice en user_id) una vez por usuario y tardaba ~1 s por llamada.
     * $memo: reutiliza el resultado dentro de la misma petición (vistas que lo piden varias veces);
     * pasar false fuera de peticiones web (colas / comandos de larga duración).
     */
    public static function usuariosConPermiso(string $permiso, bool $memo = true): \Illuminate\Support\Collection
    {
        static $cache = [];
        if ($memo && isset($cache[$permiso])) {
            return $cache[$permiso];
        }
        try {
            $permId = DB::table(config('permission.table_names.permissions', 'permissions'))->where('name', $permiso)->value('id');
            if (!$permId) {
                return collect();
            }
            $directos = DB::table(config('permission.table_names.model_has_permissions', 'model_has_permissions'))
                ->where('permission_id', $permId)
                ->where('model_type', (new User())->getMorphClass())
                ->pluck('model_id');
            $roles = DB::table(config('permission.table_names.role_has_permissions', 'role_has_permissions'))
                ->where('permission_id', $permId)->pluck('role_id');
            // La relación User::roles() usa la tabla `actions` (user_id, role_id)
            $porRol = $roles->isEmpty() ? collect() : DB::table('actions')->whereIn('role_id', $roles)->pluck('user_id');
            $ids = $directos->merge($porRol)->map(fn ($v) => (int) $v)->unique()->values();
            $usuarios = $ids->isEmpty() ? collect() : User::whereIn('id', $ids)->orderBy('name')->get();
        } catch (\Throwable $e) {
            $usuarios = collect(); // tablas/permisos aún no sembrados
        }
        if ($memo) {
            $cache[$permiso] = $usuarios;
        }
        return $usuarios;
    }

    /** ¿Ve y opera el hospedaje de TODOS los inmuebles (administración)? */
    public static function hospedajeGlobal(?User $user = null): bool
    {
        $user ??= Auth::user();
        try {
            return (bool) $user?->can(self::HOSPEDAJE_AUTORIZAR);
        } catch (\Throwable $e) {
            return false; // permiso aún no sembrado
        }
    }

    /**
     * Inmuebles que el usuario autenticado puede operar en Hospedaje: todos si es administración,
     * si no los que tiene asignados hoy (hasta NULL). [] = ninguno.
     *
     * @return int[]
     */
    public static function inmueblesHospedaje(?User $user = null): array
    {
        $user ??= Auth::user();
        if (!$user) {
            return [];
        }
        if (self::hospedajeGlobal($user)) {
            return \App\Models\Rsv\CatalogoInmueble::query()->pluck('id')->map(fn ($v) => (int) $v)->all();
        }
        return \App\Models\Rsv\InmuebleHospedador::vigentes()->where('id_user', $user->id)
            ->pluck('id_rsv_catalogo_inmueble')->map(fn ($v) => (int) $v)->unique()->values()->all();
    }

    /** Rol que se guarda en historial y notas para el usuario autenticado. */
    public static function rolHospedaje(): string
    {
        return self::hospedajeGlobal() ? 'administrador' : 'hospedador';
    }

    /**
     * ¿El usuario autenticado es SOLO hospedador (opera hospedaje sin panel admin ni autorización)?
     * Su portal es /rsv/hospedaje: no ve el Portal Asociado y el inicio lo lleva allí.
     */
    public static function esSoloHospedador(): bool
    {
        return self::puede(self::HOSPEDAJE_OPERAR) && !self::puede(self::PANEL, self::HOSPEDAJE_AUTORIZAR);
    }

    /** ¿La reserva es del usuario autenticado? */
    public static function esTitular(Reserva|int|null $reserva): bool
    {
        if (!$reserva || !Auth::check()) {
            return false;
        }
        $reserva = $reserva instanceof Reserva ? $reserva : Reserva::find($reserva);
        return $reserva && (int) $reserva->id_user === (int) Auth::id();
    }

    /** Dueño de la reserva o con alguno de los permisos indicados. */
    public static function titularOPuede(Reserva|int|null $reserva, string ...$permisos): bool
    {
        return self::esTitular($reserva) || self::puede(...$permisos);
    }

    /** Respuesta JSON uniforme de acceso denegado. */
    public static function denegado(string $mensaje = 'No tienes permiso para realizar esta acción.')
    {
        return response()->json(['success' => false, 'ok' => false, 'message' => $mensaje], 403);
    }
}
