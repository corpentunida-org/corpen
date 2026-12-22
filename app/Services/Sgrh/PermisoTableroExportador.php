<?php

namespace App\Services\Sgrh;

use App\Models\Sgrh\PermisoSolicitud;

/** Excel del tablero de permisos: Resumen, Tendencia, Por tipo, Áreas, Ausentes y Detalle. */
class PermisoTableroExportador
{
    /** @param array $d datos armados por PermisoTableroController::datos() */
    public function excel(array $d): string
    {
        $k = $d['resumen']['kpis'];
        $hojas = [TableroExcel::resumen('Tablero de permisos laborales', $d['alcanceTexto'], $d['filtrosTexto'], [
            'Solicitudes del periodo' => $k['total'], 'Pendientes del jefe (hoy)' => $k['pendiente_jefe'], 'Pendientes del director (hoy)' => $k['pendiente_director'],
            'Pendientes de Talento Humano (hoy)' => $k['pendiente_th'], 'Aprobadas' => $k['aprobadas'],
            'Aprobadas remuneradas' => $k['remunerados'], 'Aprobadas no remuneradas' => $k['no_remunerados'],
            'Rechazadas' => $k['rechazadas'], 'Canceladas' => $k['canceladas'], 'Canceladas después de aprobadas' => $k['canceladas_aprobadas'],
            'Días de ausencia por permisos (aprobados)' => $k['dias'], 'Horas de ausencia por permisos (aprobados)' => $k['horas'],
            'Personas con permisos aprobados' => $k['personas'],
        ])];

        $t = $d['resumen']['tendencia'];
        $filas = [['Estado', ...$t['meses']]];
        foreach ($t['series'] as $estado => $valores) {
            $filas[] = [PermisoSolicitud::ESTADOS[$estado], ...$valores];
        }
        $hojas[] = ['titulo' => 'Tendencia 12 meses', 'filas' => $filas];

        $filas = [['Tipo de permiso', 'Solicitudes', 'Días (aprobados)', 'Horas (aprobadas)']];
        foreach ($d['resumen']['tipos'] as $r) {
            $filas[] = [$r['nombre'], $r['solicitudes'], $r['dias'], $r['horas']];
        }
        $hojas[] = ['titulo' => 'Por tipo', 'filas' => $filas];

        $filas = [['Área', 'Días (aprobados)', 'Horas (aprobadas)', 'Personas']];
        foreach ($d['resumen']['areas'] as $r) {
            $filas[] = [$r['area'], $r['dias'], $r['horas'], $r['personas']];
        }
        $hojas[] = ['titulo' => 'Áreas', 'filas' => $filas];

        $p = $d['resumen']['personas'];
        $filas = [array_merge(['Área', 'Colaborador', 'Solicitudes', 'Aprobadas', 'Pendientes', 'Rechazadas', 'Canceladas', 'No remuneradas', 'Días (aprobados)', 'Horas (aprobadas)'],
            ...array_map(fn ($m) => ["Días {$m}", "Horas {$m}"], array_values($p['meses'])))];
        foreach ($p['filas'] as $r) {
            $filas[] = array_merge([$r['area'], $r['nombre'], $r['solicitudes'], $r['aprobadas'], $r['pendientes'], $r['rechazadas'], $r['canceladas'], $r['no_remunerados'], $r['dias'], $r['horas']],
                ...array_map(fn ($m) => [$m['dias'], $m['horas']], array_values($r['meses'])));
        }
        $hojas[] = ['titulo' => 'Por persona', 'filas' => $filas];

        $filas = [['Colaborador', 'Área', 'Tipo', 'Fechas', 'Horario', 'Estado', 'Hoy']];
        foreach ($d['ausentes']['filas'] as $r) {
            $filas[] = [$r['nombre'], $r['area'], $r['detalle'], $r['fechas'], $r['horario'], $r['estado'], $r['hoy'] ? 'Sí' : ''];
        }
        $hojas[] = ['titulo' => 'Ausentes ' . ($d['ausentesMes'] ?? 'semana'), 'filas' => $filas];

        $conCedula = $d['conCedula'];
        $filas = [array_values(array_filter([
            '#', $conCedula ? 'Cédula' : null, 'Colaborador', 'Área', 'Tipo', 'Fecha inicio', 'Fecha fin', 'Modalidad', 'Horario',
            'Días hábiles', 'Horas', 'Estado', 'Remunerado', 'Aprobó jefe', 'Fecha jefe', 'Obs. jefe', 'Aprobó TH', 'Fecha TH',
            'Obs. TH', 'Rechazada en', 'Motivo rechazo', 'Fecha cancelación', 'Motivo cancelación', 'Motivo', 'Soporte',
        ]))];
        foreach ($d['detalle'] as $s) {
            $fila = [
                $s->id, $s->empleado->nombre_apellidos, $s->area?->nombre ?? 'Sin área', $s->tipo->nombre,
                $s->fecha_inicio->format('d/m/Y'), $s->fecha_fin->format('d/m/Y'), $s->por_horas ? 'Por horas' : 'Por días',
                $s->por_horas ? $s->horario_texto : '', $s->dias_habiles !== null ? (float) $s->dias_habiles : null,
                $s->horas !== null ? (float) $s->horas : null, $s->estado_texto . ($s->canceladaTrasAprobar() ? ' (tras aprobar)' : ''),
                $s->remunerado === null ? '' : ($s->remunerado ? 'Sí' : 'No'),
                $s->jefe?->name ?? '', $s->jefe_fecha?->format('d/m/Y H:i') ?? '', $s->jefe_observacion ?? '',
                $s->talentoHumano?->name ?? '', $s->th_fecha?->format('d/m/Y H:i') ?? '', $s->th_observacion ?? '',
                ['jefe' => 'Jefe', 'th' => 'Talento Humano'][$s->rechazada_en] ?? '', $s->motivo_rechazo ?? '',
                $s->cancelada_fecha?->format('d/m/Y H:i') ?? '', $s->motivo_cancelacion ?? '',
                $s->motivo, $s->soporte_ruta ? 'Sí' : 'No',
            ];
            if ($conCedula) {
                array_splice($fila, 1, 0, [(string) $s->empleado->cod_ter]);
            }
            $filas[] = $fila;
        }
        $hojas[] = ['titulo' => 'Detalle', 'filas' => $filas];

        return TableroExcel::guardar($hojas);
    }
}
