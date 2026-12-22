<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;

/**
 * Permisos del módulo de Permisos laborales (Sgrh). Idempotente (firstOrCreate): no borra ni pisa
 * nada, se puede correr en producción con el usuario sin DELETE.
 */
class SgrhPermisoLaboralPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        $permisos = [
            // Catálogo de tipos de permiso (crear, editar, desactivar, eliminar si no se ha usado).
            'sgrh.permiso.tipo.gestionar',
            // Autoservicio: ver mis permisos y solicitar uno. Se da a todo colaborador con usuario.
            'sgrh.permiso.solicitud.index',
            'sgrh.permiso.solicitud.store',
            // Paso 1: el jefe inmediato (o director) aprueba o rechaza los de su equipo.
            'sgrh.permiso.solicitud.resolver',
            // Paso 2: Talento Humano ve todos, aprueba (remunerado sí/no) o rechaza, y registra
            // permisos a nombre de un colaborador.
            'sgrh.permiso.th',
            // Recibe por correo los permisos que llegan al paso de Talento Humano (solo el equipo de TH;
            // quien tenga sgrh.permiso.th sin este permiso ve la bandeja pero no recibe correos).
            'sgrh.permiso.th.correo',
            // Administrador de consulta: ve todos los permisos (bandeja, detalle, soporte, tablero, PDF y
            // Excel) sin aprobar ni rechazar. Se agrega al perfil de quien administra, en la Matriz.
            'sgrh.permiso.consulta',
        ];

        foreach ($permisos as $permiso) {
            Permission::firstOrCreate(['name' => $permiso, 'guard_name' => 'web']);
        }
    }
}
