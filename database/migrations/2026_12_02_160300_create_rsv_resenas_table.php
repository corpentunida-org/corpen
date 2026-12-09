<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Reseñas públicas (moderadas). Nacen de una encuesta; las traídas de rsv_reviews (sistema
 * anterior) no tienen encuesta y guardan su id de origen en id_rsv_review_origen.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rsv_resenas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_rsv_encuesta')->nullable()->unique()->constrained('rsv_encuestas')->nullOnDelete();
            $table->foreignId('id_rsv_reservas')->constrained('rsv_reservas')->restrictOnDelete();
            $table->foreignId('id_user')->constrained('users')->restrictOnDelete();
            $table->foreignId('id_rsv_catalogo_inmueble')->constrained('rsv_catalogo_inmueble')->restrictOnDelete();
            $table->unsignedTinyInteger('calificacion');           // 1 a 5
            $table->string('comentario', 500)->nullable();
            $table->boolean('mostrar_nombre')->default(false);    // true: nombre abreviado · false: "Asociado"
            $table->string('estado', 20)->default('pendiente');   // pendiente | aprobada | rechazada
            $table->string('motivo_rechazo', 500)->nullable();
            $table->text('respuesta_admin')->nullable();
            $table->foreignId('respondida_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('respondida_at')->nullable();
            $table->foreignId('moderada_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('moderada_at')->nullable();
            $table->unsignedBigInteger('id_rsv_review_origen')->nullable()->unique();
            $table->timestamps();

            $table->index(['id_rsv_catalogo_inmueble', 'estado']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rsv_resenas');
    }
};
