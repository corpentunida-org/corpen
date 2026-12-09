<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Bandeja de solicitudes para los agentes (Panel RSV → Soportes → Bandeja): estado pendiente /
 * cerrada, agente (usuario) al que llegó el WhatsApp y datos del cierre (observación + soporte).
 * Solo agrega columnas (sirve con el usuario de BD de producción sin DELETE).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rsv_soporte_solicitudes', function (Blueprint $table) {
            if (!Schema::hasColumn('rsv_soporte_solicitudes', 'estado')) {
                $table->string('estado', 20)->default('pendiente')->after('canal')->comment('pendiente | cerrada');
                $table->index('estado', 'rsv_sopsol_estado_idx');
            }
            if (!Schema::hasColumn('rsv_soporte_solicitudes', 'agente_user_id')) {
                $table->foreignId('agente_user_id')->nullable()->after('agente_numero')
                    ->constrained('users', 'id', 'rsv_sopsol_agente_fk')->nullOnDelete();
            }
            if (!Schema::hasColumn('rsv_soporte_solicitudes', 'cerrada_at')) {
                $table->timestamp('cerrada_at')->nullable();
                $table->foreignId('cerrada_por')->nullable()->constrained('users', 'id', 'rsv_sopsol_cerro_fk')->nullOnDelete();
                $table->text('observacion_cierre')->nullable();
                $table->string('adjunto_cierre', 255)->nullable()->comment('disco:ruta del soporte del cierre');
            }
        });
    }

    public function down(): void
    {
        Schema::table('rsv_soporte_solicitudes', function (Blueprint $table) {
            if (Schema::hasColumn('rsv_soporte_solicitudes', 'cerrada_at')) {
                $table->dropForeign('rsv_sopsol_cerro_fk');
                $table->dropColumn(['cerrada_at', 'cerrada_por', 'observacion_cierre', 'adjunto_cierre']);
            }
            if (Schema::hasColumn('rsv_soporte_solicitudes', 'agente_user_id')) {
                $table->dropForeign('rsv_sopsol_agente_fk');
                $table->dropColumn('agente_user_id');
            }
            if (Schema::hasColumn('rsv_soporte_solicitudes', 'estado')) {
                $table->dropIndex('rsv_sopsol_estado_idx');
                $table->dropColumn('estado');
            }
        });
    }
};
