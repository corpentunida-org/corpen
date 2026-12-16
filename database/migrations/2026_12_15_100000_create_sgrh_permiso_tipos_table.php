<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * SGRH · Permisos laborales: catálogo de tipos (CRUD en Recursos Humanos → Tipos de permiso).
 * Se precarga con los más comunes solo si la tabla queda vacía; nada más se toca.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('sgrh_permiso_tipos')) {
            Schema::create('sgrh_permiso_tipos', function (Blueprint $table) {
                $table->id();
                $table->string('nombre', 120)->unique();
                $table->string('descripcion', 500)->nullable();
                // Talento Humano no puede aprobar sin el soporte adjunto si el tipo lo exige.
                $table->boolean('requiere_soporte')->default(true);
                // Valor que aparece preseleccionado al aprobar; Talento Humano decide en cada caso.
                $table->boolean('remunerado_sugerido')->default(true);
                $table->unsignedSmallInteger('orden')->default(0);
                $table->boolean('activo')->default(true);
                $table->timestamps();
            });
        }

        if (DB::table('sgrh_permiso_tipos')->count() === 0) {
            $ahora = now();
            $tipos = [
                ['Cita médica u odontológica', 'Cita médica, odontológica, exámenes o terapias.', true, true],
                ['Incapacidad médica', 'Incapacidad expedida por la EPS o la ARL.', true, true],
                ['Calamidad doméstica', 'Situación grave e imprevista que afecta al colaborador o a su familia.', true, true],
                ['Licencia de luto', 'Fallecimiento de un familiar (Ley 1280 de 2009: 5 días hábiles).', true, true],
                ['Licencia de maternidad', 'Licencia de maternidad (Ley 1822 de 2017).', true, true],
                ['Licencia de paternidad', 'Licencia de paternidad (Ley 2114 de 2021).', true, true],
                ['Licencia de matrimonio', 'Días por matrimonio, según la política de la empresa.', true, true],
                ['Trabajo en casa', 'Trabajo desde casa autorizado (Ley 2088 de 2021).', false, true],
                ['Diligencia personal', 'Trámites personales, bancarios o legales.', true, true],
                ['Citación judicial o administrativa', 'Citación de juzgado, fiscalía u otra autoridad.', true, true],
                ['Jurado de votación', 'Día compensatorio por servir como jurado de votación.', true, true],
                ['Estudio o capacitación', 'Exámenes, grados o capacitaciones.', true, true],
                ['Día de la familia', 'Jornada semestral con la familia (Ley 1857 de 2017).', false, true],
                ['Licencia no remunerada', 'Ausencia autorizada sin pago de salario.', true, false],
            ];
            foreach ($tipos as $i => [$nombre, $desc, $soporte, $remunerado]) {
                DB::table('sgrh_permiso_tipos')->insert([
                    'nombre' => $nombre, 'descripcion' => $desc, 'requiere_soporte' => $soporte,
                    'remunerado_sugerido' => $remunerado, 'orden' => ($i + 1) * 10, 'activo' => true,
                    'created_at' => $ahora, 'updated_at' => $ahora,
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('sgrh_permiso_tipos');
    }
};
