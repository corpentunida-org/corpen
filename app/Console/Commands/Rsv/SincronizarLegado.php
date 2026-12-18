<?php

namespace App\Console\Commands\Rsv;

use App\Services\Rsv\Legado\SincronizadorLegado;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * Rsv · trae (o pone al día) las reservas del módulo anterior. Se puede correr muchas veces.
 * Reglas y detalle en App\Services\Rsv\Legado\SincronizadorLegado.
 *
 *   php artisan rsv:sincronizar-legado                       → simulación (no deja nada escrito)
 *   php artisan rsv:sincronizar-legado --ejecutar            → aplica y guarda el reporte
 *   php artisan rsv:sincronizar-legado --ejecutar --realinear → además corrige lo que quedó distinto en la copia de noviembre
 *   php artisan rsv:sincronizar-legado --ejecutar --borrar-pruebas → además elimina las reservas de prueba (solo antes de abrir Rsv)
 *   php artisan rsv:sincronizar-legado --revertir=rsv-legado/sincronizacion-....json
 */
class SincronizarLegado extends Command
{
    protected $signature = 'rsv:sincronizar-legado
        {--ejecutar : Aplica los cambios (sin esta opción solo simula)}
        {--realinear : Corrige también las diferencias heredadas de la copia de noviembre y los conflictos}
        {--reserva= : Solo esta reserva del sistema anterior (id de res_reservas)}
        {--borrar-pruebas : Elimina (soft delete) las reservas que solo existen en Rsv. SOLO antes de abrir Rsv a los asociados}
        {--detalle : Lista cada reserva creada, actualizada o pendiente de decisión}
        {--revertir= : Reporte JSON de una corrida aplicada, para deshacerla}';

    protected $description = 'Rsv: sincroniza las reservas del módulo anterior (res_*) con Rsv (rsv_*)';

    public function handle(SincronizadorLegado $sync): int
    {
        if ($archivo = $this->option('revertir')) {
            if (!Storage::disk('local')->exists($archivo)) {
                $this->error("No existe storage/app/{$archivo}");
                return self::FAILURE;
            }
            $hechos = $sync->revertir(json_decode(Storage::disk('local')->get($archivo), true));
            $this->info('Revertido: ' . json_encode($hechos));
            return self::SUCCESS;
        }

        $aplicar = (bool) $this->option('ejecutar');
        $r = $sync->correr($aplicar, (bool) $this->option('realinear'), $this->option('reserva') ? (int) $this->option('reserva') : null, (bool) $this->option('borrar-pruebas'));

        $this->info(sprintf('Base: %s · %s · reservas en el sistema anterior: %d', $r['base'],
            $aplicar ? 'APLICADO' : 'SIMULACIÓN (no quedó nada escrito)', $r['legado']));
        $this->table(['Resultado', 'Cantidad'], [
            ['Copias de noviembre enlazadas ahora', $r['enlazadas_copia']],
            ['Reservas creadas en Rsv', count($r['creadas'])],
            ['Reservas actualizadas', count($r['actualizadas'])],
            ['Sin cambios', $r['sin_cambios']],
            ['Diferencias heredadas de la copia (usar --realinear)', count($r['heredadas'])],
            ['Conflictos (cambió en los dos lados)', count($r['conflictos'])],
            ['Choques de fechas en Rsv', count($r['choques'])],
            ['Sin enlazar', count($r['sin_enlazar'])],
            ['Notas internas agregadas', $r['notas']],
            ['Titulares completados', $r['titulares']],
            ['Pagos creados', $r['pagos']],
            ['Reservas que solo existen en Rsv', count($r['solo_rsv'])],
            ['Reservas de prueba eliminadas', count($r['pruebas_borradas'])],
            ['Encuestas pendientes vencidas (reserva cancelada)', $r['encuestas_vencidas'] ?? 0],
            ['Pagos anulados (reserva cancelada)', $r['pagos_anulados'] ?? 0],
        ]);
        if ($r['pruebas_borradas']) {
            $this->line('Pruebas eliminadas: ' . implode(', ', $r['pruebas_borradas']));
        }

        if ($this->option('detalle')) {
            foreach (['creadas', 'actualizadas', 'heredadas', 'conflictos', 'choques', 'sin_enlazar', 'solo_rsv'] as $k) {
                if ($r[$k]) {
                    $this->line("\n<comment>{$k}</comment>");
                    foreach ($r[$k] as $fila) {
                        $this->line('  ' . json_encode($fila, JSON_UNESCAPED_UNICODE));
                    }
                }
            }
        }

        if ($aplicar) {
            $archivo = 'rsv-legado/sincronizacion-' . now()->format('Ymd-His') . '.json';
            Storage::disk('local')->put($archivo, json_encode($r, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
            $this->info("Reporte (sirve para --revertir): storage/app/{$archivo}");
        } else {
            $this->warn('Para aplicar: --ejecutar');
        }

        return self::SUCCESS;
    }
}
