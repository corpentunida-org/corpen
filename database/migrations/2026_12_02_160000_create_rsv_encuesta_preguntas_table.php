<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Preguntas configurables de la encuesta de satisfacción (Rsv).
 * Versionado: una pregunta con respuestas no se edita en su lugar; se cierra (version_hasta)
 * y se crea una nueva desde la versión siguiente. Las preguntas de la versión V son las que
 * cumplen version_desde <= V y (version_hasta es null o >= V).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rsv_encuesta_preguntas', function (Blueprint $table) {
            $table->id();
            $table->string('texto', 255);
            $table->string('tipo', 20);                 // estrellas | escala_0_10 | si_no | texto
            $table->string('aspecto', 40)->nullable();  // general, limpieza, ..., nps, gusto, mejora, danos
            $table->boolean('obligatoria')->default(true);
            $table->boolean('detalle_si')->default(false); // si_no: con "Sí" exige un texto (ej. daños)
            $table->unsignedSmallInteger('orden')->default(0);
            $table->unsignedInteger('version_desde')->default(1);
            $table->unsignedInteger('version_hasta')->nullable(); // null = vigente
            $table->timestamps();

            $table->index(['version_desde', 'version_hasta']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rsv_encuesta_preguntas');
    }
};
