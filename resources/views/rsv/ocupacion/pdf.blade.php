{{-- Rsv · Informe de ocupación en PDF (dompdf, carta vertical). Mismo orden que el tablero; las gráficas
     se dibujan con barras HTML. Con «todos los apartamentos» agrega una sección por cada apartamento activo. --}}
@php
    use App\Services\Rsv\Ocupacion\OcupacionFormato as F;
    $ing = (bool) $con_ingresos;
    $a = $actual;
    $b = $anterior;
    $t = $a['totales'];
    $antInm = collect($b['por_inmueble'])->keyBy('id');
    $colorEstado = F::coloresEstado($estados);
    $titulo = 'Informe de ocupación';
    $meses = array_column($a['por_mes'], 'etiqueta');
    // «ene. 2026» → «ene 26»: en vertical las columnas son angostas.
    $corto = fn ($m) => preg_replace('/^(\S+?)\.? (\d{2})(\d{2})$/u', '$1 $3', $m);
    $mesesCortos = array_map($corto, $meses);
    $fPct = fn ($v) => $v === null ? '—' : round($v) . '%';
    $fNum = fn ($v) => F::num($v);
    $fMil = fn ($v) => $v >= 1000000 ? '$' . number_format($v / 1000000, 1, ',', '.') . 'M' : ($v >= 1000 ? '$' . number_format($v / 1000, 0, ',', '.') . 'k' : '$' . (int) $v);

    $tarjetas = function (array $tot, array $var, ?array $lib) use ($ing) {
        $k = [
            ['% ocupación', F::pct($tot['pct']), F::num($tot['noches']) . ' de ' . F::num($tot['disponibles']) . ' noches', F::delta($var['pct_puntos'], true)],
            ['Noches vendidas', F::num($tot['noches']), F::num($tot['bloqueadas']) . ' noches bloqueadas', F::delta($var['noches'])],
            ['Estancia promedio', F::num($tot['estancia'], 1) . ' noches', F::num($tot['llegadas']) . ' llegadas', F::delta($var['estancia'])],
            ['Huéspedes', F::num($tot['huespedes']), F::num($tot['noches_huesped']) . ' noches-huésped', F::delta($var['huespedes'])],
        ];
        if ($ing) {
            $k[] = ['Ingresos confirmados', F::dinero($tot['ingreso_confirmado']), F::dinero($tot['adr']) . ' por noche vendida', F::delta($var['ingreso_confirmado'])];
            $k[] = ['Pendientes de verificación', F::dinero($tot['ingreso_pendiente']), 'Pagos aún sin aprobar', null];
        }
        if ($lib) {
            $k[] = ['Liberaron fechas', F::num($lib['reservas']), F::num($lib['noches']) . ' noches (fuera del %)', null];
        }
        return $k;
    };
    $variacion1 = function (array $x, ?array $y) {
        $rel = fn ($p, $q) => ($q ?? 0) > 0 ? round((($p ?? 0) - $q) * 100 / $q, 1) : null;
        return [
            'pct_puntos' => ($y && $x['disponibles'] && $y['disponibles']) ? round(($x['noches'] / $x['disponibles'] - $y['noches'] / $y['disponibles']) * 100, 1) : null,
            'noches' => $rel($x['noches'], $y['noches'] ?? null), 'estancia' => $rel($x['estancia'], $y['estancia'] ?? null),
            'huespedes' => $rel($x['huespedes'], $y['huespedes'] ?? null), 'ingreso_confirmado' => $rel($x['ingreso_confirmado'] ?? null, $y['ingreso_confirmado'] ?? null),
        ];
    };

    // Secciones por apartamento: con «todos» (sin filtro de apartamento) → los activos; si eligió varios → esos.
    $filtroInm = $f['inmuebles'] ?? [];
    $aptos = collect($a['por_inmueble'])->filter(fn ($r) => $filtroInm ? count($filtroInm) > 1 : $r['activo'])->values();
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>{{ $titulo }}</title>
    @include('sgrh.tablero-pdf._estilos')
    <style>
        body { font-size: 8.5px; }
        th, td { padding: 3px 4px; }
        th { white-space: nowrap; }
        .kpis { margin-bottom: 4px; }
        .kpis td { vertical-align: top; width: 25%; }
        .kpis td.vacia { background: none; border: none; }
        .kpis .d { font-size: 7.5px; margin-top: 2px; }
        .sube { color: #15803d; } .baja { color: #b91c1c; } .igual { color: #4b5168; }
        .tarjeta { border: 1px solid #d9dce6; padding: 6px 8px 4px 8px; margin-bottom: 8px; }
        .tarjeta h3 { font-size: 10px; color: #09165D; margin: 0 0 1px 0; }
        .tarjeta .ayuda { color: #4b5168; font-size: 7.5px; margin-bottom: 4px; }
        .nota { color: #4b5168; font-size: 8px; margin: 3px 0 0 0; }
        .grupo td { background: #e8ebf5 !important; font-weight: bold; }
        /* Gráficas HTML */
        table.graf { width: 100%; border-collapse: collapse; table-layout: fixed; }
        table.graf td { border: none; background: none !important; padding: 0 2px; }
        table.graf td.col { vertical-align: bottom; border-bottom: 1px solid #9ca3af; }
        table.graf td.eje { text-align: center; font-size: 7px; color: #4b5168; padding-top: 2px; }
        table.graf .seg { width: 100%; }
        table.graf .rot { font-size: 6.5px; color: #1f2433; text-align: center; white-space: nowrap; }
        table.par { width: 100%; border-collapse: collapse; }
        table.par { table-layout: fixed; }
        table.par td { border: none; padding: 0 1px; vertical-align: bottom; background: none !important; width: 50%; }
        .leyenda { font-size: 7.5px; color: #4b5168; margin-top: 3px; }
        .mu { display: inline-block; width: 8px; height: 8px; margin-right: 3px; }
        /* Calor */
        .calor td.c { text-align: center; font-weight: bold; font-size: 8px; border: 1px solid #ffffff; }
        .semanal { border-collapse: separate; border-spacing: 1px; width: auto; }
        .semanal td, .semanal th { border: none; padding: 0; background: none; }
        .semanal td.c { width: 9px; height: 12px; }
        .semanal th.m { font-size: 6.5px; color: #4b5168; font-weight: bold; text-align: left; background: none; }
        .semanal td.n { font-size: 7.5px; padding-right: 5px; white-space: nowrap; background: none !important; }
        .rampa span { display: inline-block; width: 16px; height: 7px; }
        .apto-titulo { font-size: 13px; color: #09165D; margin: 0 0 2px 0; }
    </style>
</head>
<body>
    <div class="pie">
        <table>
            <tr>
                <td style="width: 34%"><span class="sitio">app.corpentunida.org.co</span> · Corpentunida</td>
                <td style="text-align: center">{{ $titulo }} · {{ $alcanceTexto }} · generado {{ now()->format('d/m/Y h:i a') }}</td>
                <td style="width: 15%; text-align: right"><span class="pag"></span></td>
            </tr>
        </table>
    </div>
    <table class="enc">
        <tr>
            <td class="logo"><img src="{{ public_path('assets/images/logo/corpentunida-logo-pdf.png') }}" alt="Corpentunida" style="width: 160px;"></td>
            <td class="titulo"><h1>{{ $titulo }}</h1><div class="sitio">Reservas · app.corpentunida.org.co</div></td>
        </tr>
    </table>
    <div class="franja"></div>
    <div class="franja2"></div>
    <div class="sub">
        Acceso: <strong>{{ $alcanceTexto }}</strong> ·
        @foreach ($filtrosTexto as $n => $v){{ $n }}:&nbsp;<strong>{{ $v }}</strong>@if (!$loop->last) · @endif @endforeach
    </div>

    {{-- Tarjetas --}}
    @include('rsv.ocupacion._pdf_tarjetas', ['lista' => $tarjetas($t, $variacion, $a['liberadas'])])
    <p class="nota">Año anterior: {{ $texto_anterior }}. El % de ocupación suma los estados que ocupan el calendario
        ({{ collect($estados)->where('ocupa', true)->pluck('nombre')->implode(', ') }}); los que liberan fechas
        ({{ collect($estados)->where('ocupa', false)->pluck('nombre')->implode(', ') }}) se muestran aparte.
        Noche = fecha ocupada (el día de salida no cuenta).</p>

    {{-- Ocupación por mes --}}
    <div class="tarjeta" style="margin-top: 8px;">
        <h3>Ocupación por mes</h3>
        <div class="ayuda">Noches vendidas ÷ noches disponibles (sin las bloqueadas), comparado con el mismo mes del año anterior.</div>
        @include('rsv.ocupacion._pdf_barras', ['etiquetas' => $mesesCortos, 'modo' => 'agrupado', 'alto' => 110, 'max' => 100, 'fmt' => $fPct, 'series' => [
            ['nombre' => 'Periodo', 'color' => '#257de0', 'valores' => array_column($a['por_mes'], 'pct')],
            ['nombre' => 'Año anterior', 'color' => '#f47230', 'valores' => array_column($b['por_mes'], 'pct'), 'rotulo' => false],
        ]])
    </div>
    <table>
        <tr><th>Mes</th><th class="der">Noches</th><th class="der">Disp.</th><th class="der">Bloq.</th><th class="der">% ocup.</th>
            <th class="der">% año ant.</th><th class="der">Llegadas</th><th class="der">Estancia</th><th class="der">Huéspedes</th>
            @if ($ing)<th class="der">Confirmados</th><th class="der">Pendientes</th>@endif</tr>
        @foreach ($a['por_mes'] as $i => $m)
            <tr><td>{{ $m['etiqueta'] }}</td><td class="der">{{ F::num($m['noches']) }}</td><td class="der">{{ F::num($m['disponibles']) }}</td>
                <td class="der">{{ F::num($m['bloqueadas']) }}</td><td class="der"><strong>{{ F::pct($m['pct']) }}</strong></td>
                <td class="der">{{ F::pct($b['por_mes'][$i]['pct'] ?? null) }}</td><td class="der">{{ F::num($m['llegadas']) }}</td>
                <td class="der">{{ F::num($m['estancia'], 1) }}</td><td class="der">{{ F::num($m['huespedes']) }}</td>
                @if ($ing)<td class="der">{{ F::dinero($m['ingreso_confirmado']) }}</td><td class="der">{{ F::dinero($m['ingreso_pendiente']) }}</td>@endif</tr>
        @endforeach
        <tr class="grupo"><td>Total</td><td class="der">{{ F::num($t['noches']) }}</td><td class="der">{{ F::num($t['disponibles']) }}</td><td class="der">{{ F::num($t['bloqueadas']) }}</td>
            <td class="der">{{ F::pct($t['pct']) }}</td><td class="der">{{ F::pct($b['totales']['pct']) }}</td><td class="der">{{ F::num($t['llegadas']) }}</td>
            <td class="der">{{ F::num($t['estancia'], 1) }}</td><td class="der">{{ F::num($t['huespedes']) }}</td>
            @if ($ing)<td class="der">{{ F::dinero($t['ingreso_confirmado']) }}</td><td class="der">{{ F::dinero($t['ingreso_pendiente']) }}</td>@endif</tr>
    </table>

    {{-- Noches por estado e ingresos --}}
    @php
        $seriesEst = collect($estados)->filter(fn ($e) => array_sum($a['noches_estado_mes'][$e['id']] ?? []) > 0)
            ->map(fn ($e) => ['nombre' => $e['nombre'] . ($e['ocupa'] ? '' : ' (libera)'), 'color' => $colorEstado[$e['id']], 'valores' => $a['noches_estado_mes'][$e['id']]])
            ->values()->all();
    @endphp
    <div class="tarjeta" style="margin-top: 10px; page-break-inside: avoid;">
        <h3>Noches por estado</h3>
        <div class="ayuda">Cada estado por separado, por mes. Los que liberan fechas no suman al %.</div>
        @include('rsv.ocupacion._pdf_barras', ['etiquetas' => $mesesCortos, 'modo' => 'apilado', 'alto' => 100, 'fmt' => $fNum, 'series' => $seriesEst])
    </div>
    @if ($ing)
        <div class="tarjeta" style="page-break-inside: avoid;">
            <h3>Ingresos por mes</h3>
            <div class="ayuda">Pagos repartidos según las noches de la estadía en cada mes.</div>
            @include('rsv.ocupacion._pdf_barras', ['etiquetas' => $mesesCortos, 'modo' => 'apilado', 'alto' => 100, 'fmt' => $fMil, 'series' => [
                ['nombre' => 'Confirmados', 'color' => '#257de0', 'valores' => array_map(fn ($m) => round($m['ingreso_confirmado']), $a['por_mes'])],
                ['nombre' => 'Pendientes de verificación', 'color' => '#f47230', 'valores' => array_map(fn ($m) => round($m['ingreso_pendiente']), $a['por_mes'])],
            ]])
        </div>
    @endif

    {{-- Por propiedad y apartamento --}}
    <h2>Por propiedad y apartamento</h2>
    <table>
        <tr><th>Apartamento</th><th class="der">Noches</th><th class="der">Disp.</th><th class="der">% ocup.</th><th class="der">% año ant.</th>
            <th class="der">Llegadas</th><th class="der">Estancia</th><th class="der">Huéspedes</th>
            @if ($ing)<th class="der">Confirmados</th><th class="der">Pendientes</th><th class="der">Por noche</th>@endif</tr>
        @foreach ($a['por_grupo'] as $g)
            <tr class="grupo"><td>{{ $g['nombre'] }} · {{ $g['inmuebles'] }} apto(s)</td><td class="der">{{ F::num($g['noches']) }}</td><td class="der">{{ F::num($g['disponibles']) }}</td>
                <td class="der">{{ F::pct($g['pct']) }}</td><td></td><td class="der">{{ F::num($g['llegadas']) }}</td><td class="der">{{ F::num($g['estancia'], 1) }}</td>
                <td class="der">{{ F::num($g['huespedes']) }}</td>
                @if ($ing)<td class="der">{{ F::dinero($g['ingreso_confirmado']) }}</td><td class="der">{{ F::dinero($g['ingreso_pendiente']) }}</td><td class="der">{{ F::dinero($g['adr']) }}</td>@endif</tr>
            @foreach (collect($a['por_inmueble'])->where('grupo', $g['grupo']) as $r)
                <tr><td>&nbsp;&nbsp;{{ $r['nombre'] }}{{ $r['activo'] ? '' : ' (inactivo)' }}</td><td class="der">{{ F::num($r['noches']) }}</td><td class="der">{{ F::num($r['disponibles']) }}</td>
                    <td class="der"><strong>{{ F::pct($r['pct']) }}</strong></td><td class="der">{{ F::pct($antInm[$r['id']]['pct'] ?? null) }}</td>
                    <td class="der">{{ F::num($r['llegadas']) }}</td><td class="der">{{ F::num($r['estancia'], 1) }}</td><td class="der">{{ F::num($r['huespedes']) }}</td>
                    @if ($ing)<td class="der">{{ F::dinero($r['ingreso_confirmado']) }}</td><td class="der">{{ F::dinero($r['ingreso_pendiente']) }}</td><td class="der">{{ F::dinero($r['adr']) }}</td>@endif</tr>
            @endforeach
        @endforeach
    </table>

    {{-- Por estado --}}
    <h2>Por estado de la reserva</h2>
    <table style="page-break-inside: avoid;">
        <tr><th>Estado</th><th>Ocupación</th><th class="der">Reservas</th><th class="der">Noches</th><th class="der">Llegadas</th><th class="der">Huéspedes</th>
            @if ($ing)<th class="der">Confirmados</th><th class="der">Pendientes</th>@endif</tr>
        @foreach ($a['por_estado'] as $e)
            <tr><td><span class="mu" style="background: {{ $colorEstado[$e['id']] }};"></span>{{ $e['nombre'] }}</td><td>{{ $e['ocupa'] ? 'Ocupa' : 'Libera fechas' }}</td>
                <td class="der">{{ F::num($e['reservas']) }}</td><td class="der">{{ F::num($e['noches']) }}</td>
                <td class="der">{{ F::num($e['llegadas']) }}</td><td class="der">{{ F::num($e['huespedes']) }}</td>
                @if ($ing)<td class="der">{{ F::dinero($e['ingreso_confirmado']) }}</td><td class="der">{{ F::dinero($e['ingreso_pendiente']) }}</td>@endif</tr>
        @endforeach
    </table>

    {{-- Calendarios --}}
    <div style="page-break-inside: avoid;">
        <h2>Calendario de ocupación por mes</h2>
        @foreach (array_chunk($a['meses'], 12) as $bloque)
            <table class="calor" style="margin-bottom: 4px;">
                <tr><th>Apartamento</th>@foreach ($bloque as $m)<th style="text-align: center; padding: 3px 1px;">{{ $corto($m['etiqueta']) }}</th>@endforeach</tr>
                @foreach ($a['por_inmueble'] as $r)
                    <tr><td>{{ $r['nombre'] }}</td>
                        @foreach ($bloque as $m)
                            @php $v = $a['matriz_mensual'][$r['id']][$m['clave']] ?? null; [$bg, $fg] = F::calor($v); @endphp
                            <td class="c" style="background: {{ $bg }}; color: {{ $fg }};">{{ $v === null ? '—' : round($v) . '%' }}</td>
                        @endforeach
                    </tr>
                @endforeach
            </table>
        @endforeach
        <div class="leyenda rampa">Más oscuro = más ocupado · 0 % @foreach (F::RAMPA as $c)<span style="background: {{ $c }};"></span>@endforeach 100 %</div>
    </div>

    @if ($a['semanal'])
        <div style="page-break-inside: avoid;">
            <h2>Calendario de ocupación por semana</h2>
            <table class="semanal">
                <tr><th></th>
                    @foreach ($a['semanal']['semanas'] as $i => $s)
                        <th class="m">{{ ($i === 0 || $a['semanal']['semanas'][$i - 1]['mes'] !== $s['mes']) ? $s['mes'] : '' }}</th>
                    @endforeach
                </tr>
                @foreach ($a['por_inmueble'] as $r)
                    <tr><td class="n">{{ $r['nombre'] }}</td>
                        @foreach ($a['semanal']['celdas'][$r['id']] ?? [] as $c)
                            <td class="c" style="background: {{ F::calor($c['pct'])[0] }};"></td>
                        @endforeach
                    </tr>
                @endforeach
            </table>
            <div class="leyenda rampa">Cada cuadro es una semana (lunes a domingo) · 0 % @foreach (F::RAMPA as $c)<span style="background: {{ $c }};"></span>@endforeach 100 %</div>
        </div>
    @endif

    {{-- Una sección por apartamento --}}
    @foreach ($aptos as $r)
        @php
            $filas = $a['por_inmueble_mes'][$r['id']] ?? [];
            $filasAnt = $b['por_inmueble_mes'][$r['id']] ?? [];
            $antR = $antInm[$r['id']] ?? null;
        @endphp
        <div class="salto"></div>
        <div class="apto-titulo"><strong>{{ $r['nombre'] }}</strong> · {{ $r['grupo_nombre'] }}{{ $r['activo'] ? '' : ' (inactivo)' }}</div>
        <div class="sub">Apartamento · {{ $texto }} · año anterior {{ $texto_anterior }}</div>
        @include('rsv.ocupacion._pdf_tarjetas', ['lista' => $tarjetas($r, $variacion1($r, $antR), null)])

        <div class="tarjeta" style="margin-top: 8px;">
            <h3>Ocupación por mes</h3>
            <div class="ayuda">Comparado con el mismo mes del año anterior.</div>
            @include('rsv.ocupacion._pdf_barras', ['etiquetas' => $mesesCortos, 'modo' => 'agrupado', 'alto' => 100, 'max' => 100, 'fmt' => $fPct, 'series' => [
                ['nombre' => 'Periodo', 'color' => '#257de0', 'valores' => array_column($filas, 'pct')],
                ['nombre' => 'Año anterior', 'color' => '#f47230', 'valores' => array_column($filasAnt, 'pct'), 'rotulo' => false],
            ]])
        </div>

        <table>
            <tr><th>Mes</th><th class="der">Noches</th><th class="der">Disp.</th><th class="der">Bloq.</th><th class="der">% ocup.</th>
                <th class="der">% año ant.</th><th class="der">Llegadas</th><th class="der">Estancia</th><th class="der">Huéspedes</th>
                @if ($ing)<th class="der">Confirmados</th><th class="der">Pendientes</th>@endif</tr>
            @foreach ($filas as $i => $m)
                <tr><td>{{ $m['etiqueta'] }}</td><td class="der">{{ F::num($m['noches']) }}</td><td class="der">{{ F::num($m['disponibles']) }}</td>
                    <td class="der">{{ F::num($m['bloqueadas']) }}</td><td class="der"><strong>{{ F::pct($m['pct']) }}</strong></td>
                    <td class="der">{{ F::pct($filasAnt[$i]['pct'] ?? null) }}</td><td class="der">{{ F::num($m['llegadas']) }}</td>
                    <td class="der">{{ F::num($m['estancia'], 1) }}</td><td class="der">{{ F::num($m['huespedes']) }}</td>
                    @if ($ing)<td class="der">{{ F::dinero($m['ingreso_confirmado']) }}</td><td class="der">{{ F::dinero($m['ingreso_pendiente']) }}</td>@endif</tr>
            @endforeach
            <tr class="grupo"><td>Total</td><td class="der">{{ F::num($r['noches']) }}</td><td class="der">{{ F::num($r['disponibles']) }}</td><td class="der">{{ F::num($r['bloqueadas']) }}</td>
                <td class="der">{{ F::pct($r['pct']) }}</td><td class="der">{{ F::pct($antR['pct'] ?? null) }}</td><td class="der">{{ F::num($r['llegadas']) }}</td>
                <td class="der">{{ F::num($r['estancia'], 1) }}</td><td class="der">{{ F::num($r['huespedes']) }}</td>
                @if ($ing)<td class="der">{{ F::dinero($r['ingreso_confirmado']) }}</td><td class="der">{{ F::dinero($r['ingreso_pendiente']) }}</td>@endif</tr>
        </table>

        @if ($a['semanal'] && isset($a['semanal']['celdas'][$r['id']]))
            <div style="margin-top: 6px;">
                <table class="semanal">
                    <tr><th></th>
                        @foreach ($a['semanal']['semanas'] as $i => $s)
                            <th class="m">{{ ($i === 0 || $a['semanal']['semanas'][$i - 1]['mes'] !== $s['mes']) ? $s['mes'] : '' }}</th>
                        @endforeach
                    </tr>
                    <tr><td class="n">Por semana</td>
                        @foreach ($a['semanal']['celdas'][$r['id']] as $c)
                            <td class="c" style="background: {{ F::calor($c['pct'])[0] }};"></td>
                        @endforeach
                    </tr>
                </table>
            </div>
        @endif
    @endforeach
</body>
</html>
