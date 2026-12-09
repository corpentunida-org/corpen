<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Daños, faltantes o novedades reportados en la encuesta, con seguimiento. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rsv_novedades', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_rsv_reservas')->constrained('rsv_reservas')->restrictOnDelete();
            $table->foreignId('id_rsv_encuesta')->nullable()->constrained('rsv_encuestas')->nullOnDelete();
            $table->foreignId('id_rsv_catalogo_inmueble')->constrained('rsv_catalogo_inmueble')->restrictOnDelete();
            $table->text('descripcion');
            $table->json('fotos')->nullable();                    // rutas en el disco de soportes
            $table->string('estado', 20)->default('abierta');    // abierta | en_revision | resuelta
            $table->foreignId('reportada_por')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('atendida_por')->nullable()->constrained('users')->nullOnDelete();
            $table->text('nota_cierre')->nullable();
            $table->timestamp('resuelta_at')->nullable();
            $table->timestamps();

            $table->index(['id_rsv_catalogo_inmueble', 'estado']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rsv_novedades');
    }
};
