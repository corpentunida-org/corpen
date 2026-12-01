<?php

namespace App\Services\Calidad;

use App\Models\Calidad\AreaUsuario;
use App\Models\User;

/**
 * Módulo Calidad · permisos, roles y pertenencia a áreas (fuente única).
 *
 * Dos capas:
 *  1. Permisos Spatie (calidad.*, se asignan a perfiles en la Matriz de Permisos): qué pantallas y
 *     funciones del módulo puede usar la persona. Sin calidad.documentos.escribir solo lee.
 *  2. Pertenencia a áreas (cal_area_usuario): QUÉ documentos ve y en nombre de qué área sube.
 *     Escribir exige las dos: el permiso global Y rol editor/responsable en el área del documento.
 *     Haber subido un documento no da privilegios propios: si el autor sale del área, el documento
 *     queda a cargo del área y del Administrador documental.
 *
 * El "Administrador documental" (permiso DOCUMENTOS_TODOS) ve y gestiona todos los documentos.
 * Permisos y roles se crean con: php artisan db:seed --class=CalidadPermissionsSeeder
 */
class CalidadAcceso
{
    // ── Permisos ──────────────────────────────────────────────────────────────
    public const ACCEDER          = 'calidad.acceder';               // entrar al módulo (explorador y búsqueda)
    public const ESCRIBIR         = 'calidad.documentos.escribir';   // subir, editar, versionar y eliminar (en sus áreas de edición)
    public const DOCUMENTOS_TODOS = 'calidad.documentos.administrar'; // Administrador documental: ve y gestiona todo
    public const CARPETAS         = 'calidad.carpetas.gestionar';    // crear carpetas RAÍZ (las demás: «administrar» en la carpeta)
    public const CATALOGOS        = 'calidad.catalogos.gestionar';   // tipos documentales, series, estados
    public const AREAS            = 'calidad.areas.gestionar';       // asignar usuarios a áreas y su rol
    public const AUDITORIA        = 'calidad.auditoria.ver';         // consultar la auditoría del módulo
    public const MENU             = 'menu.calidad';                  // muestra "Calidad" en el menú lateral

    /** Roles del módulo → permisos. */
    public const ROLES = [
        'calidad.admin' => [
            self::MENU, self::ACCEDER, self::ESCRIBIR, self::DOCUMENTOS_TODOS, self::CARPETAS, self::CATALOGOS, self::AREAS, self::AUDITORIA,
        ],
        'calidad.gestor' => [self::MENU, self::ACCEDER, self::ESCRIBIR, self::CARPETAS],
        'calidad.editor' => [self::MENU, self::ACCEDER, self::ESCRIBIR],
        'calidad.usuario' => [self::MENU, self::ACCEDER],   // solo lectura, aunque sea editor en algún área
    ];

    /** Caché por petición de las áreas de cada usuario: [userId => [areaId => rol]]. */
    private static array $areas = [];

    /** ¿Tiene el usuario alguno de los permisos? (permiso inexistente = no lo tiene). */
    public static function puede(?User $user, string ...$permisos): bool
    {
        if ($user === null) {
            return false;
        }
        foreach ($permisos as $p) {
            try {
                if ($user->can($p)) {
                    return true;
                }
            } catch (\Throwable) {
                // permiso aún no creado (seeder sin correr)
            }
        }

        return false;
    }

    /** Administrador documental: ve todos los documentos sin filtro de área. */
    public static function esAdministrador(?User $user): bool
    {
        return self::puede($user, self::DOCUMENTOS_TODOS);
    }

    /** [areaId => rol] de las áreas a las que pertenece el usuario. */
    public static function areasDe(User $user): array
    {
        return self::$areas[$user->id] ??= AreaUsuario::where('user_id', $user->id)
            ->pluck('rol', 'area_id')->all();
    }

    /** Ids de las áreas del usuario, opcionalmente filtradas por rol. */
    public static function idsAreas(User $user, ?array $roles = null): array
    {
        $areas = self::areasDe($user);
        if ($roles !== null) {
            $areas = array_filter($areas, fn ($rol) => in_array($rol, $roles, true));
        }

        return array_map('intval', array_keys($areas));
    }

    public static function perteneceA(User $user, int $areaId): bool
    {
        return array_key_exists($areaId, self::areasDe($user));
    }

    /**
     * ¿Puede subir y editar documentos a nombre de esta área? Hacen falta las DOS capas: el permiso
     * global de escritura (Matriz de Permisos) y rol editor o responsable en esa área.
     */
    public static function editaEnArea(User $user, int $areaId): bool
    {
        return self::puede($user, self::ESCRIBIR)
            && in_array(self::areasDe($user)[$areaId] ?? null, AreaUsuario::ROLES_EDICION, true);
    }

    /** Ids de las áreas a cuyo nombre puede subir y editar (vacío si no tiene el permiso de escritura). */
    public static function areasDondeEscribe(User $user): array
    {
        return self::puede($user, self::ESCRIBIR) ? self::idsAreas($user, AreaUsuario::ROLES_EDICION) : [];
    }

    public static function esResponsableDe(User $user, int $areaId): bool
    {
        return (self::areasDe($user)[$areaId] ?? null) === AreaUsuario::RESPONSABLE;
    }

    /** Vacía la caché (tras cambiar la pertenencia a áreas, y en pruebas). */
    public static function olvidar(?int $userId = null): void
    {
        if ($userId === null) {
            self::$areas = [];
        } else {
            unset(self::$areas[$userId]);
        }
        // La pertenencia a áreas entra en el permiso efectivo: también se descarta esa caché.
        Permisos\ResolvedorPermisos::invalidar();
    }
}
