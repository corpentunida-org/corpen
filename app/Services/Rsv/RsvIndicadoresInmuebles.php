<?php

namespace App\Services\Rsv;

use App\Models\Rsv\CatalogoInmueble;
use App\Models\Rsv\Reserva;
use App\Models\Rsv\Status;
use Carbon\Carbon;

/**
 * Indicadores de reservas por inmueble (Panel RSV → Propiedades → Indicadores):
 * cuántas reservas hay en cada estado, % que liberó fechas (canceladas, incumplidas, re asignadas),
 * noches e ingresos de las que ocupan fechas. Periodo por fecha de creación o de estadía.
 */
class RsvIndicadoresInmuebles
{
    public const RANGOS = [
        '30d'     => 'Último mes (30 días)',
        'mes'     => 'Este mes',
        'mes_ant' => 'Mes anterior',
        '90d'     => 'Últimos 3 meses',
        'anio'    => 'Este año',
        'custom'  => 'Personalizado',
    ];

    /** @return array{0: Carbon, 1: Carbon} */
    public static function rango(?string $rango, ?string $desde = null, ?string $hasta = null): array
    {
        $hoy = now();
        return match ($rango) {
            'mes'     => [$hoy->copy()->startOfMonth(), $hoy->copy()->endOfDay()],
            'mes_ant' => [$hoy->copy()->subMonthNoOverflow()->startOfMonth(), $hoy->copy()->subMonthNoOverflow()->endOfMonth()],
            '90d'     => [$hoy->copy()->subDays(90)->startOfDay(), $hoy->copy()->endOfDay()],
            'anio'    => [$hoy->copy()->startOfYear(), $hoy->copy()->endOfDay()],
            'custom'  => [
                self::fecha($desde) ?? $hoy->copy()->subDays(30)->startOfDay(),
                (self::fecha($hasta) ?? $hoy->copy())->endOfDay(),
            ],
            default   => [$hoy->copy()->subDays(30)->startOfDay(), $hoy->copy()->endOfDay()],
        };
    }

    private static function fecha(?string $v): ?Carbon
    {
        try {
            return $v ? Carbon::parse($v)->startOfDay() : null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * @param string $base 'creacion' (created_at) | 'estadia' (fecha_inicio)
     */
    public static function calcular(Carbon $desde, Carbon $hasta, string $base = 'creacion', ?int $inmuebleId = null): array
    {
        if ($desde->gt($hasta)) {
            [$desde, $hasta] = [$hasta->copy()->startOfDay(), $desde->copy()->endOfDay()];
        }
        $col = $base === 'estadia' ? 'fecha_inicio' : 'created_at';

        $estados = Status::orderBy('id')->get(['id', 'name', 'color_hex']);
        $liberan = Status::idsQueLiberanFechas();
        // Vista global: solo inmuebles activos (los inactivos no cuentan en los indicadores)
        $inmuebles = CatalogoInmueble::query()
            ->when($inmuebleId, fn ($q) => $q->whereKey($inmuebleId), fn ($q) => $q->where('active', true))
            ->orderBy('name')->get(['id', 'name', 'active']);

        $reservas = Reserva::query()
            ->whereBetween($col, [$desde, $hasta])
            ->whereIn('id_rsv_catalogo_inmueble', $inmuebles->pluck('id'))
            ->get(['id', 'id_rsv_catalogo_inmueble', 'id_rsv_statuses', 'fecha_inicio', 'fecha_fin', 'monto_total']);

        $filas = [];
        $tot = ['por_estado' => [], 'total' => 0, 'liberan' => 0, 'noches' => 0, 'ingresos' => 0.0];
        foreach ($inmuebles as $inm) {
            $deInm = $reservas->where('id_rsv_catalogo_inmueble', $inm->id);
            $porEstado = [];
            foreach ($estados as $e) {
                $porEstado[$e->id] = $deInm->where('id_rsv_statuses', $e->id)->count();
                $tot['por_estado'][$e->id] = ($tot['por_estado'][$e->id] ?? 0) + $porEstado[$e->id];
            }
            $ocupan  = $deInm->reject(fn ($r) => in_array((int) $r->id_rsv_statuses, $liberan, true));
            $noches  = (int) $ocupan->sum(fn ($r) => ($r->fecha_inicio && $r->fecha_fin) ? max(0, $r->fecha_inicio->diffInDays($r->fecha_fin)) : 0);
            $ingresos = (float) $ocupan->sum('monto_total');
            $nLib    = $deInm->count() - $ocupan->count();

            $filas[] = [
                'id'          => $inm->id,
                'nombre'      => $inm->name,
                'activo'      => (bool) $inm->active,
                'por_estado'  => $porEstado,
                'total'       => $deInm->count(),
                'liberan'     => $nLib,
                'pct_liberan' => $deInm->count() ? round($nLib * 100 / $deInm->count()) : 0,
                'noches'      => $noches,
                'ingresos'    => $ingresos,
            ];
            $tot['total']    += $deInm->count();
            $tot['liberan']  += $nLib;
            $tot['noches']   += $noches;
            $tot['ingresos'] += $ingresos;
        }
        $tot['pct_liberan'] = $tot['total'] ? round($tot['liberan'] * 100 / $tot['total']) : 0;

        return [
            'desde'   => $desde->format('Y-m-d'),
            'hasta'   => $hasta->format('Y-m-d'),
            'texto'   => $desde->format('d/m/Y') . ' – ' . $hasta->format('d/m/Y'),
            'base'    => $base === 'estadia' ? 'estadia' : 'creacion',
            'estados' => $estados->map(fn ($e) => ['id' => $e->id, 'nombre' => $e->name, 'color' => $e->color_hex ?: '#94a3b8', 'libera' => in_array((int) $e->id, $liberan, true)])->values()->all(),
            'filas'   => $filas,
            'totales' => $tot,
        ];
    }
}
