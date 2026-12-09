<?php

namespace App\Console\Commands\Rsv;

use App\Services\Rsv\EncuestaService;
use Illuminate\Console\Command;

/**
 * Módulo Rsv · marca como vencidas las encuestas pendientes cuyo plazo terminó
 * (config rsv.encuestas.dias_vigencia, por defecto 15 días desde el envío).
 *
 *   php artisan rsv:vencer-encuestas --dry-run
 */
class VencerEncuestas extends Command
{
    protected $signature = 'rsv:vencer-encuestas {--dry-run : Solo contar las que vencerían}';

    protected $description = 'Rsv: vence las encuestas de satisfacción no respondidas dentro del plazo';

    public function handle(EncuestaService $servicio): int
    {
        $dry = (bool) $this->option('dry-run');
        $n = $servicio->vencer(null, $dry);
        $this->info($dry ? "Vencerían: {$n}" : "Encuestas vencidas: {$n}");
        return self::SUCCESS;
    }
}
