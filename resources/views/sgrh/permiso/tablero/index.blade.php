@php
    $k = $resumen['kpis'];
    $num = fn ($v) => rtrim(rtrim(number_format((float) $v, 2, ',', '.'), '0'), ',');
    // Paleta categórica validada (guía dataviz): el color sigue al estado, nunca al orden.
    $colores = ['pendiente_jefe' => '#257de0', 'pendiente_th' => '#f47230', 'aprobada' => '#00b894', 'rechazada' => '#f2a600', 'cancelada' => '#ee7fac', 'pendiente_director' => '#008a17'];
    $estados = \App\Models\Sgrh\PermisoSolicitud::ESTADOS;
    $tarjetas = [
                ['Solicitudes del periodo', $k['total'], 'Por fecha de inicio', null],
                ['Pendientes del jefe', $k['pendiente_jefe'], 'Hoy, sin importar fechas', $colores['pendiente_jefe']],
                ['Pendientes del director', $k['pendiente_director'], 'Hoy, sin importar fechas', $colores['pendiente_director']],
                ['Pendientes de Talento Humano', $k['pendiente_th'], 'Hoy, sin importar fechas', $colores['pendiente_th']],
                ['Aprobadas', $k['aprobadas'], $k['remunerados'] . ' remuneradas · ' . $k['no_remunerados'] . ' no remuneradas', $colores['aprobada']],
                ['Rechazadas', $k['rechazadas'], $k['canceladas'] . ' canceladas' . ($k['canceladas_aprobadas'] ? " ({$k['canceladas_aprobadas']} tras aprobar)" : ''), $colores['rechazada']],
                ['Ausencia por permisos', $num($k['dias']) . ' d · ' . $num($k['horas']) . ' h', $k['personas'] . ' persona(s) · solo aprobados', null],
    ];
