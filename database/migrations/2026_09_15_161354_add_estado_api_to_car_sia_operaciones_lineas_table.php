<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Ya aplicada en producción y desarrollo el 2026-09-15 (lote 171) con ESTE nombre. El archivo
 * llegó a renombrarse con doble extensión (.php.php) y Laravel la veía como pendiente: al
 * reintentar agregar la columna fallaba y bloqueaba el resto de migraciones. Por eso el nombre
 * vuelve al original y el up() revisa si la columna ya existe.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('car_sia_operaciones_lineas', 'estadoApi')) {
            return;
        }
        Schema::table('car_sia_operaciones_lineas', function (Blueprint $table) {
            // Agrega el campo al final (después de metadata)
            $table->string('estadoApi', 50)
                  ->nullable()
                  ->after('metadata');
        });
    }

    public function down(): void
    {
        Schema::table('car_sia_operaciones_lineas', function (Blueprint $table) {
            $table->dropColumn('estadoApi');
        });
    }
};
