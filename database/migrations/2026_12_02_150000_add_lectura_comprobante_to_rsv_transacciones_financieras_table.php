<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Lectura automática (OCR) del comprobante al registrar el pago: valor, fecha, entidad,
     * referencia, cédula y destinatario leídos del soporte. Sirve a quien valida para comparar
     * con lo que registró el asociado (App\Services\Rsv\LectorComprobante).
     */
    public function up(): void
    {
        Schema::table('rsv_transacciones_financieras', function (Blueprint $table) {
            $table->json('lectura_comprobante')->nullable()->after('soporte_pago');
        });
    }

    public function down(): void
    {
        Schema::table('rsv_transacciones_financieras', function (Blueprint $table) {
            $table->dropColumn('lectura_comprobante');
        });
    }
};
