@php
    $k = $resumen['kpis'];
    $num = fn ($v) => rtrim(rtrim(number_format((float) $v, 2, ',', '.'), '0'), ',');
    // Paleta categórica validada (guía dataviz); mismos colores por estado que el tablero de permisos.
    $colores = ['pendiente' => '#257de0', 'aprobada' => '#00b894', 'rechazada' => '#f2a600', 'cancelada' => '#ee7fac'];
    $estados = \App\Services\Sgrh\VacacionTableroService::ESTADOS;
    $tiposVac = \App\Services\Sgrh\VacacionTableroService::TIPOS;
    $tarjetas = [
        ['Solicitudes del periodo', $k['total'], 'Por fecha de inicio', null],
        ['Pendientes', $k['pendientes'], 'Hoy, sin importar fechas', $colores['pendiente']],
        ['Aprobadas', $k['aprobadas'], $k['adelantadas'] . ' adelantada(s)', $colores['aprobada']],
        ['Rechazadas', $k['rechazadas'], $k['canceladas'] . ' canceladas', $colores['rechazada']],
        ['Días aprobados', $num($k['dias']), $num($k['dias_colectivas']) . ' de colectivas', null],
        ['Personas', $k['personas'], 'Con vacaciones aprobadas', null],
    ];
@endphp
<x-base-layout>
    @push('style')
        <style>
            .tablero-vac .kpi { border-left: 4px solid #e5e7eb; }
            .tablero-vac .kpi .valor { font-size: 1.75rem; font-weight: 700; line-height: 1.1; color: #191919; }
            .tablero-vac .kpi .rotulo { font-size: .75rem; text-transform: uppercase; color: #666; letter-spacing: .02em; }
            .tablero-vac .kpi .nota { font-size: .75rem; color: #666; }
            .tablero-vac .muestra { display: inline-block; width: 10px; height: 10px; border-radius: 2px; margin-right: 4px; vertical-align: middle; }
            .tablero-vac .grafica { position: relative; }
        </style>
    @endpush

    <div class="tablero-vac">
        <div class="row mb-3 align-items-end">
            <div class="col-md-7">
                <h2 class="fw-bold text-dark mb-1">Tablero de vacaciones</h2>
                <p class="text-muted mb-0">{{ $alcanceTexto }} · datos de {{ $resumen['generado'] }}</p>
            </div>
            <div class="col-md-5 d-flex flex-wrap gap-2 justify-content-md-end align-items-end mt-2 mt-md-0">
                <a href="{{ route('sgrh.vacacion.tablero.pdf', $f + array_filter(['ausentes_mes' => $ausentesMes])) }}" data-no-loading download class="btn btn-outline-danger btn-sm"><i class="bi bi-file-earmark-pdf"></i> PDF</a>
                <a href="{{ route('sgrh.vacacion.tablero.excel', $f + array_filter(['ausentes_mes' => $ausentesMes])) }}" data-no-loading download class="btn btn-outline-success btn-sm"><i class="bi bi-file-earmark-excel"></i> Excel</a>
                <a href="{{ request()->fullUrlWithQuery(['refrescar' => 1]) }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-clockwise"></i> Actualizar</a>
            </div>
        </div>

        <form method="GET" class="card mb-3">
            @if ($ausentesMes)<input type="hidden" name="ausentes_mes" value="{{ $ausentesMes }}">@endif
            <div class="card-body row g-2 align-items-end">
                <div class="col-6 col-md-4 col-xl-2">
                    <label class="form-label small text-uppercase fw-bold">Desde</label>
                    <input type="date" name="desde" class="form-control" value="{{ $f['desde'] }}">
                </div>
                <div class="col-6 col-md-4 col-xl-2">
                    <label class="form-label small text-uppercase fw-bold">Hasta</label>
                    <input type="date" name="hasta" class="form-control" value="{{ $f['hasta'] }}">
                </div>
                <div class="col-12 col-md-4 col-xl-3">
                    <label class="form-label small text-uppercase fw-bold">Área</label>
                    <select name="area" class="form-select">
                        <option value="">Todas</option>
                        @foreach ($areas as $a)
                            <option value="{{ $a->id }}" @selected($f['area'] === $a->id)>{{ $a->nombre }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-5 col-xl-2">
                    <label class="form-label small text-uppercase fw-bold">Tipo</label>
                    <select name="tipo" class="form-select">
                        <option value="">Todos</option>
                        @foreach ($tiposVac as $clave => $texto)
                            <option value="{{ $clave }}" @selected($f['tipo'] === $clave)>{{ $texto }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-5 col-xl-2">
                    <label class="form-label small text-uppercase fw-bold">Estado</label>
                    <select name="estado" class="form-select">
                        <option value="">Todos</option>
                        @foreach ($estados as $clave => $texto)
                            <option value="{{ $clave }}" @selected($f['estado'] === $clave)>{{ $texto }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-2 col-xl-1 d-grid">
                    <button class="btn btn-primary"><i class="bi bi-funnel"></i></button>
                </div>
            </div>
        </form>

        <div class="row g-3 mb-3">
            @foreach ($tarjetas as [$rotulo, $valor, $nota, $color])
                <div class="col-6 col-md-4 col-xl-2">
                    <div class="card kpi h-100" @if ($color) style="border-left-color: {{ $color }}" @endif>
                        <div class="card-body py-3">
                            <div class="rotulo">{{ $rotulo }}</div>
                            <div class="valor">{{ $valor }}</div>
                            <div class="nota">{{ $nota }}</div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="card mb-3">
            <div class="card-body">
                <h5 class="fw-bold mb-1">Solicitudes por mes y estado</h5>
                <p class="small text-muted mb-2">Últimos 12 meses por fecha de inicio. Respeta área, tipo y estado; no el rango de fechas.</p>
                <div class="grafica" style="height: 280px;"><canvas id="graficaTendencia" aria-label="Solicitudes de vacaciones por mes y estado" role="img"></canvas></div>
                <details class="mt-2">
                    <summary class="small text-muted">Ver tabla</summary>
                    <div class="table-responsive mt-2">
                        <table class="table table-sm small mb-0">
                            <thead><tr><th>Estado</th>@foreach ($resumen['tendencia']['meses'] as $m)<th class="text-end">{{ $m }}</th>@endforeach</tr></thead>
                            <tbody>
                                @foreach ($resumen['tendencia']['series'] as $estado => $valores)
                                    <tr><td><span class="muestra" style="background: {{ $colores[$estado] }}"></span>{{ $estados[$estado] }}</td>@foreach ($valores as $v)<td class="text-end">{{ $v }}</td>@endforeach</tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </details>
            </div>
        </div>

        <div class="row g-3 mb-3">
            <div class="col-lg-4">
                <div class="card h-100">
                    <div class="card-body">
                        <h5 class="fw-bold mb-1">Por tipo</h5>
                        <p class="small text-muted mb-2">Solicitudes del periodo; días solo de aprobadas.</p>
                        <table class="table table-sm small mb-0">
                            <thead><tr><th>Tipo</th><th class="text-end">Solicitudes</th><th class="text-end">Días</th></tr></thead>
                            <tbody>
                                @forelse ($resumen['tipos'] as $t)
                                    <tr><td>{{ $t['nombre'] }}</td><td class="text-end">{{ $t['solicitudes'] }}</td><td class="text-end">{{ $num($t['dias']) }}</td></tr>
                                @empty
                                    <tr><td colspan="3" class="text-muted text-center py-3">Sin solicitudes en el periodo.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <div class="col-lg-8">
                <div class="card h-100">
                    <div class="card-body">
                        <h5 class="fw-bold mb-1">Días de vacaciones por área</h5>
                        <p class="small text-muted mb-2">Aprobadas en el periodo. El área es la que tenía la persona al solicitar.</p>
                        @if (empty($resumen['areas']))
                            <p class="text-muted text-center py-4 mb-0">Sin vacaciones aprobadas en el periodo.</p>
                        @else
                            <div class="grafica" style="height: {{ max(160, count($resumen['areas']) * 30) }}px;"><canvas id="graficaAreas" aria-label="Días de vacaciones por área" role="img"></canvas></div>
                            <table class="table table-sm small mt-2 mb-0">
                                <thead><tr><th>Área</th><th class="text-end">Días</th><th class="text-end">Personas</th><th class="text-end">Solicitudes</th></tr></thead>
                                <tbody>
                                    @foreach ($resumen['areas'] as $a)
                                        <tr><td>{{ $a['area'] }}</td><td class="text-end fw-bold">{{ $num($a['dias']) }}</td><td class="text-end">{{ $a['personas'] }}</td><td class="text-end">{{ $a['solicitudes'] }}</td></tr>
                                    @endforeach
                                </tbody>
                            </table>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-1">
                    <h5 class="fw-bold mb-0">De vacaciones {{ $ausentesTitulo }}</h5>
                    @include('sgrh._ausentes-selector')
                </div>
                <p class="small text-muted mb-2">
                    {{ $ausentes['desde']->format('d/m/Y') }} a {{ $ausentes['hasta']->format('d/m/Y') }} · aprobadas o pendientes
                    {{ $f['area'] ? '· filtrado por área' : '' }}. Siempre en vivo.
                </p>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead class="table-light">
                            <tr><th>Colaborador</th><th>Área</th><th>Tipo</th><th>Fechas</th><th class="text-end">Días</th><th>Regresa</th><th class="text-center">Estado</th></tr>
                        </thead>
                        <tbody>
                            @forelse ($ausentes['filas'] as $r)
                                <tr>
                                    <td>@if ($r['hoy'])<span class="badge bg-dark me-1">Hoy</span>@endif<a href="{{ $r['url'] }}">{{ $r['nombre'] }}</a></td>
                                    <td class="small">{{ $r['area'] }}</td>
                                    <td class="small">{{ $r['detalle'] }}</td>
                                    <td class="small">{{ $r['fechas'] }}</td>
                                    <td class="small text-end">{{ $num($r['dias']) }}</td>
                                    <td class="small">{{ $r['regresa'] }}</td>
                                    <td class="text-center">
                                        <span class="badge {{ $r['aprobada'] ? 'bg-success-subtle text-success' : 'bg-warning-subtle text-warning' }}">
                                            <i class="bi {{ $r['aprobada'] ? 'bi-check-circle' : 'bi-hourglass-split' }}"></i> {{ $r['estado'] }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="py-4 text-center text-muted">Nadie de vacaciones {{ $ausentesTitulo }}.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                if (typeof Chart === 'undefined') { return; }
                const rejilla = '#eeeeee';
                Chart.defaults.font.family = getComputedStyle(document.body).fontFamily;
                Chart.defaults.color = '#666666';
                // Nombres largos en varias líneas para que no se corten en pantallas angostas.
                const envolver = (s, n = 18) => String(s).split(' ').reduce((l, w) => {
                    const u = l[l.length - 1];
                    (u && (u + ' ' + w).length <= n) ? l[l.length - 1] = u + ' ' + w : l.push(w);
                    return l;
                }, []);
                const comunes = {
                    responsive: true, maintainAspectRatio: false,
                    interaction: { mode: 'index', intersect: false },
                    plugins: { legend: { position: 'top', align: 'start', labels: { boxWidth: 10, boxHeight: 10, useBorderRadius: true, borderRadius: 2 } } },
                };
                const barra = { borderRadius: 4, borderSkipped: 'start', borderColor: '#ffffff', borderWidth: 1, maxBarThickness: 22 };

                const tendencia = @json($resumen['tendencia']);
                const colores = @json($colores);
                const nombres = @json($estados);
                new Chart(document.getElementById('graficaTendencia'), {
                    type: 'bar',
                    data: { labels: tendencia.meses, datasets: Object.keys(tendencia.series).map(e => ({ label: nombres[e], data: tendencia.series[e], backgroundColor: colores[e], ...barra })) },
                    options: { ...comunes, scales: {
                        x: { stacked: true, grid: { display: false } },
                        y: { stacked: true, beginAtZero: true, ticks: { precision: 0 }, grid: { color: rejilla }, border: { display: false } },
                    } },
                });

                const areas = @json($resumen['areas']);
                if (areas.length && document.getElementById('graficaAreas')) {
                    new Chart(document.getElementById('graficaAreas'), {
                        type: 'bar',
                        data: { labels: areas.map(a => envolver(a.area)), datasets: [{ label: 'Días aprobados', data: areas.map(a => a.dias), backgroundColor: '#257de0', ...barra }] },
                        options: { ...comunes, indexAxis: 'y', plugins: { legend: { display: false } }, scales: {
                            x: { beginAtZero: true, grid: { color: rejilla }, border: { display: false } },
                            y: { grid: { display: false } },
                        } },
                    });
                }
            });
        </script>
    @endpush
    @include('sgrh.permiso._toast')
</x-base-layout>
