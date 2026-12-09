<?php

namespace App\Services\Rsv;

use App\Services\Sgrh\FestivoColombiaCalculador;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

/** Horario de atención del chat de soporte (config rsv.soporte.horario). */
class HorarioSoporte
{
    public static function enHorario(?Carbon $momento = null): bool
    {
        $cfg = config('rsv.soporte.horario');
        $t   = ($momento ? $momento->copy() : now())->setTimezone($cfg['zona']);

        if (!in_array($t->dayOfWeekIso, $cfg['dias'], true)) {
            return false;
        }
        $hm = $t->format('H:i');
        if ($hm < $cfg['desde'] || $hm >= $cfg['hasta']) {
            return false;
        }
        if (!empty($cfg['festivos'])) {
            try {
                if (app(FestivoColombiaCalculador::class)->esFestivo($t->copy()->startOfDay())) {
                    return false;
                }
            } catch (\Throwable $e) {
                Log::warning('Rsv horario soporte: no se pudo consultar festivos · ' . $e->getMessage());
            }
        }
        return true;
    }

    /** "lunes a viernes de 8:00 a.m. a 4:30 p.m. (excepto festivos)" */
    public static function texto(): string
    {
        $cfg   = config('rsv.soporte.horario');
        $nom   = [1 => 'lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado', 'domingo'];
        $dias  = $cfg['dias'];
        $rango = (count($dias) > 2 && max($dias) - min($dias) === count($dias) - 1)
            ? $nom[min($dias)] . ' a ' . $nom[max($dias)]
            : implode(', ', array_map(fn ($d) => $nom[$d], $dias));

        return $rango . ' de ' . self::hora($cfg['desde']) . ' a ' . self::hora($cfg['hasta'])
            . (!empty($cfg['festivos']) ? ' (excepto festivos)' : '');
    }

    private static function hora(string $hm): string
    {
        [$h, $m] = array_map('intval', explode(':', $hm));
        return ($h % 12 ?: 12) . ':' . str_pad((string) $m, 2, '0', STR_PAD_LEFT) . ($h < 12 ? ' a.m.' : ' p.m.');
    }
}
