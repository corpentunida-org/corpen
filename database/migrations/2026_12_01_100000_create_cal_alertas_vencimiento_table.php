<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Módulo Calidad: avisos de vencimiento ya enviados (calidad:alertas-vencimiento).
 *
 * Una fila por documento + hito (30, 7, 0 días…) + fecha de vencimiento avisada: así cada hito se
 * avisa una sola vez, y si alguien cambia la fecha de vencimiento los hitos vuelven a contar.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cal_alertas_vencimiento', function (Blueprint $table) {
            $table->id();
            $table->foreignId('documento_id')->constrained('cal_documentos')->cascadeOnDelete();
            $table->unsignedSmallInteger('hito')->comment('Días antes del vencimiento (0 = vence hoy o ya venció)');
            $table->date('fecha_vencimiento')->comment('Fecha avisada; si el documento cambia de fecha, se vuelve a avisar');
            $table->json('destinatarios')->nullable()->comment('Ids de los usuarios avisados');
            $table->timestamp('enviado_en');
            $table->unique(['documento_id', 'hito', 'fecha_vencimiento'], 'cal_alertas_venc_unico');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cal_alertas_vencimiento');
    }
};
