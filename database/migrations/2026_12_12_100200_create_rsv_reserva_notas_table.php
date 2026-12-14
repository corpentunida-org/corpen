<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Notas internas de una reserva (hospedador / administración). Solo crea una tabla nueva. */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('rsv_reserva_notas')) {
            return;
        }
        Schema::create('rsv_reserva_notas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_rsv_reservas')->constrained('rsv_reservas')->cascadeOnDelete();
            $table->foreignId('id_user')->nullable()->constrained('users')->nullOnDelete();
            $table->string('rol', 40)->nullable();
            $table->text('nota');
            $table->timestamps();

            $table->index(['id_rsv_reservas', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rsv_reserva_notas');
    }
};
