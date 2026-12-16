<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * SGRH · Permisos laborales: solicitudes. Aprobación en dos pasos: jefe inmediato (o director)
 * y luego Talento Humano, que decide si es remunerado. Si el cargo no tiene jefe resoluble, la
 * solicitud entra directo a Talento Humano.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('sgrh_permiso_solicitudes')) {
            return;
        }

        Schema::create('sgrh_permiso_solicitudes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empleado_id')->constrained('sgrh_empleados');
            $table->foreignId('permiso_tipo_id')->constrained('sgrh_permiso_tipos');
            $table->date('fecha_inicio');
            $table->date('fecha_fin');
            $table->boolean('por_horas')->default(false);
            $table->time('hora_inicio')->nullable();
            $table->time('hora_fin')->nullable();
            $table->decimal('dias_habiles', 5, 2)->nullable();
            $table->decimal('horas', 6, 2)->nullable();
            $table->text('motivo');
            $table->string('soporte_ruta')->nullable();
            $table->string('soporte_nombre')->nullable();
            $table->string('soporte_disco', 20)->nullable();
            $table->enum('estado', ['pendiente_jefe', 'pendiente_th', 'aprobada', 'rechazada', 'cancelada'])->default('pendiente_jefe');
            // Paso 1: jefe inmediato / director (null si el cargo no tiene jefe: pasa directo a TH).
            $table->foreignId('jefe_user_id')->nullable()->constrained('users');
            $table->enum('jefe_rol', ['jefe_inmediato', 'director'])->nullable();
            $table->timestamp('jefe_fecha')->nullable();
            $table->text('jefe_observacion')->nullable();
            // Paso 2: Talento Humano.
            $table->foreignId('th_user_id')->nullable()->constrained('users');
            $table->timestamp('th_fecha')->nullable();
            $table->text('th_observacion')->nullable();
            $table->boolean('remunerado')->nullable();
            $table->text('motivo_rechazo')->nullable();
            $table->enum('rechazada_en', ['jefe', 'th'])->nullable();
            $table->foreignId('creado_por_user_id')->nullable()->constrained('users');
            $table->timestamps();

            $table->index(['empleado_id', 'estado']);
            $table->index('estado');
            $table->index(['fecha_inicio', 'fecha_fin']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sgrh_permiso_solicitudes');
    }
};
