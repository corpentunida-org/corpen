<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Informe de ocupación (Rsv):
 *  - rsv_propiedades: agrupa apartamentos (rsv_catalogo_inmueble) de un mismo lugar. Puede haber
 *    varias propiedades por ciudad. El inmueble sin propiedad se agrupa por su ciudad.
 *  - rsv_catalogo_inmueble.id_rsv_propiedad (opcional).
 *  - Índices para las consultas por rango de fechas.
 * Solo agrega: no modifica ni borra datos existentes.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('rsv_propiedades')) {
            Schema::create('rsv_propiedades', function (Blueprint $table) {
                $table->id();
                $table->string('nombre', 150);
                $table->string('ciudad', 150);
                $table->boolean('active')->default(true);
                $table->timestamps();
                $table->unique(['nombre', 'ciudad'], 'rsv_propiedades_nombre_ciudad_unique');
            });
        }

        if (!Schema::hasColumn('rsv_catalogo_inmueble', 'id_rsv_propiedad')) {
            Schema::table('rsv_catalogo_inmueble', function (Blueprint $table) {
                $table->foreignId('id_rsv_propiedad')->nullable()->after('city')
                    ->constrained('rsv_propiedades')->nullOnDelete();
            });
        }

        $this->indice('rsv_reservas', 'rsv_reservas_ocupacion_idx', ['id_rsv_catalogo_inmueble', 'fecha_inicio', 'fecha_fin']);
        $this->indice('rsv_transacciones_financieras', 'rsv_tx_reserva_estado_idx', ['id_rsv_reservas', 'estado_pago']);
        $this->indice('rsv_bloqueos_calendario', 'rsv_bloqueos_ocupacion_idx', ['id_rsv_catalogo_inmueble', 'fecha_inicio', 'fecha_fin']);
    }

    public function down(): void
    {
        foreach ([
            'rsv_bloqueos_calendario' => 'rsv_bloqueos_ocupacion_idx',
            'rsv_transacciones_financieras' => 'rsv_tx_reserva_estado_idx',
            'rsv_reservas' => 'rsv_reservas_ocupacion_idx',
        ] as $tabla => $nombre) {
            if (Schema::hasIndex($tabla, $nombre)) {
                Schema::table($tabla, fn (Blueprint $t) => $t->dropIndex($nombre));
            }
        }
        if (Schema::hasColumn('rsv_catalogo_inmueble', 'id_rsv_propiedad')) {
            Schema::table('rsv_catalogo_inmueble', function (Blueprint $table) {
                $table->dropConstrainedForeignId('id_rsv_propiedad');
            });
        }
        Schema::dropIfExists('rsv_propiedades');
    }

    private function indice(string $tabla, string $nombre, array $columnas): void
    {
        if (Schema::hasTable($tabla) && !Schema::hasIndex($tabla, $nombre)) {
            Schema::table($tabla, fn (Blueprint $t) => $t->index($columnas, $nombre));
        }
    }
};
