<?php

namespace Database\Seeders;

use App\Models\Rsv\EncuestaPregunta;
use Illuminate\Database\Seeder;

/**
 * Preguntas iniciales (versión 1) de la encuesta de satisfacción Rsv.
 * Solo inserta si el catálogo está vacío: después las preguntas se administran desde el panel
 * (editarlas crea versiones nuevas; volver a correr este seeder no las pisa).
 *
 *   php artisan db:seed --class=RsvEncuestaPreguntasSeeder
 */
class RsvEncuestaPreguntasSeeder extends Seeder
{
    public function run(): void
    {
        if (EncuestaPregunta::exists()) {
            $this->command?->info('rsv_encuesta_preguntas ya tiene preguntas: no se modifica.');
            return;
        }

        $preguntas = [
            ['¿Cómo calificarías tu estadía en general?', 'estrellas', 'general', true, false],
            ['Limpieza y aseo al llegar', 'estrellas', 'limpieza', true, false],
            ['Estado del apartamento y dotación (muebles, cocina, electrodomésticos, ropa de cama)', 'estrellas', 'estado_dotacion', true, false],
            ['Proceso de reserva en la aplicación', 'estrellas', 'proceso_reserva', true, false],
            ['Entrega y recibo de llaves / atención en el check-in y el check-out', 'estrellas', 'llaves_atencion', true, false],
            ['Ubicación y entorno', 'estrellas', 'ubicacion', true, false],
            // "Relación entre el aporte pagado y la experiencia" se retiró a pedido (2026-12-02)
            ['¿Qué tan probable es que recomiendes este beneficio a otro asociado?', 'escala_0_10', 'nps', true, false],
            ['¿Qué fue lo que más te gustó?', 'texto', 'gusto', false, false],
            ['¿Qué deberíamos mejorar?', 'texto', 'mejora', false, false],
            ['¿Encontraste algún daño, faltante o novedad en el apartamento?', 'si_no', 'danos', true, true],
        ];

        foreach ($preguntas as $i => [$texto, $tipo, $aspecto, $obligatoria, $detalleSi]) {
            EncuestaPregunta::create([
                'texto'         => $texto,
                'tipo'          => $tipo,
                'aspecto'       => $aspecto,
                'obligatoria'   => $obligatoria,
                'detalle_si'    => $detalleSi,
                'orden'         => ($i + 1) * 10,
                'version_desde' => 1,
            ]);
        }

        $this->command?->info('Preguntas de la encuesta creadas: ' . count($preguntas));
    }
}
