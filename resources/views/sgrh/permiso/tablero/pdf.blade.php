@php
    $k = $resumen['kpis'];
    $num = fn ($v) => rtrim(rtrim(number_format((float) $v, 2, ',', '.'), '0'), ',');
    $estados = \App\Models\Sgrh\PermisoSolicitud::ESTADOS;
    $maxArea = max(1, ...array_column($resumen['areas'], 'dias') ?: [1]);
    $maxTipo = max(1, ...array_column($resumen['tipos'], 'solicitudes') ?: [1]);
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Tablero de permisos</title>
    @include('sgrh.tablero-pdf._estilos')
</head>
<body>
    @include('sgrh.tablero-pdf._encabezado', ['titulo' => 'Tablero de permisos laborales'])

    <table class="kpis">
        <tr>
            <td><div class="r">Solicitudes del periodo</div><div class="v">{{ $k['total'] }}</div></td>
            <td><div class="r">Pendientes del jefe (hoy)</div><div class="v">{{ $k['pendiente_jefe'] }}</div></td>
            <td><div class="r">Pendientes del director (hoy)</div><div class="v">{{ $k['pendiente_director'] }}</div></td>
            <td><div class="r">Pendientes de TH (hoy)</div><div class="v">{{ $k['pendiente_th'] }}</div></td>
            <td><div class="r">Aprobadas</div><div class="v">{{ $k['aprobadas'] }}</div><div class="n">{{ $k['remunerados'] }} remun. · {{ $k['no_remunerados'] }} no remun.</div></td>
            <td><div class="r">Rechazadas</div><div class="v">{{ $k['rechazadas'] }}</div><div class="n">{{ $k['canceladas'] }} canceladas{{ $k['canceladas_aprobadas'] ? " ({$k['canceladas_aprobadas']} tras aprobar)" : '' }}</div></td>
            <td><div class="r">Ausencia por permisos</div><div class="v">{{ $num($k['dias']) }} d · {{ $num($k['horas']) }} h</div><div class="n">{{ $k['personas'] }} persona(s)</div></td>
        </tr>
    </table>

    <h2>Solicitudes por mes y estado (últimos 12 meses)</h2>
    <table>
        <tr><th>Estado</th>@foreach ($resumen['tendencia']['meses'] as $m)<th class="der">{{ $m }}</th>@endforeach</tr>
        @foreach ($resumen['tendencia']['series'] as $estado => $valores)
            <tr><td>{{ $estados[$estado] }}</td>@foreach ($valores as $v)<td class="der">{{ $v }}</td>@endforeach</tr>
        @endforeach
    </table>

                <h2>Por tipo de permiso</h2>
                <table>
                    <tr><th>Tipo</th><th class="der">Solic.</th><th class="der">Días</th><th class="der">Horas</th><th style="width: 30%"></th></tr>
                    @forelse ($resumen['tipos'] as $t)
                        <tr><td>{{ $t['nombre'] }}</td><td class="der">{{ $t['solicitudes'] }}</td><td class="der">{{ $num($t['dias']) }}</td><td class="der">{{ $num($t['horas']) }}</td>
                            <td><div class="barra" style="width: {{ round($t['solicitudes'] / $maxTipo * 100) }}%"></div></td></tr>
                    @empty
                        <tr><td colspan="5">Sin solicitudes en el periodo.</td></tr>
                    @endforelse
                </table>
                <h2>Días de permiso por área (aprobados)</h2>
                <table>
                    <tr><th>Área</th><th class="der">Días</th><th class="der">Horas</th><th class="der">Personas</th><th style="width: 30%"></th></tr>
                    @forelse ($resumen['areas'] as $a)
                        <tr><td>{{ $a['area'] }}</td><td class="der"><strong>{{ $num($a['dias']) }}</strong></td><td class="der">{{ $num($a['horas']) }}</td><td class="der">{{ $a['personas'] }}</td>
                            <td><div class="barra" style="width: {{ round($a['dias'] / $maxArea * 100) }}%"></div></td></tr>
                    @empty
                        <tr><td colspan="5">Sin permisos aprobados en el periodo.</td></tr>
                    @endforelse
                </table>

    <h2>Resumen por persona</h2>
    <style>tr.grupo td { background: #e6e9f3; color: #09165D; } tr.subtotal td { background: #f3f5fa; font-weight: bold; } tr.total td { background: #09165D; color: #fff; font-weight: bold; }</style>
    @include('sgrh.permiso.tablero._personas', ['personas' => $resumen['personas'], 'num' => $num, 'pdf' => true])

    <h2>Con permiso {{ $ausentesTitulo }} ({{ $ausentes['desde']->format('d/m/Y') }} a {{ $ausentes['hasta']->format('d/m/Y') }})</h2>
    <table>
        <tr><th>Colaborador</th><th>Área</th><th>Tipo</th><th>Fechas</th><th>Horario</th><th>Estado</th></tr>
        @forelse ($ausentes['filas'] as $r)
            <tr><td>@if ($r['hoy'])<span class="hoy">● HOY · </span>@endif{{ $r['nombre'] }}</td><td>{{ $r['area'] }}</td><td>{{ $r['detalle'] }}</td><td>{{ $r['fechas'] }}</td><td>{{ $r['horario'] }}</td><td>{{ $r['estado'] }}</td></tr>
        @empty
            <tr><td colspan="6">Nadie tiene permiso {{ $ausentesTitulo }}.</td></tr>
        @endforelse
    </table>

    <h2 class="salto">Detalle de solicitudes del periodo ({{ $detalle->count() }})</h2>
    <table>
        <tr>
            <th>#</th>@if ($conCedula)<th>Cédula</th>@endif<th>Colaborador</th><th>Área</th><th>Tipo</th><th>Fechas</th><th>Duración</th>
            <th>Estado</th><th>Remun.</th><th>Jefe</th><th>Talento Humano</th><th>Motivo</th>
        </tr>
        @forelse ($detalle as $s)
            <tr>
                <td>{{ $s->id }}</td>@if ($conCedula)<td>{{ $s->empleado->cod_ter }}</td>@endif
                <td>{{ $s->empleado->nombre_apellidos }}</td><td>{{ $s->area?->nombre ?? 'Sin área' }}</td><td>{{ $s->tipo->nombre }}</td>
                <td>{{ $s->fechas_texto }}</td><td>{{ $s->duracion_texto }}</td><td>{{ $s->estado_texto }}</td>
                <td>{{ $s->remunerado === null ? '' : ($s->remunerado ? 'Sí' : 'No') }}</td>
                <td>{{ $s->jefe?->name }}{{ $s->jefe_fecha ? ' · ' . $s->jefe_fecha->format('d/m/Y') : '' }}</td>
                <td>{{ $s->talentoHumano?->name }}{{ $s->th_fecha ? ' · ' . $s->th_fecha->format('d/m/Y') : '' }}</td>
                <td>{{ \Illuminate\Support\Str::limit($s->motivo, 80) }}{{ $s->motivo_rechazo ? ' · Rechazo: ' . $s->motivo_rechazo : '' }}</td>
            </tr>
        @empty
            <tr><td colspan="12">Sin solicitudes en el periodo.</td></tr>
        @endforelse
    </table>
</body>
</html>
