<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Columnas para el módulo Hospedador en tablas existentes de Rsv. TODAS admiten NULL o tienen
 * valor por defecto: no cambian datos existentes.
 *  - rsv_reserva_huespedes: parentesco, asistencia real y si se agregó en el ingreso.
 *  - rsv_historial_estados: rol con el que se hizo el cambio.
 *  - rsv_novedades: tipo (dano | mantenimiento | encuesta), valor estimado y origen; además
 *    id_rsv_reservas pasa a admitir NULL (novedad de mantenimiento sin reserva). Es el único
 *    cambio sobre una columna existente: se relaja la restricción, ningún dato se modifica.
 *  - rsv_catalogo_inmueble: estado operativo del apartamento (disponible | por_limpiar).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rsv_reserva_huespedes', function (Blueprint $table) {
            if (!Schema::hasColumn('rsv_reserva_huespedes', 'parentesco')) {
                $table->string('parentesco', 50)->nullable()->after('numero_documento');
            }
            if (!Schema::hasColumn('rsv_reserva_huespedes', 'asistio')) {
                $table->boolean('asistio')->nullable()->after('es_titular');          // NULL = sin registrar
            }
            if (!Schema::hasColumn('rsv_reserva_huespedes', 'agregado_en_ingreso')) {
                $table->boolean('agregado_en_ingreso')->default(false)->after('asistio');
            }
        });

        Schema::table('rsv_historial_estados', function (Blueprint $table) {
            if (!Schema::hasColumn('rsv_historial_estados', 'rol')) {
                $table->string('rol', 40)->nullable()->after('id_user');
            }
        });

        Schema::table('rsv_novedades', function (Blueprint $table) {
            if (!Schema::hasColumn('rsv_novedades', 'tipo')) {
                $table->string('tipo', 20)->nullable()->after('id_rsv_catalogo_inmueble');
            }
            if (!Schema::hasColumn('rsv_novedades', 'valor_estimado')) {
                $table->decimal('valor_estimado', 12, 2)->nullable()->after('descripcion');
            }
            if (!Schema::hasColumn('rsv_novedades', 'origen')) {
                $table->string('origen', 20)->nullable()->after('tipo');               // encuesta | hospedador
            }
        });
        Schema::table('rsv_novedades', function (Blueprint $table) {
            $table->unsignedBigInteger('id_rsv_reservas')->nullable()->change();
        });

        Schema::table('rsv_catalogo_inmueble', function (Blueprint $table) {
            if (!Schema::hasColumn('rsv_catalogo_inmueble', 'estado_operativo')) {
                $table->string('estado_operativo', 20)->nullable()->after('active');  // NULL = disponible
            }
        });
    }

    public function down(): void
    {
        Schema::table('rsv_catalogo_inmueble', function (Blueprint $table) {
            if (Schema::hasColumn('rsv_catalogo_inmueble', 'estado_operativo')) {
                $table->dropColumn('estado_operativo');
            }
        });
        // id_rsv_reservas vuelve a NOT NULL solo si no hay novedades sin reserva
        if (!\Illuminate\Support\Facades\DB::table('rsv_novedades')->whereNull('id_rsv_reservas')->exists()) {
            Schema::table('rsv_novedades', function (Blueprint $table) {
                $table->unsignedBigInteger('id_rsv_reservas')->nullable(false)->change();
            });
        }
        Schema::table('rsv_novedades', function (Blueprint $table) {
            foreach (['tipo', 'valor_estimado', 'origen'] as $c) {
                if (Schema::hasColumn('rsv_novedades', $c)) {
                    $table->dropColumn($c);
                }
            }
        });
        Schema::table('rsv_historial_estados', function (Blueprint $table) {
            if (Schema::hasColumn('rsv_historial_estados', 'rol')) {
                $table->dropColumn('rol');
            }
        });
        Schema::table('rsv_reserva_huespedes', function (Blueprint $table) {
            foreach (['parentesco', 'asistio', 'agregado_en_ingreso'] as $c) {
                if (Schema::hasColumn('rsv_reserva_huespedes', $c)) {
                    $table->dropColumn($c);
                }
            }
        });
    }
};
