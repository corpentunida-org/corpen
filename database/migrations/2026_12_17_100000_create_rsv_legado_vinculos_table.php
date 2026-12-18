<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Rsv · enlace entre el módulo anterior de reservas (res_*) y Rsv (rsv_*), para que
 * rsv:sincronizar-legado se pueda correr las veces que haga falta sin duplicar nada.
 * Solo crea una tabla nueva: no toca res_* ni rsv_*.
 *
 * tipo: reserva (legacy_id = res_reservas.id, rsv_id = rsv_reservas.id), evidencia
 * (res_reserva_evidencias.id → rsv_reserva_notas.id) o nota_* (res_reservas.id → rsv_reserva_notas.id).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('rsv_legado_vinculos')) {
            return;
        }
        Schema::create('rsv_legado_vinculos', function (Blueprint $table) {
            $table->id();
            $table->string('tipo', 30);
            $table->unsignedBigInteger('legacy_id');
            $table->unsignedBigInteger('rsv_id');
            $table->string('origen', 20);                 // copia_previa | sincronizacion
            $table->char('huella', 40)->nullable();       // sha1 de lo que se tomó del sistema anterior
            $table->timestamp('sincronizado_at')->nullable();
            $table->timestamp('revertido_at')->nullable();
            $table->timestamps();

            $table->unique(['tipo', 'legacy_id']);
            $table->index(['tipo', 'rsv_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rsv_legado_vinculos');
    }
};
