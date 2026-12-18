{{-- Rsv · Informe de ocupación (admin: todo con ingresos · hospedador: sus inmuebles, sin ingresos) --}}
@php
    use App\Services\Rsv\Ocupacion\OcupacionFormato as F;
    $ing = (bool) $con_ingresos;
    $a = $actual;
    $b = $anterior;
    $t = $a['totales'];
    $colorEstado = F::coloresEstado($estados);
    $hoy = \Carbon\CarbonImmutable::today();
    $rapidos = [
        'Este mes' => [$hoy->startOfMonth(), $hoy->endOfMonth()],
        'Últimos 12 meses' => [$hoy->startOfMonth()->subMonthsNoOverflow(11), $hoy->endOfMonth()],
        'Este año' => [$hoy->startOfYear(), $hoy->endOfYear()],
        'Año anterior' => [$hoy->subYear()->startOfYear(), $hoy->subYear()->endOfYear()],
        'Próximos 3 meses' => [$hoy, $hoy->addMonthsNoOverflow(3)->endOfMonth()],
    ];
    $tarjetas = [
        ['% ocupación', F::pct($t['pct']), F::num($t['noches']) . ' de ' . F::num($t['disponibles']) . ' noches disponibles', F::delta($variacion['pct_puntos'], true)],
        ['Noches vendidas', F::num($t['noches']), F::num($t['bloqueadas']) . ' noches bloqueadas', F::delta($variacion['noches'])],
        ['Estancia promedio', F::num($t['estancia'], 1) . ' noches', F::num($t['llegadas']) . ' llegadas en el periodo', F::delta($variacion['estancia'])],
        ['Huéspedes', F::num($t['huespedes']), F::num($t['noches_huesped']) . ' noches-huésped', F::delta($variacion['huespedes'])],
    ];
    if ($ing) {
        $tarjetas[] = ['Ingresos confirmados', F::dinero($t['ingreso_confirmado']), F::dinero($t['adr']) . ' por noche vendida', F::delta($variacion['ingreso_confirmado'])];
        $tarjetas[] = ['Pendientes de verificación', F::dinero($t['ingreso_pendiente']), 'Pagos aún sin aprobar', null];
    }
    $tarjetas[] = ['Liberaron fechas', F::num($a['liberadas']['reservas']), F::num($a['liberadas']['noches']) . ' noches (fuera del %)', null];
    $antInm = collect($b['por_inmueble'])->keyBy('id');
