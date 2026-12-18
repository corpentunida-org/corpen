<?php

namespace App\Exports\Rsv;

use Maatwebsite\Excel\Concerns\WithMultipleSheets;

/**
 * Informe de ocupación de Rsv en Excel: Resumen, Por mes, Por propiedad e inmueble, Por estado,
 * Calendario mensual y Reservas. Sin columnas de dinero cuando el usuario no ve ingresos.
 */
class OcupacionExport implements WithMultipleSheets
{
    public function __construct(private array $d, private array $detalle, private array $filtros)
    {
    }

    public function sheets(): array
    {
        $ing = $this->d['con_ingresos'];
        $a = $this->d['actual'];
        $b = $this->d['anterior'];
        $pct = fn ($v) => $v === null ? '' : $v / 100;

        // Resumen
        $res = [];
        foreach ($this->filtros as $k => $v) {
            $res[] = [$k, $v];
        }
        $res[] = ['', ''];
        $res[] = ['Indicador', 'Periodo', 'Año anterior (' . $this->d['texto_anterior'] . ')'];
        $filasRes = [
            ['% ocupación', $pct($a['totales']['pct']), $pct($b['totales']['pct'])],
            ['Noches vendidas (ocupan el calendario)', $a['totales']['noches'], $b['totales']['noches']],
            ['Noches disponibles', $a['totales']['disponibles'], $b['totales']['disponibles']],
            ['Noches bloqueadas', $a['totales']['bloqueadas'], $b['totales']['bloqueadas']],
            ['Llegadas', $a['totales']['llegadas'], $b['totales']['llegadas']],
            ['Estancia promedio (noches)', $a['totales']['estancia'], $b['totales']['estancia']],
            ['Huéspedes (de las llegadas)', $a['totales']['huespedes'], $b['totales']['huespedes']],
            ['Noches-huésped', $a['totales']['noches_huesped'], $b['totales']['noches_huesped']],
            ['Reservas que liberaron fechas', $a['liberadas']['reservas'], ''],
            ['Noches liberadas', $a['liberadas']['noches'], ''],
        ];
        if ($ing) {
            $filasRes[] = ['Ingresos confirmados', $a['totales']['ingreso_confirmado'], $b['totales']['ingreso_confirmado']];
            $filasRes[] = ['Ingresos pendientes de verificación', $a['totales']['ingreso_pendiente'], $b['totales']['ingreso_pendiente']];
            $filasRes[] = ['Ingreso por noche vendida', $a['totales']['adr'], $b['totales']['adr']];
            $filasRes[] = ['Ingreso por noche disponible', $a['totales']['revpar'], $b['totales']['revpar']];
        }
        $res = array_merge($res, $filasRes);

        // Por mes (con año anterior)
        $cabMes = ['Mes', 'Noches vendidas', 'Disponibles', 'Bloqueadas', '% ocupación', '% año anterior', 'Llegadas', 'Estancia promedio', 'Huéspedes'];
        if ($ing) {
            array_push($cabMes, 'Ingresos confirmados', 'Pendientes de verificación');
        }
        $mes = [];
        foreach ($a['por_mes'] as $i => $m) {
            $fila = [$m['etiqueta'], $m['noches'], $m['disponibles'], $m['bloqueadas'], $pct($m['pct']),
                $pct($b['por_mes'][$i]['pct'] ?? null), $m['llegadas'], $m['estancia'], $m['huespedes']];
            if ($ing) {
                array_push($fila, round($m['ingreso_confirmado']), round($m['ingreso_pendiente']));
            }
            $mes[] = $fila;
        }

        // Por mes y apartamento
        $cabInmMes = array_merge(['Propiedad', 'Apartamento'], $cabMes);
        $inmMes = [];
        foreach ($a['por_inmueble'] as $r) {
            foreach ($a['por_inmueble_mes'][$r['id']] ?? [] as $i => $m) {
                $fila = [$r['grupo_nombre'], $r['nombre'], $m['etiqueta'], $m['noches'], $m['disponibles'], $m['bloqueadas'], $pct($m['pct']),
                    $pct($b['por_inmueble_mes'][$r['id']][$i]['pct'] ?? null), $m['llegadas'], $m['estancia'], $m['huespedes']];
                if ($ing) {
                    array_push($fila, round($m['ingreso_confirmado']), round($m['ingreso_pendiente']));
                }
                $inmMes[] = $fila;
            }
        }

        // Por propiedad e inmueble
        $cabInm = ['Propiedad', 'Inmueble', 'Noches vendidas', 'Disponibles', 'Bloqueadas', '% ocupación', '% año anterior', 'Llegadas', 'Estancia promedio', 'Huéspedes'];
        if ($ing) {
            array_push($cabInm, 'Ingresos confirmados', 'Pendientes de verificación', 'Ingreso por noche vendida');
        }
        $antInm = collect($b['por_inmueble'])->keyBy('id');
        $inm = [];
        foreach ($a['por_grupo'] as $g) {
            foreach (collect($a['por_inmueble'])->where('grupo', $g['grupo']) as $r) {
                $fila = [$g['nombre'], $r['nombre'] . ($r['activo'] ? '' : ' (inactivo)'), $r['noches'], $r['disponibles'], $r['bloqueadas'],
                    $pct($r['pct']), $pct($antInm[$r['id']]['pct'] ?? null), $r['llegadas'], $r['estancia'], $r['huespedes']];
                if ($ing) {
                    array_push($fila, round($r['ingreso_confirmado']), round($r['ingreso_pendiente']), $r['adr']);
                }
                $inm[] = $fila;
            }
            $fila = [$g['nombre'], 'TOTAL PROPIEDAD', $g['noches'], $g['disponibles'], $g['bloqueadas'], $pct($g['pct']), '', $g['llegadas'], $g['estancia'], $g['huespedes']];
            if ($ing) {
                array_push($fila, round($g['ingreso_confirmado']), round($g['ingreso_pendiente']), $g['adr']);
            }
            $inm[] = $fila;
        }

        // Por estado
        $cabEst = ['Estado', '¿Ocupa el calendario?', 'Reservas', 'Noches en el periodo', 'Llegadas', 'Huéspedes'];
        if ($ing) {
            array_push($cabEst, 'Pagos confirmados', 'Pagos pendientes');
        }
        $est = [];
        foreach ($a['por_estado'] as $e) {
            $fila = [$e['nombre'], $e['ocupa'] ? 'Sí' : 'No (libera fechas)', $e['reservas'], $e['noches'], $e['llegadas'], $e['huespedes']];
            if ($ing) {
                array_push($fila, round($e['ingreso_confirmado']), round($e['ingreso_pendiente']));
            }
            $est[] = $fila;
        }

        // Calendario mensual (% por inmueble y mes)
        $cabCal = array_merge(['Inmueble'], array_column($a['meses'], 'etiqueta'));
        $cal = [];
        foreach ($a['por_inmueble'] as $r) {
            $fila = [$r['nombre']];
            foreach ($a['meses'] as $m) {
                $fila[] = $pct($a['matriz_mensual'][$r['id']][$m['clave']] ?? null);
            }
            $cal[] = $fila;
        }

        // Reservas
        $cabDet = ['Código', 'Propiedad', 'Inmueble', 'Estado', '¿Ocupa?', 'Llegada', 'Salida', 'Noches totales', 'Noches en el periodo', 'Huéspedes'];
        if ($ing) {
            array_push($cabDet, 'Valor reserva', 'Pagos confirmados', 'Pagos pendientes');
        }
        $det = array_map(function ($r) use ($ing) {
            $fila = [$r['codigo'], $r['propiedad'], $r['inmueble'], $r['estado'], $r['ocupa'] ? 'Sí' : 'No', $r['llegada'], $r['salida'],
                $r['noches_total'], $r['noches_rango'], $r['huespedes']];
            if ($ing) {
                array_push($fila, $r['valor_reserva'], $r['pago_confirmado'], $r['pago_pendiente']);
            }
            return $fila;
        }, $this->detalle);

        return [
            new OcupacionHoja('Resumen', [], $res, ['B', 'C'], 'Informe de ocupación · ' . $this->d['texto']),
            new OcupacionHoja('Por mes', $cabMes, $mes, ['E', 'F']),
            new OcupacionHoja('Por mes y apto', $cabInmMes, $inmMes, ['G', 'H']),
            new OcupacionHoja('Por inmueble', $cabInm, $inm, ['F', 'G']),
            new OcupacionHoja('Por estado', $cabEst, $est, []),
            new OcupacionHoja('Calendario mensual', $cabCal, $cal,
                array_map(fn ($i) => \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($i + 2), array_keys($a['meses'])), null, true),
            new OcupacionHoja('Reservas', $cabDet, $det, []),
        ];
    }
}
