<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('con_extractos_transacciones', function (Blueprint $table) {
            $table->index('fecha_movimiento');
        });
    }

    public function down(): void
    {
        Schema::table('con_extractos_transacciones', function (Blueprint $table) {
            $table->dropIndex(['fecha_movimiento']);
        });
    }
};
