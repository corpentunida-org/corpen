<?php

namespace App\Console\Commands\Rsv;

use App\Services\Rsv\EncuestaService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

/**
 * Módulo Rsv · crea la encuesta de satisfacción de las reservas cuya salida ya pasó y avisa al
 * titular (correo con enlace firmado + notificación en la app). Ver EncuestaService::reservasElegibles.
 *
 *   php artisan rsv:enviar-encuestas --dry-run   → solo lista, no crea ni envía nada
 */
class EnviarEncuestas extends Command
{
    protected $signature = 'rsv:enviar-encuestas {--dry-run : Solo listar las reservas que recibirían encuesta}';

    protected $description = 'Rsv: crea y envía la encuesta de satisfacción de las estadías terminadas';

    public function handle(EncuestaService $servicio): int
    {
        $dry = (bool) $this->option('dry-run');
        $reservas = $servicio->reservasElegibles();
        $ok = 0;

        foreach ($reservas as $reserva) {
            $linea = sprintf('#%d %s · %s · %s · salida %s', $reserva->id, $reserva->codigo_reserva,
                optional($reserva->inmueble)->name ?? '—', optional($reserva->user)->name ?? 'sin asociado',
                \Carbon\Carbon::parse($reserva->fecha_fin)->format('Y-m-d'));

            if ($dry) {
                $this->line('[dry-run] ' . $linea);
                continue;
            }
            try {
                $servicio->crearYEnviar($reserva);
                $ok++;
                $this->line('Enviada: ' . $linea);
            } catch (\Throwable $e) {
                Log::error('rsv:enviar-encuestas reserva #' . $reserva->id . ': ' . $e->getMessage());
                $this->error('Error: ' . $linea . ' · ' . $e->getMessage());
            }
        }

        $this->info($dry ? "Recibirían encuesta: {$reservas->count()}" : "Encuestas enviadas: {$ok} de {$reservas->count()}");
        return self::SUCCESS;
    }
}
