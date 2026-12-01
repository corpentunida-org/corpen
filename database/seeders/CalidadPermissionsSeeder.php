<?php

namespace Database\Seeders;

use App\Services\Calidad\CalidadAcceso;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Permisos y roles del módulo Calidad (gestión documental). Idempotente.
 *
 * Definidos en App\Services\Calidad\CalidadAcceso (fuente única):
 *   calidad.admin   → Administrador documental (ve todo, catálogos, áreas, auditoría)
 *   calidad.gestor  → entra, escribe documentos y crea carpetas raíz (el resto de la gestión de
 *                     carpetas y permisos depende del nivel «administrar» en cada carpeta)
 *   calidad.editor  → entra y escribe documentos
 *   calidad.usuario → entra, solo lectura
 *
 * Los permisos se combinan en los perfiles desde la Matriz de Permisos (grupo «calidad»).
 * Qué DOCUMENTOS ve o escribe cada persona depende además de sus áreas (cal_area_usuario):
 * escribir exige calidad.documentos.escribir Y rol editor/responsable en el área.
 *
 *   php artisan db:seed --class=CalidadPermissionsSeeder
 */
class CalidadPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (CalidadAcceso::ROLES as $rol => $permisos) {
            foreach ($permisos as $p) {
                Permission::firstOrCreate(['name' => $p, 'guard_name' => 'web']);
            }
            Role::firstOrCreate(['name' => $rol, 'guard_name' => 'web'], ['area' => 'calidad'])
                ->syncPermissions($permisos);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
