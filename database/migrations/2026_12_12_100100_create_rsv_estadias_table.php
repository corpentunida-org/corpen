<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Estadía real de una reserva (Rsv · hospedador): ingreso y salida REALES, separados de las
 * fechas reservadas (rsv_reservas no se sobrescribe). Una fila por reserva.
 * Solo crea una tabla nueva.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('rsv_estadias')) {
            return;
        }
        Schema::create('rsv_estadias', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_rsv_reservas')->unique()->constrained('rsv_reservas')->restrictOnDelete();

            // Ingreso (check-in)
            $table->timestamp('ingreso_at')->nullable();
            $table->foreignId('ingreso_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('documento_verificado', 50)->nullable();
            $table->json('checklist_entrega')->nullable();          // {llaves: true, tarjetas: …}
            $table->text('observacion_ingreso')->nullable();
            $table->json('fotos_ingreso')->nullable();              // rutas en S3
            $table->boolean('ingreso_anticipado')->default(false);
            $table->boolean('ingreso_excepcional')->default(false); // autorizado por administrador
            $table->text('justificacion_excepcion')->nullable();
            $table->foreignId('autorizado_por')->nullable()->constrained('users')->nullOnDelete();

            // Salida (check-out)
            $table->timestamp('salida_at')->nullable();
            $table->foreignId('salida_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->json('checklist_recepcion')->nullable();
            $table->string('estado_apartamento', 30)->nullable();   // bueno | con_novedad
            $table->text('observacion_salida')->nullable();
            $table->boolean('salida_anticipada')->default(false);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rsv_estadias');
    }
};
