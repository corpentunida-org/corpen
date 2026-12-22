<x-base-layout>
    @include('partials.contabilidad-recaudo-sidebar')
    @php
        $esGlobal = isset($is_global) && $is_global;
        $periodoVal = $periodo ?? '';
        $estadoVal = $estado ?? '';
        $bancoIdVal = $banco_id ?? '';
        $searchVal = $search ?? '';
        $periodoCompacto = str_replace('-', '', $periodoVal);
        $etiquetaPeriodo = $esGlobal ? 'HISTÓRICO' : ($periodoCompacto ?: 'ACTUAL');

        $cntOk = 0;
        $cntSinRecibo = 0;
        $cntPendiente = 0;
        $sumMontoPagina = 0.0;
        $sumImputadoPagina = 0.0;
    @endphp

    <div class="ex-shell flex-grow-1 d-flex flex-column py-3 px-3 px-lg-4" id="exRoot">

        {{-- ========================================================== --}}
        {{-- 1. BARRA SUPERIOR COMPACTA                                 --}}
        {{-- ========================================================== --}}
        <header class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
            <div class="d-flex align-items-center gap-2 min-w-0">
                <span class="ex-brand-icon" aria-hidden="true">
                    <i class="fas fa-file-invoice-dollar"></i>
                </span>

                <h1 class="ex-title m-0 text-truncate">Extractos Bancarios</h1>

                <span class="ex-pill-mint d-none d-sm-inline-flex" data-bs-toggle="tooltip" title="Soportes almacenados en S3 con acceso seguro">
                    <i class="fas fa-lock" style="font-size: 9px;"></i>S3 Seguro
                </span>
            </div>

            <div class="d-flex align-items-center gap-2 flex-wrap">
                {{-- Métricas discretas (se sincronizan con cada carga AJAX) --}}
                <div class="ex-whisper-stats d-none d-lg-flex align-items-center gap-2 me-1 ex-num" id="exWhisperStats">
                    <span>Total <strong id="hdrTotal">{{ number_format($extractos->total(), 0, ',', '.') }}</strong></span>
                    <span class="ex-sep">·</span>
                    <span data-bs-toggle="tooltip" title="Suma de montos bancarios en la página actual">
                        Página <strong id="hdrSumPagina">$0</strong>
                    </span>
                </div>

                <a href="{{ route('contabilidad.extractos.importar') }}" class="ex-btn-ghost">
                    <i class="fas fa-cloud-upload-alt me-1"></i>Importar extractos
                </a>

                <a href="{{ route('contabilidad.extractos.conciliacion') }}" class="ex-btn-sky-solid">
                    <i class="fas fa-compress-arrows-alt me-1"></i>Identificación de pagos
                </a>
            </div>
        </header>

        {{-- ========================================================== --}}
        {{-- 2. BARRA ÚNICA DE FILTROS (EN TIEMPO REAL)                 --}}
        {{-- ========================================================== --}}
        <form method="GET"
              action="{{ route('contabilidad.extractos.index') }}"
              id="form-master-filter"
              class="ex-toolbar mb-2"
              autocomplete="off">

            {{-- Línea sutil de actividad (sin spinner) --}}
            <div class="ex-progress-line" id="exProgressLine" aria-hidden="true"></div>

            <div class="ex-toolbar-grid">
                {{-- Búsqueda Libre --}}
                <div class="ex-search-wrap ex-col-search">
                    <i class="fas fa-search ex-search-ico" aria-hidden="true"></i>
                    <input type="text"
                           id="inputSearch"
                           name="search"
                           value="{{ $searchVal }}"
                           class="ex-input ex-search-input w-100"
                           placeholder="Buscar hash, cédula, valor, recibo o usuario...">
                    <button type="button"
                            id="btnClearSearch"
                            class="ex-search-clear {{ $searchVal !== '' ? '' : 'd-none' }}"
                            aria-label="Borrar búsqueda"
                            title="Borrar búsqueda">
                        <i class="fas fa-times"></i>
                    </button>
                    <kbd class="ex-kbd d-none d-lg-inline-flex {{ $searchVal !== '' ? 'd-lg-none' : '' }}" id="searchKbd">/</kbd>
                </div>

                {{-- Periodo --}}
                <div class="ex-col-month">
                    <input type="month"
                           name="periodo"
                           id="periodoInput"
                           value="{{ $periodoVal }}"
                           aria-label="Periodo a consultar"
                           class="ex-input ex-num w-100 {{ $esGlobal ? 'is-dimmed' : '' }}"
                           tabindex="{{ $esGlobal ? '-1' : '0' }}">
                </div>

                {{-- Estado --}}
                <div class="ex-col-estado">
                    <select name="estado"
                            id="selectEstado"
                            aria-label="Estado de identificación de pagos"
                            class="ex-input ex-select w-100">
                        <option value="">Cualquier estado</option>
                        <option value="Pendiente" {{ $estadoVal === 'Pendiente' ? 'selected' : '' }}>Pendientes</option>
                        <option value="Conciliados" {{ $estadoVal === 'Conciliados' ? 'selected' : '' }}>Pagos identificados</option>
                    </select>
                </div>

                {{-- Cuenta Bancaria --}}
                <div class="ex-col-bank">
                    <select name="banco_id"
                            id="selectBanco"
                            aria-label="Cuenta bancaria"
                            class="ex-input ex-select w-100">
                        <option value="" data-banco-name="">Todas las cuentas</option>
                        @foreach($cuentas as $cuenta)
                            @php
                                $ult4 = $cuenta->numero_cuenta ? ' · ' . substr((string) $cuenta->numero_cuenta, -4) : '';
                                $bancoLower = mb_strtolower(trim((string) $cuenta->banco));
                            @endphp
                            <option value="{{ $cuenta->id }}"
                                    data-banco-name="{{ $bancoLower }}"
                                    {{ (string) $bancoIdVal === (string) $cuenta->id ? 'selected' : '' }}>
                                {{ $cuenta->banco }}{{ $ult4 }}
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- Acciones + Switch Global --}}
                <div class="d-flex align-items-center gap-2 ex-col-actions">
                    <button type="submit" class="ex-btn-sky">Filtrar</button>

                    <a href="{{ route('contabilidad.extractos.index') }}"
                       id="btnResetFiltros"
                       class="ex-icon-btn"
                       aria-label="Limpiar todos los filtros"
                       data-bs-toggle="tooltip"
                       title="Limpiar filtros">
                        <i class="fas fa-times"></i>
                    </a>

                    <label class="ex-global-pill {{ $esGlobal ? 'is-on' : '' }}"
                           id="labelGlobalPill"
                           data-bs-toggle="tooltip"
                           title="Ignora el mes y busca en toda la base histórica">
                        <input class="form-check-input ex-switch m-0"
                               type="checkbox"
                               role="switch"
                               name="is_global"
                               value="1"
                               id="isGlobalCheck"
                               {{ $esGlobal ? 'checked' : '' }}>
                        <span id="labelGlobalText">{{ $esGlobal ? 'Global activo' : 'Global' }}</span>
                    </label>
                </div>
            </div>
        </form>

        {{-- ========================================================== --}}
        {{-- 3. GRID DE AUDITORÍA (ESTILO HOJA COMPACTA)                --}}
        {{-- ========================================================== --}}
        <section class="ex-pane d-flex flex-column flex-grow-1 overflow-hidden" id="exGridPane">

            {{-- Cabecera del Panel + Leyenda Interactiva --}}
            <div class="ex-pane-head flex-wrap">
                <div class="d-flex align-items-center gap-2 flex-wrap min-w-0">
                    <span class="ex-pane-title">Movimientos</span>
                    <span class="ex-tag-sky js-periodo-label" data-periodo="{{ $periodoCompacto ?: 'ACTUAL' }}">
                        {{ $etiquetaPeriodo }}
                    </span>
                    <span class="ex-count-pill ex-num">{{ number_format($extractos->total(), 0, ',', '.') }} reg.</span>

                    {{-- Leyenda clicable (filtro instantáneo de tonalidad en la página) --}}
                    <div class="ex-legend d-flex align-items-center gap-1 ms-md-2" role="group" aria-label="Filtrar por estado de recibo">
                        <button type="button" class="ex-legend-btn is-mint" data-group="ok" aria-pressed="false" title="Mostrar solo identificados con recibo">
                            <span class="ex-dot is-mint"></span>Con recibo <span class="ex-num" id="legOk">0</span>
                        </button>
                        <button type="button" class="ex-legend-btn is-peach" data-group="sin_recibo" aria-pressed="false" title="Mostrar solo identificados sin recibo">
                            <span class="ex-dot is-peach"></span>Sin recibo <span class="ex-num" id="legSin">0</span>
                        </button>
                        <button type="button" class="ex-legend-btn is-slate" data-group="pendiente" aria-pressed="false" title="Mostrar solo pendientes">
                            <span class="ex-dot is-slate"></span>Pendiente <span class="ex-num" id="legPend">0</span>
                        </button>
                    </div>

                    <span id="js-filter-active" class="ex-tag-peach d-none">
                        Filtro local <span class="ex-num" id="localVisibleCount">0</span>
                        <button type="button" id="btnClearLocalInline" class="ex-tag-close" aria-label="Quitar filtros locales">×</button>
                    </span>
                </div>

                <div class="ex-pane-meta ex-num">
                    Pág. {{ $extractos->currentPage() }} de {{ $extractos->lastPage() }}
                </div>
            </div>

            {{-- Tabla Scrollable --}}
            <div class="table-responsive flex-grow-1 ex-scroll" id="table-container">
                <table class="ex-table w-100" id="main-table">
                    <thead>
                        <tr class="ex-head-titles">
                            <th style="width: 36px;" class="text-center" aria-label="Desplegar detalle"></th>
                            <th style="width: 42px;" class="text-center">#</th>
                            <th style="width: 90px;">Fecha</th>
                            <th style="width: 175px;">Entidad bancaria</th>
                            <th style="width: 128px;">Ref. cliente</th>
                            <th style="width: 140px;">Oficina / origen</th>
                            <th style="width: 185px;">Línea afectada</th>
                            <th style="width: 112px;">Tipología</th>
                            <th style="width: 118px;" class="text-end">Monto ($)</th>
                            <th style="width: 130px;">Recibo</th>
                            <th style="width: 118px;" class="text-end">Valor recibo</th>
                            <th style="width: 145px;">Usuario recaudo</th>
                            <th style="width: 118px;" class="text-center">Estado</th>
                            <th style="width: 68px;" class="text-center">Soporte</th>
                        </tr>
                        <tr class="ex-filter-row">
                            <td></td>
                            <td></td>
                            <td><div class="ex-fw"><input type="text" class="ex-col-filter" data-col="2" placeholder="Fecha..." aria-label="Filtrar fecha"></div></td>
                            <td><div class="ex-fw"><input type="text" class="ex-col-filter" data-col="3" placeholder="Entidad..." aria-label="Filtrar entidad"></div></td>
                            <td><div class="ex-fw"><input type="text" class="ex-col-filter" data-col="4" placeholder="Ref..." aria-label="Filtrar referencia"></div></td>
                            <td><div class="ex-fw"><input type="text" class="ex-col-filter" data-col="5" placeholder="Origen..." aria-label="Filtrar origen"></div></td>
                            <td><div class="ex-fw"><input type="text" class="ex-col-filter" data-col="6" placeholder="Línea..." aria-label="Filtrar línea"></div></td>
                            <td><div class="ex-fw"><input type="text" class="ex-col-filter" data-col="7" placeholder="Tipo..." aria-label="Filtrar tipología"></div></td>
                            <td><div class="ex-fw"><input type="text" class="ex-col-filter text-end" data-col="8" placeholder="Monto..." aria-label="Filtrar monto"></div></td>
                            <td><div class="ex-fw"><input type="text" class="ex-col-filter" data-col="9" placeholder="Recibo..." aria-label="Filtrar recibo"></div></td>
                            <td><div class="ex-fw"><input type="text" class="ex-col-filter text-end" data-col="10" placeholder="Valor..." aria-label="Filtrar valor recibo"></div></td>
                            <td><div class="ex-fw"><input type="text" class="ex-col-filter" data-col="11" placeholder="Usuario..." aria-label="Filtrar usuario"></div></td>
                            <td colspan="2" class="text-center">
                                <button type="button" id="btnClearColFilters" class="ex-clear-cols-btn d-none" title="Limpiar filtros de columna">
                                    Limpiar
                                </button>
                            </td>
                        </tr>
                    </thead>

                    <tbody id="tbodyExtractos">
                        @forelse($extractos as $index => $movimiento)
                            @php
                            $transaccionId = (string) $movimiento->id_transaccion;
                            $comprobante = $comprobantesPorTransaccion[$transaccionId] ?? null;
                            $imputacion = $imputacionesPorTransaccion[$transaccionId] ?? null;

                                $isConciliado = str_contains((string) $movimiento->estado_conciliacion, 'Conciliado');
                                $hasRecibo = $imputacion && !empty($imputacion->id_recibo);
                                $hasSoporte = $comprobante && !empty($comprobante->url_archivo) && $comprobante->url_archivo !== '#';

                                $montoRaw = (float) $movimiento->valor_ingreso;
                                $montoFormat = number_format($montoRaw, 0, ',', '.');
                                $fechaFormat = $movimiento->fecha_movimiento ? $movimiento->fecha_movimiento->format('d/m/Y') : '—';
                                $valorImputadoRaw = $imputacion ? (float) $imputacion->valor_imputado : 0.0;
                                $valorImputadoFormat = $imputacion ? number_format($valorImputadoRaw, 0, ',', '.') : null;

                                $cuentaObj = $movimiento->cuentaBancaria;
                                $bancoNombre = optional($cuentaObj)->banco ?? 'N/A';
                                $bancoIdRow = optional($cuentaObj)->id ?? '';
                                $ctaUlt4 = substr((string) (optional($cuentaObj)->numero_cuenta ?? '0000'), -4);

                                $reciboTexto = $imputacion
                                    ? ($imputacion->tipo . ($imputacion->id_recibo ? ' · ' . $imputacion->id_recibo : ''))
                                    : '';

                                $sumMontoPagina += $montoRaw;
                                $sumImputadoPagina += $valorImputadoRaw;

                                if ($isConciliado) {
                                    if ($hasRecibo) {
                                        $estadoGrupo = 'ok';
                                        $rowColorClass = 'row-identificado-ok';
                                        $cntOk++;
                                    } else {
                                        $estadoGrupo = 'sin_recibo';
                                        $rowColorClass = 'row-identificado-sin-recibo';
                                        $cntSinRecibo++;
                                    }
                                } else {
                                    $estadoGrupo = 'pendiente';
                                    $rowColorClass = '';
                                    $cntPendiente++;
                                }

                                $searchBlob = trim(implode(' ', [
                                    $fechaFormat,
                                    $bancoNombre,
                                    $ctaUlt4,
                                    (string) ($movimiento->referencia_cedula ?? ''),
                                    (string) ($movimiento->referencia_oficina ?? ''),
                                    (string) ($comprobante?->obligacion?->nombre ?? ''),
                                    (string) ($comprobante?->tipo_pago ?? 'EXTRACTO'),
                                    $montoFormat,
                                    number_format($montoRaw, 0, '', ''),
                                    $reciboTexto,
                                    $valorImputadoFormat ?? '',
                                    (string) ($imputacion?->user?->name ?? ''),
                                    (string) ($comprobante?->cod_ter_MaeTerceros ?? ''),
                                    (string) ($movimiento->hash_transaccion ?? ''),
                                    $isConciliado ? ($hasRecibo ? 'identificado con recibo' : 'identificado sin recibo') : 'pendiente',
                                ]));
                            @endphp

                            {{-- Fila Principal --}}
                            <tr class="ex-row data-row {{ $rowColorClass }}"
                                data-id="{{ $movimiento->id_transaccion }}"
                                data-estado="{{ $isConciliado ? 'Conciliados' : 'Pendiente' }}"
                                data-group="{{ $estadoGrupo }}"
                                data-banco-id="{{ $bancoIdRow }}"
                                data-banco-name="{{ mb_strtolower(trim((string) $bancoNombre)) }}"
                                data-search="{{ $searchBlob }}">

                                <td class="text-center ex-cell-ctrl">
                                    <button type="button"
                                            class="ex-expand-btn"
                                            aria-expanded="false"
                                            aria-controls="detail-{{ $movimiento->id_transaccion }}"
                                            aria-label="Ver detalles del movimiento">
                                        <i class="fas fa-chevron-down ex-chevron" id="icon-{{ $movimiento->id_transaccion }}"></i>
                                    </button>
                                </td>

                                <td class="text-center ex-cell-idx ex-num">
                                    {{ ($extractos->firstItem() ?? 1) + $index }}
                                </td>

                                <td class="ex-num ex-sub-strong">{{ $fechaFormat }}</td>

                                <td class="ex-trunc">
                                    <div class="ex-main-txt text-truncate" title="{{ $bancoNombre }}">{{ $bancoNombre }}</div>
                                    <div class="ex-micro ex-num">CTA *{{ $ctaUlt4 }}</div>
                                </td>

                                <td class="ex-trunc">
                                    <div class="d-flex align-items-center gap-1 min-w-0">
                                        <span class="ex-ref-txt ex-num text-truncate">{{ $movimiento->referencia_cedula ?? '—' }}</span>
                                        @if(!empty($movimiento->referencia_cedula))
                                            <button type="button"
                                                    class="ex-copy-btn"
                                                    data-copy="{{ $movimiento->referencia_cedula }}"
                                                    data-copy-label="Referencia copiada"
                                                    aria-label="Copiar referencia"
                                                    title="Copiar referencia">
                                                <i class="far fa-copy"></i>
                                            </button>
                                        @endif
                                    </div>
                                </td>

                                <td class="ex-trunc ex-sub-txt" title="{{ $movimiento->referencia_oficina }}">
                                    {{ $movimiento->referencia_oficina ?: '—' }}
                                </td>

                                <td class="ex-trunc ex-main-txt" title="{{ $comprobante?->obligacion?->nombre }}">
                                    {{ $comprobante?->obligacion?->nombre ?: '—' }}
                                </td>

                                <td class="ex-trunc">
                                    <span class="ex-tag-lav">
                                        {{ $comprobante?->tipo_pago ?? 'EXTRACTO' }}
                                    </span>
                                </td>

                                <td class="text-end">
                                    <span class="ex-amount ex-num {{ $isConciliado && $hasRecibo ? 'is-mint' : '' }}">
                                        ${{ $montoFormat }}
                                    </span>
                                </td>

                                <td class="ex-trunc ex-sub-strong" title="{{ $reciboTexto }}">
                                    {{ $reciboTexto ?: '—' }}
                                </td>

                                <td class="text-end">
                                    <span class="ex-amount-sub ex-num">
                                        {{ $valorImputadoFormat ? '$' . $valorImputadoFormat : '—' }}
                                    </span>
                                </td>

                                <td class="ex-trunc ex-sub-txt" title="{{ $imputacion?->user?->name }}">
                                    {{ $imputacion?->user?->name ?: '—' }}
                                </td>

                                <td class="text-center">
                                    @if($isConciliado && $hasRecibo)
                                        <span class="ex-badge-mint">
                                            <span class="ex-dot is-mint"></span>Identificado
                                        </span>
                                    @elseif($isConciliado)
                                        <span class="ex-badge-peach" data-bs-toggle="tooltip" title="Identificado sin recibo de recaudo">
                                            <span class="ex-dot is-peach"></span>Sin recibo
                                        </span>
                                    @else
                                        <span class="ex-badge-slate">
                                            <span class="ex-dot is-slate"></span>Pendiente
                                        </span>
                                    @endif
                                </td>

                                <td class="text-center">
                                    @if($hasSoporte)
                                        <button type="button"
                                                class="ex-pdf-btn js-open-soporte"
                                                data-soporte-url="{{ $comprobante->url_archivo }}"
                                                data-soporte-title="Soporte del Tercero: {{ $comprobante->cod_ter_MaeTerceros ?? 'N/A' }}"
                                                aria-label="Visualizar PDF del soporte"
                                                data-bs-toggle="tooltip"
                                                title="Visualizar PDF del soporte">
                                            <i class="fas fa-file-pdf"></i>
                                        </button>
                                    @else
                                        <span class="ex-no-file" data-bs-toggle="tooltip" title="Sin soporte vinculado">—</span>
                                    @endif
                                </td>
                            </tr>

                            {{-- Fila Desplegable (Detalles Minimalistas) --}}
                            <tr class="detail-row d-none" id="detail-{{ $movimiento->id_transaccion }}">
                                <td colspan="14" class="ex-detail-cell">
                                    <div class="ex-detail-wrap">
                                        <div class="row g-2 align-items-stretch">
                                            {{-- Hash --}}
                                            <div class="col-12 col-lg-3">
                                                <div class="ex-detail-card h-100">
                                                    <div class="ex-detail-label">Hash de transacción</div>
                                                    <div class="d-flex align-items-center gap-2 mt-2">
                                                        <code class="ex-hash flex-grow-1 text-truncate" title="{{ $movimiento->hash_transaccion }}">
                                                            {{ $movimiento->hash_transaccion }}
                                                        </code>
                                                        <button type="button"
                                                                class="ex-icon-btn ex-icon-btn-xs ex-copy-btn is-always-visible"
                                                                data-copy="{{ $movimiento->hash_transaccion }}"
                                                                data-copy-label="Hash copiado"
                                                                aria-label="Copiar hash"
                                                                title="Copiar hash">
                                                            <i class="far fa-copy"></i>
                                                        </button>
                                                    </div>
                                                </div>
                                            </div>

                                            {{-- Datos Generales --}}
                                            <div class="col-12 col-lg-5">
                                                <div class="ex-detail-card h-100">
                                                    <div class="row g-2">
                                                        <div class="col-6">
                                                            <div class="ex-detail-label">Tercero validado</div>
                                                            <div class="ex-detail-val ex-num">{{ $comprobante->cod_ter_MaeTerceros ?? 'Sin procesar' }}</div>
                                                        </div>
                                                        <div class="col-6">
                                                            <div class="ex-detail-label">PR / CCO</div>
                                                            <div class="ex-detail-val ex-num">{{ $comprobante->pr ?? '0' }} / {{ $comprobante->cco ?? '0' }}</div>
                                                        </div>
                                                        <div class="col-6">
                                                            <div class="ex-detail-label">Cuota N.°</div>
                                                            <div class="ex-detail-val ex-num">{{ $comprobante->numero_cuota ?? '—' }}</div>
                                                        </div>
                                                        <div class="col-6">
                                                            <div class="ex-detail-label">Usuario gestor</div>
                                                            <div class="ex-detail-val text-truncate" title="{{ $comprobante->user->name ?? 'Sistema' }}">
                                                                {{ $comprobante->user->name ?? 'Sistema' }}
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>

                                            {{-- Observaciones y Acciones --}}
                                            <div class="col-12 col-lg-4">
                                                <div class="ex-detail-card h-100 d-flex flex-column justify-content-between gap-2">
                                                    <div>
                                                        <div class="ex-detail-label">Observaciones</div>
                                                        <div class="ex-obs mt-1">
                                                            {{ $comprobante->observacion ?? 'Sin observaciones adicionales para este movimiento.' }}
                                                        </div>
                                                    </div>

                                                    <div class="d-flex align-items-center justify-content-end gap-2 flex-wrap">
                                                        @if($hasRecibo)
                                                            @php
                                                                $reciboTooltip = 'Ya existe el recibo ' . ($reciboTexto ?: ('#' . $imputacion?->id_recibo));
                                                                if ($imputacion?->user?->name) {
                                                                    $reciboTooltip .= ' (por ' . $imputacion->user->name . ')';
                                                                }
                                                            @endphp
                                                            <span class="ex-disabled-wrap"
                                                                  data-bs-toggle="tooltip"
                                                                  title="{{ $reciboTooltip }}">
                                                                <button type="button"
                                                                        class="ex-btn-done"
                                                                        disabled
                                                                        aria-disabled="true">
                                                                    <i class="fas fa-check-circle me-1"></i>Recibo emitido{{ $reciboTexto ? ' · ' . $reciboTexto : '' }}
                                                                </button>
                                                            </span>
                                                        @else
                                                            <a href="{{ route('recaudo.imputaciones.create', ['id_transaccion' => $movimiento->id_transaccion]) }}"
                                                               class="ex-btn-mint">
                                                                <i class="fas fa-file-invoice-dollar me-1"></i>Hacer recibo de recaudo
                                                            </a>
                                                        @endif

                                                        <a href="{{ route('contabilidad.extractos.show', $movimiento->id_transaccion) }}"
                                                           class="ex-btn-slate">
                                                            Abrir ficha <i class="fas fa-arrow-right ms-1" style="font-size: 9px;"></i>
                                                        </a>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="14" class="ex-empty">
                                    <div class="ex-empty-title">No se encontraron movimientos</div>
                                    <div class="ex-empty-sub">Ajusta los filtros de búsqueda o el periodo seleccionado.</div>
                                    @if($searchVal || $estadoVal || $bancoIdVal || $esGlobal)
                                        <a href="{{ route('contabilidad.extractos.index') }}" class="ex-btn-sky mt-3 d-inline-flex">
                                            Limpiar filtros
                                        </a>
                                    @endif
                                </td>
                            </tr>
                        @endforelse

                        <tr id="emptyClientRow" class="d-none">
                            <td colspan="14" class="ex-empty">
                                <div class="ex-empty-title">Sin coincidencias con el filtro local</div>
                                <div class="ex-empty-sub">Prueba borrando los filtros de columna o la leyenda seleccionada.</div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            {{-- Metadatos de página para sincronizar header y leyenda sin consultas extra --}}
            <div id="exPageStats"
                 class="d-none"
                 data-total="{{ number_format($extractos->total(), 0, ',', '.') }}"
                 data-ok="{{ $cntOk }}"
                 data-sin="{{ $cntSinRecibo }}"
                 data-pend="{{ $cntPendiente }}"
                 data-sum="${{ number_format($sumMontoPagina, 0, ',', '.') }}"></div>

            {{-- Paginación --}}
            <footer class="ex-pane-foot flex-wrap">
                <div class="ex-foot-count ex-num">
                    Mostrando <strong>{{ $extractos->firstItem() ?? 0 }}</strong>–<strong>{{ $extractos->lastItem() ?? 0 }}</strong>
                    de <strong>{{ number_format($extractos->total(), 0, ',', '.') }}</strong> registros
                </div>
                <div class="ex-pagination">
                    {{ $extractos->appends(request()->query())->links('pagination::bootstrap-4') }}
                </div>
            </footer>
        </section>

        {{-- ========================================================== --}}
        {{-- 4. MODAL VISOR DE SOPORTES                                 --}}
        {{-- ========================================================== --}}
        <div class="modal fade" id="modalVisorSoporte" tabindex="-1" aria-labelledby="visorSoporteTitulo" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-xl">
                <div class="modal-content ex-modal">
                    <div class="modal-header ex-modal-head">
                        <div class="d-flex align-items-center gap-2 min-w-0">
                            <span class="ex-pdf-badge"><i class="fas fa-file-pdf"></i></span>
                            <h2 id="visorSoporteTitulo" class="ex-modal-title m-0 text-truncate">Soporte de pago</h2>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <a href="#"
                               id="btnDescargarSoporte"
                               target="_blank"
                               rel="noopener noreferrer"
                               class="ex-btn-sky"
                               data-bs-toggle="tooltip"
                               title="Abrir y descargar en pestaña nueva">
                                <i class="fas fa-external-link-alt me-1"></i>Abrir externo
                            </a>
                            <button type="button" class="btn-close ex-btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                        </div>
                    </div>
                    <div class="modal-body p-0 position-relative ex-iframe-wrap">
                        <div id="iframe-loader" class="ex-iframe-loader">
                            <span class="ex-pulse-dot"></span>
                            <span>Cargando documento…</span>
                        </div>
                        <iframe id="visorSoporteFrame" src="" class="w-100 h-100 border-0 position-relative" style="z-index: 2;"></iframe>
                    </div>
                </div>
            </div>
        </div>

        {{-- Toast minimalista pastel (fallback si no hay toastr) --}}
        <div id="exToast" class="ex-toast" role="status" aria-live="polite" aria-hidden="true"></div>
    </div>

    @push('scripts')
    <style>
        /* ========================================================== */
        /* PALETA PASTEL SERENA · COMPACTA · ALTO CONTRASTE           */
        /* ========================================================== */
        .ex-shell {
            color-scheme: light;

            --ex-bg: #f6f7fa;
            --ex-surface: #ffffff;
            --ex-border: #e3e7ee;
            --ex-border-2: #cbd5e1;

            /* Jerarquía tipográfica nítida */
            --ex-ink: #1e293b;
            --ex-ink-2: #475569;
            --ex-ink-3: #586577;

            /* Pastel Cielo (Principal / Enfoque / Paginación) */
            --ex-sky-bg: #e8f1ff;
            --ex-sky-bdr: #b8d1f7;
            --ex-sky-ink: #1e468a;
            --ex-sky-solid: #2b5cb0;

            /* Pastel Menta (Identificado con recibo / S3 / Recaudo) */
            --ex-mint-bg: #e6f6ee;
            --ex-mint-row: #eefaf3;
            --ex-mint-hover: #dff4e8;
            --ex-mint-bdr: #abdcc4;
            --ex-mint-ink: #145c3e;
            --ex-mint-solid: #1f7a55;
            --ex-mint-dot: #2e9c6f;

            /* Pastel Lavanda (Tipología) */
            --ex-lav-bg: #efeafd;
            --ex-lav-bdr: #c8bbf2;
            --ex-lav-ink: #44327c;

            /* Pastel Durazno (Sin recibo / Global / Alerta suave) */
            --ex-peach-bg: #fdf0e6;
            --ex-peach-row: #fef6ee;
            --ex-peach-hover: #fbead8;
            --ex-peach-bdr: #e8c09d;
            --ex-peach-ink: #803f14;
            --ex-peach-solid: #b35c1e;

            /* Pastel Rosa suave (PDF / Soporte) */
            --ex-rose-bg: #fceef0;
            --ex-rose-bdr: #f2c4cb;
            --ex-rose-ink: #9b2638;

            background-color: var(--ex-bg);
            color: var(--ex-ink);
            min-height: 92vh;
            font-size: 12px;
        }

        .ex-num { font-variant-numeric: tabular-nums; letter-spacing: -0.01em; }
        .ex-sep { color: #94a3b8; font-size: 11px; }

        /* Tooltip legible */
        .ex-tooltip .tooltip-inner {
            background-color: #1e293b !important;
            color: #ffffff !important;
            font-size: 11px;
            border-radius: 7px;
            padding: 5px 9px;
        }
        .ex-tooltip .tooltip-arrow::before {
            border-top-color: #1e293b !important;
            border-bottom-color: #1e293b !important;
        }

        /* Header */
        .ex-brand-icon {
            width: 30px;
            height: 30px;
            border-radius: 8px;
            background: var(--ex-sky-bg);
            border: 1px solid var(--ex-sky-bdr);
            color: var(--ex-sky-ink);
            font-size: 13px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .ex-title {
            font-size: 1.05rem;
            font-weight: 700;
            letter-spacing: -0.02em;
            color: var(--ex-ink);
        }
        .ex-pill-mint {
            align-items: center;
            gap: 5px;
            font-size: 0.66rem;
            font-weight: 600;
            color: var(--ex-mint-ink);
            background: var(--ex-mint-bg);
            border: 1px solid var(--ex-mint-bdr);
            padding: 2px 8px;
            border-radius: 999px;
        }
        .ex-whisper-stats {
            font-size: 0.72rem;
            color: var(--ex-ink-2);
        }
        .ex-whisper-stats strong {
            color: var(--ex-ink);
            font-weight: 700;
        }

        /* Botones */
        .ex-btn-sky {
            background: var(--ex-sky-bg);
            color: var(--ex-sky-ink);
            border: 1px solid var(--ex-sky-bdr);
            border-radius: 7px;
            height: 34px;
            padding: 0 0.85rem;
            font-size: 0.74rem;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: all 0.14s ease;
        }
        .ex-btn-sky:hover {
            background: #d8e7ff;
            border-color: #93b8f3;
            color: var(--ex-sky-ink);
        }

        .ex-btn-sky-solid {
            background: var(--ex-sky-solid);
            color: #ffffff;
            border: 1px solid var(--ex-sky-solid);
            border-radius: 7px;
            height: 32px;
            padding: 0 0.88rem;
            font-size: 0.74rem;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: filter 0.14s ease;
        }
        .ex-btn-sky-solid:hover {
            filter: brightness(0.92);
            color: #ffffff;
        }

        .ex-btn-ghost {
            background: var(--ex-surface);
            color: var(--ex-ink);
            border: 1px solid var(--ex-border-2);
            border-radius: 7px;
            height: 32px;
            padding: 0 0.8rem;
            font-size: 0.74rem;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: all 0.14s ease;
        }
        .ex-btn-ghost:hover {
            background: #eef2f6;
            border-color: #94a3b8;
            color: var(--ex-ink);
        }

        .ex-btn-mint {
            background: var(--ex-mint-solid);
            color: #ffffff;
            border: 1px solid var(--ex-mint-solid);
            border-radius: 7px;
            padding: 0.34rem 0.78rem;
            font-size: 0.72rem;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            transition: filter 0.14s ease;
        }
        .ex-btn-mint:hover { filter: brightness(0.92); color: #ffffff; }

        .ex-disabled-wrap {
            display: inline-flex;
            cursor: not-allowed;
            max-width: 100%;
        }
        .ex-btn-done {
            background: var(--ex-mint-bg);
            color: var(--ex-mint-ink);
            border: 1px solid var(--ex-mint-bdr);
            border-radius: 7px;
            padding: 0.34rem 0.78rem;
            font-size: 0.72rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            pointer-events: none;
            opacity: 0.9;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 240px;
        }

        .ex-btn-slate {
            background: var(--ex-surface);
            color: var(--ex-ink);
            border: 1px solid var(--ex-border-2);
            border-radius: 7px;
            padding: 0.34rem 0.78rem;
            font-size: 0.72rem;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            transition: all 0.14s ease;
        }
        .ex-btn-slate:hover {
            background: var(--ex-ink);
            border-color: var(--ex-ink);
            color: #ffffff;
        }

        .ex-icon-btn {
            width: 34px;
            height: 34px;
            border-radius: 7px;
            background: var(--ex-surface);
            border: 1px solid var(--ex-border-2);
            color: var(--ex-ink-2);
            font-size: 12px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            transition: all 0.14s ease;
            flex-shrink: 0;
        }
        .ex-icon-btn:hover {
            background: #eef2f6;
            color: var(--ex-ink);
            border-color: #94a3b8;
        }
        .ex-icon-btn-xs {
            width: 28px;
            height: 28px;
            font-size: 11px;
        }

        /* Toolbar Única + Línea sutil de actividad */
        .ex-toolbar {
            position: relative;
            background: var(--ex-surface);
            border: 1px solid var(--ex-border);
            border-radius: 10px;
            padding: 0.45rem;
            overflow: hidden;
        }
        .ex-progress-line {
            position: absolute;
            top: 0;
            left: 0;
            height: 2px;
            width: 100%;
            opacity: 0;
            pointer-events: none;
            background: linear-gradient(90deg, transparent, var(--ex-sky-solid), var(--ex-mint-dot), transparent);
            background-size: 200% 100%;
            transition: opacity 0.15s ease;
        }
        .ex-progress-line.is-active {
            opacity: 1;
            animation: exSlide 1.1s linear infinite;
        }
        @keyframes exSlide {
            0% { background-position: 150% 0; }
            100% { background-position: -150% 0; }
        }

        .ex-toolbar-grid {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 0.45rem;
        }
        .ex-col-search { flex: 1 1 220px; min-width: 185px; }
        .ex-col-month { width: 148px; flex-shrink: 0; }
        .ex-col-estado { width: 158px; flex-shrink: 0; }
        .ex-col-bank { width: 210px; flex-shrink: 0; }
        .ex-col-actions { flex-shrink: 0; }

        @media (max-width: 991.98px) {
            .ex-col-search { flex: 1 1 100%; }
            .ex-col-month, .ex-col-estado, .ex-col-bank { flex: 1 1 calc(33.33% - 0.35rem); width: auto; min-width: 130px; }
            .ex-col-actions { width: 100%; justify-content: flex-end; }
        }

        /* Inputs & Selects blindados contra Metronic/Bootstrap */
        .ex-input {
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
            border: 1px solid var(--ex-border-2) !important;
            border-radius: 7px !important;
            outline: none !important;
            transition: border-color 0.14s ease, box-shadow 0.14s ease, background-color 0.14s ease;
        }
        .ex-input::placeholder {
            color: #64748b !important;
            -webkit-text-fill-color: #64748b !important;
            opacity: 1 !important;
        }
        .ex-input:focus {
            border-color: var(--ex-sky-solid) !important;
            box-shadow: 0 0 0 3px rgba(43, 92, 176, 0.14) !important;
            background-color: #ffffff !important;
        }
        .ex-input.is-dimmed {
            background-color: #f1f5f9 !important;
            color: #64748b !important;
            -webkit-text-fill-color: #64748b !important;
            border-style: dashed !important;
            pointer-events: none;
        }

        .ex-select {
            appearance: none !important;
            -webkit-appearance: none !important;
            -moz-appearance: none !important;
            padding: 0 28px 0 10px !important;
            cursor: pointer;
            text-overflow: ellipsis;
            white-space: nowrap;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='%23475569' stroke-width='2.5' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E") !important;
            background-repeat: no-repeat !important;
            background-position: right 9px center !important;
            background-size: 12px 12px !important;
        }
        .ex-select option {
            background-color: #ffffff !important;
            color: #1e293b !important;
            padding: 6px 10px;
            font-size: 12.5px;
        }

        .ex-search-wrap { position: relative; }
        .ex-search-ico {
            position: absolute;
            left: 10px;
            top: 50%;
            transform: translateY(-50%);
            font-size: 11px;
            color: var(--ex-ink-3);
            pointer-events: none;
            z-index: 2;
        }
        .ex-search-input { padding: 0 32px 0 29px !important; }
        .ex-search-clear {
            position: absolute;
            right: 6px;
            top: 50%;
            transform: translateY(-50%);
            width: 22px;
            height: 22px;
            border: none;
            border-radius: 50%;
            background: transparent;
            color: var(--ex-ink-2);
            font-size: 11px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            z-index: 2;
        }
        .ex-search-clear:hover { background: #e2e8f0; color: var(--ex-ink); }
        .ex-kbd {
            position: absolute;
            right: 8px;
            top: 50%;
            transform: translateY(-50%);
            font-size: 10px;
            font-family: inherit;
            color: var(--ex-ink-2);
            background: #f1f5f9;
            border: 1px solid var(--ex-border-2);
            border-radius: 4px;
            padding: 0 6px;
            line-height: 1.5;
            pointer-events: none;
        }

        /* Toggle Global Pastel */
        .ex-global-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            height: 34px;
            padding: 0 11px;
            border-radius: 7px;
            border: 1px solid var(--ex-border-2);
            background: var(--ex-bg);
            font-size: 0.73rem;
            font-weight: 600;
            color: var(--ex-ink-2);
            cursor: pointer;
            user-select: none;
            white-space: nowrap;
            transition: all 0.16s ease;
        }
        .ex-global-pill.is-on {
            background: var(--ex-peach-bg);
            border-color: var(--ex-peach-bdr);
            color: var(--ex-peach-ink);
        }
        .ex-switch {
            width: 28px !important;
            height: 15px !important;
            cursor: pointer;
            border-color: #94a3b8;
        }
        .ex-switch:checked {
            background-color: var(--ex-peach-solid) !important;
            border-color: var(--ex-peach-solid) !important;
        }
        .ex-switch:focus { box-shadow: none; }

        /* Panel Principal */
        .ex-pane {
            background: var(--ex-surface);
            border: 1px solid var(--ex-border);
            border-radius: 10px;
            min-height: 60vh;
        }
        @media (min-width: 992px) {
            .ex-pane {
                height: calc(100vh - 155px);
                max-height: 900px;
            }
        }
        .ex-pane-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            padding: 0.5rem 0.8rem;
            border-bottom: 1px solid var(--ex-border);
            background: var(--ex-surface);
        }
        .ex-pane-title {
            font-size: 0.72rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: var(--ex-ink);
        }
        .ex-pane-meta {
            font-size: 0.7rem;
            font-weight: 600;
            color: var(--ex-ink-2);
            white-space: nowrap;
        }
        .ex-tag-sky {
            font-size: 0.63rem;
            font-weight: 700;
            padding: 1px 6px;
            border-radius: 5px;
            background: var(--ex-sky-bg);
            color: var(--ex-sky-ink);
            border: 1px solid var(--ex-sky-bdr);
            letter-spacing: 0.02em;
        }
        .ex-count-pill {
            font-size: 0.66rem;
            font-weight: 600;
            color: var(--ex-ink-2);
            background: #f1f5f9;
            border-radius: 999px;
            padding: 1px 8px;
        }
        .ex-tag-peach {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            font-size: 0.66rem;
            font-weight: 600;
            color: var(--ex-peach-ink);
            background: var(--ex-peach-bg);
            border: 1px solid var(--ex-peach-bdr);
            border-radius: 999px;
            padding: 1px 8px;
        }
        .ex-tag-close {
            background: none;
            border: none;
            color: var(--ex-peach-ink);
            font-size: 13px;
            line-height: 1;
            padding: 0 0 0 2px;
            cursor: pointer;
        }

        /* Leyenda clicable de 3 tonalidades */
        .ex-legend-btn {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            background: transparent;
            border: 1px solid var(--ex-border);
            border-radius: 999px;
            padding: 2px 8px;
            font-size: 0.66rem;
            font-weight: 600;
            color: var(--ex-ink-2);
            cursor: pointer;
            transition: all 0.13s ease;
        }
        .ex-legend-btn:hover { background: #f1f5f9; color: var(--ex-ink); }
        .ex-legend-btn.is-active.is-mint { background: var(--ex-mint-bg); border-color: var(--ex-mint-bdr); color: var(--ex-mint-ink); }
        .ex-legend-btn.is-active.is-peach { background: var(--ex-peach-bg); border-color: var(--ex-peach-bdr); color: var(--ex-peach-ink); }
        .ex-legend-btn.is-active.is-slate { background: #e2e8f0; border-color: #94a3b8; color: var(--ex-ink); }

        .ex-dot {
            width: 6px;
            height: 6px;
            border-radius: 50%;
            display: inline-block;
            flex-shrink: 0;
        }
        .ex-dot.is-mint { background: var(--ex-mint-dot); }
        .ex-dot.is-peach { background: var(--ex-peach-solid); }
        .ex-dot.is-slate { background: #94a3b8; }

        /* Scrollbar Fina */
        .ex-scroll {
            overflow: auto;
            scrollbar-width: thin;
            scrollbar-color: #cbd5e1 transparent;
        }
        .ex-scroll::-webkit-scrollbar { width: 7px; height: 7px; }
        .ex-scroll::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 999px; }
        .ex-scroll::-webkit-scrollbar-track { background: transparent; }

        /* Tabla Compacta */
        .ex-table {
            min-width: 1590px;
            border-collapse: separate;
            border-spacing: 0;
            table-layout: fixed;
            color: var(--ex-ink);
        }
        .ex-table thead {
            position: sticky;
            top: 0;
            z-index: 5;
        }
        .ex-head-titles th {
            background: #f1f5f9;
            color: var(--ex-ink-2);
            font-size: 0.62rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            padding: 0.48rem 0.55rem;
            border-bottom: 1px solid var(--ex-border);
            white-space: nowrap;
        }
        .ex-filter-row td {
            background: #fafbfd;
            padding: 4px 4px;
            border-bottom: 1px solid var(--ex-border-2);
        }
        .ex-fw { position: relative; }
        .ex-col-filter {
            width: 100%;
            height: 25px;
            padding: 0 6px;
            font-size: 11px;
            font-weight: 500;
            color: var(--ex-ink);
            background: var(--ex-surface);
            border: 1px solid var(--ex-border);
            border-radius: 5px;
            outline: none;
            transition: border-color 0.12s ease, box-shadow 0.12s ease;
        }
        .ex-col-filter::placeholder { color: #94a3b8; }
        .ex-col-filter:focus {
            border-color: var(--ex-sky-solid);
            box-shadow: 0 0 0 2px rgba(43, 92, 176, 0.12);
        }
        .ex-clear-cols-btn {
            background: var(--ex-peach-bg);
            color: var(--ex-peach-ink);
            border: 1px solid var(--ex-peach-bdr);
            border-radius: 5px;
            font-size: 10.5px;
            font-weight: 600;
            padding: 2px 8px;
            cursor: pointer;
        }

        /* Celdas del cuerpo */
        .ex-table tbody td {
            padding: 0.44rem 0.55rem;
            border-bottom: 1px solid #eef2f6;
            vertical-align: middle;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            background-color: var(--ex-surface);
        }
        .ex-trunc { max-width: 0; }
        .ex-cell-ctrl { padding: 0.3rem 0.2rem !important; }
        .ex-cell-idx {
            font-size: 0.65rem;
            font-weight: 600;
            color: var(--ex-ink-3);
            padding: 0.4rem 0.25rem !important;
        }

        .ex-main-txt { font-size: 0.74rem; font-weight: 600; color: var(--ex-ink); line-height: 1.25; }
        .ex-sub-strong { font-size: 0.72rem; font-weight: 600; color: var(--ex-ink-2); }
        .ex-sub-txt { font-size: 0.71rem; font-weight: 500; color: var(--ex-ink-2); }
        .ex-ref-txt { font-size: 0.73rem; font-weight: 700; color: var(--ex-sky-ink); }
        .ex-micro { font-size: 0.63rem; color: var(--ex-ink-3); line-height: 1.2; }
        .ex-amount { font-size: 0.78rem; font-weight: 700; color: var(--ex-ink); }
        .ex-amount.is-mint { color: var(--ex-mint-ink); }
        .ex-amount-sub { font-size: 0.74rem; font-weight: 600; color: var(--ex-ink-2); }

        /* Tonalidades condicionales de fila (3 estados claros) */
        .ex-row { cursor: pointer; transition: background-color 0.1s ease; }
        .ex-row:hover td { background-color: #f3f7fd !important; }

        .ex-row.row-identificado-ok td { background-color: var(--ex-mint-row) !important; }
        .ex-row.row-identificado-ok td:first-child { box-shadow: inset 3px 0 0 var(--ex-mint-solid); }
        .ex-row.row-identificado-ok:hover td { background-color: var(--ex-mint-hover) !important; }

        .ex-row.row-identificado-sin-recibo td { background-color: var(--ex-peach-row) !important; }
        .ex-row.row-identificado-sin-recibo td:first-child { box-shadow: inset 3px 0 0 var(--ex-peach-solid); }
        .ex-row.row-identificado-sin-recibo:hover td { background-color: var(--ex-peach-hover) !important; }

        .ex-row.row-active td { border-bottom-color: transparent !important; }

        /* Botón expandir */
        .ex-expand-btn {
            width: 22px;
            height: 22px;
            border-radius: 50%;
            border: 1px solid transparent;
            background: transparent;
            color: var(--ex-ink-3);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.14s ease;
        }
        .ex-row:hover .ex-expand-btn,
        .ex-row.row-active .ex-expand-btn {
            background: rgba(255, 255, 255, 0.85);
            border-color: var(--ex-border-2);
            color: var(--ex-ink);
        }
        .ex-chevron { font-size: 9px; transition: transform 0.2s ease; }
        .ex-chevron.rotate-180 { transform: rotate(180deg); }

        /* Badges de Estado y Tipología */
        .ex-tag-lav {
            display: inline-block;
            background: var(--ex-lav-bg);
            color: var(--ex-lav-ink);
            border: 1px solid var(--ex-lav-bdr);
            border-radius: 5px;
            padding: 1px 6px;
            font-size: 0.61rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.02em;
            max-width: 100%;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .ex-badge-mint, .ex-badge-peach, .ex-badge-slate {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            border-radius: 999px;
            padding: 2px 8px;
            font-size: 0.64rem;
            font-weight: 700;
            border: 1px solid transparent;
            background: #ffffff;
        }
        .ex-badge-mint { color: var(--ex-mint-ink); border-color: var(--ex-mint-bdr); }
        .ex-badge-peach { color: var(--ex-peach-ink); border-color: var(--ex-peach-bdr); }
        .ex-badge-slate { color: var(--ex-ink-2); border-color: var(--ex-border-2); background: #f8fafc; }

        /* Botón PDF soporte & Copiar */
        .ex-pdf-btn {
            width: 26px;
            height: 26px;
            border-radius: 7px;
            border: 1px solid var(--ex-rose-bdr);
            background: var(--ex-rose-bg);
            color: var(--ex-rose-ink);
            font-size: 11px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.13s ease;
        }
        .ex-pdf-btn:hover { background: #f8dce0; border-color: #e49aa5; }
        .ex-no-file { color: #94a3b8; font-weight: 600; font-size: 12px; }

        .ex-copy-btn {
            background: transparent;
            border: none;
            color: var(--ex-ink-2);
            font-size: 10.5px;
            padding: 0 2px;
            opacity: 0;
            cursor: pointer;
            transition: opacity 0.12s ease, color 0.12s ease;
            flex-shrink: 0;
        }
        .ex-copy-btn.is-always-visible,
        .ex-row:hover .ex-copy-btn,
        .ex-copy-btn:focus-visible,
        .ex-copy-btn.is-copied { opacity: 1; }
        .ex-copy-btn.is-copied { color: var(--ex-mint-ink); }

        /* Panel Desplegable de Detalle */
        .ex-table tbody tr.detail-row > td.ex-detail-cell {
            padding: 0 !important;
            white-space: normal !important;
            overflow: visible !important;
            text-overflow: clip !important;
            background: #f5f7fa !important;
            border-bottom: 1px solid var(--ex-border-2);
        }
        .ex-detail-wrap {
            padding: 0.7rem 0.9rem;
            box-shadow: inset 0 4px 8px -6px rgba(30, 41, 59, 0.12);
        }
        .ex-detail-card {
            background: var(--ex-surface);
            border: 1px solid var(--ex-border);
            border-radius: 8px;
            padding: 0.65rem 0.8rem;
        }
        .ex-detail-label {
            font-size: 0.6rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: var(--ex-ink-3);
        }
        .ex-detail-val {
            font-size: 0.75rem;
            font-weight: 600;
            color: var(--ex-ink);
            margin-top: 1px;
        }
        .ex-hash {
            font-size: 0.7rem;
            color: var(--ex-ink);
            background: var(--ex-bg);
            border: 1px solid var(--ex-border);
            border-radius: 6px;
            padding: 4px 8px;
        }
        .ex-obs {
            font-size: 0.72rem;
            color: var(--ex-ink-2);
            background: var(--ex-bg);
            border-radius: 6px;
            padding: 0.42rem 0.6rem;
            font-style: italic;
            min-height: 36px;
        }

        /* Vacíos */
        .ex-table tbody td.ex-empty {
            white-space: normal !important;
            text-align: center;
            padding: 3.5rem 1rem !important;
            background: var(--ex-surface) !important;
        }
        .ex-empty-title { font-size: 0.82rem; font-weight: 600; color: var(--ex-ink); }
        .ex-empty-sub { font-size: 0.72rem; color: var(--ex-ink-3); margin-top: 3px; }

        /* Pie y Paginación */
        .ex-pane-foot {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            padding: 0.42rem 0.75rem;
            border-top: 1px solid var(--ex-border);
            background: var(--ex-surface);
        }
        .ex-foot-count { font-size: 0.69rem; color: var(--ex-ink-2); }
        .ex-foot-count strong { color: var(--ex-ink); }
        .ex-pagination .pagination { margin: 0; gap: 2px; }
        .ex-pagination .page-link {
            border: 1px solid transparent;
            border-radius: 5px !important;
            padding: 0.16rem 0.5rem;
            font-size: 0.7rem;
            color: var(--ex-ink-2);
            background: transparent;
        }
        .ex-pagination .page-link:hover { background: var(--ex-sky-bg); color: var(--ex-sky-ink); }
        .ex-pagination .page-item.active .page-link {
            background: var(--ex-sky-bg);
            color: var(--ex-sky-ink);
            border-color: var(--ex-sky-bdr);
            font-weight: 700;
        }
        .ex-pagination .page-item.disabled .page-link { color: #94a3b8; }

        /* Modal Visor de Soportes */
        .ex-modal {
            border: 1px solid var(--ex-border);
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 18px 44px rgba(30, 41, 59, 0.18);
        }
        .ex-modal-head {
            padding: 0.7rem 1rem;
            border-bottom: 1px solid var(--ex-border);
            background: var(--ex-surface);
        }
        .ex-modal-title { font-size: 0.9rem; font-weight: 700; color: var(--ex-ink); }
        .ex-pdf-badge {
            width: 28px;
            height: 28px;
            border-radius: 7px;
            background: var(--ex-rose-bg);
            border: 1px solid var(--ex-rose-bdr);
            color: var(--ex-rose-ink);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 13px;
            flex-shrink: 0;
        }
        .ex-btn-close { filter: none !important; opacity: 0.7; }
        .ex-btn-close:hover { opacity: 1; }
        .ex-iframe-wrap {
            height: 76vh;
            background: #eef2f6;
        }
        .ex-iframe-loader {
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
            color: var(--ex-ink-2);
        }
        .ex-pulse-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: var(--ex-sky-solid);
            animation: exPulseDot 1s ease-in-out infinite;
        }
        @keyframes exPulseDot {
            0%, 100% { opacity: 0.35; transform: scale(0.9); }
            50% { opacity: 1; transform: scale(1.1); }
        }

        /* Toast pastel */
        .ex-toast {
            position: fixed;
            bottom: 18px;
            right: 20px;
            z-index: 1090;
            background: #1e293b;
            color: #ffffff;
            font-size: 0.74rem;
            font-weight: 600;
            padding: 0.48rem 0.9rem;
            border-radius: 8px;
            box-shadow: 0 10px 28px rgba(30, 41, 59, 0.22);
            opacity: 0;
            transform: translateY(10px);
            pointer-events: none;
            transition: opacity 0.18s ease, transform 0.18s ease;
        }
        .ex-toast.is-visible { opacity: 1; transform: translateY(0); }
        .ex-toast.is-error { background: var(--ex-rose-ink); }
    </style>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const root = document.getElementById('exRoot');
            const formFiltros = document.getElementById('form-master-filter');
            const inputSearch = document.getElementById('inputSearch');
            const btnClearSearch = document.getElementById('btnClearSearch');
            const searchKbd = document.getElementById('searchKbd');
            const periodoInput = document.getElementById('periodoInput');
            const selectEstado = document.getElementById('selectEstado');
            const selectBanco = document.getElementById('selectBanco');
            const isGlobalCheck = document.getElementById('isGlobalCheck');
            const labelGlobalPill = document.getElementById('labelGlobalPill');
            const labelGlobalText = document.getElementById('labelGlobalText');
            const btnResetFiltros = document.getElementById('btnResetFiltros');
            const progressLine = document.getElementById('exProgressLine');
            const toastEl = document.getElementById('exToast');

            const modalEl = document.getElementById('modalVisorSoporte');
            const modalVisor = (window.bootstrap && bootstrap.Modal && modalEl)
                ? bootstrap.Modal.getOrCreateInstance(modalEl)
                : null;
            const iframeEl = document.getElementById('visorSoporteFrame');
            const iframeLoader = document.getElementById('iframe-loader');

            let activeGroup = null; // 'ok' | 'sin_recibo' | 'pendiente' | null
            let abortCtrl = null;
            let searchTimer = null;
            let toastTimer = null;

            const normText = (str) => String(str ?? '')
                .toLowerCase()
                .normalize('NFD')
                .replace(/[\u0300-\u036f]/g, '')
                .replace(/\s+/g, ' ')
                .trim();

            const onlyDigits = (str) => String(str ?? '').replace(/\D+/g, '');

            function showToast(msg, isError = false) {
                if (typeof toastr !== 'undefined' && !isError) {
                    toastr.success(msg);
                    return;
                }
                if (!toastEl) return;
                toastEl.textContent = msg;
                toastEl.classList.toggle('is-error', isError);
                toastEl.classList.add('is-visible');
                toastEl.setAttribute('aria-hidden', 'false');
                clearTimeout(toastTimer);
                toastTimer = setTimeout(() => {
                    toastEl.classList.remove('is-visible');
                    toastEl.setAttribute('aria-hidden', 'true');
                }, 1800);
            }

            // Tooltips seguros con limpieza en cada swap AJAX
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
                        customClass: 'ex-tooltip'
                    });
                });
            }

            // Modal Visor de PDF
            if (iframeEl && iframeLoader) {
                iframeEl.addEventListener('load', () => {
                    if (iframeEl.getAttribute('src')) {
                        iframeLoader.style.display = 'none';
                    }
                });
            }
            if (modalEl) {
                modalEl.addEventListener('hidden.bs.modal', () => {
                    if (iframeEl) iframeEl.setAttribute('src', '');
                    if (iframeLoader) iframeLoader.style.display = 'inline-flex';
                });
            }

            function abrirModalSoporte(url, titulo) {
                if (!url || url === '#') {
                    showToast('El enlace al documento no es válido o ha expirado.', true);
                    return;
                }
                const titleEl = document.getElementById('visorSoporteTitulo');
                const extBtn = document.getElementById('btnDescargarSoporte');
                if (titleEl) titleEl.textContent = titulo || 'Soporte de pago';
                if (extBtn) extBtn.href = url;
                if (iframeLoader) iframeLoader.style.display = 'inline-flex';
                if (iframeEl) iframeEl.setAttribute('src', url);
                if (modalVisor) modalVisor.show();
            }

            // Sincronizar UI Global y buscador
            function syncGlobalUI() {
                if (!isGlobalCheck) return;
                const on = isGlobalCheck.checked;
                if (periodoInput) {
                    periodoInput.classList.toggle('is-dimmed', on);
                    periodoInput.setAttribute('tabindex', on ? '-1' : '0');
                }
                if (labelGlobalPill) labelGlobalPill.classList.toggle('is-on', on);
                if (labelGlobalText) labelGlobalText.textContent = on ? 'Global activo' : 'Global';
                document.querySelectorAll('.js-periodo-label').forEach((el) => {
                    el.textContent = on ? 'HISTÓRICO' : (el.dataset.periodo || 'ACTUAL');
                });
            }

            function syncSearchControls() {
                const hasText = Boolean(inputSearch && inputSearch.value.trim().length > 0);
                if (btnClearSearch) btnClearSearch.classList.toggle('d-none', !hasText);
                if (searchKbd) searchKbd.classList.toggle('d-lg-none', hasText);
            }

            function syncPageStats() {
                const stats = document.getElementById('exPageStats');
                if (!stats) return;
                const hdrTotal = document.getElementById('hdrTotal');
                const hdrSum = document.getElementById('hdrSumPagina');
                const legOk = document.getElementById('legOk');
                const legSin = document.getElementById('legSin');
                const legPend = document.getElementById('legPend');

                if (hdrTotal) hdrTotal.textContent = stats.dataset.total || '0';
                if (hdrSum) hdrSum.textContent = stats.dataset.sum || '$0';
                if (legOk) legOk.textContent = stats.dataset.ok || '0';
                if (legSin) legSin.textContent = stats.dataset.sin || '0';
                if (legPend) legPend.textContent = stats.dataset.pend || '0';
            }

            // Cerrar detalle individual
            function closeDetailRow(row) {
                const id = row.dataset.id;
                const detail = document.getElementById('detail-' + id);
                const icon = document.getElementById('icon-' + id);
                const btn = row.querySelector('.ex-expand-btn');
                if (detail) detail.classList.add('d-none');
                row.classList.remove('row-active');
                if (icon) icon.classList.remove('rotate-180');
                if (btn) btn.setAttribute('aria-expanded', 'false');
            }

            function toggleDetails(row) {
                const id = row.dataset.id;
                const detail = document.getElementById('detail-' + id);
                const icon = document.getElementById('icon-' + id);
                const btn = row.querySelector('.ex-expand-btn');
                if (!detail) return;

                const isHidden = detail.classList.contains('d-none');

                // Acordeón individual: cierra cualquier otra fila abierta
                document.querySelectorAll('#tbodyExtractos .data-row.row-active').forEach((other) => {
                    if (other !== row) closeDetailRow(other);
                });

                if (isHidden) {
                    detail.classList.remove('d-none');
                    row.classList.add('row-active');
                    if (icon) icon.classList.add('rotate-180');
                    if (btn) btn.setAttribute('aria-expanded', 'true');
                } else {
                    closeDetailRow(row);
                }
            }

            // Filtrado instantáneo 0 ms (maestro + leyenda + 10 filtros de columna)
            function applyClientFilters() {
                const rows = Array.from(document.querySelectorAll('#tbodyExtractos tr.data-row'));
                const colFilters = Array.from(document.querySelectorAll('#exGridPane .ex-col-filter'));

                const qRaw = inputSearch ? inputSearch.value : '';
                const qNorm = normText(qRaw);
                const qDigits = onlyDigits(qRaw);
                const estadoVal = selectEstado ? selectEstado.value : '';
                const bankIdVal = selectBanco ? selectBanco.value : '';
                const bankOpt = selectBanco ? selectBanco.options[selectBanco.selectedIndex] : null;
                const bankNameVal = bankOpt ? normText(bankOpt.dataset.bancoName || '') : '';

                const activeColRules = colFilters
                    .map((input) => ({
                        col: Number(input.dataset.col),
                        norm: normText(input.value),
                        digits: onlyDigits(input.value)
                    }))
                    .filter((r) => r.norm.length > 0);

                const localFilterOn = Boolean(activeColRules.length > 0 || activeGroup);
                let visibleCount = 0;

                rows.forEach((row) => {
                    let show = true;

                    // 1. Filtro maestro búsqueda
                    if (show && qNorm) {
                        const hay = normText(row.dataset.search || row.textContent || '');
                        show = hay.includes(qNorm) || (qDigits.length >= 2 && onlyDigits(hay).includes(qDigits));
                    }

                    // 2. Filtro maestro estado
                    if (show && estadoVal) {
                        show = row.dataset.estado === estadoVal;
                    }

                    // 3. Filtro maestro banco
                    if (show && bankIdVal) {
                        const rBankId = String(row.dataset.bancoId || '');
                        const rBankName = normText(row.dataset.bancoName || '');
                        show = (rBankId && rBankId === String(bankIdVal))
                            || (!rBankId && bankNameVal && rBankName.includes(bankNameVal));
                    }

                    // 4. Filtro rápido leyenda (Con recibo / Sin recibo / Pendiente)
                    if (show && activeGroup) {
                        show = row.dataset.group === activeGroup;
                    }

                    // 5. Filtros locales por columna
                    if (show && activeColRules.length > 0) {
                        for (const rule of activeColRules) {
                            const cell = row.cells[rule.col];
                            const cellNorm = normText(cell ? cell.textContent : '');
                            const okText = cellNorm.includes(rule.norm);
                            const okNum = rule.digits.length >= 2 && onlyDigits(cellNorm).includes(rule.digits);
                            if (!okText && !okNum) {
                                show = false;
                                break;
                            }
                        }
                    }

                    row.style.display = show ? '' : 'none';
                    if (show) {
                        visibleCount++;
                    } else {
                        closeDetailRow(row);
                    }
                });

                const emptyClient = document.getElementById('emptyClientRow');
                if (emptyClient) {
                    emptyClient.classList.toggle('d-none', !(rows.length > 0 && visibleCount === 0));
                }

                const filterBadge = document.getElementById('js-filter-active');
                const localCount = document.getElementById('localVisibleCount');
                const btnClearCols = document.getElementById('btnClearColFilters');

                if (filterBadge) filterBadge.classList.toggle('d-none', !localFilterOn);
                if (localCount) localCount.textContent = visibleCount;
                if (btnClearCols) btnClearCols.classList.toggle('d-none', activeColRules.length === 0);

                document.querySelectorAll('#exGridPane .ex-legend-btn').forEach((btn) => {
                    const isAct = btn.dataset.group === activeGroup;
                    btn.classList.toggle('is-active', isAct);
                    btn.setAttribute('aria-pressed', isAct ? 'true' : 'false');
                });
            }

            function clearLocalFilters() {
                activeGroup = null;
                document.querySelectorAll('#exGridPane .ex-col-filter').forEach((inp) => {
                    inp.value = '';
                });
                applyClientFilters();
            }

            // AJAX silencioso para sincronizar toda la base de datos
            function buildFilterUrl() {
                const base = formFiltros ? formFiltros.getAttribute('action') : window.location.pathname;
                const url = new URL(base, window.location.origin);

                if (inputSearch && inputSearch.value.trim() !== '') {
                    url.searchParams.set('search', inputSearch.value.trim());
                }
                if (isGlobalCheck && isGlobalCheck.checked) {
                    url.searchParams.set('is_global', '1');
                } else if (periodoInput && periodoInput.value) {
                    url.searchParams.set('periodo', periodoInput.value);
                }
                if (selectEstado && selectEstado.value) {
                    url.searchParams.set('estado', selectEstado.value);
                }
                if (selectBanco && selectBanco.value) {
                    url.searchParams.set('banco_id', selectBanco.value);
                }
                return url.toString();
            }

            async function fetchAndSwap(targetUrl) {
                if (abortCtrl) abortCtrl.abort();
                abortCtrl = new AbortController();

                if (progressLine) progressLine.classList.add('is-active');

                try {
                    const res = await fetch(targetUrl, {
                        method: 'GET',
                        signal: abortCtrl.signal,
                        headers: { 'Accept': 'text/html' }
                    });
                    if (!res.ok) throw new Error('HTTP ' + res.status);

                    const html = await res.text();
                    const doc = new DOMParser().parseFromString(html, 'text/html');
                    const newGrid = doc.getElementById('exGridPane');
                    const curGrid = document.getElementById('exGridPane');

                    if (!newGrid || !curGrid) {
                        window.location.href = targetUrl;
                        return;
                    }

                    disposeTooltips(curGrid);
                    curGrid.innerHTML = newGrid.innerHTML;
                    activeGroup = null;

                    syncGlobalUI();
                    syncPageStats();
                    initTooltips(curGrid);
                    bindGridDelegation();

                    try {
                        window.history.replaceState(null, '', targetUrl);
                    } catch (_) {}
                } catch (err) {
                    if (err.name === 'AbortError') return;
                    console.warn('Error al actualizar extractos en tiempo real:', err);
                } finally {
                    if (progressLine) progressLine.classList.remove('is-active');
                }
            }

            function scheduleServerFetch(delay = 0) {
                clearTimeout(searchTimer);
                searchTimer = setTimeout(() => fetchAndSwap(buildFilterUrl()), delay);
            }

            // Listeners de filtros maestros (tiempo real)
            if (inputSearch) {
                inputSearch.addEventListener('input', () => {
                    syncSearchControls();
                    applyClientFilters();
                    scheduleServerFetch(220);
                });
            }

            if (btnClearSearch) {
                btnClearSearch.addEventListener('click', () => {
                    inputSearch.value = '';
                    syncSearchControls();
                    applyClientFilters();
                    scheduleServerFetch(0);
                    inputSearch.focus();
                });
            }

            if (selectEstado) {
                selectEstado.addEventListener('change', () => {
                    applyClientFilters();
                    scheduleServerFetch(0);
                });
            }

            if (selectBanco) {
                selectBanco.addEventListener('change', () => {
                    applyClientFilters();
                    scheduleServerFetch(0);
                });
            }

            if (periodoInput) {
                periodoInput.addEventListener('change', () => scheduleServerFetch(0));
            }

            if (isGlobalCheck) {
                isGlobalCheck.addEventListener('change', () => {
                    syncGlobalUI();
                    scheduleServerFetch(0);
                });
            }

            if (formFiltros) {
                formFiltros.addEventListener('submit', (e) => {
                    e.preventDefault();
                    scheduleServerFetch(0);
                });
            }

            if (btnResetFiltros) {
                btnResetFiltros.addEventListener('click', (e) => {
                    e.preventDefault();
                    const resetUrl = btnResetFiltros.getAttribute('href');
                    if (inputSearch) inputSearch.value = '';
                    if (selectEstado) selectEstado.value = '';
                    if (selectBanco) selectBanco.value = '';
                    if (isGlobalCheck) isGlobalCheck.checked = false;
                    activeGroup = null;
                    syncSearchControls();
                    syncGlobalUI();
                    fetchAndSwap(resetUrl);
                });
            }

            // Delegación sobre #exGridPane (re-enlazada tras cada swap)
            function bindGridDelegation() {
                const grid = document.getElementById('exGridPane');
                if (!grid) return;

                grid.addEventListener('input', (e) => {
                    if (e.target.classList.contains('ex-col-filter')) {
                        applyClientFilters();
                    }
                });

                grid.addEventListener('click', (e) => {
                    // Copiar Hash o Referencia
                    const copyBtn = e.target.closest('.ex-copy-btn');
                    if (copyBtn) {
                        e.stopPropagation();
                        const text = copyBtn.dataset.copy;
                        if (text && navigator.clipboard) {
                            navigator.clipboard.writeText(text).then(() => {
                                const ico = copyBtn.querySelector('i');
                                if (ico) {
                                    ico.className = 'fas fa-check';
                                    copyBtn.classList.add('is-copied');
                                    setTimeout(() => {
                                        ico.className = 'far fa-copy';
                                        copyBtn.classList.remove('is-copied');
                                    }, 1100);
                                }
                                showToast(copyBtn.dataset.copyLabel || 'Copiado al portapapeles.');
                            }).catch(() => showToast('No se pudo copiar.', true));
                        }
                        return;
                    }

                    // Visor PDF soporte
                    const pdfBtn = e.target.closest('.js-open-soporte');
                    if (pdfBtn) {
                        e.stopPropagation();
                        abrirModalSoporte(pdfBtn.dataset.soporteUrl, pdfBtn.dataset.soporteTitle);
                        return;
                    }

                    // Leyenda interactiva
                    const legBtn = e.target.closest('.ex-legend-btn');
                    if (legBtn) {
                        const g = legBtn.dataset.group;
                        activeGroup = activeGroup === g ? null : g;
                        applyClientFilters();
                        return;
                    }

                    // Limpiar filtros locales / columna
                    if (e.target.closest('#btnClearColFilters') || e.target.closest('#btnClearLocalInline')) {
                        clearLocalFilters();
                        return;
                    }

                    // Paginación instantánea AJAX
                    const pageLink = e.target.closest('.ex-pagination a.page-link');
                    if (pageLink && pageLink.href) {
                        e.preventDefault();
                        fetchAndSwap(pageLink.href);
                        return;
                    }

                    // Botón expandir o clic en fila
                    const row = e.target.closest('tr.data-row');
                    if (row && !e.target.closest('a')) {
                        toggleDetails(row);
                    }
                });
            }

            // Atajos de teclado ("/" enfoca búsqueda, "Esc" limpia o cierra acordeón)
            document.addEventListener('keydown', (e) => {
                const tag = (document.activeElement?.tagName || '').toLowerCase();
                const typing = tag === 'input' || tag === 'textarea' || tag === 'select';

                if (e.key === '/' && !typing && inputSearch) {
                    e.preventDefault();
                    inputSearch.focus();
                } else if (e.key === 'Escape' && !modalEl?.classList.contains('show')) {
                    if (document.activeElement === inputSearch && inputSearch.value !== '') {
                        inputSearch.value = '';
                        syncSearchControls();
                        applyClientFilters();
                        scheduleServerFetch(0);
                    } else if (activeGroup || Array.from(document.querySelectorAll('.ex-col-filter')).some((i) => i.value.trim())) {
                        clearLocalFilters();
                    } else {
                        document.querySelectorAll('#tbodyExtractos .data-row.row-active').forEach(closeDetailRow);
                    }
                }
            });

            // Inicialización
            syncGlobalUI();
            syncSearchControls();
            syncPageStats();
            initTooltips(root);
            bindGridDelegation();
        });
    </script>
    @endpush
</x-base-layout>
