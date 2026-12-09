<?php

namespace App\Console\Commands\Rsv;

use App\Services\Rsv\EncuestaService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

/**
 * Módulo Rsv · recuerda las encuestas pendientes a los días configurados desde el envío
 * (config rsv.encuestas.recordatorios_dias, por defecto 3 y 7). Cada recordatorio se envía una vez.
 *
 *   php artisan rsv:recordar-encuestas --dry-run
 */
class RecordarEncuestas extends Command
{
    protected $signature = 'rsv:recordar-encuestas {--dry-run : Solo listar a quién se le recordaría}';

    protected $description = 'Rsv: envía recordatorios de las encuestas de satisfacción sin responder';

    public function handle(EncuestaService $servicio): int
    {
        $dry = (bool) $this->option('dry-run');
        $encuestas = $servicio->encuestasPorRecordar();
        $ok = 0;

        foreach ($encuestas as $e) {
            $linea = sprintf('Encuesta #%d · reserva %s · %s · recordatorio %d', $e->id,
                optional($e->reserva)->codigo_reserva ?? $e->id_rsv_reservas, optional($e->user)->name ?? '—',
                $e->recordatorios_enviados + 1);
            if ($dry) {
                $this->line('[dry-run] ' . $linea);
                continue;
            }
            try {
                $servicio->recordar($e);
                $ok++;
                $this->line('Recordada: ' . $linea);
            } catch (\Throwable $ex) {
                Log::error('rsv:recordar-encuestas #' . $e->id . ': ' . $ex->getMessage());
                $this->error('Error: ' . $linea . ' · ' . $ex->getMessage());
            }
        }

        $this->info($dry ? "Se recordarían: {$encuestas->count()}" : "Recordatorios enviados: {$ok} de {$encuestas->count()}");
        return self::SUCCESS;
    }
}
