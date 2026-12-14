<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Hospedadores por inmueble (Rsv). Un inmueble puede tener varios hospedadores a la vez y un
 * hospedador varios inmuebles. La asignación vigente es la que tiene hasta = NULL; al
 * reemplazar a alguien se cierra su fila (hasta) y se crea otra: queda el historial.
 * Solo crea una tabla nueva.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('rsv_inmueble_hospedadores')) {
            return;
        }
        Schema::create('rsv_inmueble_hospedadores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_rsv_catalogo_inmueble')->constrained('rsv_catalogo_inmueble')->restrictOnDelete();
            $table->foreignId('id_user')->constrained('users')->restrictOnDelete();
            $table->date('desde');
            $table->date('hasta')->nullable();                    // NULL = vigente
            $table->foreignId('asignado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('retirado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['id_user', 'hasta'], 'rsv_inm_hosp_user_hasta_idx');
            $table->index(['id_rsv_catalogo_inmueble', 'hasta'], 'rsv_inm_hosp_inm_hasta_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rsv_inmueble_hospedadores');
    }
};
