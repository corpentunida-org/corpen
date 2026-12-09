<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Respuesta a cada pregunta. pregunta_texto y aspecto se copian para que la historia no cambie. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rsv_encuesta_respuestas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_rsv_encuesta')->constrained('rsv_encuestas')->cascadeOnDelete();
            $table->foreignId('id_rsv_encuesta_pregunta')->constrained('rsv_encuesta_preguntas')->restrictOnDelete();
            $table->string('pregunta_texto', 255);
            $table->string('aspecto', 40)->nullable();
            $table->smallInteger('valor_numerico')->nullable();
            $table->text('valor_texto')->nullable();
            $table->timestamps();

            $table->unique(['id_rsv_encuesta', 'id_rsv_encuesta_pregunta'], 'rsv_enc_resp_unica');
            $table->index('aspecto');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rsv_encuesta_respuestas');
    }
};
