<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Módulo Calidad · proceso del área en el mapa de procesos (cal_procesos). Guarda el nivel más
 * bajo elegido: un proceso o, si aplica, un subproceso; el tipo de proceso sale de ahí.
 * Solo agrega una columna vacía: no cambia datos existentes.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('sgrh_areas', 'cal_proceso_id')) {
            Schema::table('sgrh_areas', function (Blueprint $table) {
                $table->foreignId('cal_proceso_id')->nullable()->after('codigo')
                    ->comment('Módulo Calidad: proceso o subproceso del área (cal_procesos)')
                    ->constrained('cal_procesos', 'id', 'sgrh_areas_cal_proceso_fk')->restrictOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('sgrh_areas', 'cal_proceso_id')) {
            Schema::table('sgrh_areas', function (Blueprint $table) {
                $table->dropForeign('sgrh_areas_cal_proceso_fk');
                $table->dropColumn('cal_proceso_id');
            });
        }
    }
};
