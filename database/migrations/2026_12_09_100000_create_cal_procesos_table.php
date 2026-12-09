<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Módulo Calidad · mapa de procesos de la entidad en tres niveles:
 *   1 tipo de proceso (Estratégicos, Misionales, Apoyo, Evaluación y control)
 *   2 proceso          (Crédito, Gestión Humana…)
 *   3 subproceso       (Tesorería, Contabilidad…)
 * Se administra en Calidad → Usuarios por área. Precarga el esquema aprobado solo si la tabla
 * está vacía. Solo crea una tabla e inserta (sirve con el usuario de BD de producción sin DELETE).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('cal_procesos')) {
            Schema::create('cal_procesos', function (Blueprint $table) {
                $table->id();
                $table->foreignId('padre_id')->nullable()->constrained('cal_procesos', 'id', 'cal_procesos_padre_fk')->restrictOnDelete();
                $table->unsignedTinyInteger('nivel')->comment('1 tipo de proceso · 2 proceso · 3 subproceso');
                $table->string('nombre', 150);
                $table->unsignedSmallInteger('orden')->default(0);
                $table->boolean('activo')->default(true);
                $table->timestamps();
                $table->index(['padre_id', 'orden'], 'cal_procesos_padre_orden_idx');
            });
        }

        if (DB::table('cal_procesos')->exists()) {
            return;
        }

        $esquema = [
            'PROCESOS ESTRATÉGICOS' => [
                'PLANEACIÓN ESTRATÉGICA' => [],
                'GESTIÓN COMERCIAL'      => [],
            ],
            'PROCESOS MISIONALES' => [
                'CRÉDITO'                => [],
                'EXEQUIALES'             => [],
                'SEGURO DE VIDA'         => [],
                'BENEFICIOS ESPECIALES'  => [],
            ],
            'PROCESOS DE APOYO' => [
                'GESTIÓN HUMANA' => ['PLANEACIÓN Y SELECCIÓN', 'ONBOARDING E INDUCCIÓN', 'DESARROLLO, DESEMPEÑO Y BIENESTAR', 'RELACIONES LABORALES'],
                'GESTIÓN FINANCIERA' => ['TESORERÍA', 'CONTABILIDAD', 'CARTERA'],
                'GESTIÓN ADMINISTRATIVA' => ['SOPORTE Y DESARROLLO TIC', 'COMPRAS', 'MANTENIMIENTO', 'GESTIÓN DOCUMENTAL'],
            ],
            'PROCESOS DE EVALUACIÓN Y CONTROL' => [
                'SISTEMA DE GESTIÓN DE RIESGO' => [],
                'FISCALÍA'                     => [],
            ],
        ];

        $ahora = now();
        $crear = fn (?int $padre, int $nivel, string $nombre, int $orden) => DB::table('cal_procesos')->insertGetId([
            'padre_id' => $padre, 'nivel' => $nivel, 'nombre' => $nombre, 'orden' => $orden,
            'activo' => true, 'created_at' => $ahora, 'updated_at' => $ahora,
        ]);

        $t = 0;
        foreach ($esquema as $tipo => $procesos) {
            $idTipo = $crear(null, 1, $tipo, $t += 10);
            $p = 0;
            foreach ($procesos as $proceso => $subprocesos) {
                $idProceso = $crear($idTipo, 2, $proceso, $p += 10);
                foreach (array_values($subprocesos) as $i => $sub) {
                    $crear($idProceso, 3, $sub, ($i + 1) * 10);
                }
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('cal_procesos');
    }
};
