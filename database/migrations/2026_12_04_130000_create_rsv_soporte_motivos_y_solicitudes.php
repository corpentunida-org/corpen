<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Motivos de soporte del Portal Asociado (administrables en Panel RSV → Soportes → Motivos) y
 * registro de cada solicitud por WhatsApp o ticket (estadísticas: motivo, reserva, agente).
 * Solo crea tablas e inserta datos (sirve con el usuario de BD de producción sin DELETE).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('rsv_soporte_motivos')) {
            Schema::create('rsv_soporte_motivos', function (Blueprint $table) {
                $table->id();
                $table->string('nombre', 120);
                $table->string('ayuda', 255)->nullable()->comment('Pista que ve el asociado en el campo de detalle');
                $table->unsignedSmallInteger('orden')->default(0);
                $table->boolean('activo')->default(true);
                $table->timestamps();
            });

            $ahora = now();
            $motivos = [
                ['No puedo hacer mi reserva', 'Cuéntanos en qué paso se detiene y qué mensaje aparece.'],
                ['Quiero reprogramar mi reserva', 'Indica las nuevas fechas que te gustaría.'],
                ['No puedo subir mi soporte de pago', 'Indica el medio de pago y qué ocurre al subir el archivo.'],
                ['Quiero cancelar mi reserva', 'Cuéntanos el motivo de la cancelación.'],
                ['Consulta sobre pagos o saldo', 'Indica el valor o el pago sobre el que tienes la duda.'],
                ['Información de llegada (check-in / check-out)', 'Indica tu hora estimada de llegada si ya la conoces.'],
                ['Problema en el inmueble durante la estadía', 'Describe qué ocurre y en qué parte del inmueble.'],
                ['Otro', 'Describe tu solicitud.'],
            ];
            DB::table('rsv_soporte_motivos')->insert(array_map(fn ($m, $i) => [
                'nombre' => $m[0], 'ayuda' => $m[1], 'orden' => ($i + 1) * 10, 'activo' => true,
                'created_at' => $ahora, 'updated_at' => $ahora,
            ], $motivos, array_keys($motivos)));
        }

        if (!Schema::hasTable('rsv_soporte_solicitudes')) {
            Schema::create('rsv_soporte_solicitudes', function (Blueprint $table) {
                $table->id();
                $table->foreignId('id_rsv_reservas')->nullable()->constrained('rsv_reservas', 'id', 'rsv_sopsol_reserva_fk')->nullOnDelete();
                $table->foreignId('id_user')->nullable()->constrained('users', 'id', 'rsv_sopsol_user_fk')->nullOnDelete();
                $table->foreignId('id_rsv_soporte_motivo')->nullable()->constrained('rsv_soporte_motivos', 'id', 'rsv_sopsol_motivo_fk')->nullOnDelete();
                $table->string('canal', 20)->comment('whatsapp | ticket');
                $table->string('detalle', 500)->nullable();
                $table->string('agente_nombre', 60)->nullable();
                $table->string('agente_numero', 20)->nullable();
                $table->unsignedBigInteger('id_scp_soporte')->nullable()->comment('Ticket creado (canal ticket)');
                $table->timestamps();
                $table->index(['canal', 'created_at'], 'rsv_sopsol_canal_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('rsv_soporte_solicitudes');
        Schema::dropIfExists('rsv_soporte_motivos');
    }
};
