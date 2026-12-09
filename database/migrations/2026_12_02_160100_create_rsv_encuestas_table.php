<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Una encuesta por reserva, para el titular, tras el check-out.
 * calificacion_general / nps / con_danos se copian al responder para filtrar e indicar sin
 * recorrer las respuestas.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rsv_encuestas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_rsv_reservas')->unique()->constrained('rsv_reservas')->restrictOnDelete();
            $table->foreignId('id_user')->constrained('users')->restrictOnDelete();
            $table->foreignId('id_rsv_catalogo_inmueble')->constrained('rsv_catalogo_inmueble')->restrictOnDelete();
            $table->unsignedInteger('version');
            $table->string('estado', 20)->default('pendiente'); // pendiente | respondida | vencida
            $table->timestamp('enviada_at')->nullable();
            $table->unsignedTinyInteger('recordatorios_enviados')->default(0);
            $table->timestamp('ultimo_recordatorio_at')->nullable();
            $table->timestamp('respondida_at')->nullable();
            $table->timestamp('vence_at')->nullable();
            $table->unsignedTinyInteger('calificacion_general')->nullable();
            $table->unsignedTinyInteger('nps')->nullable();
            $table->boolean('con_danos')->default(false);
            $table->timestamps();

            $table->index(['estado', 'vence_at']);
            $table->index(['id_rsv_catalogo_inmueble', 'respondida_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rsv_encuestas');
    }
};
