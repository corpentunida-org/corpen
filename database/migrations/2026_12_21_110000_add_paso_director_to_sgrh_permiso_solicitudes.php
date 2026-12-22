<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Permisos laborales: firma del director entre el jefe inmediato y Talento Humano
 * (jefe inmediato → director → Talento Humano). Agrega el estado 'pendiente_director' y el paso
 * 'director' a rechazada_en AL FINAL de los enum (los valores existentes no cambian) y las columnas
 * de quién firmó como director. No borra ni reescribe datos.
 */
return new class extends Migration
{
    public function up(): void
    {
        $t = 'sgrh_permiso_solicitudes';
        if (!Schema::hasTable($t)) {
            return;
        }

        DB::statement("ALTER TABLE {$t} MODIFY estado ENUM('pendiente_jefe','pendiente_th','aprobada','rechazada','cancelada','pendiente_director') NOT NULL DEFAULT 'pendiente_jefe'");
        DB::statement("ALTER TABLE {$t} MODIFY rechazada_en ENUM('jefe','th','director') NULL");

        Schema::table($t, function (Blueprint $table) use ($t) {
            if (!Schema::hasColumn($t, 'director_user_id')) {
                $table->foreignId('director_user_id')->nullable()->after('jefe_observacion')->constrained('users');
            }
            if (!Schema::hasColumn($t, 'director_fecha')) {
                $table->timestamp('director_fecha')->nullable()->after('director_user_id');
            }
            if (!Schema::hasColumn($t, 'director_observacion')) {
                $table->text('director_observacion')->nullable()->after('director_fecha');
            }
        });
    }

    public function down(): void
    {
        $t = 'sgrh_permiso_solicitudes';
        if (!Schema::hasTable($t)) {
            return;
        }
        Schema::table($t, function (Blueprint $table) use ($t) {
            if (Schema::hasColumn($t, 'director_user_id')) {
                $table->dropConstrainedForeignId('director_user_id');
            }
            $table->dropColumn(array_values(array_filter(['director_fecha', 'director_observacion'], fn ($c) => Schema::hasColumn($t, $c))));
        });
        // Solo si no quedó ninguna fila con los valores nuevos.
        if (!DB::table($t)->where('estado', 'pendiente_director')->orWhere('rechazada_en', 'director')->exists()) {
            DB::statement("ALTER TABLE {$t} MODIFY estado ENUM('pendiente_jefe','pendiente_th','aprobada','rechazada','cancelada') NOT NULL DEFAULT 'pendiente_jefe'");
            DB::statement("ALTER TABLE {$t} MODIFY rechazada_en ENUM('jefe','th') NULL");
        }
    }
};
