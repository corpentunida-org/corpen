<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Guarda el área del colaborador en cada solicitud (permisos laborales y vacaciones) al momento
 * de crearla, para que los informes por área no cambien si la persona se mueve de área después.
 * Las solicitudes existentes se rellenan con el área ACTUAL (cargo del contrato activo más
 * reciente): es el mejor dato disponible para el pasado. Solo agrega columnas e índices y hace
 * UPDATE de area_id donde está vacío; no borra ni modifica otros datos.
 */
return new class extends Migration
{
    private const TABLAS = ['sgrh_permiso_solicitudes', 'sgrh_vacacion_solicitudes'];

    public function up(): void
    {
        foreach (self::TABLAS as $tabla) {
            if (!Schema::hasTable($tabla) || Schema::hasColumn($tabla, 'area_id')) {
                continue;
            }
            Schema::table($tabla, function (Blueprint $table) {
                $table->foreignId('area_id')->nullable()->after('empleado_id')->constrained('sgrh_areas')->nullOnDelete();
                // Tablero: filtros por estado + rango de fecha de inicio.
                $table->index(['estado', 'fecha_inicio']);
            });

            DB::statement("
                UPDATE {$tabla} s
                JOIN (
                    SELECT c.empleado_id, cg.sgrh_area_id
                    FROM sgrh_contratos c
                    JOIN sgrh_cargos cg ON cg.id = c.cargo_id
                    WHERE c.estado = 'Activo'
                      AND c.id = (
                          SELECT c2.id FROM sgrh_contratos c2
                          WHERE c2.empleado_id = c.empleado_id AND c2.estado = 'Activo'
                          ORDER BY c2.fecha_creacion_contrato DESC, c2.id DESC
                          LIMIT 1
                      )
                ) actual ON actual.empleado_id = s.empleado_id
                SET s.area_id = actual.sgrh_area_id
                WHERE s.area_id IS NULL
            ");
        }
    }

    public function down(): void
    {
        foreach (self::TABLAS as $tabla) {
            if (!Schema::hasTable($tabla) || !Schema::hasColumn($tabla, 'area_id')) {
                continue;
            }
            Schema::table($tabla, function (Blueprint $table) {
                $table->dropConstrainedForeignId('area_id');
                $table->dropIndex(['estado', 'fecha_inicio']);
            });
        }
    }
};
