<?php

namespace App\Services\Rsv\Ocupacion;

/** Formato y colores del informe de ocupación (pantalla y PDF). */
class OcupacionFormato
{
    /** Paleta categórica validada (guía dataviz), en orden fijo: el color sigue al estado. */
    public const PALETA = ['#257de0', '#f47230', '#00b894', '#f2a600', '#ee7fac', '#008a17', '#6a4ce2', '#ec4647'];

    /** Rampa secuencial de un solo tono (azul, claro → oscuro) para el calendario de calor. */
    public const RAMPA = ['#cce3fd', '#b6d5f8', '#9dc8f7', '#84b9f3', '#6aabf1', '#519ced', '#338ced', '#257de0', '#2370cd', '#1b64be', '#1757ac'];

    public static function num($v, int $dec = 0): string
    {
        return $v === null ? '—' : number_format((float) $v, $dec, ',', '.');
    }

    public static function pct($v): string
    {
        return $v === null ? '—' : number_format((float) $v, 1, ',', '.') . ' %';
    }

    public static function dinero($v): string
    {
        return $v === null ? '—' : '$' . number_format((float) $v, 0, ',', '.');
    }

    /** Variación contra el año anterior: [texto, clase css]. */
    public static function delta($v, bool $puntos = false): array
    {
        if ($v === null) {
            return ['sin dato del año anterior', 'text-muted'];
        }
        $txt = ($v > 0 ? '+' : '') . number_format((float) $v, 1, ',', '.') . ($puntos ? ' pts' : ' %');
        return [$txt . ' vs año anterior', $v > 0 ? 'text-success' : ($v < 0 ? 'text-danger' : 'text-muted')];
    }

    /** Color de fondo y de texto para una celda de % de ocupación. */
    public static function calor($pct): array
    {
        if ($pct === null) {
            return ['#f3f4f6', '#9ca3af'];
        }
        $n = count(self::RAMPA) - 1;
        $i = (int) min($n, floor(((float) $pct / 100) * $n + 0.0001));
        return [self::RAMPA[$i], $i >= 6 ? '#ffffff' : '#0e3d7e'];
    }

    /** @return array<int, string> id de estado → color */
    public static function coloresEstado(array $estados): array
    {
        $out = [];
        foreach (array_values($estados) as $i => $e) {
            $out[$e['id']] = self::PALETA[$i % count(self::PALETA)];
        }
        return $out;
    }
}
