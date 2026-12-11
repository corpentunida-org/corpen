<?php

namespace App\Console\Commands\Rsv;

use App\Models\Rsv\HistorialEstado;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * Módulo Rsv · pagos traídos del sistema anterior (estado_pago = "0").
 *
 * En el sistema anterior contabilidad solo CONFIRMABA una reserva después de revisar el soporte
 * de pago. Por eso los pagos "0" de reservas que hoy están Confirmada / Hospedado / Completada se
 * marcan como Aprobado; los de reservas canceladas o pendientes NO se tocan (las pendientes no
 * tienen soporte: se validan con «Verificar» cuando el asociado lo suba).
 *
 * - Sin --ejecutar solo simula (lista y totales, no escribe nada).
 * - No toca updated_at: en estos registros created_at está vacío y la fecha real del pago es
 *   updated_at (la pestaña Verificación de Pago muestra COALESCE(created_at, updated_at)).
 * - Deja una línea en el historial de cada reserva y guarda los ids cambiados en
 *   storage/app/rsv-pagos-migrados/ para poder revertir con --revertir=ARCHIVO.
 * - Solo UPDATE e INSERT (sirve con el usuario de BD de producción, que no tiene DELETE).
 *
 *   php artisan rsv:aprobar-pagos-migrados                 → simulación
 *   php artisan rsv:aprobar-pagos-migrados --ejecutar      → aplica
 *   php artisan rsv:aprobar-pagos-migrados --revertir=rsv-pagos-migrados/aprobados-....json
 */
class AprobarPagosMigrados extends Command
{
    protected $signature = 'rsv:aprobar-pagos-migrados
        {--ejecutar : Aplica el cambio (sin esta opción solo simula)}
        {--revertir= : Archivo JSON de una ejecución anterior para devolver esos pagos a "0"}';

    protected $description = 'Rsv: marca como Aprobado los pagos del sistema anterior de reservas confirmadas/completadas';

    /** Estados de reserva cuyo pago ya fue validado en el sistema anterior. */
    private const ESTADOS_VALIDADOS = ['confirmada', 'hospedado / en curso', 'completada'];

    public function handle(): int
    {
        if ($this->option('revertir')) {
            return $this->revertir((string) $this->option('revertir'));
        }

        $candidatos = $this->candidatos();
        $total = (float) $candidatos->sum('monto');

        $this->info(sprintf('Base: %s · pagos del sistema anterior a aprobar: %d · monto: $%s',
            DB::connection()->getDatabaseName(), $candidatos->count(), number_format($total, 0, ',', '.')));
        $this->table(['Estado de la reserva', 'Pagos', 'Con soporte', 'Monto'],
            $candidatos->groupBy('estado_reserva')->map(fn ($g, $est) => [
                $est, $g->count(), $g->filter(fn ($t) => trim((string) $t->soporte_pago) !== '' && $t->soporte_pago !== '0')->count(),
                '$' . number_format((float) $g->sum('monto'), 0, ',', '.'),
            ])->values()->all());

        if (!$this->option('ejecutar')) {
            $this->warn('SIMULACIÓN: no se cambió nada. Para aplicar: --ejecutar');
            return self::SUCCESS;
        }
        if ($candidatos->isEmpty()) {
            $this->info('No hay pagos para aprobar.');
            return self::SUCCESS;
        }

        $ids = $candidatos->pluck('id')->all();
        $archivo = 'rsv-pagos-migrados/aprobados-' . now()->format('Ymd-His') . '.json';

        DB::transaction(function () use ($candidatos, $ids) {
            // Revalida dentro de la transacción: solo los que siguen en "0"
            $n = DB::table('rsv_transacciones_financieras')
                ->whereIn('id', $ids)->where('estado_pago', '0')->whereNull('deleted_at')
                ->update(['estado_pago' => 'Aprobado']); // query builder: NO toca updated_at
            if ($n !== count($ids)) {
                throw new \RuntimeException("Se esperaban " . count($ids) . " pagos y se actualizaron {$n}: se revierte todo.");
            }
            foreach ($candidatos as $t) {
                HistorialEstado::create([
                    'id_rsv_reservas'          => $t->id_rsv_reservas,
                    'id_rsv_statuses_anterior' => $t->id_rsv_statuses,
                    'id_rsv_statuses_nuevo'    => $t->id_rsv_statuses,
                    'id_user'                  => null,
                    'comentario'               => 'Pago aprobado por migración (TX #' . $t->id . ', $'
                        . number_format((float) $t->monto, 0, ',', '.') . '): la reserva ya estaba confirmada en el sistema anterior.',
                ]);
            }
        });

        Storage::disk('local')->put($archivo, json_encode([
            'fecha' => now()->toIso8601String(), 'base' => DB::connection()->getDatabaseName(), 'ids' => $ids,
        ], JSON_PRETTY_PRINT));
        Log::info('rsv:aprobar-pagos-migrados', ['aprobados' => count($ids), 'archivo' => $archivo]);

        $this->info('Aprobados ' . count($ids) . ' pagos. Lista para revertir: storage/app/' . $archivo);
        return self::SUCCESS;
    }

    /** Pagos "0" vigentes cuya reserva está en un estado ya validado. */
    private function candidatos()
    {
        return DB::table('rsv_transacciones_financieras as t')
            ->join('rsv_reservas as r', 'r.id', '=', 't.id_rsv_reservas')
            ->join('rsv_statuses as s', 's.id', '=', 'r.id_rsv_statuses')
            ->where('t.estado_pago', '0')
            ->whereNull('t.deleted_at')
            ->whereNull('r.deleted_at')
            ->whereIn(DB::raw('LOWER(TRIM(s.name))'), self::ESTADOS_VALIDADOS)
            ->orderBy('t.id')
            ->get(['t.id', 't.id_rsv_reservas', 't.monto', 't.soporte_pago', 'r.id_rsv_statuses', 's.name as estado_reserva']);
    }

    private function revertir(string $archivo): int
    {
        if (!Storage::disk('local')->exists($archivo)) {
            $this->error("No existe storage/app/{$archivo}");
            return self::FAILURE;
        }
        $ids = (array) (json_decode(Storage::disk('local')->get($archivo), true)['ids'] ?? []);
        $this->info('Pagos en el archivo: ' . count($ids));
        if (!$this->option('ejecutar')) {
            $this->warn('SIMULACIÓN: para revertir agrega --ejecutar');
            return self::SUCCESS;
        }

        $n = DB::transaction(function () use ($ids) {
            $txs = DB::table('rsv_transacciones_financieras as t')
                ->join('rsv_reservas as r', 'r.id', '=', 't.id_rsv_reservas')
                ->whereIn('t.id', $ids)->where('t.estado_pago', 'Aprobado')
                ->get(['t.id', 't.id_rsv_reservas', 'r.id_rsv_statuses']);
            DB::table('rsv_transacciones_financieras')->whereIn('id', $txs->pluck('id'))->update(['estado_pago' => '0']);
            foreach ($txs as $t) {
                HistorialEstado::create([
                    'id_rsv_reservas'          => $t->id_rsv_reservas,
                    'id_rsv_statuses_anterior' => $t->id_rsv_statuses,
                    'id_rsv_statuses_nuevo'    => $t->id_rsv_statuses,
                    'id_user'                  => null,
                    'comentario'               => 'Se revirtió la aprobación por migración (TX #' . $t->id . '): vuelve a «Sistema anterior».',
                ]);
            }
            return $txs->count();
        });

        $this->info("Revertidos {$n} pagos a \"0\".");
        return self::SUCCESS;
    }
}
