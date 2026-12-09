<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Caché de reseñas (se recalcula al aprobar/rechazar) y responsable del inmueble, que recibe
 * las alertas de calificación baja y daños (sin responsable: quienes tengan rsv.novedades.gestionar).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rsv_catalogo_inmueble', function (Blueprint $table) {
            $table->decimal('calificacion_promedio', 3, 2)->nullable()->after('capacidad_maxima');
            $table->unsignedInteger('total_resenas')->default(0)->after('calificacion_promedio');
            $table->foreignId('responsable_user_id')->nullable()->after('total_resenas')
                ->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('rsv_catalogo_inmueble', function (Blueprint $table) {
            $table->dropConstrainedForeignId('responsable_user_id');
            $table->dropColumn(['calificacion_promedio', 'total_resenas']);
        });
    }
};
