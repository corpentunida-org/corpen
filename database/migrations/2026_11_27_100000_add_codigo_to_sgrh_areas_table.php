<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Código corto del área (SIS, CON, TH…). Lo usa el módulo Calidad para el radicado de los
 * documentos ({CODIGO_AREA}-{TIPO}-{AÑO}-{CONSECUTIVO}), y queda disponible para otros módulos.
 * Opcional y único. Los valores iniciales los pone CalidadCatalogosSeeder (solo donde esté vacío).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('sgrh_areas', 'codigo')) {
            Schema::table('sgrh_areas', function (Blueprint $table) {
                $table->string('codigo', 10)->nullable()->unique()->after('nombre');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('sgrh_areas', 'codigo')) {
            Schema::table('sgrh_areas', function (Blueprint $table) {
                $table->dropUnique(['codigo']);
                $table->dropColumn('codigo');
            });
        }
    }
};
