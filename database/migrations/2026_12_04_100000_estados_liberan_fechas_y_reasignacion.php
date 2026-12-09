<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 1) rsv_statuses.libera_fechas: regla única de disponibilidad. Una reserva en un estado con
 *    libera_fechas = 1 NO ocupa el inmueble (calendarios, validación de solapes y bloqueos).
 *    Se marcan de entrada: Cancelada, Rechazada, Anulada, Incumplida y Re asignada.
 * 2) rsv_reservas.id_rsv_reserva_origen: trazabilidad de la reasignación. La reserva NUEVA
 *    (otro titular) apunta a la original, que queda en estado "Re asignada".
 * Solo agrega columnas: no modifica reservas ni historial. Idempotente.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('rsv_statuses', 'libera_fechas')) {
            Schema::table('rsv_statuses', function (Blueprint $table) {
                $table->boolean('libera_fechas')->default(false)->after('color_hex');
            });
        }

        DB::table('rsv_statuses')
            ->where(function ($q) {
                $q->whereRaw('LOWER(name) LIKE ?', ['%cancela%'])
                  ->orWhereRaw('LOWER(name) LIKE ?', ['%rechaz%'])
                  ->orWhereRaw('LOWER(name) LIKE ?', ['%anulad%'])
                  ->orWhereRaw('LOWER(name) LIKE ?', ['%incumpl%'])
                  ->orWhereRaw("REPLACE(LOWER(name), ' ', '') LIKE ?", ['%reasignad%']);
            })
            ->update(['libera_fechas' => true]);

        if (!Schema::hasColumn('rsv_reservas', 'id_rsv_reserva_origen')) {
            Schema::table('rsv_reservas', function (Blueprint $table) {
                $table->unsignedBigInteger('id_rsv_reserva_origen')->nullable()->after('id_rsv_origen_reservas');
                $table->foreign('id_rsv_reserva_origen', 'rsv_res_reserva_origen_fk')
                    ->references('id')->on('rsv_reservas')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('rsv_reservas', 'id_rsv_reserva_origen')) {
            Schema::table('rsv_reservas', function (Blueprint $table) {
                $table->dropForeign('rsv_res_reserva_origen_fk');
                $table->dropColumn('id_rsv_reserva_origen');
            });
        }
        if (Schema::hasColumn('rsv_statuses', 'libera_fechas')) {
            Schema::table('rsv_statuses', function (Blueprint $table) {
                $table->dropColumn('libera_fechas');
            });
        }
    }
};
