<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Calificación del asociado (pestaña «Calificar»): las estrellas pasan a ser opcionales. Una
 * calificación sin estrellas (solo comentario) queda con puntuacion NULL y no cuenta en promedios
 * ni conteos. Solo cambia la columna a NULL (ALTER): sirve con el usuario de BD de producción.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('rsv_reviews')) {
            Schema::table('rsv_reviews', function (Blueprint $table) {
                $table->integer('puntuacion')->nullable()->change();
            });
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('rsv_reviews')) {
            return;
        }
        // No se inventa una puntuación para las calificaciones sin estrellas: si hay alguna, no se revierte.
        if (DB::table('rsv_reviews')->whereNull('puntuacion')->exists()) {
            throw new RuntimeException('Hay calificaciones sin estrellas (puntuacion NULL): no se puede volver a NOT NULL.');
        }
        Schema::table('rsv_reviews', function (Blueprint $table) {
            $table->integer('puntuacion')->nullable(false)->change();
        });
    }
};
