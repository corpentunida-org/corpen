<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * SGRH · Permisos laborales: el colaborador puede cancelar un permiso pendiente o uno aprobado que
 * aún no empieza (p. ej. le movieron la cita). Guarda el motivo y cuándo canceló. Solo agrega dos
 * columnas que aceptan nulos; no modifica ni borra datos existentes.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('sgrh_permiso_solicitudes') || Schema::hasColumn('sgrh_permiso_solicitudes', 'motivo_cancelacion')) {
            return;
        }
        Schema::table('sgrh_permiso_solicitudes', function (Blueprint $table) {
            $table->text('motivo_cancelacion')->nullable()->after('rechazada_en');
            $table->timestamp('cancelada_fecha')->nullable()->after('motivo_cancelacion');
        });
    }

    public function down(): void
    {
        if (!Schema::hasColumn('sgrh_permiso_solicitudes', 'motivo_cancelacion')) {
            return;
        }
        Schema::table('sgrh_permiso_solicitudes', function (Blueprint $table) {
            $table->dropColumn(['motivo_cancelacion', 'cancelada_fecha']);
        });
    }
};
