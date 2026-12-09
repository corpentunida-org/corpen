<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Agentes de WhatsApp por inmueble: lista JSON [{nombre, numero}]. En el chat de la reserva el
 * asociado elige con quién hablar (solo en horario de atención; fuera de horario, ticket).
 * Sin agentes en el inmueble se usa el número general (RSV_WHATSAPP_NUMERO).
 * Solo agrega una columna (sirve con el usuario de BD de producción sin DELETE).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('rsv_catalogo_inmueble', 'whatsapp_agentes')) {
            Schema::table('rsv_catalogo_inmueble', function (Blueprint $table) {
                $table->json('whatsapp_agentes')->nullable()->after('responsable_user_id')
                    ->comment('[{"nombre":"Ana","numero":"573001234567"}] · números con indicativo, solo dígitos');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('rsv_catalogo_inmueble', 'whatsapp_agentes')) {
            Schema::table('rsv_catalogo_inmueble', function (Blueprint $table) {
                $table->dropColumn('whatsapp_agentes');
            });
        }
    }
};