@endphp
<x-base-layout>
    @section('titlepage', 'Informe de ocupación - RSV')
    @push('style')
        <style>
            .ocup .kpi { border-left: 4px solid #e5e7eb; }
            .ocup .kpi .valor { font-size: 1.6rem; font-weight: 700; line-height: 1.1; color: #191919; }
            .ocup .kpi .rotulo { font-size: .72rem; text-transform: uppercase; color: #666; letter-spacing: .02em; }
            .ocup .kpi .nota { font-size: .75rem; color: #666; }
            .ocup .muestra { display: inline-block; width: 10px; height: 10px; border-radius: 2px; margin-right: 4px; vertical-align: middle; }
            .ocup .grafica { position: relative; }
            .ocup .calor td.c { text-align: center; font-size: .75rem; font-weight: 600; min-width: 54px; border: 2px solid #fff; }
            .ocup .semanal { border-collapse: separate; border-spacing: 2px; }
            .ocup .semanal td.c { width: 14px; height: 18px; padding: 0; border-radius: 3px; cursor: default; }
            .ocup .semanal th.m { font-size: .65rem; font-weight: 600; color: #666; text-align: left; padding: 0 0 2px 0; white-space: nowrap; }
            .ocup .semanal td.n { font-size: .75rem; white-space: nowrap; padding-right: 8px; }
            .ocup .leyenda span { display: inline-block; width: 22px; height: 10px; }
            .ocup .filtros select[multiple] { min-height: 70px; font-size: .8rem; }
        </style>
    @endpush

    <div class="ocup">
        <div class="row mb-3 align-items-end">
            <div class="col-md-7">
                <h2 class="fw-bold text-dark mb-1">Informe de ocupación</h2>
                <p class="text-muted mb-0">Acceso: {{ $alcance['texto'] }} · {{ $texto }} · datos de {{ $generado }}</p>
            </div>
            <div class="col-md-5 d-flex flex-wrap gap-2 justify-content-md-end align-items-end mt-2 mt-md-0">
                @if (\App\Services\Rsv\RsvAcceso::puede(\App\Services\Rsv\RsvAcceso::PANEL))
                    <a href="{{ route('rsv.admin.dashboard') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left"></i> Panel RSV</a>
                @elseif (\App\Services\Rsv\RsvAcceso::puede(\App\Services\Rsv\RsvAcceso::HOSPEDAJE_OPERAR, \App\Services\Rsv\RsvAcceso::HOSPEDAJE_AUTORIZAR))
                    <a href="{{ route('rsv.hospedaje.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left"></i> Portal Hospedador</a>
                @endif
                <a href="{{ route('rsv.ocupacion.pdf', $consulta) }}" data-no-loading download class="btn btn-outline-danger btn-sm"><i class="bi bi-file-earmark-pdf"></i> PDF</a>
                <a href="{{ route('rsv.ocupacion.excel', $consulta) }}" data-no-loading download class="btn btn-outline-success btn-sm"><i class="bi bi-file-earmark-excel"></i> Excel</a>
                <a href="{{ route('rsv.ocupacion.index', $consulta + ['refrescar' => 1]) }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-clockwise"></i> Actualizar</a>
            </div>
        </div>

        {{-- Filtros --}}
        <form method="GET" action="{{ route('rsv.ocupacion.index') }}" class="card mb-3 filtros">
            <div class="card-body row g-2 align-items-end">
                <div class="col-6 col-md-3 col-xl-2">
                    <label class="form-label small text-uppercase fw-bold" for="oc-desde">Desde</label>
                    <input type="date" id="oc-desde" name="desde" class="form-control" value="{{ $f['desde'] }}">
                </div>
                <div class="col-6 col-md-3 col-xl-2">
                    <label class="form-label small text-uppercase fw-bold" for="oc-hasta">Hasta</label>
                    <input type="date" id="oc-hasta" name="hasta" class="form-control" value="{{ $f['hasta'] }}">
                </div>
                <div class="col-12 col-md-6 col-xl-2">
                    <label class="form-label small text-uppercase fw-bold" for="oc-prop">Propiedad</label>
                    <select id="oc-prop" name="propiedades[]" class="form-select" multiple title="Ctrl/Cmd + clic para elegir varias">
                        @foreach ($opciones['grupos'] as $clave => $nombre)
                            <option value="{{ $clave }}" @selected(in_array($clave, $f['propiedades'], true))>{{ $nombre }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-6 col-xl-2">
                    <label class="form-label small text-uppercase fw-bold" for="oc-inm">Apartamento</label>
                    <select id="oc-inm" name="inmuebles[]" class="form-select" multiple title="Ctrl/Cmd + clic para elegir varios">
                        @foreach ($opciones['inmuebles'] as $i)
                            <option value="{{ $i['id'] }}" @selected(in_array($i['id'], $f['inmuebles'], true))>{{ $i['nombre'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-6 col-xl-2">
                    <label class="form-label small text-uppercase fw-bold" for="oc-est">Estado de la reserva</label>
                    <select id="oc-est" name="estados[]" class="form-select" multiple title="Ctrl/Cmd + clic para elegir varios">
                        @foreach ($opciones['estados'] as $e)
                            <option value="{{ $e->id }}" @selected(in_array((int) $e->id, $f['estados'], true))>{{ $e->name }}{{ $e->libera_fechas ? ' (libera fechas)' : '' }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-6 col-xl-2">
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" name="inactivos" value="1" id="oc-inact" @checked($f['inactivos'])>
                        <label class="form-check-label small" for="oc-inact">Incluir apartamentos inactivos</label>
                    </div>
                    <div class="d-flex gap-2">
                        <button class="btn btn-primary flex-grow-1"><i class="bi bi-funnel"></i> Filtrar</button>
                        <a href="{{ route('rsv.ocupacion.index') }}" class="btn btn-outline-secondary" title="Quitar filtros"><i class="bi bi-x-lg"></i></a>
                    </div>
                </div>
                <div class="col-12 small">
                    <span class="text-muted me-1">Rápido:</span>
                    @foreach ($rapidos as $txt => [$d, $h])
                        <a class="me-2" href="{{ route('rsv.ocupacion.index', array_merge($consulta, ['desde' => $d->toDateString(), 'hasta' => $h->toDateString()])) }}">{{ $txt }}</a>
                    @endforeach
                    <span class="text-muted ms-2">· Sin elegir nada = todos. Las noches se cuentan solo dentro del rango.</span>
                </div>
            </div>
        </form>

        @if (empty($inmuebles))
            <div class="alert alert-warning">No hay apartamentos para mostrar con estos filtros{{ $alcance['global'] ? '' : ' (o no tienes inmuebles asignados)' }}.</div>
        @endif

        {{-- Tarjetas --}}
        <div class="row g-3 mb-3">
            @foreach ($tarjetas as [$rotulo, $valor, $nota, $dl])
                <div class="col-6 col-md-4 col-xl">
                    <div class="card kpi h-100">
                        <div class="card-body py-3">
                            <div class="rotulo">{{ $rotulo }}</div>
                            <div class="valor">{{ $valor }}</div>
                            <div class="nota">{{ $nota }}</div>
                            @if ($dl)<div class="nota {{ $dl[1] }}">{{ $dl[0] }}</div>@endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
        <p class="small text-muted mb-3">
            Año anterior: {{ $texto_anterior }}. El % de ocupación suma los estados que ocupan el calendario
            ({{ collect($estados)->where('ocupa', true)->pluck('nombre')->implode(', ') }}); los que liberan fechas
            ({{ collect($estados)->where('ocupa', false)->pluck('nombre')->implode(', ') }}) se muestran aparte.
            Se configura en Reservas → Estados.
        </p>

        {{-- Ocupación por mes vs año anterior --}}
        <div class="card mb-3">
            <div class="card-body">
                <h5 class="fw-bold mb-1">Ocupación por mes</h5>
                <p class="small text-muted mb-2">Noches vendidas ÷ noches disponibles (sin las bloqueadas), comparado con el mismo mes del año anterior.</p>
                <div class="grafica" style="height: 280px;"><canvas id="gOcupMes" role="img" aria-label="Porcentaje de ocupación por mes y año anterior"></canvas></div>
                <details class="mt-2">
                    <summary class="small text-muted">Ver tabla</summary>
                    <div class="table-responsive mt-2">
                        <table class="table table-sm small mb-0">
                            <thead><tr><th>Mes</th><th class="text-end">Noches vendidas</th><th class="text-end">Disponibles</th><th class="text-end">Bloqueadas</th>
                                <th class="text-end">% ocupación</th><th class="text-end">% año anterior</th><th class="text-end">Llegadas</th><th class="text-end">Estancia prom.</th><th class="text-end">Huéspedes</th></tr></thead>
                            <tbody>
                                @foreach ($a['por_mes'] as $i => $m)
                                    <tr><td>{{ $m['etiqueta'] }}</td><td class="text-end">{{ F::num($m['noches']) }}</td><td class="text-end">{{ F::num($m['disponibles']) }}</td>
                                        <td class="text-end">{{ F::num($m['bloqueadas']) }}</td><td class="text-end fw-bold">{{ F::pct($m['pct']) }}</td>
                                        <td class="text-end">{{ F::pct($b['por_mes'][$i]['pct'] ?? null) }}</td><td class="text-end">{{ F::num($m['llegadas']) }}</td>
                                        <td class="text-end">{{ F::num($m['estancia'], 1) }}</td><td class="text-end">{{ F::num($m['huespedes']) }}</td></tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </details>
            </div>
        </div>

        {{-- Ocupación por mes de cada apartamento --}}
        @if (!empty($a['por_inmueble']))
            <div class="card mb-3">
                <div class="card-body">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-1">
                        <h5 class="fw-bold mb-0">Ocupación por mes y apartamento</h5>
                        @if (count($a['por_inmueble']) > 1)
                            <select class="form-select form-select-sm w-auto" id="oc-apto-mes" aria-label="Apartamento">
                                @foreach ($a['por_inmueble'] as $r)
                                    <option value="{{ $r['id'] }}">{{ $r['nombre'] }}</option>
                                @endforeach
                            </select>
                        @endif
                    </div>
                    <p class="small text-muted mb-2">Las mismas cifras de «Ocupación por mes», solo de un apartamento.</p>
                    @foreach ($a['por_inmueble'] as $k => $r)
                        <div class="table-responsive oc-apto-tabla" data-apto="{{ $r['id'] }}" @if ($k > 0) hidden @endif>
                            <table class="table table-sm small mb-0">
                                <thead class="table-light"><tr><th>Mes</th><th class="text-end">Noches vendidas</th><th class="text-end">Disponibles</th><th class="text-end">Bloqueadas</th>
                                    <th class="text-end">% ocupación</th><th class="text-end">% año anterior</th><th class="text-end">Llegadas</th><th class="text-end">Estancia prom.</th><th class="text-end">Huéspedes</th>
                                    @if ($ing)<th class="text-end">Confirmados</th><th class="text-end">Pendientes</th>@endif</tr></thead>
                                <tbody>
                                    @foreach ($a['por_inmueble_mes'][$r['id']] ?? [] as $i => $m)
                                        <tr><td>{{ $m['etiqueta'] }}</td><td class="text-end">{{ F::num($m['noches']) }}</td><td class="text-end">{{ F::num($m['disponibles']) }}</td>
                                            <td class="text-end">{{ F::num($m['bloqueadas']) }}</td><td class="text-end fw-bold">{{ F::pct($m['pct']) }}</td>
                                            <td class="text-end text-muted">{{ F::pct($b['por_inmueble_mes'][$r['id']][$i]['pct'] ?? null) }}</td><td class="text-end">{{ F::num($m['llegadas']) }}</td>
                                            <td class="text-end">{{ F::num($m['estancia'], 1) }}</td><td class="text-end">{{ F::num($m['huespedes']) }}</td>
                                            @if ($ing)<td class="text-end">{{ F::dinero($m['ingreso_confirmado']) }}</td><td class="text-end">{{ F::dinero($m['ingreso_pendiente']) }}</td>@endif</tr>
                                    @endforeach
                                    <tr class="table-light fw-bold"><td>Total</td><td class="text-end">{{ F::num($r['noches']) }}</td><td class="text-end">{{ F::num($r['disponibles']) }}</td>
                                        <td class="text-end">{{ F::num($r['bloqueadas']) }}</td><td class="text-end">{{ F::pct($r['pct']) }}</td><td class="text-end">{{ F::pct($antInm[$r['id']]['pct'] ?? null) }}</td>
                                        <td class="text-end">{{ F::num($r['llegadas']) }}</td><td class="text-end">{{ F::num($r['estancia'], 1) }}</td><td class="text-end">{{ F::num($r['huespedes']) }}</td>
                                        @if ($ing)<td class="text-end">{{ F::dinero($r['ingreso_confirmado']) }}</td><td class="text-end">{{ F::dinero($r['ingreso_pendiente']) }}</td>@endif</tr>
                                </tbody>
                            </table>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <div class="row g-3 mb-3">
            <div class="{{ $ing ? 'col-lg-6' : 'col-12' }}">
                <div class="card h-100">
                    <div class="card-body">
                        <h5 class="fw-bold mb-1">Noches por estado</h5>
                        <p class="small text-muted mb-2">Cada estado por separado, por mes. Los que liberan fechas no suman al %.</p>
                        <div class="grafica" style="height: 260px;"><canvas id="gEstados" role="img" aria-label="Noches por estado de la reserva y mes"></canvas></div>
                    </div>
                </div>
            </div>
            @if ($ing)
                <div class="col-lg-6">
                    <div class="card h-100">
                        <div class="card-body">
                            <h5 class="fw-bold mb-1">Ingresos por mes</h5>
                            <p class="small text-muted mb-2">Pagos repartidos según las noches de la estadía en cada mes.</p>
                            <div class="grafica" style="height: 260px;"><canvas id="gIngresos" role="img" aria-label="Ingresos confirmados y pendientes por mes"></canvas></div>
                        </div>
                    </div>
                </div>
            @endif
        </div>

        {{-- Por propiedad y apartamento --}}
        <div class="card mb-3">
            <div class="card-body">
                <h5 class="fw-bold mb-1">Por propiedad y apartamento</h5>
                <p class="small text-muted mb-2">Un apartamento sin propiedad asignada se agrupa por su ciudad (se asigna en Propiedades → editar inmueble).</p>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead class="table-light"><tr>
                            <th>Apartamento</th><th class="text-end">Noches vendidas</th><th class="text-end">Disponibles</th><th class="text-end">% ocupación</th>
                            <th class="text-end">% año ant.</th><th class="text-end">Llegadas</th><th class="text-end">Estancia prom.</th><th class="text-end">Huéspedes</th>
                            @if ($ing)<th class="text-end">Confirmados</th><th class="text-end">Pendientes</th><th class="text-end">Por noche</th>@endif
                        </tr></thead>
                        <tbody>
                            @forelse ($a['por_grupo'] as $g)
                                <tr class="table-light fw-bold">
                                    <td><i class="bi bi-buildings me-1"></i>{{ $g['nombre'] }} <span class="small text-muted fw-normal">· {{ $g['inmuebles'] }} apto(s)</span></td>
                                    <td class="text-end">{{ F::num($g['noches']) }}</td><td class="text-end">{{ F::num($g['disponibles']) }}</td><td class="text-end">{{ F::pct($g['pct']) }}</td>
                                    <td></td><td class="text-end">{{ F::num($g['llegadas']) }}</td><td class="text-end">{{ F::num($g['estancia'], 1) }}</td><td class="text-end">{{ F::num($g['huespedes']) }}</td>
                                    @if ($ing)<td class="text-end">{{ F::dinero($g['ingreso_confirmado']) }}</td><td class="text-end">{{ F::dinero($g['ingreso_pendiente']) }}</td><td class="text-end">{{ F::dinero($g['adr']) }}</td>@endif
                                </tr>
                                @foreach (collect($a['por_inmueble'])->where('grupo', $g['grupo']) as $r)
                                    <tr>
                                        <td class="ps-4">{{ $r['nombre'] }} @unless ($r['activo'])<span class="badge bg-light text-muted border">inactivo</span>@endunless</td>
                                        <td class="text-end">{{ F::num($r['noches']) }}</td><td class="text-end">{{ F::num($r['disponibles']) }}</td>
                                        <td class="text-end fw-bold">{{ F::pct($r['pct']) }}</td><td class="text-end text-muted">{{ F::pct($antInm[$r['id']]['pct'] ?? null) }}</td>
                                        <td class="text-end">{{ F::num($r['llegadas']) }}</td><td class="text-end">{{ F::num($r['estancia'], 1) }}</td><td class="text-end">{{ F::num($r['huespedes']) }}</td>
                                        @if ($ing)<td class="text-end">{{ F::dinero($r['ingreso_confirmado']) }}</td><td class="text-end">{{ F::dinero($r['ingreso_pendiente']) }}</td><td class="text-end">{{ F::dinero($r['adr']) }}</td>@endif
                                    </tr>
                                @endforeach
                            @empty
                                <tr><td colspan="11" class="text-center text-muted py-3">Sin datos.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- Por estado --}}
        <div class="card mb-3">
            <div class="card-body">
                <h5 class="fw-bold mb-1">Por estado de la reserva</h5>
                <p class="small text-muted mb-2">Reservas con noches dentro del periodo. Las que liberan fechas no cuentan en la ocupación.</p>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead class="table-light"><tr><th>Estado</th><th>Ocupación</th><th class="text-end">Reservas</th><th class="text-end">Noches en el periodo</th>
                            <th class="text-end">Llegadas</th><th class="text-end">Huéspedes</th>@if ($ing)<th class="text-end">Pagos confirmados</th><th class="text-end">Pagos pendientes</th>@endif</tr></thead>
                        <tbody>
                            @foreach ($a['por_estado'] as $e)
                                <tr>
                                    <td><span class="muestra" style="background: {{ $colorEstado[$e['id']] }}"></span>{{ $e['nombre'] }}</td>
                                    <td>@if ($e['ocupa'])<span class="badge bg-primary-subtle text-primary">Ocupa</span>@else<span class="badge bg-light text-muted border">Libera fechas</span>@endif</td>
                                    <td class="text-end">{{ F::num($e['reservas']) }}</td><td class="text-end">{{ F::num($e['noches']) }}</td>
                                    <td class="text-end">{{ F::num($e['llegadas']) }}</td><td class="text-end">{{ F::num($e['huespedes']) }}</td>
                                    @if ($ing)<td class="text-end">{{ F::dinero($e['ingreso_confirmado']) }}</td><td class="text-end">{{ F::dinero($e['ingreso_pendiente']) }}</td>@endif
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- Calendario de calor mensual --}}
        <div class="card mb-3">
            <div class="card-body">
                <h5 class="fw-bold mb-1">Calendario de ocupación por mes</h5>
                <p class="small text-muted mb-2">Más oscuro = más ocupado. Sirve para ver temporadas altas y bajas.</p>
                <div class="table-responsive">
                    <table class="table table-sm calor mb-1">
                        <thead><tr><th>Apartamento</th>@foreach ($a['meses'] as $m)<th class="text-center small">{{ $m['etiqueta'] }}</th>@endforeach</tr></thead>
                        <tbody>
                            @foreach ($a['por_inmueble'] as $r)
                                <tr><td class="small text-nowrap">{{ $r['nombre'] }}</td>
                                    @foreach ($a['meses'] as $m)
                                        @php $v = $a['matriz_mensual'][$r['id']][$m['clave']] ?? null; [$bg, $fg] = F::calor($v); @endphp
                                        <td class="c" style="background: {{ $bg }}; color: {{ $fg }}" title="{{ $r['nombre'] }} · {{ $m['etiqueta'] }}: {{ F::pct($v) }}">{{ $v === null ? '—' : round($v) . '%' }}</td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="leyenda small text-muted">0 % @foreach (F::RAMPA as $c)<span style="background: {{ $c }}"></span>@endforeach 100 %</div>
            </div>
        </div>

        {{-- Calendario de calor semanal --}}
        @if ($a['semanal'])
            <div class="card mb-3">
                <div class="card-body">
                    <h5 class="fw-bold mb-1">Calendario de ocupación por semana</h5>
                    <p class="small text-muted mb-2">Cada cuadro es una semana (lunes a domingo). Pasa el cursor para ver el detalle.</p>
                    <div class="table-responsive">
                        <table class="semanal mb-1">
                            <thead><tr><th></th>
                                @foreach ($a['semanal']['semanas'] as $i => $s)
                                    <th class="m">{{ ($i === 0 || $a['semanal']['semanas'][$i - 1]['mes'] !== $s['mes']) ? $s['mes'] : '' }}</th>
                                @endforeach
                            </tr></thead>
                            <tbody>
                                @foreach ($a['por_inmueble'] as $r)
                                    <tr><td class="n">{{ $r['nombre'] }}</td>
                                        @foreach ($a['semanal']['celdas'][$r['id']] ?? [] as $i => $c)
                                            @php [$bg] = F::calor($c['pct']); $s = $a['semanal']['semanas'][$i]; @endphp
                                            <td class="c" style="background: {{ $bg }}"
                                                title="{{ $r['nombre'] }} · {{ $s['texto'] }}: {{ $c['noches'] }} de {{ $c['disponibles'] }} noches ({{ $c['pct'] === null ? '—' : $c['pct'] . ' %' }}){{ $c['bloqueadas'] ? ' · ' . $c['bloqueadas'] . ' bloqueadas' : '' }}"></td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="leyenda small text-muted">0 % @foreach (F::RAMPA as $c)<span style="background: {{ $c }}"></span>@endforeach 100 %</div>
                </div>
            </div>
        @endif
    </div>

    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                // Selector de apartamento de «Ocupación por mes y apartamento»
                const selApto = document.getElementById('oc-apto-mes');
                if (selApto) {
                    selApto.addEventListener('change', () => document.querySelectorAll('.oc-apto-tabla')
                        .forEach(t => { t.hidden = t.dataset.apto !== selApto.value; }));
                }
                if (typeof Chart === 'undefined') { return; }
                const rejilla = '#eeeeee';
                Chart.defaults.font.family = getComputedStyle(document.body).fontFamily;
                Chart.defaults.color = '#666666';
                const comunes = {
                    responsive: true, maintainAspectRatio: false,
                    interaction: { mode: 'index', intersect: false },
                    plugins: { legend: { position: 'top', align: 'start', labels: { boxWidth: 10, boxHeight: 10, useBorderRadius: true, borderRadius: 2 } } },
                };
                const barra = { borderRadius: 4, borderSkipped: 'start', borderColor: '#ffffff', borderWidth: 1, maxBarThickness: 26 };
                const meses = @json(array_column($a['por_mes'], 'etiqueta'));
                const fmtPct = v => v === null ? '—' : v.toLocaleString('es-CO', { maximumFractionDigits: 1 }) + ' %';
                const fmtMon = v => '$' + Math.round(v).toLocaleString('es-CO');

                new Chart(document.getElementById('gOcupMes'), {
                    type: 'bar',
                    data: { labels: meses, datasets: [
                        { label: 'Periodo', data: @json(array_column($a['por_mes'], 'pct')), backgroundColor: '#257de0', ...barra, order: 2 },
                        { type: 'line', label: 'Año anterior', data: @json(array_column($b['por_mes'], 'pct')), borderColor: '#f47230', backgroundColor: '#f47230',
                          borderWidth: 2, pointRadius: 4, pointHoverRadius: 6, pointBorderColor: '#ffffff', pointBorderWidth: 2, tension: 0, order: 1 },
                    ] },
                    options: { ...comunes,
                        plugins: { ...comunes.plugins,
                                   legend: { ...comunes.plugins.legend, labels: { ...comunes.plugins.legend.labels, sort: (x, y) => x.datasetIndex - y.datasetIndex } },
                                   tooltip: { callbacks: { label: c => c.dataset.label + ': ' + fmtPct(c.parsed.y) } } },
                        scales: { x: { grid: { display: false } },
                                  y: { beginAtZero: true, suggestedMax: 100, ticks: { callback: v => v + ' %' }, grid: { color: rejilla }, border: { display: false } } } },
                });

                const estados = @json($estados);
                const colores = @json($colorEstado);
                const nochesEst = @json($a['noches_estado_mes']);
                new Chart(document.getElementById('gEstados'), {
                    type: 'bar',
                    data: { labels: meses, datasets: estados.filter(e => (nochesEst[e.id] || []).some(v => v > 0)).map(e => ({
                        label: e.nombre + (e.ocupa ? '' : ' (libera)'), data: nochesEst[e.id], backgroundColor: colores[e.id], stack: e.ocupa ? 'ocupa' : 'libera', ...barra })) },
                    options: { ...comunes, scales: {
                        x: { stacked: true, grid: { display: false } },
                        y: { stacked: true, beginAtZero: true, ticks: { precision: 0 }, grid: { color: rejilla }, border: { display: false },
                             title: { display: true, text: 'Noches' } } } },
                });

                @if ($ing)
                    new Chart(document.getElementById('gIngresos'), {
                        type: 'bar',
                        data: { labels: meses, datasets: [
                            { label: 'Confirmados', data: @json(array_map(fn ($m) => round($m['ingreso_confirmado']), $a['por_mes'])), backgroundColor: '#257de0', ...barra },
                            { label: 'Pendientes de verificación', data: @json(array_map(fn ($m) => round($m['ingreso_pendiente']), $a['por_mes'])), backgroundColor: '#f47230', ...barra },
                        ] },
                        options: { ...comunes,
                            plugins: { ...comunes.plugins, tooltip: { callbacks: { label: c => c.dataset.label + ': ' + fmtMon(c.parsed.y) } } },
                            scales: { x: { stacked: true, grid: { display: false } },
                                      y: { stacked: true, beginAtZero: true, ticks: { callback: v => fmtMon(v) }, grid: { color: rejilla }, border: { display: false } } } },
                    });
                @endif
            });
        </script>
    @endpush
</x-base-layout>
