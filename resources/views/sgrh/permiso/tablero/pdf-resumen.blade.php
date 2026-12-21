{{-- Resumen imprimible de permisos laborales (carta vertical): por área, por persona y, si se filtró un colaborador, su detalle. --}}
@php
    $k = $resumen['kpis'];
    $num = fn ($v) => rtrim(rtrim(number_format((float) $v, 2, ',', '.'), '0'), ',');
    $unaPersona = !empty($f['empleado']);
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Resumen de permisos</title>
    @include('sgrh.tablero-pdf._estilos')
    <style>
        body { font-size: 8.5px; }
        .kpis td { width: 33%; }
        table.personas th { white-space: nowrap; }
        tr.grupo td { background: #e6e9f3; color: #09165D; }
        tr.subtotal td { background: #f3f5fa; font-weight: bold; }
        tr.total td { background: #09165D; color: #ffffff; font-weight: bold; border-color: #09165D; }
        .firmas { margin-top: 36px; }
        .firmas td { border: none; background: none; width: 50%; padding: 0 24px; text-align: center; }
        .firmas .linea { border-top: 1px solid #1f2433; padding-top: 3px; }
    </style>
</head>
<body>
    @include('sgrh.tablero-pdf._encabezado', ['titulo' => 'Resumen de permisos laborales'])

    <table class="kpis">
        <tr>
            <td><div class="r">Solicitudes del periodo</div><div class="v">{{ $k['total'] }}</div><div class="n">{{ $k['rechazadas'] }} rechazadas · {{ $k['canceladas'] }} canceladas{{ $k['canceladas_aprobadas'] ? " ({$k['canceladas_aprobadas']} tras aprobar)" : '' }}</div></td>
            <td><div class="r">Aprobadas</div><div class="v">{{ $k['aprobadas'] }}</div><div class="n">{{ $k['remunerados'] }} remun. · {{ $k['no_remunerados'] }} no remun.</div></td>
            <td><div class="r">Ausencia aprobada</div><div class="v">{{ $num($k['dias']) }} d · {{ $num($k['horas']) }} h</div><div class="n">{{ $k['personas'] }} persona(s)</div></td>
        </tr>
    </table>

    @unless ($unaPersona)
        <h2>Por área (permisos aprobados)</h2>
        <table>
            <tr><th>Área</th><th class="der">Días</th><th class="der">Horas</th><th class="der">Personas</th></tr>
            @forelse ($resumen['areas'] as $a)
                <tr><td>{{ $a['area'] }}</td><td class="der"><strong>{{ $num($a['dias']) }}</strong></td><td class="der">{{ $num($a['horas']) }}</td><td class="der">{{ $a['personas'] }}</td></tr>
            @empty
                <tr><td colspan="4">Sin permisos aprobados en el periodo.</td></tr>
            @endforelse
        </table>
    @endunless

    <h2>Por persona</h2>
    @include('sgrh.permiso.tablero._personas', ['personas' => $resumen['personas'], 'num' => $num, 'pdf' => true])
    <p style="color:#4b5168; margin-top:4px;">Días y horas: solo permisos aprobados. Cada permiso cuenta en el mes en que empieza. El área es la que tenía la persona al solicitar.</p>

    @if ($unaPersona)
        <h2>Detalle de solicitudes ({{ $detalle->count() }})</h2>
        <table>
            <tr><th>#</th><th>Tipo</th><th>Fechas</th><th>Duración</th><th>Estado</th><th>Remun.</th><th>Motivo</th></tr>
            @forelse ($detalle as $s)
                <tr>
                    <td>{{ $s->id }}</td><td>{{ $s->tipo->nombre }}</td><td>{{ $s->fechas_texto }}</td><td>{{ $s->duracion_texto }}</td>
                    <td>{{ $s->estado_texto }}</td><td>{{ $s->remunerado === null ? '' : ($s->remunerado ? 'Sí' : 'No') }}</td>
                    <td>{{ \Illuminate\Support\Str::limit($s->motivo, 90) }}{{ $s->motivo_rechazo ? ' · Rechazo: ' . $s->motivo_rechazo : '' }}</td>
                </tr>
            @empty
                <tr><td colspan="7">Sin solicitudes en el periodo.</td></tr>
            @endforelse
        </table>
    @endif

    <table class="firmas">
        <tr>
            <td><div class="linea">Elaboró · Talento Humano</div></td>
            <td><div class="linea">Revisó</div></td>
        </tr>
    </table>
</body>
</html>