@endphp
<x-base-layout>
    @push('style')
        <style>
            .tablero-permisos .kpi { border-left: 4px solid #e5e7eb; }
            .tablero-permisos .kpi .valor { font-size: 1.75rem; font-weight: 700; line-height: 1.1; color: #191919; }
            .tablero-permisos .kpi .rotulo { font-size: .75rem; text-transform: uppercase; color: #666; letter-spacing: .02em; }
            .tablero-permisos .kpi .nota { font-size: .75rem; color: #666; }
            .tablero-permisos .muestra { display: inline-block; width: 10px; height: 10px; border-radius: 2px; margin-right: 4px; vertical-align: middle; }
            .tablero-permisos .grafica { position: relative; }
        </style>
    @endpush

    <div class="tablero-permisos">
        <div class="row mb-3 align-items-end">
            <div class="col-md-7">
                <h2 class="fw-bold text-dark mb-1">Tablero de permisos</h2>
                <p class="text-muted mb-0">{{ $alcanceTexto }} · datos de {{ $resumen['generado'] }}</p>
            </div>
            <div class="col-md-5 d-flex flex-wrap gap-2 justify-content-md-end align-items-end mt-2 mt-md-0">
                <a href="{{ route('sgrh.permiso.tablero.pdf', $f + ['resumen' => 1]) }}" data-no-loading download class="btn btn-danger btn-sm" title="Resumen por área y por persona para imprimir"><i class="bi bi-printer"></i> Resumen PDF</a>
                <a href="{{ route('sgrh.permiso.tablero.pdf', $f + array_filter(['ausentes_mes' => $ausentesMes])) }}" data-no-loading download class="btn btn-outline-danger btn-sm"><i class="bi bi-file-earmark-pdf"></i> PDF</a>
                <a href="{{ route('sgrh.permiso.tablero.excel', $f + array_filter(['ausentes_mes' => $ausentesMes])) }}" data-no-loading download class="btn btn-outline-success btn-sm"><i class="bi bi-file-earmark-excel"></i> Excel</a>
                <a href="{{ request()->fullUrlWithQuery(['refrescar' => 1]) }}" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-arrow-clockwise"></i> Actualizar
                </a>
            </div>
        </div>

        {{-- Filtros globales --}}
        <form method="GET" class="card mb-3">
            @if ($ausentesMes)<input type="hidden" name="ausentes_mes" value="{{ $ausentesMes }}">@endif
            <div class="card-body row g-2 align-items-end">
                @php
                    $d0 = \Illuminate\Support\Carbon::parse($f['desde']);
                    $mesSel = $d0->day === 1 && $d0->copy()->endOfMonth()->toDateString() === $f['hasta'] ? $d0->format('Y-m') : '';
                @endphp
                <div class="col-6 col-md-4 col-xl-2">
                    <label class="form-label small text-uppercase fw-bold">Mes</label>
                    <input type="month" id="filtroMes" class="form-control" value="{{ $mesSel }}" title="Llena Desde y Hasta con el mes elegido">
                </div>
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
                <div class="col-12 col-md-6 col-xl-3">
                    <label class="form-label small text-uppercase fw-bold">Colaborador</label>
                    <select name="empleado" class="form-select">
                        <option value="">Todos</option>
                        @foreach ($colaboradores as $id => $nombre)
                            <option value="{{ $id }}" @selected($f['empleado'] === $id)>{{ $nombre }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-5 col-xl-2">
                    <label class="form-label small text-uppercase fw-bold">Tipo</label>
                    <select name="tipo" class="form-select">
                        <option value="">Todos</option>
                        @foreach ($tipos as $t)
                            <option value="{{ $t->id }}" @selected($f['tipo'] === $t->id)>{{ $t->nombre }}</option>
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

        {{-- KPIs --}}
        <div class="row g-3 mb-3">
            @foreach ($tarjetas as [$rotulo, $valor, $nota, $color])
                <div class="col-6 col-md-4 col-xl">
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

        {{-- Tendencia --}}
        <div class="card mb-3">
            <div class="card-body">
                <h5 class="fw-bold mb-1">Solicitudes por mes y estado</h5>
                <p class="small text-muted mb-2">Últimos 12 meses por fecha de inicio. Respeta área, tipo y estado; no el rango de fechas.</p>
                <div class="grafica" style="height: 280px;"><canvas id="graficaTendencia" aria-label="Solicitudes por mes y estado" role="img"></canvas></div>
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
            {{-- Por tipo --}}
            <div class="col-lg-6">
                <div class="card h-100">
                    <div class="card-body">
                        <h5 class="fw-bold mb-1">Por tipo de permiso</h5>
                        <p class="small text-muted mb-2">Solicitudes del periodo; días y horas solo de aprobadas.</p>
                        @if (empty($resumen['tipos']))
                            <p class="text-muted text-center py-4 mb-0">Sin solicitudes en el periodo.</p>
                        @else
                            <div class="grafica" style="height: {{ max(160, count($resumen['tipos']) * 34) }}px;"><canvas id="graficaTipos" aria-label="Solicitudes por tipo" role="img"></canvas></div>
                            <table class="table table-sm small mt-2 mb-0">
                                <thead><tr><th>Tipo</th><th class="text-end">Solicitudes</th><th class="text-end">Días</th><th class="text-end">Horas</th></tr></thead>
                                <tbody>
                                    @foreach ($resumen['tipos'] as $t)
                                        <tr><td>{{ $t['nombre'] }}</td><td class="text-end">{{ $t['solicitudes'] }}</td><td class="text-end">{{ $num($t['dias']) }}</td><td class="text-end">{{ $num($t['horas']) }}</td></tr>
                                    @endforeach
                                </tbody>
                            </table>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Ranking de áreas --}}
            <div class="col-lg-6">
                <div class="card h-100">
                    <div class="card-body">
                        <h5 class="fw-bold mb-1">Áreas con más días de permiso</h5>
                        <p class="small text-muted mb-2">Permisos aprobados en el periodo. El área es la que tenía la persona al solicitar.</p>
                        @if (empty($resumen['areas']))
                            <p class="text-muted text-center py-4 mb-0">Sin ausencias aprobadas en el periodo.</p>
                        @else
                            <div class="grafica" style="height: {{ max(160, count($resumen['areas']) * 34) }}px;"><canvas id="graficaAreas" aria-label="Días de ausencia por área" role="img"></canvas></div>
                            <table class="table table-sm small mt-2 mb-0">
                                <thead><tr><th>Área</th><th class="text-end">Días</th><th class="text-end">Horas</th><th class="text-end">Personas</th></tr></thead>
                                <tbody>
                                    @foreach ($resumen['areas'] as $a)
                                        <tr><td>{{ $a['area'] }}</td><td class="text-end fw-bold">{{ $num($a['dias']) }}</td><td class="text-end">{{ $num($a['horas']) }}</td><td class="text-end">{{ $a['personas'] }}</td></tr>
                                    @endforeach
                                </tbody>
                            </table>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        {{-- Resumen por persona --}}
        <div class="card mb-3">
            <div class="card-body">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-1">
                    <h5 class="fw-bold mb-0">Resumen por persona</h5>
                    <a href="{{ route('sgrh.permiso.tablero.pdf', $f + ['resumen' => 1]) }}" data-no-loading download class="btn btn-outline-danger btn-sm"><i class="bi bi-printer"></i> Imprimir resumen</a>
                </div>
                <p class="small text-muted mb-2">Solicitudes del periodo por colaborador; días y horas solo de aprobadas. Agrupado por el área que tenía al solicitar.</p>
                @include('sgrh.permiso.tablero._personas', ['personas' => $resumen['personas'], 'num' => $num])
            </div>
        </div>

        {{-- Ausentes --}}
        <div class="card">
            <div class="card-body">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-1">
                    <h5 class="fw-bold mb-0">Con permiso {{ $ausentesTitulo }}</h5>
                    @include('sgrh._ausentes-selector')
                </div>
                <p class="small text-muted mb-2">
                    {{ $ausentes['desde']->format('d/m/Y') }} a {{ $ausentes['hasta']->format('d/m/Y') }} · permisos aprobados o pendientes
                    {{ $f['area'] ? '· filtrado por área' : '' }}. Siempre en vivo.
                </p>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead class="table-light">
                            <tr><th>Colaborador</th><th>Área</th><th>Tipo</th><th>Fechas</th><th>Horario</th><th class="text-center">Estado</th></tr>
                        </thead>
                        <tbody>
                            @forelse ($ausentes['filas'] as $r)
                                <tr>
                                    <td>
                                        @if ($r['hoy'])<span class="badge bg-dark me-1">Hoy</span>@endif
                                        <a href="{{ $r['url'] }}">{{ $r['nombre'] }}</a>
                                    </td>
                                    <td class="small">{{ $r['area'] }}</td>
                                    <td class="small">{{ $r['detalle'] }}</td>
                                    <td class="small">{{ $r['fechas'] }}</td>
                                    <td class="small">{{ $r['horario'] }}</td>
                                    <td class="text-center">
                                        <span class="badge {{ $r['aprobada'] ? 'bg-success-subtle text-success' : 'bg-warning-subtle text-warning' }}">
                                            <i class="bi {{ $r['aprobada'] ? 'bi-check-circle' : 'bi-hourglass-split' }}"></i> {{ $r['estado'] }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="py-4 text-center text-muted">Nadie tiene permiso {{ $ausentesTitulo }}.</td></tr>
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
                // Mes: llena Desde y Hasta con el mes completo.
                const mes = document.getElementById('filtroMes');
                mes?.addEventListener('change', function () {
                    if (!/^\d{4}-\d{2}$/.test(this.value)) { return; }
                    const [a, m] = this.value.split('-').map(Number);
                    const ultimo = new Date(a, m, 0).getDate();
                    this.form.querySelector('[name=desde]').value = `${this.value}-01`;
                    this.form.querySelector('[name=hasta]').value = `${this.value}-${String(ultimo).padStart(2, '0')}`;
                });
            });
            document.addEventListener('DOMContentLoaded', function () {
                if (typeof Chart === 'undefined') { return; }
                const tinta = '#666666', rejilla = '#eeeeee';
                Chart.defaults.font.family = getComputedStyle(document.body).fontFamily;
                Chart.defaults.color = tinta;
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
                    data: {
                        labels: tendencia.meses,
                        datasets: Object.keys(tendencia.series).map(e => ({ label: nombres[e], data: tendencia.series[e], backgroundColor: colores[e], ...barra })),
                    },
                    options: { ...comunes, scales: {
                        x: { stacked: true, grid: { display: false } },
                        y: { stacked: true, beginAtZero: true, ticks: { precision: 0 }, grid: { color: rejilla }, border: { display: false } },
                    } },
                });

                const tipos = @json($resumen['tipos']);
                if (tipos.length && document.getElementById('graficaTipos')) {
                    new Chart(document.getElementById('graficaTipos'), {
                        type: 'bar',
                        data: { labels: tipos.map(t => envolver(t.nombre)), datasets: [{ label: 'Solicitudes', data: tipos.map(t => t.solicitudes), backgroundColor: '#257de0', ...barra }] },
                        options: { ...comunes, indexAxis: 'y', plugins: { legend: { display: false } }, scales: {
                            x: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: rejilla }, border: { display: false } },
                            y: { grid: { display: false } },
                        } },
                    });
                }

                const areas = @json($resumen['areas']);
                if (areas.length && document.getElementById('graficaAreas')) {
                    new Chart(document.getElementById('graficaAreas'), {
                        type: 'bar',
                        data: { labels: areas.map(a => envolver(a.area)), datasets: [
                            { label: 'Días de permiso', data: areas.map(a => a.dias), backgroundColor: '#257de0', ...barra },
                        ] },
                        options: { ...comunes, indexAxis: 'y', plugins: { legend: { display: false } }, scales: {
                            x: { beginAtZero: true, grid: { color: rejilla }, border: { display: false } },
                            y: { grid: { display: false } },
                        } },
                    });
                }
            });
        </script>
    @endpush
</x-base-layout>
