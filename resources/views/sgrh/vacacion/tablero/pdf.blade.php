@php
    $k = $resumen['kpis'];
    $num = fn ($v) => rtrim(rtrim(number_format((float) $v, 2, ',', '.'), '0'), ',');
    $estados = \App\Services\Sgrh\VacacionTableroService::ESTADOS;
    $tiposVac = \App\Services\Sgrh\VacacionTableroService::TIPOS;
    $maxArea = max(1, ...array_column($resumen['areas'], 'dias') ?: [1]);
    $roles = ['jefe_inmediato' => 'Jefe inmediato', 'director' => 'Director', 'rrhh' => 'RRHH'];
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Tablero de vacaciones</title>
    @include('sgrh.tablero-pdf._estilos')
</head>
<body>
    @include('sgrh.tablero-pdf._encabezado', ['titulo' => 'Tablero de vacaciones'])

    <table class="kpis">
        <tr>
            <td><div class="r">Solicitudes del periodo</div><div class="v">{{ $k['total'] }}</div></td>
            <td><div class="r">Pendientes (hoy)</div><div class="v">{{ $k['pendientes'] }}</div></td>
            <td><div class="r">Aprobadas</div><div class="v">{{ $k['aprobadas'] }}</div><div class="n">{{ $k['adelantadas'] }} adelantada(s)</div></td>
            <td><div class="r">Rechazadas</div><div class="v">{{ $k['rechazadas'] }}</div><div class="n">{{ $k['canceladas'] }} canceladas</div></td>
            <td><div class="r">Días aprobados</div><div class="v">{{ $num($k['dias']) }}</div><div class="n">{{ $num($k['dias_colectivas']) }} de colectivas</div></td>
            <td><div class="r">Personas</div><div class="v">{{ $k['personas'] }}</div></td>
        </tr>
    </table>

    <h2>Solicitudes por mes y estado (últimos 12 meses)</h2>
    <table>
        <tr><th>Estado</th>@foreach ($resumen['tendencia']['meses'] as $m)<th class="der">{{ $m }}</th>@endforeach</tr>
        @foreach ($resumen['tendencia']['series'] as $estado => $valores)
            <tr><td>{{ $estados[$estado] }}</td>@foreach ($valores as $v)<td class="der">{{ $v }}</td>@endforeach</tr>
        @endforeach
    </table>

    <h2>Por tipo</h2>
    <table>
        <tr><th>Tipo</th><th class="der">Solicitudes</th><th class="der">Días (aprobados)</th></tr>
        @forelse ($resumen['tipos'] as $t)
            <tr><td>{{ $t['nombre'] }}</td><td class="der">{{ $t['solicitudes'] }}</td><td class="der">{{ $num($t['dias']) }}</td></tr>
        @empty
            <tr><td colspan="3">Sin solicitudes en el periodo.</td></tr>
        @endforelse
    </table>

    <h2>Días de vacaciones por área (aprobadas)</h2>
    <table>
        <tr><th>Área</th><th class="der">Días</th><th class="der">Personas</th><th class="der">Solicitudes</th><th style="width: 35%"></th></tr>
        @forelse ($resumen['areas'] as $a)
            <tr><td>{{ $a['area'] }}</td><td class="der"><strong>{{ $num($a['dias']) }}</strong></td><td class="der">{{ $a['personas'] }}</td><td class="der">{{ $a['solicitudes'] }}</td>
                <td><div class="barra" style="width: {{ round($a['dias'] / $maxArea * 100) }}%"></div></td></tr>
        @empty
            <tr><td colspan="5">Sin vacaciones aprobadas en el periodo.</td></tr>
        @endforelse
    </table>

    <h2>De vacaciones {{ $ausentesTitulo }} ({{ $ausentes['desde']->format('d/m/Y') }} a {{ $ausentes['hasta']->format('d/m/Y') }})</h2>
    <table>
        <tr><th>Colaborador</th><th>Área</th><th>Tipo</th><th>Fechas</th><th class="der">Días</th><th>Regresa</th><th>Estado</th></tr>
        @forelse ($ausentes['filas'] as $r)
            <tr><td>@if ($r['hoy'])<span class="hoy">● HOY · </span>@endif{{ $r['nombre'] }}</td><td>{{ $r['area'] }}</td><td>{{ $r['detalle'] }}</td><td>{{ $r['fechas'] }}</td><td class="der">{{ $num($r['dias']) }}</td><td>{{ $r['regresa'] }}</td><td>{{ $r['estado'] }}</td></tr>
        @empty
            <tr><td colspan="7">Nadie de vacaciones {{ $ausentesTitulo }}.</td></tr>
        @endforelse
    </table>

    <h2 class="salto">Detalle de solicitudes del periodo ({{ $detalle->count() }})</h2>
    <table>
        <tr>
            <th>#</th>@if ($conCedula)<th>Cédula</th>@endif<th>Colaborador</th><th>Área</th><th>Tipo</th><th>Fechas</th><th class="der">Días</th>
            <th>Estado</th><th>Resolvió</th><th>Observaciones</th>
        </tr>
        @forelse ($detalle as $v)
            <tr>
                <td>{{ $v->id }}</td>@if ($conCedula)<td>{{ $v->empleado->cod_ter }}</td>@endif
                <td>{{ $v->empleado->nombre_apellidos }}</td><td>{{ $v->area?->nombre ?? 'Sin área' }}</td>
                <td>{{ $tiposVac[$v->tipo] ?? $v->tipo }}{{ $v->es_adelantada ? ' (adelantada)' : '' }}</td>
                <td>{{ $v->fecha_inicio->format('d/m/Y') }} a {{ $v->fecha_fin->format('d/m/Y') }}</td><td class="der">{{ $num($v->dias_habiles) }}</td>
                <td>{{ $estados[$v->estado] ?? $v->estado }}</td>
                <td>{{ $v->aprobador?->name }}{{ $v->rol_aprobador ? ' (' . ($roles[$v->rol_aprobador] ?? $v->rol_aprobador) . ')' : '' }}{{ $v->fecha_resolucion ? ' · ' . $v->fecha_resolucion->format('d/m/Y') : '' }}</td>
                <td>{{ \Illuminate\Support\Str::limit((string) $v->observaciones, 80) }}{{ $v->motivo_rechazo ? ' · Rechazo: ' . $v->motivo_rechazo : '' }}</td>
            </tr>
        @empty
            <tr><td colspan="10">Sin solicitudes en el periodo.</td></tr>
        @endforelse
    </table>
</body>
</html>
