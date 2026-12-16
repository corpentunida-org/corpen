<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;

/**
 * Permiso para administrar los catálogos de estructura de SGRH: Áreas, Cargos (incluido el jefe
 * inmediato/director y su importación desde Excel) y Tipos de contrato. Idempotente.
 */
class SgrhCatalogosPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        Permission::firstOrCreate(['name' => 'sgrh.catalogos.gestionar', 'guard_name' => 'web']);
    }
}
