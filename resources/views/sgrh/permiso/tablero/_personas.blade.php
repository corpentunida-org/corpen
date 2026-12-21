{{--
    Resumen por persona, agrupado por área con subtotales. Lo usan la pantalla y los PDF.
    Variables: $personas (PermisoTableroService::porPersona), $num (formato), $pdf (bool, opcional).
--}}
@php
    $pdf ??= false;
    $der = $pdf ? 'der' : 'text-end';
    $meses = $personas['meses'];
    $grupos = collect($personas['filas'])->groupBy('area');
    $celdaMes = fn ($m) => ($m['dias'] || $m['horas'])
        ? trim(($m['dias'] ? $num($m['dias']) . ' d' : '') . ($m['dias'] && $m['horas'] ? ' · ' : '') . ($m['horas'] ? $num($m['horas']) . ' h' : ''))
        : '—';
    $cols = 9 + count($meses);
@endphp
@if ($grupos->isEmpty())
    <p class="{{ $pdf ? '' : 'text-muted text-center py-4 mb-0' }}">Sin solicitudes en el periodo.</p>
@else
    @if (!$pdf)<div class="table-responsive">@endif
    <table class="{{ $pdf ? 'personas' : 'table table-sm small align-middle mb-0' }}">
        <thead class="{{ $pdf ? '' : 'table-light' }}">
            <tr>
                <th>Colaborador</th>
                <th class="{{ $der }}">Solic.</th>
                <th class="{{ $der }}">Aprob.</th>
                <th class="{{ $der }}">Pend.</th>
                <th class="{{ $der }}">Rech.</th>
                <th class="{{ $der }}">Canc.</th>
                <th class="{{ $der }}">No remun.</th>
                <th class="{{ $der }}">Días</th>
                <th class="{{ $der }}">Horas</th>
                @foreach ($meses as $etiqueta)<th class="{{ $der }}">{{ $etiqueta }}</th>@endforeach
            </tr>
        </thead>
        <tbody>
            @foreach ($grupos as $area => $filas)
                <tr class="{{ $pdf ? 'grupo' : 'table-secondary' }}"><td colspan="{{ $cols }}"><strong>{{ $area }}</strong> · {{ $filas->count() }} persona(s)</td></tr>
                @foreach ($filas as $p)
                    <tr>
                        <td>{{ $p['nombre'] }}</td>
                        <td class="{{ $der }}">{{ $p['solicitudes'] }}</td>
                        <td class="{{ $der }}">{{ $p['aprobadas'] }}</td>
                        <td class="{{ $der }}">{{ $p['pendientes'] ?: '' }}</td>
                        <td class="{{ $der }}">{{ $p['rechazadas'] ?: '' }}</td>
                        <td class="{{ $der }}">{{ $p['canceladas'] ?: '' }}</td>
                        <td class="{{ $der }}">{{ $p['no_remunerados'] ?: '' }}</td>
                        <td class="{{ $der }}"><strong>{{ $num($p['dias']) }}</strong></td>
                        <td class="{{ $der }}">{{ $num($p['horas']) }}</td>
                        @foreach ($p['meses'] as $m)<td class="{{ $der }}">{{ $celdaMes($m) }}</td>@endforeach
                    </tr>
                @endforeach
                @if ($grupos->count() > 1)
                    <tr class="{{ $pdf ? 'subtotal' : 'fw-bold' }}">
                        <td>Total {{ $area }}</td>
                        <td class="{{ $der }}">{{ $filas->sum('solicitudes') }}</td>
                        <td class="{{ $der }}">{{ $filas->sum('aprobadas') }}</td>
                        <td class="{{ $der }}">{{ $filas->sum('pendientes') ?: '' }}</td>
                        <td class="{{ $der }}">{{ $filas->sum('rechazadas') ?: '' }}</td>
                        <td class="{{ $der }}">{{ $filas->sum('canceladas') ?: '' }}</td>
                        <td class="{{ $der }}">{{ $filas->sum('no_remunerados') ?: '' }}</td>
                        <td class="{{ $der }}">{{ $num($filas->sum('dias')) }}</td>
                        <td class="{{ $der }}">{{ $num($filas->sum('horas')) }}</td>
                        @foreach (array_keys($meses) as $clave)
                            <td class="{{ $der }}">{{ $celdaMes(['dias' => $filas->sum(fn ($p) => $p['meses'][$clave]['dias']), 'horas' => $filas->sum(fn ($p) => $p['meses'][$clave]['horas'])]) }}</td>
                        @endforeach
                    </tr>
                @endif
            @endforeach
            @php($todas = collect($personas['filas']))
            <tr class="{{ $pdf ? 'total' : 'fw-bold table-light' }}">
                <td>Total general</td>
                <td class="{{ $der }}">{{ $todas->sum('solicitudes') }}</td>
                <td class="{{ $der }}">{{ $todas->sum('aprobadas') }}</td>
                <td class="{{ $der }}">{{ $todas->sum('pendientes') }}</td>
                <td class="{{ $der }}">{{ $todas->sum('rechazadas') }}</td>
                <td class="{{ $der }}">{{ $todas->sum('canceladas') }}</td>
                <td class="{{ $der }}">{{ $todas->sum('no_remunerados') }}</td>
                <td class="{{ $der }}">{{ $num($todas->sum('dias')) }}</td>
                <td class="{{ $der }}">{{ $num($todas->sum('horas')) }}</td>
                @foreach (array_keys($meses) as $clave)
                    <td class="{{ $der }}">{{ $celdaMes(['dias' => $todas->sum(fn ($p) => $p['meses'][$clave]['dias']), 'horas' => $todas->sum(fn ($p) => $p['meses'][$clave]['horas'])]) }}</td>
                @endforeach
            </tr>
        </tbody>
    </table>
    @if (!$pdf)</div>@endif
@endif
