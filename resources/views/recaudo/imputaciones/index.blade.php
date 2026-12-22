<x-base-layout>
    @include('partials.contabilidad-recaudo-sidebar')

    {{-- Dependencia para los gráficos del resumen --}}
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    @php
        $searchVal = (string) request('search', '');
        $estadoVal = (string) request('estado_conciliacion', '');
    @endphp

    <div class="rg-shell flex-grow-1 d-flex flex-column py-3 px-3 px-lg-4" id="rgRoot">

        {{-- ========================================================== --}}
        {{-- 1. BARRA SUPERIOR COMPACTA                                 --}}
        {{-- ========================================================== --}}
        <header class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
            <div class="d-flex align-items-center gap-2 min-w-0">
                <span class="rg-brand-icon" aria-hidden="true">
                    <i class="fas fa-cash-register"></i>
                </span>

                <h1 class="rg-title m-0 text-truncate">Gestión de Recaudo</h1>

                <span class="rg-tag-lav d-none d-sm-inline-flex">Imputaciones</span>
            </div>

            <div class="d-flex align-items-center gap-2 flex-wrap">
                <div class="rg-whisper-stats d-none d-lg-flex align-items-center gap-2 me-1 rg-num">
                    <span>Registros <strong id="hdrTotal">{{ number_format($imputaciones->total(), 0, ',', '.') }}</strong></span>
                    <span class="rg-sep">·</span>
                    <span data-bs-toggle="tooltip" title="Suma de montos imputados en la página visible">
                        Página <strong id="hdrSumPagina">$0</strong>
                    </span>
                </div>

                <button type="button"
                        id="btnToggleDashboard"
                        class="rg-btn-ghost"
                        aria-expanded="true"
                        aria-controls="rgDashboardPanel">
                    <i class="fas fa-chart-pie me-1" style="font-size: 11px;"></i>
                    <span id="btnToggleDashboardTxt">Ocultar resumen</span>
                </button>

                <a href="{{ route('recaudo.imputaciones.create') }}" class="rg-btn-sky-solid">
                    <i class="fas fa-plus me-1" style="font-size: 10px;"></i>Nueva Imputación
                </a>
            </div>
        </header>

        {{-- ========================================================== --}}
        {{-- 2. RESUMEN ANALÍTICO COMPACTO (KPIs + GRÁFICOS PASTEL)     --}}
        {{-- ========================================================== --}}
        <section id="rgDashboardPanel" class="rg-dashboard mb-2" aria-label="Resumen analítico de recaudo">
            <div class="d-flex align-items-center justify-content-between gap-2 mb-2 px-1">
                <span class="rg-section-kicker">Indicadores y distribución</span>
                <span class="rg-tag-slate" data-bs-toggle="tooltip" title="Valores estáticos de referencia hasta conectar métricas dinámicas desde el controlador">
                    Datos de referencia
                </span>
            </div>

            {{-- Cinta compacta de KPIs (clicable para filtrar por estado) --}}
            <div class="rg-kpi-strip mb-2">
                <button type="button"
                        class="rg-kpi-item js-kpi-filter"
                        data-estado=""
                        title="Mostrar todos los estados">
                    <span class="rg-kpi-label">Total recaudado</span>
                    <div class="rg-kpi-value-row">
                        <span class="rg-kpi-value rg-num">$452.8M</span>
                        <span class="rg-kpi-pill is-mint">
                            <i class="fas fa-arrow-up" style="font-size: 8px;"></i> 12%
                        </span>
                    </div>
                </button>

                <button type="button"
                        class="rg-kpi-item js-kpi-filter {{ $estadoVal === 'Pendiente' ? 'is-active' : '' }}"
                        data-estado="Pendiente"
                        title="Filtrar pagos pendientes de identificar">
                    <span class="rg-kpi-label">Pendientes de identificar</span>
                    <div class="rg-kpi-value-row">
                        <span class="rg-kpi-value is-peach rg-num">24</span>
                        <span class="rg-kpi-meta">Acción manual</span>
                    </div>
                </button>

                <button type="button"
                        class="rg-kpi-item js-kpi-filter {{ $estadoVal === 'Conciliado_Auto' ? 'is-active' : '' }}"
                        data-estado="Conciliado_Auto"
                        title="Filtrar identificados automáticamente">
                    <span class="rg-kpi-label">Identificación automática</span>
                    <div class="rg-kpi-value-row">
                        <span class="rg-kpi-value is-mint rg-num">89%</span>
                        <span class="rg-kpi-meta"><i class="fas fa-robot me-1"></i>Eficiencia bot</span>
                    </div>
                </button>

                <button type="button"
                        class="rg-kpi-item js-kpi-filter {{ $estadoVal === 'Anulado' ? 'is-active' : '' }}"
                        data-estado="Anulado"
                        title="Filtrar imputaciones anuladas">
                    <span class="rg-kpi-label">Imputaciones anuladas</span>
                    <div class="rg-kpi-value-row">
                        <span class="rg-kpi-value is-rose rg-num">3</span>
                        <span class="rg-kpi-meta">Periodo actual</span>
                    </div>
                </button>
            </div>

            {{-- Gráficos pastel --}}
            <div class="row g-2">
                <div class="col-lg-8">
                    <div class="rg-chart-card h-100 d-flex flex-column">
                        <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                            <span class="rg-chart-title">Recaudo vs pagos identificados (Últimos 7 días)</span>
                            <span class="rg-micro rg-num">Millones COP</span>
                        </div>
                        <div class="rg-chart-wrap">
                            <canvas id="recaudoChart"></canvas>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4">
                    <div class="rg-chart-card h-100 d-flex flex-column">
                        <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                            <span class="rg-chart-title">Distribución por estado</span>
                            <span class="rg-micro">Clic para filtrar</span>
                        </div>
                        <div class="rg-chart-wrap">
                            <canvas id="estadoChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- ========================================================== --}}
        {{-- 3. BARRA ÚNICA DE FILTROS (EN TIEMPO REAL)                 --}}
        {{-- ========================================================== --}}
        <form action="{{ route('recaudo.imputaciones.index') }}"
              method="GET"
              id="imputacionFilterForm"
              class="rg-toolbar mb-2"
              autocomplete="off">

            <div class="rg-progress-line" id="rgProgressLine" aria-hidden="true"></div>

            <div class="rg-toolbar-grid">
                <div class="rg-search-wrap rg-col-search">
                    <i class="fas fa-search rg-search-ico" aria-hidden="true"></i>
                    <input type="text"
                           name="search"
                           id="liveSearchImputaciones"
                           class="rg-input rg-search-input w-100"
                           placeholder="Buscar concepto, ID recibo, transacción, tercero o usuario..."
                           value="{{ $searchVal }}">
                    <button type="button"
                            id="btnClearSearch"
                            class="rg-search-clear {{ $searchVal !== '' ? '' : 'd-none' }}"
                            aria-label="Borrar búsqueda"
                            title="Borrar búsqueda">
                        <i class="fas fa-times"></i>
                    </button>
                    <kbd class="rg-kbd d-none d-lg-inline-flex {{ $searchVal !== '' ? 'd-lg-none' : '' }}" id="searchKbd">/</kbd>
                </div>

                <div class="rg-col-estado">
                    <select name="estado_conciliacion"
                            id="selectEstado"
                            aria-label="Estado de conciliación"
                            class="rg-input rg-select auto-filter-task w-100">
                        <option value="">Todos los estados</option>
                        <option value="Pendiente" {{ $estadoVal === 'Pendiente' ? 'selected' : '' }}>Pendiente</option>
                        <option value="Conciliado_Auto" {{ $estadoVal === 'Conciliado_Auto' ? 'selected' : '' }}>Identificado automáticamente</option>
                        <option value="Conciliado_Manual" {{ $estadoVal === 'Conciliado_Manual' ? 'selected' : '' }}>Identificado manualmente</option>
                        <option value="Anulado" {{ $estadoVal === 'Anulado' ? 'selected' : '' }}>Anulado</option>
                    </select>
                </div>

                <div class="d-flex align-items-center gap-2 rg-col-actions">
                    <button type="submit" class="rg-btn-sky">Filtrar</button>

                    <a href="{{ route('recaudo.imputaciones.index') }}"
                       id="btnResetFiltros"
                       class="rg-icon-btn"
                       aria-label="Limpiar todos los filtros"
                       data-bs-toggle="tooltip"
                       title="Limpiar filtros">
                        <i class="fas fa-times"></i>
                    </a>
                </div>
            </div>
        </form>

        {{-- ========================================================== --}}
        {{-- 4. CONTENEDOR AJAX & TABLA COMPACTA                        --}}
        {{-- ========================================================== --}}
        <section class="rg-pane d-flex flex-column flex-grow-1 overflow-hidden">
            <div id="ajaxImputacionContainer" class="d-flex flex-column flex-grow-1 overflow-hidden">
                @fragment('imputaciones-list')
                @php
                    $sumPagina = 0.0;
                    $cntAuto = 0;
                    $cntManual = 0;
                    $cntPend = 0;
                    $cntAnul = 0;
                @endphp

                {{-- Cabecera del panel --}}
                <div class="rg-pane-head flex-wrap">
                    <div class="d-flex align-items-center gap-2 flex-wrap min-w-0">
                        <span class="rg-pane-title">Imputaciones contables</span>
                        <span class="rg-count-pill rg-num">{{ number_format($imputaciones->total(), 0, ',', '.') }} reg.</span>
                        <span class="rg-micro d-none d-md-inline">· Clic en una fila para ver detalle</span>
                    </div>

                    <div class="rg-pane-meta rg-num">
                        Pág. {{ $imputaciones->currentPage() }} de {{ $imputaciones->lastPage() }}
                    </div>
                </div>

                {{-- VISTA DESKTOP: TABLA COMPACTA --}}
                <div class="table-responsive flex-grow-1 rg-scroll d-none d-md-block">
                    <table class="rg-table w-100" id="main-table">
                        <thead>
                            <tr>
                                <th style="width: 42px;" class="text-center">#</th>
                                <th style="width: 92px;">N.° recibo</th>
                                <th style="width: 98px;">Transacción</th>
                                <th style="width: 82px;">Tipo</th>
                                <th style="width: 185px;">Tercero / origen</th>
                                <th style="width: 118px;">Distrito</th>
                                <th style="width: 155px;">Línea / obligación</th>
                                <th style="width: 62px;" class="text-center">Cuota</th>
                                <th style="width: 220px;">Concepto contable</th>
                                <th style="width: 116px;" class="text-end">Monto ($)</th>
                                <th style="width: 140px;">Registrado por</th>
                                <th style="width: 156px;" class="text-center">Estado</th>
                                <th style="width: 62px;" class="text-center">ECM</th>
                                <th style="width: 56px;" class="text-center">Edit</th>
                            </tr>
                        </thead>
                        <tbody id="tbodyImputaciones">
                            @forelse($imputaciones as $index => $imputacion)
                                @php
                                    $comprobante = $comprobantesPorTransaccion[(string) $imputacion->id_transaccion] ?? null;
                                    $urlSoporte = ($comprobante && !empty($comprobante->url_archivo) && $comprobante->url_archivo !== '#')
                                        ? $comprobante->url_archivo
                                        : null;

                                    $estadoMeta = match ($imputacion->estado_conciliacion) {
                                        'Pendiente'         => ['label' => 'Pendiente',   'full' => 'Pendiente de identificar',     'tone' => 'peach', 'row' => 'is-peach'],
                                        'Conciliado_Auto'   => ['label' => 'Automático',  'full' => 'Identificado automáticamente', 'tone' => 'mint',  'row' => 'is-mint'],
                                        'Conciliado_Manual' => ['label' => 'Manual',      'full' => 'Identificado manualmente',     'tone' => 'sky',   'row' => 'is-sky'],
                                        'Anulado'           => ['label' => 'Anulado',     'full' => 'Anulado',                      'tone' => 'rose',  'row' => 'is-rose'],
                                        default             => ['label' => 'Desconocido', 'full' => 'Desconocido',                  'tone' => 'slate', 'row' => ''],
                                    };

                                    $montoVal = (float) $imputacion->valor_imputado;
                                    $sumPagina += $montoVal;

                                    if ($imputacion->estado_conciliacion === 'Conciliado_Auto') $cntAuto++;
                                    elseif ($imputacion->estado_conciliacion === 'Conciliado_Manual') $cntManual++;
                                    elseif ($imputacion->estado_conciliacion === 'Pendiente') $cntPend++;
                                    elseif ($imputacion->estado_conciliacion === 'Anulado') $cntAnul++;

                                    $fechaPagoFmt = 'N/A';
                                    $fpRaw = $comprobante?->fecha_pago;
                                    if (!empty($fpRaw)) {
                                        $fpStr = (string) $fpRaw;
                                        try {
                                            if (ctype_digit($fpStr) && strlen($fpStr) === 14) {
                                                $fechaPagoFmt = \Carbon\Carbon::createFromFormat('YmdHis', $fpStr)->format('d/m/Y');
                                            } elseif (ctype_digit($fpStr) && strlen($fpStr) === 8) {
                                                $fechaPagoFmt = \Carbon\Carbon::createFromFormat('Ymd', $fpStr)->format('d/m/Y');
                                            } elseif (is_numeric($fpRaw) && (float) $fpRaw > 100000000) {
                                                $fechaPagoFmt = \Carbon\Carbon::createFromTimestamp((int) $fpRaw)->format('d/m/Y');
                                            } else {
                                                $fechaPagoFmt = \Carbon\Carbon::parse($fpStr)->format('d/m/Y');
                                            }
                                        } catch (\Throwable $e) {
                                            $fechaPagoFmt = $fpStr;
                                        }
                                    }

                                    $terceroNom = optional($imputacion->tercero)->nom_ter ?? $imputacion->id_tercero_origen;
                                    $distritoNom = optional($imputacion->distrito)->NOM_DIST ?? $imputacion->id_distrito;
                                    $usuarioNom = optional($imputacion->user)->name ?? 'Sistema';
                                    $lineaNom = optional(optional($comprobante)->obligacion)->nombre ?? 'N/A';
                                    $montoFmt = number_format($montoVal, 0, ',', '.');
                                    $montoOrigFmt = $comprobante?->monto_pagado
                                        ? number_format((float) $comprobante->monto_pagado, 0, ',', '.')
                                        : 'N/A';

                                    $fichaJson = json_encode([
                                        'recibo'          => $imputacion->id_recibo,
                                        'transaccion'     => $imputacion->id_transaccion,
                                        'tipo_imputacion' => $imputacion->tipo ?? 'N/A',
                                        'usuario'         => $usuarioNom,
                                        'tercero'         => $terceroNom,
                                        'doc_tercero'     => $imputacion->id_tercero_origen,
                                        'distrito'        => $distritoNom,
                                        'linea'           => $lineaNom,
                                        'cuota'           => $comprobante?->numero_cuota ?? 'N/A',
                                        'tipo_pago'       => $comprobante?->tipo_pago ?? 'N/A',
                                        'pr'              => $comprobante?->pr ?? 'N/A',
                                        'cco'             => $comprobante?->cco ?? 'N/A',
                                        'observacion'     => $comprobante?->observacion ?? 'Sin observaciones.',
                                        'fecha_pago'      => $fechaPagoFmt,
                                        'monto_orig'      => $montoOrigFmt,
                                        'soporte_url'     => $urlSoporte,
                                        'ecm_url'         => $imputacion->link_ecm ?: null,
                                        'concepto'        => $imputacion->concepto_contable,
                                        'valor'           => $montoFmt,
                                        'estado'          => $estadoMeta['full'],
                                        'tone'            => $estadoMeta['tone'],
                                        'url_show'        => route('recaudo.imputaciones.show', $imputacion->id),
                                        'url_edit'        => route('recaudo.imputaciones.edit', $imputacion->id),
                                    ], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE) ?: '{}';

                                    $searchBlob = trim(implode(' ', [
                                        '#' . $imputacion->id_recibo,
                                        'Tx-' . $imputacion->id_transaccion,
                                        (string) ($imputacion->tipo ?? ''),
                                        (string) $terceroNom,
                                        (string) ($imputacion->id_tercero_origen ?? ''),
                                        (string) $distritoNom,
                                        (string) $lineaNom,
                                        (string) ($imputacion->concepto_contable ?? ''),
                                        $montoFmt,
                                        number_format($montoVal, 0, '', ''),
                                        (string) $usuarioNom,
                                        $estadoMeta['full'],
                                    ]));
                                @endphp

                                <tr class="rg-row {{ $estadoMeta['row'] }}"
                                    tabindex="0"
                                    data-estado="{{ $imputacion->estado_conciliacion }}"
                                    data-search="{{ $searchBlob }}"
                                    data-ficha="{{ $fichaJson }}">

                                    <td class="text-center rg-cell-idx rg-num">
                                        {{ ($imputaciones->firstItem() ?? 1) + $index }}
                                    </td>

                                    <td class="rg-num rg-ref-txt">#{{ $imputacion->id_recibo }}</td>

                                    <td class="rg-num rg-sub-strong rg-trunc">Tx-{{ $imputacion->id_transaccion }}</td>

                                    <td class="rg-trunc">
                                        <span class="rg-tag-lav">{{ $imputacion->tipo ?? 'N/A' }}</span>
                                    </td>

                                    <td class="rg-trunc">
                                        <div class="rg-main-txt text-truncate" title="{{ $terceroNom }}">{{ $terceroNom }}</div>
                                        @if($imputacion->id_tercero_origen && $terceroNom !== $imputacion->id_tercero_origen)
                                            <div class="rg-micro rg-num text-truncate">{{ $imputacion->id_tercero_origen }}</div>
                                        @endif
                                    </td>

                                    <td class="rg-sub-txt rg-trunc" title="{{ $distritoNom }}">{{ $distritoNom }}</td>

                                    <td class="rg-main-txt is-sky rg-trunc" title="{{ $lineaNom }}">{{ $lineaNom }}</td>

                                    <td class="text-center rg-num rg-sub-strong">{{ $comprobante?->numero_cuota ?? '—' }}</td>

                                    <td class="rg-sub-txt rg-trunc" title="{{ $imputacion->concepto_contable }}">
                                        {{ $imputacion->concepto_contable }}
                                    </td>

                                    <td class="text-end">
                                        <span class="rg-amount rg-num {{ $imputacion->estado_conciliacion === 'Conciliado_Auto' ? 'is-mint' : '' }}">
                                            ${{ $montoFmt }}
                                        </span>
                                    </td>

                                    <td class="rg-sub-txt rg-trunc" title="{{ $usuarioNom }}">
                                        {{ $usuarioNom }}
                                    </td>

                                    <td class="text-center">
                                        <span class="rg-status-badge is-{{ $estadoMeta['tone'] }}" title="{{ $estadoMeta['full'] }}">
                                            <span class="rg-dot is-{{ $estadoMeta['tone'] }}"></span>
                                            {{ $estadoMeta['label'] }}
                                        </span>
                                    </td>

                                    <td class="text-center rg-action-cell">
                                        @if($imputacion->link_ecm)
                                            <button type="button"
                                                    class="rg-pdf-btn js-open-soporte"
                                                    data-soporte-url="{{ $imputacion->link_ecm }}"
                                                    data-soporte-title="Soporte Recibo #{{ $imputacion->id_recibo }}"
                                                    aria-label="Abrir soporte ECM"
                                                    data-bs-toggle="tooltip"
                                                    title="Abrir soporte ECM">
                                                <i class="fas fa-file-pdf"></i>
                                            </button>
                                        @else
                                            <span class="rg-no-file">—</span>
                                        @endif
                                    </td>

                                    <td class="text-center rg-action-cell">
                                        <a href="{{ route('recaudo.imputaciones.edit', $imputacion->id) }}"
                                           class="rg-edit-btn"
                                           aria-label="Editar imputación"
                                           data-bs-toggle="tooltip"
                                           title="Editar">
                                            <i class="fas fa-pen"></i>
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="14" class="rg-empty">
                                        <div class="rg-empty-title">Sin imputaciones encontradas</div>
                                        <div class="rg-empty-sub">No hay registros que coincidan con los filtros actuales.</div>
                                    </td>
                                </tr>
                            @endforelse

                            <tr id="emptyClientRow" class="d-none">
                                <td colspan="14" class="rg-empty">
                                    <div class="rg-empty-title">Sin coincidencias en esta página</div>
                                    <div class="rg-empty-sub">Buscando en el servidor…</div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                {{-- VISTA MÓVIL: TARJETAS COMPACTAS --}}
                <div class="d-md-none p-2 d-flex flex-column gap-2 rg-scroll">
                    @forelse($imputaciones as $imputacion)
                        @php
                            $mEstado = match ($imputacion->estado_conciliacion) {
                                'Pendiente'         => ['label' => 'Pendiente',   'tone' => 'peach'],
                                'Conciliado_Auto'   => ['label' => 'Automático',  'tone' => 'mint'],
                                'Conciliado_Manual' => ['label' => 'Manual',      'tone' => 'sky'],
                                'Anulado'           => ['label' => 'Anulado',     'tone' => 'rose'],
                                default             => ['label' => 'Desconocido', 'tone' => 'slate'],
                            };
                            $mTercero = optional($imputacion->tercero)->nom_ter ?? $imputacion->id_tercero_origen;
                        @endphp
                        <a href="{{ route('recaudo.imputaciones.show', $imputacion->id) }}"
                           class="rg-mobile-card text-decoration-none">
                            <div class="d-flex align-items-center justify-content-between gap-2 mb-1">
                                <div class="d-flex align-items-center gap-2 min-w-0">
                                    <span class="rg-ref-txt rg-num">#{{ $imputacion->id_recibo }}</span>
                                    <span class="rg-tag-lav">{{ $imputacion->tipo ?? 'N/A' }}</span>
                                </div>
                                <span class="rg-status-badge is-{{ $mEstado['tone'] }}">
                                    <span class="rg-dot is-{{ $mEstado['tone'] }}"></span>{{ $mEstado['label'] }}
                                </span>
                            </div>
                            <div class="rg-main-txt text-truncate">{{ $mTercero }}</div>
                            <div class="rg-micro text-truncate mb-1">{{ $imputacion->concepto_contable }}</div>
                            <div class="d-flex align-items-center justify-content-between">
                                <span class="rg-micro">
                                    Tx-{{ $imputacion->id_transaccion }} · {{ optional($imputacion->user)->name ?? 'Sistema' }}
                                </span>
                                <span class="rg-amount rg-num">${{ number_format((float) $imputacion->valor_imputado, 0, ',', '.') }}</span>
                            </div>
                        </a>
                    @empty
                        <div class="rg-empty border rounded-3">
                            <div class="rg-empty-title">Sin registros</div>
                            <div class="rg-empty-sub">No hay imputaciones para estos filtros.</div>
                        </div>
                    @endforelse
                </div>

                {{-- Estadísticas de la página para sincronizar header --}}
                <div id="rgPageStats"
                     class="d-none"
                     data-total="{{ number_format($imputaciones->total(), 0, ',', '.') }}"
                     data-sum="${{ number_format($sumPagina, 0, ',', '.') }}"></div>

                {{-- Pie y Paginación --}}
                <footer class="rg-pane-foot flex-wrap">
                    <div class="rg-foot-count rg-num">
                        Mostrando <strong>{{ $imputaciones->firstItem() ?? 0 }}</strong>–<strong>{{ $imputaciones->lastItem() ?? 0 }}</strong>
                        de <strong>{{ number_format($imputaciones->total(), 0, ',', '.') }}</strong> registros
                    </div>
                    <div class="rg-pagination">
                        {{ $imputaciones->appends(request()->query())->links('pagination::bootstrap-4') }}
                    </div>
                </footer>
                @endfragment
            </div>
        </section>
    </div>

    {{-- ========================================================== --}}
    {{-- MODAL 1: DETALLE DE IMPUTACIÓN                             --}}
    {{-- ========================================================== --}}
    <div class="modal fade" id="modalTarjetaRelaciones" tabindex="-1" aria-labelledby="modalDetalleTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" style="max-width: 500px;">
            <div class="modal-content rg-modal">
                <div class="modal-header rg-modal-head">
                    <div class="d-flex align-items-center gap-2 min-w-0">
                        <span class="rg-pane-icon is-sky"><i class="fas fa-receipt"></i></span>
                        <div class="min-w-0">
                            <h2 id="modalDetalleTitle" class="rg-modal-title m-0">Detalle de imputación</h2>
                            <span class="rg-micro rg-num" id="tarjeta-recibo-sub">Recibo #—</span>
                        </div>
                    </div>
                    <button type="button" class="btn-close rg-btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>

                <div class="modal-body p-3">
                    <div class="rg-modal-hero mb-3">
                        <div class="min-w-0">
                            <div class="rg-micro-upper">Valor imputado</div>
                            <div class="rg-modal-amount rg-num" id="tarjeta-valor">$0</div>
                            <div class="rg-micro rg-num mt-1">Monto original: <strong id="tarjeta-monto-orig">—</strong></div>
                        </div>
                        <span id="tarjeta-estado" class="rg-status-badge is-slate">—</span>
                    </div>

                    <div class="row g-2">
                        <div class="col-12">
                            <div class="rg-meta-box">
                                <div class="rg-meta-k">Tercero / origen</div>
                                <div class="rg-meta-v text-truncate" id="tarjeta-tercero">—</div>
                                <div class="rg-micro rg-num" id="tarjeta-doc">—</div>
                            </div>
                        </div>

                        <div class="col-6">
                            <div class="rg-meta-box h-100">
                                <div class="rg-meta-k">Tipo imputación</div>
                                <div><span class="rg-tag-lav" id="tarjeta-tipo-imputacion">—</span></div>
                            </div>
                        </div>

                        <div class="col-6">
                            <div class="rg-meta-box h-100">
                                <div class="rg-meta-k">Usuario responsable</div>
                                <div class="rg-meta-v text-truncate" id="tarjeta-usuario">—</div>
                            </div>
                        </div>

                        <div class="col-6">
                            <div class="rg-meta-box h-100">
                                <div class="rg-meta-k">Transacción</div>
                                <div class="rg-meta-v rg-num" id="tarjeta-transaccion">—</div>
                            </div>
                        </div>

                        <div class="col-6">
                            <div class="rg-meta-box h-100">
                                <div class="rg-meta-k">Fecha de pago</div>
                                <div class="rg-meta-v rg-num" id="tarjeta-fecha">—</div>
                            </div>
                        </div>

                        <div class="col-6">
                            <div class="rg-meta-box h-100">
                                <div class="rg-meta-k">Línea / obligación</div>
                                <div class="rg-meta-v is-sky text-truncate" id="tarjeta-linea">—</div>
                            </div>
                        </div>

                        <div class="col-6">
                            <div class="rg-meta-box h-100">
                                <div class="rg-meta-k">Cuota / CCO</div>
                                <div class="rg-meta-v rg-num">
                                    <span id="tarjeta-cuota">—</span> · <span id="tarjeta-cco">—</span>
                                </div>
                            </div>
                        </div>

                        <div class="col-12">
                            <div class="rg-meta-box">
                                <div class="rg-meta-k">Concepto contable</div>
                                <div class="rg-meta-v" id="tarjeta-concepto">—</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer rg-modal-foot justify-content-between gap-2 flex-wrap">
                    <div class="d-flex align-items-center gap-2">
                        <button type="button" id="btnSoporteModal" class="rg-btn-rose d-none">
                            <i class="fas fa-file-pdf me-1"></i>Soporte cartera
                        </button>
                        <button type="button" id="btnEcmModal" class="rg-btn-ghost d-none">
                            <i class="fas fa-paperclip me-1"></i>ECM
                        </button>
                    </div>

                    <div class="d-flex align-items-center gap-2 ms-auto">
                        <a href="#" id="btnEditarModal" class="rg-btn-ghost">
                            <i class="fas fa-pen me-1" style="font-size: 10px;"></i>Editar
                        </a>
                        <a href="#" id="btnIrFicha" class="rg-btn-sky-solid">
                            Ver registro <i class="fas fa-arrow-right ms-1" style="font-size: 9px;"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- ========================================================== --}}
    {{-- MODAL 2: VISOR DE SOPORTES                                 --}}
    {{-- ========================================================== --}}
    <div class="modal fade" id="modalVisorSoporte" tabindex="-1" aria-labelledby="visorSoporteTitulo" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-xl">
            <div class="modal-content rg-modal">
                <div class="modal-header rg-modal-head">
                    <div class="d-flex align-items-center gap-2 min-w-0">
                        <span class="rg-pdf-badge"><i class="fas fa-file-pdf"></i></span>
                        <h2 id="visorSoporteTitulo" class="rg-modal-title m-0 text-truncate">Soporte documental</h2>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <a href="#"
                           id="btnDescargarSoporte"
                           target="_blank"
                           rel="noopener noreferrer"
                           class="rg-btn-sky"
                           data-bs-toggle="tooltip"
                           title="Abrir en pestaña nueva">
                            <i class="fas fa-external-link-alt me-1"></i>Abrir externo
                        </a>
                        <button type="button" class="btn-close rg-btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                    </div>
                </div>
                <div class="modal-body p-0 position-relative rg-iframe-wrap">
                    <div id="iframe-loader" class="rg-iframe-loader">
                        <span class="rg-pulse-dot"></span>
                        <span>Cargando documento…</span>
                    </div>
                    <iframe id="visorSoporteFrame" src="" class="w-100 h-100 border-0 position-relative" style="z-index: 2;"></iframe>
                </div>
            </div>
        </div>
    </div>

    {{-- ========================================================== --}}
    {{-- ESTILOS SCOPED (NO AFECTA AL SIDEBAR NI AL LAYOUT GLOBAL)  --}}
    {{-- ========================================================== --}}
    <style>
        .rg-shell {
            color-scheme: light;

            --rg-bg: #f6f7fa;
            --rg-surface: #ffffff;
            --rg-border: #e3e7ee;
            --rg-border-2: #cbd5e1;

            --rg-ink: #1e293b;
            --rg-ink-2: #475569;
            --rg-ink-3: #586577;

            --rg-sky-bg: #e8f1ff;
            --rg-sky-bdr: #b8d1f7;
            --rg-sky-ink: #1e468a;
            --rg-sky-solid: #2b5cb0;
            --rg-sky-row: #f3f7ff;

            --rg-mint-bg: #e6f6ee;
            --rg-mint-bdr: #abdcc4;
            --rg-mint-ink: #145c3e;
            --rg-mint-solid: #1f7a55;
            --rg-mint-dot: #2e9c6f;

            --rg-lav-bg: #efeafd;
            --rg-lav-bdr: #c8bbf2;
            --rg-lav-ink: #44327c;

            --rg-peach-bg: #fdf0e6;
            --rg-peach-bdr: #e8c09d;
            --rg-peach-ink: #803f14;
            --rg-peach-solid: #b35c1e;

            --rg-rose-bg: #fceef0;
            --rg-rose-bdr: #f2c4cb;
            --rg-rose-ink: #9b2638;

            background-color: var(--rg-bg);
            color: var(--rg-ink);
            min-height: 92vh;
            font-size: 12px;
        }

        .rg-num { font-variant-numeric: tabular-nums; letter-spacing: -0.01em; }
        .rg-sep { color: #94a3b8; font-size: 11px; }

        .rg-tooltip .tooltip-inner {
            background-color: #1e293b !important;
            color: #ffffff !important;
            font-size: 11px;
            border-radius: 7px;
            padding: 5px 9px;
        }
        .rg-tooltip .tooltip-arrow::before {
            border-top-color: #1e293b !important;
            border-bottom-color: #1e293b !important;
        }

        .rg-brand-icon {
            width: 30px;
            height: 30px;
            border-radius: 8px;
            background: var(--rg-sky-bg);
            border: 1px solid var(--rg-sky-bdr);
            color: var(--rg-sky-ink);
            font-size: 13px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .rg-title {
            font-size: 1.05rem;
            font-weight: 700;
            letter-spacing: -0.02em;
            color: var(--rg-ink);
        }
        .rg-whisper-stats { font-size: 0.72rem; color: var(--rg-ink-2); }
        .rg-whisper-stats strong { color: var(--rg-ink); font-weight: 700; }

        .rg-section-kicker {
            font-size: 0.64rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: var(--rg-ink-3);
        }

        .rg-tag-lav, .rg-tag-slate {
            display: inline-flex;
            align-items: center;
            font-size: 0.62rem;
            font-weight: 700;
            padding: 1px 7px;
            border-radius: 5px;
            letter-spacing: 0.02em;
            flex-shrink: 0;
            white-space: nowrap;
        }
        .rg-tag-lav { background: var(--rg-lav-bg); color: var(--rg-lav-ink); border: 1px solid var(--rg-lav-bdr); }
        .rg-tag-slate { background: #f1f5f9; color: var(--rg-ink-2); border: 1px solid var(--rg-border-2); }

        .rg-kpi-strip {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            background: var(--rg-surface);
            border: 1px solid var(--rg-border);
            border-radius: 10px;
            overflow: hidden;
        }
        .rg-kpi-item {
            background: transparent;
            border: none;
            border-right: 1px solid var(--rg-border);
            padding: 0.62rem 0.9rem;
            text-align: left;
            cursor: pointer;
            transition: background-color 0.14s ease, box-shadow 0.14s ease;
        }
        .rg-kpi-item:last-child { border-right: none; }
        .rg-kpi-item:hover { background: #f8fafc; }
        .rg-kpi-item.is-active {
            background: var(--rg-sky-bg);
            box-shadow: inset 0 -2px 0 var(--rg-sky-solid);
        }
        .rg-kpi-label {
            display: block;
            font-size: 0.62rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: var(--rg-ink-3);
            margin-bottom: 2px;
        }
        .rg-kpi-value-row {
            display: flex;
            align-items: baseline;
            justify-content: space-between;
            gap: 8px;
            flex-wrap: wrap;
        }
        .rg-kpi-value { font-size: 1.15rem; font-weight: 700; color: var(--rg-ink); line-height: 1.15; }
        .rg-kpi-value.is-mint { color: var(--rg-mint-ink); }
        .rg-kpi-value.is-peach { color: var(--rg-peach-ink); }
        .rg-kpi-value.is-rose { color: var(--rg-rose-ink); }
        .rg-kpi-meta { font-size: 0.67rem; color: var(--rg-ink-2); }
        .rg-kpi-pill {
            display: inline-flex;
            align-items: center;
            gap: 3px;
            font-size: 0.64rem;
            font-weight: 700;
            padding: 1px 7px;
            border-radius: 999px;
        }
        .rg-kpi-pill.is-mint { background: var(--rg-mint-bg); color: var(--rg-mint-ink); border: 1px solid var(--rg-mint-bdr); }

        @media (max-width: 991.98px) {
            .rg-kpi-strip { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .rg-kpi-item:nth-child(2) { border-right: none; }
            .rg-kpi-item:nth-child(1),
            .rg-kpi-item:nth-child(2) { border-bottom: 1px solid var(--rg-border); }
        }

        .rg-chart-card {
            background: var(--rg-surface);
            border: 1px solid var(--rg-border);
            border-radius: 10px;
            padding: 0.7rem 0.9rem;
        }
        .rg-chart-title {
            font-size: 0.72rem;
            font-weight: 700;
            color: var(--rg-ink);
        }
        .rg-chart-wrap {
            position: relative;
            width: 100%;
            height: 185px;
        }

        .rg-btn-sky, .rg-btn-sky-solid, .rg-btn-ghost, .rg-btn-rose {
            border-radius: 7px;
            height: 32px;
            padding: 0 0.82rem;
            font-size: 0.73rem;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.14s ease;
            white-space: nowrap;
        }
        .rg-btn-sky {
            background: var(--rg-sky-bg);
            color: var(--rg-sky-ink);
            border: 1px solid var(--rg-sky-bdr);
            height: 34px;
        }
        .rg-btn-sky:hover { background: #d8e7ff; border-color: #93b8f3; color: var(--rg-sky-ink); }
        .rg-btn-sky-solid {
            background: var(--rg-sky-solid);
            color: #ffffff;
            border: 1px solid var(--rg-sky-solid);
        }
        .rg-btn-sky-solid:hover { filter: brightness(0.92); color: #ffffff; }
        .rg-btn-ghost {
            background: var(--rg-surface);
            color: var(--rg-ink);
            border: 1px solid var(--rg-border-2);
        }
        .rg-btn-ghost:hover { background: #eef2f6; border-color: #94a3b8; color: var(--rg-ink); }
        .rg-btn-rose {
            background: var(--rg-rose-bg);
            color: var(--rg-rose-ink);
            border: 1px solid var(--rg-rose-bdr);
        }
        .rg-btn-rose:hover { background: #f8dce0; border-color: #e49aa5; }

        .rg-icon-btn {
            width: 34px;
            height: 34px;
            border-radius: 7px;
            background: var(--rg-surface);
            border: 1px solid var(--rg-border-2);
            color: var(--rg-ink-2);
            font-size: 12px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            transition: all 0.14s ease;
            flex-shrink: 0;
        }
        .rg-icon-btn:hover { background: #eef2f6; color: var(--rg-ink); border-color: #94a3b8; }

        .rg-toolbar {
            position: relative;
            background: var(--rg-surface);
            border: 1px solid var(--rg-border);
            border-radius: 10px;
            padding: 0.45rem;
            overflow: hidden;
        }
        .rg-progress-line {
            position: absolute;
            top: 0;
            left: 0;
            height: 2px;
            width: 100%;
            opacity: 0;
            pointer-events: none;
            background: linear-gradient(90deg, transparent, var(--rg-sky-solid), var(--rg-mint-dot), transparent);
            background-size: 200% 100%;
            transition: opacity 0.15s ease;
        }
        .rg-progress-line.is-active {
            opacity: 1;
            animation: rgSlide 1.1s linear infinite;
        }
        @keyframes rgSlide {
            0% { background-position: 150% 0; }
            100% { background-position: -150% 0; }
        }
        .rg-toolbar-grid {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 0.45rem;
        }
        .rg-col-search { flex: 1 1 260px; min-width: 200px; }
        .rg-col-estado { width: 230px; flex-shrink: 0; }
        .rg-col-actions { flex-shrink: 0; }

        @media (max-width: 767.98px) {
            .rg-col-search { flex: 1 1 100%; }
            .rg-col-estado { flex: 1 1 auto; width: auto; }
        }

        .rg-input {
            color-scheme: light !important;
            display: block !important;
            width: 100% !important;
            height: 34px !important;
            min-height: 34px !important;
            padding: 0 10px !important;
            line-height: 32px !important;
            font-size: 12.5px !important;
            font-weight: 500 !important;
            color: #1e293b !important;
            -webkit-text-fill-color: #1e293b !important;
            background-color: #ffffff !important;
            border: 1px solid var(--rg-border-2) !important;
            border-radius: 7px !important;
            outline: none !important;
            transition: border-color 0.14s ease, box-shadow 0.14s ease;
        }
        .rg-input::placeholder {
            color: #64748b !important;
            -webkit-text-fill-color: #64748b !important;
            opacity: 1 !important;
        }
        .rg-input:focus {
            border-color: var(--rg-sky-solid) !important;
            box-shadow: 0 0 0 3px rgba(43, 92, 176, 0.14) !important;
        }
        .rg-select {
            appearance: none !important;
            -webkit-appearance: none !important;
            -moz-appearance: none !important;
            padding: 0 28px 0 10px !important;
            cursor: pointer;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='%23475569' stroke-width='2.5' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E") !important;
            background-repeat: no-repeat !important;
            background-position: right 9px center !important;
            background-size: 12px 12px !important;
        }
        .rg-select option { background-color: #ffffff !important; color: #1e293b !important; }

        .rg-search-wrap { position: relative; }
        .rg-search-ico {
            position: absolute;
            left: 10px;
            top: 50%;
            transform: translateY(-50%);
            font-size: 11px;
            color: var(--rg-ink-3);
            pointer-events: none;
            z-index: 2;
        }
        .rg-search-input { padding: 0 32px 0 29px !important; }
        .rg-search-clear {
            position: absolute;
            right: 6px;
            top: 50%;
            transform: translateY(-50%);
            width: 22px;
            height: 22px;
            border: none;
            border-radius: 50%;
            background: transparent;
            color: var(--rg-ink-2);
            font-size: 11px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            z-index: 2;
        }
        .rg-search-clear:hover { background: #e2e8f0; color: var(--rg-ink); }
        .rg-kbd {
            position: absolute;
            right: 8px;
            top: 50%;
            transform: translateY(-50%);
            font-size: 10px;
            font-family: inherit;
            color: var(--rg-ink-2);
            background: #f1f5f9;
            border: 1px solid var(--rg-border-2);
            border-radius: 4px;
            padding: 0 6px;
            line-height: 1.5;
            pointer-events: none;
        }

        .rg-pane {
            background: var(--rg-surface);
            border: 1px solid var(--rg-border);
            border-radius: 10px;
            min-height: 360px;
        }
        .rg-pane-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            padding: 0.5rem 0.8rem;
            border-bottom: 1px solid var(--rg-border);
            background: var(--rg-surface);
        }
        .rg-pane-title {
            font-size: 0.72rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: var(--rg-ink);
        }
        .rg-pane-meta { font-size: 0.7rem; font-weight: 600; color: var(--rg-ink-2); white-space: nowrap; }
        .rg-count-pill {
            font-size: 0.66rem;
            font-weight: 600;
            color: var(--rg-ink-2);
            background: #f1f5f9;
            border-radius: 999px;
            padding: 1px 8px;
        }

        .rg-scroll {
            overflow: auto;
            max-height: 60vh;
            scrollbar-width: thin;
            scrollbar-color: #cbd5e1 transparent;
        }
        .rg-scroll::-webkit-scrollbar { width: 7px; height: 7px; }
        .rg-scroll::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 999px; }
        .rg-scroll::-webkit-scrollbar-track { background: transparent; }

        .rg-table {
            min-width: 1460px;
            border-collapse: separate;
            border-spacing: 0;
            table-layout: fixed;
            color: var(--rg-ink);
        }
        .rg-table thead th {
            position: sticky;
            top: 0;
            z-index: 3;
            background: #f1f5f9;
            color: var(--rg-ink-2);
            font-size: 0.62rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            padding: 0.48rem 0.55rem;
            border-bottom: 1px solid var(--rg-border);
            white-space: nowrap;
        }
        .rg-table tbody td {
            padding: 0.44rem 0.55rem;
            border-bottom: 1px solid #eef2f6;
            vertical-align: middle;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            background-color: var(--rg-surface);
        }
        .rg-table tbody tr:last-child td { border-bottom: none; }

        .rg-trunc { max-width: 0; }
        .rg-cell-idx { font-size: 0.65rem; font-weight: 600; color: var(--rg-ink-3); }
        .rg-main-txt { font-size: 0.74rem; font-weight: 600; color: var(--rg-ink); line-height: 1.25; }
        .rg-main-txt.is-sky { color: var(--rg-sky-ink); }
        .rg-sub-strong { font-size: 0.72rem; font-weight: 600; color: var(--rg-ink-2); }
        .rg-sub-txt { font-size: 0.71rem; font-weight: 500; color: var(--rg-ink-2); }
        .rg-ref-txt { font-size: 0.73rem; font-weight: 700; color: var(--rg-sky-ink); }
        .rg-micro { font-size: 0.64rem; color: var(--rg-ink-3); line-height: 1.25; }
        .rg-micro-upper { font-size: 0.6rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; color: var(--rg-ink-3); }
        .rg-amount { font-size: 0.78rem; font-weight: 700; color: var(--rg-ink); }
        .rg-amount.is-mint { color: var(--rg-mint-ink); }

        .rg-row { cursor: pointer; transition: background-color 0.1s ease; }
        .rg-row:hover td { background-color: #f3f7fd !important; }
        .rg-row:focus-visible { outline: 2px solid var(--rg-sky-solid); outline-offset: -2px; }
        .rg-row.active-row td { background-color: var(--rg-sky-bg) !important; }
        .rg-row.active-row td:first-child { box-shadow: inset 3px 0 0 var(--rg-sky-solid); }
        .rg-row.is-search-hidden { display: none; }

        .rg-status-badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            border-radius: 999px;
            padding: 2px 8px;
            font-size: 0.64rem;
            font-weight: 700;
            border: 1px solid transparent;
            white-space: nowrap;
        }
        .rg-status-badge.is-mint { background: var(--rg-mint-bg); color: var(--rg-mint-ink); border-color: var(--rg-mint-bdr); }
        .rg-status-badge.is-sky { background: var(--rg-sky-bg); color: var(--rg-sky-ink); border-color: var(--rg-sky-bdr); }
        .rg-status-badge.is-peach { background: var(--rg-peach-bg); color: var(--rg-peach-ink); border-color: var(--rg-peach-bdr); }
        .rg-status-badge.is-rose { background: var(--rg-rose-bg); color: var(--rg-rose-ink); border-color: var(--rg-rose-bdr); }
        .rg-status-badge.is-slate { background: #f1f5f9; color: var(--rg-ink-2); border-color: var(--rg-border-2); }

        .rg-dot { width: 6px; height: 6px; border-radius: 50%; display: inline-block; flex-shrink: 0; }
        .rg-dot.is-mint { background: var(--rg-mint-dot); }
        .rg-dot.is-sky { background: var(--rg-sky-solid); }
        .rg-dot.is-peach { background: var(--rg-peach-solid); }
        .rg-dot.is-rose { background: var(--rg-rose-ink); }
        .rg-dot.is-slate { background: #94a3b8; }

        .rg-pdf-btn, .rg-edit-btn {
            width: 26px;
            height: 26px;
            border-radius: 7px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 11px;
            text-decoration: none;
            cursor: pointer;
            transition: all 0.13s ease;
        }
        .rg-pdf-btn {
            border: 1px solid var(--rg-rose-bdr);
            background: var(--rg-rose-bg);
            color: var(--rg-rose-ink);
        }
        .rg-pdf-btn:hover { background: #f8dce0; border-color: #e49aa5; }
        .rg-edit-btn {
            border: 1px solid var(--rg-border-2);
            background: var(--rg-surface);
            color: var(--rg-ink-2);
        }
        .rg-edit-btn:hover { background: var(--rg-sky-bg); color: var(--rg-sky-ink); border-color: var(--rg-sky-bdr); }
        .rg-no-file { color: #94a3b8; font-weight: 600; font-size: 12px; }

        .rg-mobile-card {
            display: block;
            background: var(--rg-surface);
            border: 1px solid var(--rg-border);
            border-radius: 9px;
            padding: 0.7rem 0.85rem;
            color: inherit;
        }
        .rg-mobile-card:hover { background: var(--rg-sky-row); border-color: var(--rg-sky-bdr); }

        .rg-table tbody td.rg-empty, .rg-empty {
            white-space: normal !important;
            text-align: center;
            padding: 3rem 1rem !important;
            background: var(--rg-surface) !important;
        }
        .rg-empty-title { font-size: 0.82rem; font-weight: 600; color: var(--rg-ink); }
        .rg-empty-sub { font-size: 0.72rem; color: var(--rg-ink-3); margin-top: 2px; }

        .rg-pane-foot {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            padding: 0.42rem 0.75rem;
            border-top: 1px solid var(--rg-border);
            background: var(--rg-surface);
        }
        .rg-foot-count { font-size: 0.69rem; color: var(--rg-ink-2); }
        .rg-foot-count strong { color: var(--rg-ink); }
        .rg-pagination .pagination { margin: 0; gap: 2px; }
        .rg-pagination .page-link {
            border: 1px solid transparent;
            border-radius: 5px !important;
            padding: 0.16rem 0.5rem;
            font-size: 0.7rem;
            color: var(--rg-ink-2);
            background: transparent;
        }
        .rg-pagination .page-link:hover { background: var(--rg-sky-bg); color: var(--rg-sky-ink); }
        .rg-pagination .page-item.active .page-link {
            background: var(--rg-sky-bg);
            color: var(--rg-sky-ink);
            border-color: var(--rg-sky-bdr);
            font-weight: 700;
        }
        .rg-pagination .page-item.disabled .page-link { color: #94a3b8; }

        #modalTarjetaRelaciones .rg-modal,
        #modalVisorSoporte .rg-modal {
            color-scheme: light;
            background: #ffffff;
            color: #1e293b;
            border: 1px solid #e3e7ee;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 18px 44px rgba(30, 41, 59, 0.18);
        }
        .rg-modal-head {
            padding: 0.75rem 1rem;
            border-bottom: 1px solid #e3e7ee;
            background: #ffffff;
        }
        .rg-modal-title { font-size: 0.92rem; font-weight: 700; color: #1e293b; line-height: 1.2; }
        .rg-modal-foot {
            padding: 0.65rem 1rem;
            border-top: 1px solid #e3e7ee;
            background: #f6f7fa;
        }
        .rg-pane-icon {
            width: 28px;
            height: 28px;
            border-radius: 7px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            flex-shrink: 0;
        }
        .rg-pane-icon.is-sky { background: #e8f1ff; color: #1e468a; border: 1px solid #b8d1f7; }
        .rg-pdf-badge {
            width: 28px;
            height: 28px;
            border-radius: 7px;
            background: #fceef0;
            border: 1px solid #f2c4cb;
            color: #9b2638;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 13px;
            flex-shrink: 0;
        }
        .rg-btn-close { filter: none !important; opacity: 0.7; }
        .rg-btn-close:hover { opacity: 1; }

        .rg-modal-hero {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            background: #e6f6ee;
            border: 1px solid #abdcc4;
            border-radius: 9px;
            padding: 0.7rem 0.9rem;
        }
        .rg-modal-amount { font-size: 1.4rem; font-weight: 700; color: #1e293b; line-height: 1.15; }
        .rg-meta-box {
            background: #f6f7fa;
            border: 1px solid #e3e7ee;
            border-radius: 8px;
            padding: 0.45rem 0.65rem;
        }
        .rg-meta-k {
            font-size: 0.59rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #586577;
            margin-bottom: 1px;
        }
        .rg-meta-v { font-size: 0.77rem; font-weight: 600; color: #1e293b; line-height: 1.3; }
        .rg-meta-v.is-sky { color: #1e468a; }

        .rg-iframe-wrap { height: 76vh; background: #eef2f6; }
        .rg-iframe-loader {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            z-index: 1;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 0.76rem;
            font-weight: 600;
            color: #475569;
        }
        .rg-pulse-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: #2b5cb0;
            animation: rgPulse 1s ease-in-out infinite;
        }
        @keyframes rgPulse {
            0%, 100% { opacity: 0.35; transform: scale(0.9); }
            50% { opacity: 1; transform: scale(1.1); }
        }
    </style>

    {{-- ========================================================== --}}
    {{-- SCRIPTS: TIEMPO REAL, GRÁFICOS PASTEL Y MODALES            --}}
    {{-- ========================================================== --}}
    <script>
        (function () {
            let modalDetalle = null;
            let modalVisor = null;
            let abortCtrl = null;
            let debounceTimer = null;

            const normText = (str) => String(str ?? '')
                .toLowerCase()
                .normalize('NFD')
                .replace(/[\u0300-\u036f]/g, '')
                .replace(/\s+/g, ' ')
                .trim();

            const onlyDigits = (str) => String(str ?? '').replace(/\D+/g, '');

            document.addEventListener('DOMContentLoaded', function () {
                const root = document.getElementById('rgRoot');
                const dashboardPanel = document.getElementById('rgDashboardPanel');
                const btnToggleDash = document.getElementById('btnToggleDashboard');
                const btnToggleDashTxt = document.getElementById('btnToggleDashboardTxt');

                const filterForm = document.getElementById('imputacionFilterForm');
                const liveSearch = document.getElementById('liveSearchImputaciones');
                const btnClearSearch = document.getElementById('btnClearSearch');
                const searchKbd = document.getElementById('searchKbd');
                const selectEstado = document.getElementById('selectEstado');
                const btnResetFiltros = document.getElementById('btnResetFiltros');
                const progressLine = document.getElementById('rgProgressLine');
                const ajaxContainer = document.getElementById('ajaxImputacionContainer');

                const modalDetalleEl = document.getElementById('modalTarjetaRelaciones');
                const modalVisorEl = document.getElementById('modalVisorSoporte');
                const iframeEl = document.getElementById('visorSoporteFrame');
                const iframeLoader = document.getElementById('iframe-loader');

                if (window.bootstrap && bootstrap.Modal) {
                    if (modalDetalleEl) modalDetalle = bootstrap.Modal.getOrCreateInstance(modalDetalleEl);
                    if (modalVisorEl) {
                        modalVisor = bootstrap.Modal.getOrCreateInstance(modalVisorEl);
                        modalVisorEl.addEventListener('hidden.bs.modal', () => {
                            if (iframeEl) iframeEl.setAttribute('src', '');
                            if (iframeLoader) iframeLoader.style.display = 'inline-flex';
                        });
                    }
                }
                if (iframeEl && iframeLoader) {
                    iframeEl.addEventListener('load', () => {
                        if (iframeEl.getAttribute('src')) iframeLoader.style.display = 'none';
                    });
                }

                // Tooltips seguros con limpieza en cada reemplazo AJAX
                function disposeTooltips(scope) {
                    if (!window.bootstrap || !bootstrap.Tooltip || !scope) return;
                    scope.querySelectorAll('[data-bs-toggle="tooltip"]').forEach((el) => {
                        const inst = bootstrap.Tooltip.getInstance(el);
                        if (inst) inst.dispose();
                    });
                }

                function initTooltips(scope) {
                    if (!window.bootstrap || !bootstrap.Tooltip || !scope) return;
                    scope.querySelectorAll('[data-bs-toggle="tooltip"]').forEach((el) => {
                        if (bootstrap.Tooltip.getInstance(el)) return;
                        new bootstrap.Tooltip(el, {
                            container: 'body',
                            trigger: 'hover focus',
                            customClass: 'rg-tooltip'
                        });
                    });
                }

                function syncSearchControls() {
                    const hasText = Boolean(liveSearch && liveSearch.value.trim().length > 0);
                    if (btnClearSearch) btnClearSearch.classList.toggle('d-none', !hasText);
                    if (searchKbd) searchKbd.classList.toggle('d-lg-none', hasText);
                }

                function syncKpiActive() {
                    const curEstado = selectEstado ? selectEstado.value : '';
                    document.querySelectorAll('.js-kpi-filter').forEach((btn) => {
                        btn.classList.toggle('is-active', btn.dataset.estado === curEstado && curEstado !== '');
                    });
                }

                function syncPageStats() {
                    const stats = document.getElementById('rgPageStats');
                    if (!stats) return;
                    const hdrTotal = document.getElementById('hdrTotal');
                    const hdrSum = document.getElementById('hdrSumPagina');
                    if (hdrTotal) hdrTotal.textContent = stats.dataset.total || '0';
                    if (hdrSum) hdrSum.textContent = stats.dataset.sum || '$0';
                }

                // Toggle resumen analítico
                if (btnToggleDash && dashboardPanel) {
                    btnToggleDash.addEventListener('click', () => {
                        const hidden = dashboardPanel.classList.toggle('d-none');
                        btnToggleDash.setAttribute('aria-expanded', hidden ? 'false' : 'true');
                        if (btnToggleDashTxt) {
                            btnToggleDashTxt.textContent = hidden ? 'Mostrar resumen' : 'Ocultar resumen';
                        }
                    });
                }

                // Filtrado instantáneo en cliente (0 ms)
                function applyClientFilter() {
                    const rows = Array.from(document.querySelectorAll('#tbodyImputaciones tr.rg-row'));
                    const qRaw = liveSearch ? liveSearch.value : '';
                    const qNorm = normText(qRaw);
                    const qDigits = onlyDigits(qRaw);
                    const estVal = selectEstado ? selectEstado.value : '';

                    let visible = 0;
                    rows.forEach((row) => {
                        let ok = true;
                        if (estVal) ok = row.dataset.estado === estVal;
                        if (ok && qNorm) {
                            const hay = normText(row.dataset.search || row.textContent || '');
                            ok = hay.includes(qNorm) || (qDigits.length >= 2 && onlyDigits(hay).includes(qDigits));
                        }
                        row.classList.toggle('is-search-hidden', !ok);
                        if (ok) visible++;
                    });

                    const emptyRow = document.getElementById('emptyClientRow');
                    if (emptyRow) {
                        emptyRow.classList.toggle('d-none', !(rows.length > 0 && visible === 0));
                    }
                }

                // Sincronización AJAX del fragmento de imputaciones
                function buildFilterUrl() {
                    const base = filterForm ? filterForm.getAttribute('action') : window.location.pathname;
                    const url = new URL(base, window.location.origin);
                    if (liveSearch && liveSearch.value.trim() !== '') {
                        url.searchParams.set('search', liveSearch.value.trim());
                    }
                    if (selectEstado && selectEstado.value) {
                        url.searchParams.set('estado_conciliacion', selectEstado.value);
                    }
                    return url.toString();
                }

                async function fetchFragment(targetUrl) {
                    if (abortCtrl) abortCtrl.abort();
                    abortCtrl = new AbortController();

                    if (progressLine) progressLine.classList.add('is-active');

                    try {
                        const res = await fetch(targetUrl, {
                            method: 'GET',
                            signal: abortCtrl.signal,
                            headers: { 'X-Requested-With': 'XMLHttpRequest' }
                        });
                        if (!res.ok) throw new Error('HTTP ' + res.status);

                        const html = await res.text();
                        disposeTooltips(ajaxContainer);
                        ajaxContainer.innerHTML = html;

                        syncPageStats();
                        initTooltips(ajaxContainer);

                        try {
                            window.history.replaceState(null, '', targetUrl);
                        } catch (_) {}
                    } catch (err) {
                        if (err.name === 'AbortError') return;
                        console.warn('Error al sincronizar imputaciones:', err);
                    } finally {
                        if (progressLine) progressLine.classList.remove('is-active');
                    }
                }

                function scheduleFetch(delay = 0) {
                    clearTimeout(debounceTimer);
                    debounceTimer = setTimeout(() => fetchFragment(buildFilterUrl()), delay);
                }

                function setEstadoAndFilter(newEstado) {
                    if (!selectEstado) return;
                    const nextVal = (selectEstado.value === newEstado && newEstado !== '') ? '' : newEstado;
                    selectEstado.value = nextVal;
                    syncKpiActive();
                    applyClientFilter();
                    scheduleFetch(0);
                }

                if (liveSearch) {
                    liveSearch.addEventListener('input', () => {
                        syncSearchControls();
                        applyClientFilter();
                        scheduleFetch(220);
                    });
                }

                if (btnClearSearch) {
                    btnClearSearch.addEventListener('click', () => {
                        liveSearch.value = '';
                        syncSearchControls();
                        applyClientFilter();
                        scheduleFetch(0);
                        liveSearch.focus();
                    });
                }

                if (selectEstado) {
                    selectEstado.addEventListener('change', () => {
                        syncKpiActive();
                        applyClientFilter();
                        scheduleFetch(0);
                    });
                }

                if (filterForm) {
                    filterForm.addEventListener('submit', (e) => {
                        e.preventDefault();
                        scheduleFetch(0);
                    });
                }

                if (btnResetFiltros) {
                    btnResetFiltros.addEventListener('click', (e) => {
                        e.preventDefault();
                        if (liveSearch) liveSearch.value = '';
                        if (selectEstado) selectEstado.value = '';
                        syncSearchControls();
                        syncKpiActive();
                        applyClientFilter();
                        fetchFragment(btnResetFiltros.getAttribute('href'));
                    });
                }

                document.querySelectorAll('.js-kpi-filter').forEach((btn) => {
                    btn.addEventListener('click', () => {
                        setEstadoAndFilter(btn.dataset.estado || '');
                    });
                });

                window.abrirModalSoporte = function (url, titulo) {
                    if (!url || url === '#') return;
                    if (modalDetalle && modalDetalleEl?.classList.contains('show')) {
                        modalDetalle.hide();
                    }
                    const titleEl = document.getElementById('visorSoporteTitulo');
                    const extBtn = document.getElementById('btnDescargarSoporte');
                    if (titleEl) titleEl.textContent = titulo || 'Soporte documental';
                    if (extBtn) extBtn.href = url;
                    if (iframeLoader) iframeLoader.style.display = 'inline-flex';
                    if (iframeEl) iframeEl.setAttribute('src', url);
                    if (modalVisor) modalVisor.show();
                };

                function abrirDetalleDesdeFila(row) {
                    if (!row || !row.dataset.ficha) return;

                    document.querySelectorAll('#tbodyImputaciones .rg-row.active-row').forEach((r) => r.classList.remove('active-row'));
                    row.classList.add('active-row');

                    try {
                        const data = JSON.parse(row.dataset.ficha);
                        document.getElementById('tarjeta-recibo-sub').textContent = 'Recibo #' + (data.recibo ?? '—');
                        document.getElementById('tarjeta-valor').textContent = '$' + (data.valor ?? '0');
                        document.getElementById('tarjeta-monto-orig').textContent =
                            data.monto_orig && data.monto_orig !== 'N/A' ? '$' + data.monto_orig : 'N/A';

                        const estadoBadge = document.getElementById('tarjeta-estado');
                        if (estadoBadge) {
                            estadoBadge.className = 'rg-status-badge is-' + (data.tone || 'slate');
                            estadoBadge.textContent = data.estado || '—';
                        }

                        document.getElementById('tarjeta-tercero').textContent = data.tercero || '—';
                        document.getElementById('tarjeta-doc').textContent = 'ID: ' + (data.doc_tercero || '—');
                        document.getElementById('tarjeta-tipo-imputacion').textContent = data.tipo_imputacion || 'N/A';
                        document.getElementById('tarjeta-usuario').textContent = data.usuario || 'Sistema';
                        document.getElementById('tarjeta-transaccion').textContent = 'Tx-' + (data.transaccion ?? '—');
                        document.getElementById('tarjeta-fecha').textContent = data.fecha_pago || 'N/A';
                        document.getElementById('tarjeta-linea').textContent = data.linea || 'N/A';
                        document.getElementById('tarjeta-cuota').textContent = 'Cuota ' + (data.cuota ?? 'N/A');
                        document.getElementById('tarjeta-cco').textContent = 'CCO ' + (data.cco ?? 'N/A');
                        document.getElementById('tarjeta-concepto').textContent = data.concepto || '—';

                        document.getElementById('btnIrFicha').href = data.url_show || '#';
                        document.getElementById('btnEditarModal').href = data.url_edit || '#';

                        const btnSoporte = document.getElementById('btnSoporteModal');
                        if (data.soporte_url) {
                            btnSoporte.classList.remove('d-none');
                            btnSoporte.onclick = () => window.abrirModalSoporte(data.soporte_url, 'Soporte Tx-' + data.transaccion);
                        } else {
                            btnSoporte.classList.add('d-none');
                            btnSoporte.onclick = null;
                        }

                        const btnEcm = document.getElementById('btnEcmModal');
                        if (data.ecm_url) {
                            btnEcm.classList.remove('d-none');
                            btnEcm.onclick = () => window.abrirModalSoporte(data.ecm_url, 'Soporte ECM #' + data.recibo);
                        } else {
                            btnEcm.classList.add('d-none');
                            btnEcm.onclick = null;
                        }

                        if (modalDetalle) modalDetalle.show();
                    } catch (err) {
                        console.error('Error al leer detalle de la fila:', err);
                    }
                }

                if (ajaxContainer) {
                    ajaxContainer.addEventListener('click', (e) => {
                        const pdfBtn = e.target.closest('.js-open-soporte');
                        if (pdfBtn) {
                            e.stopPropagation();
                            window.abrirModalSoporte(pdfBtn.dataset.soporteUrl, pdfBtn.dataset.soporteTitle);
                            return;
                        }

                        if (e.target.closest('.rg-edit-btn')) {
                            e.stopPropagation();
                            return;
                        }

                        const pageLink = e.target.closest('.rg-pagination a.page-link');
                        if (pageLink && pageLink.href) {
                            e.preventDefault();
                            fetchFragment(pageLink.href);
                            return;
                        }

                        const row = e.target.closest('#tbodyImputaciones tr.rg-row');
                        if (row) abrirDetalleDesdeFila(row);
                    });

                    ajaxContainer.addEventListener('keydown', (e) => {
                        const row = e.target.closest('#tbodyImputaciones tr.rg-row');
                        if (row && (e.key === 'Enter' || e.key === ' ')) {
                            e.preventDefault();
                            abrirDetalleDesdeFila(row);
                        }
                    });
                }

                document.addEventListener('keydown', (e) => {
                    const tag = (document.activeElement?.tagName || '').toLowerCase();
                    const typing = tag === 'input' || tag === 'textarea' || tag === 'select';
                    if (e.key === '/' && !typing && liveSearch) {
                        e.preventDefault();
                        liveSearch.focus();
                    } else if (
                        e.key === 'Escape' &&
                        document.activeElement === liveSearch &&
                        liveSearch.value !== '' &&
                        !modalDetalleEl?.classList.contains('show') &&
                        !modalVisorEl?.classList.contains('show')
                    ) {
                        liveSearch.value = '';
                        syncSearchControls();
                        applyClientFilter();
                        scheduleFetch(0);
                    }
                });

                function initDashboardCharts() {
                    if (typeof Chart === 'undefined') return;
                    Chart.defaults.font.family = "system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif";
                    Chart.defaults.color = '#64748b';

                    const recaudoCanvas = document.getElementById('recaudoChart');
                    if (recaudoCanvas) {
                        const ctx = recaudoCanvas.getContext('2d');
                        const grad = ctx.createLinearGradient(0, 0, 0, 185);
                        grad.addColorStop(0, 'rgba(43, 92, 176, 0.16)');
                        grad.addColorStop(1, 'rgba(43, 92, 176, 0.01)');

                        new Chart(ctx, {
                            type: 'line',
                            data: {
                                labels: ['Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb', 'Dom'],
                                datasets: [{
                                    label: 'Ingresos ($M)',
                                    data: [12, 19, 15, 25, 22, 30, 28],
                                    borderColor: '#2b5cb0',
                                    backgroundColor: grad,
                                    fill: true,
                                    tension: 0.38,
                                    borderWidth: 2,
                                    pointRadius: 3,
                                    pointHoverRadius: 5,
                                    pointBackgroundColor: '#ffffff',
                                    pointBorderColor: '#2b5cb0',
                                    pointBorderWidth: 2
                                }]
                            },
                            options: {
                                responsive: true,
                                maintainAspectRatio: false,
                                interaction: { mode: 'index', intersect: false },
                                plugins: {
                                    legend: { display: false },
                                    tooltip: {
                                        backgroundColor: '#1e293b',
                                        padding: 8,
                                        cornerRadius: 7,
                                        displayColors: false
                                    }
                                },
                                scales: {
                                    y: {
                                        beginAtZero: true,
                                        border: { display: false },
                                        grid: { color: '#eef2f6' },
                                        ticks: { font: { size: 11 } }
                                    },
                                    x: {
                                        border: { display: false },
                                        grid: { display: false },
                                        ticks: { font: { size: 11 } }
                                    }
                                }
                            }
                        });
                    }

                    const estadoCanvas = document.getElementById('estadoChart');
                    if (estadoCanvas) {
                        const sliceToEstado = ['Conciliado_Auto', 'Conciliado_Manual', 'Pendiente'];
                        new Chart(estadoCanvas.getContext('2d'), {
                            type: 'doughnut',
                            data: {
                                labels: ['Automático', 'Manual', 'Pendiente'],
                                datasets: [{
                                    data: [75, 15, 10],
                                    backgroundColor: ['#2e9c6f', '#2b5cb0', '#d9915b'],
                                    hoverOffset: 4,
                                    borderWidth: 2,
                                    borderColor: '#ffffff',
                                    cutout: '72%'
                                }]
                            },
                            options: {
                                responsive: true,
                                maintainAspectRatio: false,
                                onClick: (_evt, elements) => {
                                    if (!elements || !elements.length) return;
                                    const targetEstado = sliceToEstado[elements[0].index];
                                    if (targetEstado) setEstadoAndFilter(targetEstado);
                                },
                                plugins: {
                                    legend: {
                                        position: 'bottom',
                                        labels: {
                                            boxWidth: 8,
                                            boxHeight: 8,
                                            usePointStyle: true,
                                            padding: 12,
                                            font: { size: 11, weight: '600' },
                                            color: '#475569'
                                        }
                                    },
                                    tooltip: {
                                        backgroundColor: '#1e293b',
                                        padding: 8,
                                        cornerRadius: 7
                                    }
                                }
                            }
                        });
                    }
                }

                syncSearchControls();
                syncKpiActive();
                syncPageStats();
                initTooltips(root);
                initDashboardCharts();
            });
        })();
    </script>
</x-base-layout>
