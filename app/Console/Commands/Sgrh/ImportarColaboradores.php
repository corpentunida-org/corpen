<?php

namespace App\Console\Commands\Sgrh;

use App\Services\Sgrh\ImportadorColaboradores;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * SGRH · carga de colaboradores desde la plantilla de Excel (mismas reglas que la pantalla
 * Colaboradores → Importar; ver App\Services\Sgrh\ImportadorColaboradores).
 *
 *   php artisan sgrh:importar-colaboradores archivo.xlsx              → SIMULA: muestra qué haría
 *   php artisan sgrh:importar-colaboradores archivo.xlsx --ejecutar   → graba (todo o nada)
 */
class ImportarColaboradores extends Command
{
    protected $signature = 'sgrh:importar-colaboradores
        {archivo : Ruta del Excel (plantilla de colaboradores)}
        {--ejecutar : Graba los cambios; sin esta opción solo simula}';

    protected $description = 'SGRH: crea o actualiza colaboradores desde la plantilla de Excel (simula por defecto)';

    public function handle(ImportadorColaboradores $importador): int
    {
        $archivo = $this->argument('archivo');
        if (!is_file($archivo)) {
            $this->error("No existe el archivo: {$archivo}");
            return self::FAILURE;
        }

        $r = $importador->analizar($archivo);
        if ($r['error']) {
            $this->error($r['error']);
            return self::FAILURE;
        }

        $this->info('Base de datos: ' . DB::connection()->getDatabaseName());
        $this->line(sprintf('Nuevos: %d · Actualizados: %d · Sin cambios: %d · Avisos: %d',
            $r['nuevos'], $r['actualizados'], $r['iguales'], count($r['avisos'])));

        $actualizar = array_filter($r['filas'], fn ($p) => $p['accion'] === 'actualizar');
        if ($actualizar) {
            $this->newLine();
            $this->line('<comment>Cambios en colaboradores existentes:</comment>');
            foreach ($actualizar as $p) {
                $this->line("  Fila {$p['fila']} · {$p['nombre']}");
                foreach ($p['cambios'] as $campo => $c) {
                    $this->line(sprintf('     %s: «%s» → «%s»', $campo, $c['antes'] ?? '', $c['despues'] ?? ''));
                }
            }
        }
        if ($r['avisos']) {
            $this->newLine();
            $this->line('<comment>Avisos:</comment>');
            foreach ($r['avisos'] as $a) {
                $this->line('  ' . $a);
            }
        }

        if (!$this->option('ejecutar')) {
            $this->newLine();
            $this->warn('SIMULACIÓN: no se grabó nada. Para grabar, repite el comando con --ejecutar.');
            return self::SUCCESS;
        }

        $hecho = $importador->ejecutar($r);
        $this->newLine();
        $this->info("Listo: {$hecho['creados']} creados (estado inactivo) y {$hecho['actualizados']} actualizados.");

        return self::SUCCESS;
    }
}
