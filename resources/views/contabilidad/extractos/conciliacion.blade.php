<x-base-layout>
    @include('partials.contabilidad-recaudo-sidebar')
    @php
        $esGlobal = isset($is_global) && $is_global;
        $periodoVal = $periodo ?? '';
        $bancoIdVal = $banco_id ?? '';
        $searchVal = $search ?? '';
        $periodoCompacto = str_replace('-', '', $periodoVal);
        $etiquetaPeriodo = $esGlobal ? 'HISTÓRICO' : ($periodoCompacto ?: 'ACTUAL');

        $totalBancoPagina = $extractosPendientes->getCollection()->sum(fn($m) => (float) $m->valor_ingreso);
        $totalCarteraPagina = $comprobantesCartera->getCollection()->sum(fn($c) => (float) $c->monto_pagado);
    @endphp

    <div class="mp-shell flex-grow-1 d-flex flex-column py-3 px-3 px-lg-4" id="mpRoot">

        {{-- ========================================================== --}}
        {{-- 1. BARRA SUPERIOR COMPACTA                                 --}}
        {{-- ========================================================== --}}
        <header class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
            <div class="d-flex align-items-center gap-2 min-w-0">
                <a href="{{ route('contabilidad.extractos.index') }}"
                   class="mp-icon-btn"
                   aria-label="Volver a Extractos Bancarios"
                   data-bs-toggle="tooltip"
                   title="Volver a Extractos Bancarios">
                    <i class="fas fa-arrow-left"></i>
                </a>

                <h1 class="mp-title m-0 text-truncate">Identificación de pagos</h1>

                <span class="mp-pill-live d-none d-sm-inline-flex">
                    <span class="mp-dot-mint"></span>Activo
                </span>
            </div>

            <div class="d-flex align-items-center gap-3 flex-wrap">
                <div class="mp-whisper-stats d-none d-md-flex align-items-center gap-2 mp-num" id="mpWhisperStats">
                    <span data-bs-toggle="tooltip"
                          title="Total banco en esta página: ${{ number_format($totalBancoPagina, 2, ',', '.') }}">
                        Banco <strong>{{ number_format($extractosPendientes->total(), 0, ',', '.') }}</strong>
                    </span>
                    <span class="mp-sep">·</span>
                    <span data-bs-toggle="tooltip"
                          title="Total cartera en esta página: ${{ number_format($totalCarteraPagina, 2, ',', '.') }}">
                        Cartera <strong>{{ number_format($comprobantesCartera->total(), 0, ',', '.') }}</strong>
                    </span>
                    <span class="mp-sep">·</span>
                    <span class="mp-stat-exact"
                          id="headerExactosWrap"
                          data-bs-toggle="tooltip"
                          title="Coincidencias exactas 1:1 visibles en esta página">
                        <span class="mp-dot-mint"></span>
                        <strong id="headerExactosNum">0</strong> exactos
                    </span>
                </div>

                <form action="{{ route('contabilidad.extractos.conciliacion-automatica') }}"
                      method="POST"
                      class="m-0"
                      id="formAutoConciliacion">
                    @csrf
                    <button type="submit"
                            id="btnAutoConciliacion"
                            class="mp-btn-sky"
                            {{ $extractosPendientes->count() === 0 ? 'disabled' : '' }}>
                        <i class="fas fa-bolt me-1"></i>Auto-identificar
                    </button>
                </form>
            </div>
        </header>

        {{-- ========================================================== --}}
        {{-- 2. BARRA ÚNICA DE FILTROS (EN TIEMPO REAL)                 --}}
        {{-- ========================================================== --}}
        <form method="GET"
              action="{{ route('contabilidad.extractos.conciliacion') }}"
              class="mp-toolbar mb-2"
              id="formFiltros"
              autocomplete="off">

            {{-- Línea sutil de actividad (sin spinners) --}}
            <div class="mp-progress-line" id="mpProgressLine" aria-hidden="true"></div>

            <div class="mp-toolbar-grid">
                {{-- Periodo --}}
                <div class="mp-col-month">
                    <input type="month"
                           name="periodo"
                           id="inputPeriodo"
                           value="{{ $periodoVal }}"
                       aria-label="Periodo de identificación de pagos"
                           class="mp-input mp-num w-100 {{ $esGlobal ? 'is-dimmed' : '' }}"
                           tabindex="{{ $esGlobal ? '-1' : '0' }}">
                </div>

                {{-- Cuenta Bancaria (Aplica al lado izquierdo) --}}
                <div class="mp-col-bank">
                    <select name="banco_id"
                            id="selectBanco"
                            aria-label="Cuenta bancaria"
                            class="mp-input mp-select w-100">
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

                {{-- Búsqueda Libre en Tiempo Real --}}
                <div class="mp-search-wrap mp-col-search">
                    <i class="fas fa-search mp-search-ico" aria-hidden="true"></i>
                    <input type="text"
                           id="inputSearch"
                           name="search"
                           value="{{ $searchVal }}"
                           class="mp-input mp-search-input w-100"
                           placeholder="Buscar cédula, monto, referencia o cliente...">
                    <button type="button"
                            id="btnClearSearch"
                            class="mp-search-clear {{ $searchVal !== '' ? '' : 'd-none' }}"
                            aria-label="Borrar búsqueda"
                            title="Borrar búsqueda">
                        <i class="fas fa-times"></i>
                    </button>
                    <kbd class="mp-kbd d-none d-lg-inline-flex {{ $searchVal !== '' ? 'd-lg-none' : '' }}" id="searchKbd">/</kbd>
                </div>

                {{-- Acciones + Switch Global --}}
                <div class="d-flex align-items-center gap-2 mp-col-actions">
                    <button type="submit" class="mp-btn-ghost">Filtrar</button>

                    <a href="{{ route('contabilidad.extractos.conciliacion') }}"
                       id="btnResetFiltros"
                       class="mp-icon-btn mp-icon-btn-sm"
                       aria-label="Limpiar todos los filtros"
                       data-bs-toggle="tooltip"
                       title="Limpiar filtros">
                        <i class="fas fa-times"></i>
                    </a>

                    <label class="mp-global-pill {{ $esGlobal ? 'is-on' : '' }}"
                           id="labelGlobalPill"
                           data-bs-toggle="tooltip"
                           title="Ignora el mes y busca huérfanos en toda la base">
                        <input class="form-check-input mp-switch m-0"
                               type="checkbox"
                               role="switch"
                               id="switchGlobal"
                               name="is_global"
                               value="1"
                               {{ $esGlobal ? 'checked' : '' }}>
                        <span id="labelGlobalText">{{ $esGlobal ? 'Global activo' : 'Global' }}</span>
                    </label>
                </div>
            </div>
        </form>

        {{-- ========================================================== --}}
        {{-- 3. MESA DUAL (BANCOS ↔ CARTERA)                            --}}
        {{-- ========================================================== --}}
        <div class="row g-2 flex-grow-1 mp-workspace" id="mpWorkspace">

            {{-- ------------------------------------------------------ --}}
            {{-- IZQUIERDA: EXTRACTOS BANCARIOS                         --}}
            {{-- ------------------------------------------------------ --}}
            <div class="col-lg-5 d-flex flex-column" id="mpExtractosPane">
                <section class="mp-pane d-flex flex-column flex-grow-1 overflow-hidden">

                    <div class="mp-pane-head">
                        <div class="d-flex align-items-center gap-2 min-w-0">
                            <span class="mp-pane-title">Extractos Bancarios</span>
                            <span class="mp-tag-sky js-periodo-label" data-periodo="{{ $periodoCompacto ?: 'ACTUAL' }}">
                                {{ $etiquetaPeriodo }}
                            </span>
                            <span class="mp-live-count d-none mp-num" id="bancoLiveCount"></span>
                        </div>
                        <span class="mp-pane-meta mp-num" id="bancoHeaderSum" title="Suma visible en esta página">
                            ${{ number_format($totalBancoPagina, 0, ',', '.') }}
                        </span>
                    </div>

                    <div class="table-responsive flex-grow-1 mp-scroll" id="scrollBanco">
                        <table class="mp-table w-100" id="tablaBanco">
                            <thead>
                                <tr>
                                    <th class="text-center" style="width: 34px;">#</th>
                                    <th style="width: 80px;">Fecha</th>
                                    <th>Origen</th>
                                    <th class="text-end" style="width: 126px;">Ingreso</th>
                                </tr>
                            </thead>
                            <tbody id="tbodyBanco">
                                @forelse($extractosPendientes as $index => $movimiento)
                                    @php
                                        $montoBanco = (float) $movimiento->valor_ingreso;
                                        $fechaMov = $movimiento->fecha_movimiento;
                                        $cedulaBanco = trim((string) ($movimiento->referencia_cedula ?? ''));
                                        $cedulaBancoNorm = preg_replace('/\D+/', '', $cedulaBanco);
                                        $refBanco = trim((string) ($movimiento->referencia_oficina ?? ''));
                                        $bancoObj = $movimiento->cuentaBancaria;
                                        $bancoNombre = optional($bancoObj)->banco ?? 'Sin banco';
                                        $bancoIdRow = optional($bancoObj)->id ?? '';
                                        $fechaBancoFmt = $fechaMov ? $fechaMov->format('d/m/Y') : '—';
                                        $horaBancoFmt = $fechaMov ? $fechaMov->format('H:i') : '';
                                        $searchBanco = trim(implode(' ', [
                                            $cedulaBanco,
                                            $refBanco,
                                            $bancoNombre,
                                            $fechaBancoFmt,
                                            $horaBancoFmt,
                                            number_format($montoBanco, 2, ',', '.'),
                                            number_format($montoBanco, 2, '.', ''),
                                            number_format($montoBanco, 0, '', ''),
                                            (string) ($movimiento->hash_transaccion ?? ''),
                                        ]));
                                    @endphp
                                    <tr class="mp-row-bank item-extracto"
                                        tabindex="0"
                                        role="checkbox"
                                        aria-checked="false"
                                        data-id="{{ $movimiento->id_transaccion }}"
                                        data-amount="{{ number_format($montoBanco, 2, '.', '') }}"
                                        data-cedula="{{ $cedulaBancoNorm }}"
                                        data-cedula-raw="{{ $cedulaBanco ?: 'N/A' }}"
                                        data-ref="{{ $refBanco ?: '—' }}"
                                        data-banco="{{ $bancoNombre }}"
                                        data-banco-id="{{ $bancoIdRow }}"
                                        data-banco-name="{{ mb_strtolower(trim((string) $bancoNombre)) }}"
                                        data-fecha="{{ $fechaBancoFmt }}"
                                        data-search="{{ $searchBanco }}">

                                        <td class="text-center align-middle">
                                            <span class="mp-check-num">
                                                <span class="mp-num-txt mp-num">{{ ($extractosPendientes->firstItem() ?? 1) + $index }}</span>
                                                <i class="fas fa-check mp-chk-ico"></i>
                                            </span>
                                        </td>

                                        <td class="align-middle">
                                            <span class="mp-sub-strong mp-num d-block">{{ $fechaBancoFmt }}</span>
                                            @if($horaBancoFmt)
                                                <span class="mp-micro mp-num d-block">{{ $horaBancoFmt }}</span>
                                            @endif
                                        </td>

                                        <td class="align-middle mp-trunc">
                                            <div class="d-flex align-items-center gap-1 min-w-0">
                                                <span class="mp-main-txt text-truncate" title="Hash: {{ $movimiento->hash_transaccion }}">
                                                    {{ $cedulaBanco ? 'C.C. ' . $cedulaBanco : 'Sin cédula' }}
                                                </span>
                                                @if($cedulaBanco)
                                                    <button type="button"
                                                            class="mp-copy-btn"
                                                            data-copy="{{ $cedulaBanco }}"
                                                            aria-label="Copiar cédula"
                                                            title="Copiar cédula">
                                                        <i class="far fa-copy"></i>
                                                    </button>
                                                @endif
                                            </div>
                                            <div class="mp-micro text-truncate">
                                                {{ $refBanco ?: '—' }} · {{ $bancoNombre }}
                                            </div>
                                        </td>

                                        <td class="text-end align-middle">
                                            <span class="d-inline-flex align-items-center justify-content-end gap-1">
                                                <span class="mp-ambient-dot js-banco-dot d-none"
                                                      data-bs-toggle="tooltip"
                                                      title="Monto exacto disponible en cartera"></span>
                                                <span class="mp-amount mp-num">${{ number_format($montoBanco, 2, ',', '.') }}</span>
                                            </span>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="mp-empty">
                                            <div class="mp-empty-title">Sin Extractos Bancarios pendientes</div>
                                            <div class="mp-empty-sub">No hay movimientos para los filtros actuales.</div>
                                        </td>
                                    </tr>
                                @endforelse
                                <tr class="mp-client-empty d-none" id="emptyBancoClient">
                                    <td colspan="4" class="mp-empty">
                                        <div class="mp-empty-title">Sin coincidencias en esta página</div>
                                        <div class="mp-empty-sub">Actualizando resultados de toda la base…</div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <footer class="mp-pane-foot">
                        <div class="mp-pagination">
                            {{ $extractosPendientes->appends(request()->query())->links('pagination::bootstrap-4') }}
                        </div>
                        <span class="mp-foot-count mp-num">
                            {{ $extractosPendientes->count() }}/{{ $extractosPendientes->total() }}
                        </span>
                    </footer>
                </section>
            </div>

            {{-- ------------------------------------------------------ --}}
            {{-- DERECHA: PAGOS EN CARTERA                              --}}
            {{-- ------------------------------------------------------ --}}
            <div class="col-lg-7 d-flex flex-column" id="mpCarteraPane">
                <section class="mp-pane d-flex flex-column flex-grow-1 overflow-hidden">

                    <div class="mp-pane-head">
                        <div class="d-flex align-items-center gap-2 min-w-0">
                            <span class="mp-pane-title">Cartera</span>
                            <span class="mp-tag-mint js-periodo-label" data-periodo="{{ $periodoCompacto ?: 'ACTUAL' }}">
                                {{ $etiquetaPeriodo }}
                            </span>
                            <span class="mp-live-count d-none mp-num" id="carteraLiveCount"></span>
                        </div>

                        <div class="d-flex align-items-center gap-2 flex-wrap justify-content-end">
                            {{-- Filtros rápidos al seleccionar extracto(s) --}}
                            <div class="mp-seg d-none" id="carteraMatchFilters" role="group" aria-label="Filtrar coincidencias">
                                <button type="button" class="mp-seg-btn is-active" data-mode="all">Todos</button>
                                <button type="button" class="mp-seg-btn" data-mode="exact">
                                    Exactos <span class="mp-num" id="segExactCount">0</span>
                                </button>
                                <button type="button" class="mp-seg-btn" data-mode="cedula">
                                    C.C. <span class="mp-num" id="segCedulaCount">0</span>
                                </button>
                            </div>
                            <span class="mp-pane-meta mp-num" id="carteraHeaderSum" title="Suma visible en esta página">
                                ${{ number_format($totalCarteraPagina, 0, ',', '.') }}
                            </span>
                        </div>
                    </div>

                    <div class="table-responsive flex-grow-1 mp-scroll" id="scrollCartera">
                        <table class="mp-table w-100" id="tablaCartera">
                            <thead>
                                <tr>
                                    <th class="text-center" style="width: 34px;">#</th>
                                    <th style="width: 80px;">Fecha</th>
                                    <th>Tercero y detalle</th>
                                    <th class="text-end" style="width: 126px;">Valor</th>
                                    <th class="text-center" style="width: 84px;">Cruce</th>
                                </tr>
                            </thead>
                            <tbody id="tbodyCartera">
                                @forelse($comprobantesCartera as $index => $comprobante)
                                    @php
                                        $f_str = (string) $comprobante->fecha_pago;
                                        $fecha_dmy = $f_str;
                                        $fecha_hora = '';

                                        try {
                                            if (strlen($f_str) === 14) {
                                                $c = \Carbon\Carbon::createFromFormat('YmdHis', $f_str);
                                                $fecha_dmy = $c->format('d/m/Y');
                                                $fecha_hora = $c->format('H:i');
                                            } elseif (strlen($f_str) === 8) {
                                                $c = \Carbon\Carbon::createFromFormat('Ymd', $f_str);
                                                $fecha_dmy = $c->format('d/m/Y');
                                            } else {
                                                $c = \Carbon\Carbon::parse($f_str);
                                                $fecha_dmy = $c->format('d/m/Y');
                                            }
                                        } catch (\Exception $e) {
                                            $fecha_dmy = $f_str ?: '—';
                                        }

                                        $montoCartera = (float) $comprobante->monto_pagado;
                                        $nombreTercero = optional($comprobante->tercero)->nombre_completo ?? ('C.C. ' . $comprobante->cod_ter_MaeTerceros);
                                        $cedulaCartera = trim((string) ($comprobante->cod_ter_MaeTerceros ?? ''));
                                        $cedulaCarteraNorm = preg_replace('/\D+/', '', $cedulaCartera);
                                        $obligacionNombre = optional($comprobante->obligacion)->nombre ?? 'N/A';
                                        $bancoDestino = optional($comprobante->banco)->banco ?? 'No especificado';
                                        $usuarioSubida = optional($comprobante->user)->name ?? (optional($comprobante->user)->nombres ?? 'Desconocido');
                                        $tieneArchivo = !empty($comprobante->url_archivo) && $comprobante->url_archivo !== '#';
                                        $searchCartera = trim(implode(' ', [
                                            $nombreTercero,
                                            $cedulaCartera,
                                            $obligacionNombre,
                                            'C' . ($comprobante->numero_cuota ?? ''),
                                            (string) ($comprobante->tipo_pago ?? ''),
                                            $bancoDestino,
                                            $fecha_dmy,
                                            number_format($montoCartera, 2, ',', '.'),
                                            number_format($montoCartera, 2, '.', ''),
                                            number_format($montoCartera, 0, '', ''),
                                        ]));
                                    @endphp
                                    <tr class="mp-row-cartera item-cartera"
                                        data-id="{{ $comprobante->id }}"
                                        data-orig-index="{{ $index }}"
                                        data-amount="{{ number_format($montoCartera, 2, '.', '') }}"
                                        data-cedula="{{ $cedulaCarteraNorm }}"
                                        data-tercero="{{ $nombreTercero }}"
                                        data-obligacion="{{ $obligacionNombre }}"
                                        data-cuota="{{ $comprobante->numero_cuota ?? '-' }}"
                                        data-fecha="{{ $fecha_dmy }}"
                                        data-search="{{ $searchCartera }}">

                                        <td class="text-center align-middle">
                                            <span class="mp-micro mp-num">{{ ($comprobantesCartera->firstItem() ?? 1) + $index }}</span>
                                        </td>

                                        <td class="align-middle">
                                            <span class="mp-sub-strong mp-num d-block">{{ $fecha_dmy }}</span>
                                            @if($fecha_hora)
                                                <span class="mp-micro mp-num d-block">{{ $fecha_hora }}</span>
                                            @endif
                                        </td>

                                        <td class="align-middle mp-trunc">
                                            <div class="d-flex align-items-center gap-1 min-w-0">
                                                <span class="mp-main-txt text-truncate" title="{{ $nombreTercero }}">
                                                    {{ $nombreTercero }}
                                                </span>
                                                <span class="mp-tag-lav js-cedula-match d-none">C.C.</span>
                                            </div>

                                            <div class="d-flex align-items-center gap-1 mp-micro text-truncate">
                                                <span class="text-truncate">
                                                    {{ $obligacionNombre }} · C{{ $comprobante->numero_cuota ?? '-' }}@if($comprobante->tipo_pago) · {{ $comprobante->tipo_pago }}@endif
                                                </span>
                                                <span class="mp-sep flex-shrink-0">·</span>
                                                @if($tieneArchivo)
                                                    <a href="{{ $comprobante->url_archivo }}"
                                                       target="_blank"
                                                       rel="noopener noreferrer"
                                                       class="mp-link flex-shrink-0">Recibo</a>
                                                @else
                                                    <span class="mp-warn-txt flex-shrink-0">Sin archivo</span>
                                                @endif
                                                <span class="mp-sep flex-shrink-0">·</span>
                                                <button type="button"
                                                        class="mp-info-btn js-detail-tooltip flex-shrink-0"
                                                        data-banco="{{ $bancoDestino }}"
                                                        data-usuario="{{ $usuarioSubida }}"
                                                        aria-label="Ver detalles de banco y usuario">
                                                    Info
                                                </button>
                                            </div>
                                        </td>

                                        <td class="text-end align-middle">
                                            <div class="d-inline-flex align-items-center justify-content-end gap-1">
                                                <span class="mp-ambient-dot js-cartera-dot d-none"
                                                      data-bs-toggle="tooltip"
                                                      title="Monto exacto disponible en Extractos Bancarios"></span>
                                                <span class="mp-amount mp-num">${{ number_format($montoCartera, 2, ',', '.') }}</span>
                                            </div>
                                            <div class="mp-diff js-diff-badge d-none mp-num"></div>
                                        </td>

                                        <td class="text-center align-middle">
                                            <button type="button"
                                                    class="mp-btn-match btn-vincular w-100"
                                                    data-comprobante-id="{{ $comprobante->id }}"
                                                    aria-label="Cruzar comprobante con los Extractos Bancarios seleccionados">
                                                <span class="js-btn-label">Cruzar</span>
                                            </button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="mp-empty">
                                            <div class="mp-empty-title">Sin pagos pendientes</div>
                                            <div class="mp-empty-sub">No hay comprobantes de cartera para este periodo.</div>
                                        </td>
                                    </tr>
                                @endforelse
                                <tr class="mp-client-empty d-none" id="emptyCarteraClient">
                                    <td colspan="5" class="mp-empty">
                                        <div class="mp-empty-title">Sin coincidencias visibles</div>
                                        <div class="mp-empty-sub">Ajusta el filtro o la búsqueda para ver otros pagos.</div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <footer class="mp-pane-foot">
                        <div class="mp-pagination">
                            {{ $comprobantesCartera->appends(request()->query())->links('pagination::bootstrap-4') }}
                        </div>
                        <span class="mp-foot-count mp-num">
                            {{ $comprobantesCartera->count() }}/{{ $comprobantesCartera->total() }}
                        </span>
                    </footer>
                </section>
            </div>
        </div>
    </div>

    {{-- ============================================================== --}}
    {{-- DOCK CRISTAL PASTEL (SOLO AL SELECCIONAR)                      --}}
    {{-- ============================================================== --}}
    <div id="miDock" class="mp-dock" aria-live="polite" aria-hidden="true">
        <span class="mp-dock-count mp-num" id="dockCount">0</span>

        <div class="d-flex flex-column lh-1">
            <span class="mp-dock-kicker" id="dockKicker">Selección</span>
            <span class="mp-dock-total mp-num" id="dockTotal">$0,00</span>
        </div>

        <span class="mp-dock-sep"></span>

        <button type="button"
                id="btnDockJumpMatch"
                class="mp-dock-mint d-none">
            <span id="dockMatchText">0 exactos</span> ↓
        </button>

        <button type="button"
                id="btnDockFilterExact"
                class="mp-dock-ghost d-none"
                aria-pressed="false">
            Solo exactos
        </button>

        <button type="button"
                id="btnDockClear"
                class="mp-dock-ghost">
            Limpiar
        </button>
    </div>

    {{-- ============================================================== --}}
    {{-- MODAL COMPACTO DE CONFIRMACIÓN                                 --}}
    {{-- ============================================================== --}}
    <div class="modal fade" id="modalConfirmarCruce" tabindex="-1" aria-labelledby="modalCruceTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" style="max-width: 440px;">
            <div class="modal-content mp-modal">
                <div class="modal-header mp-modal-head">
                    <div>
                        <h2 class="mp-modal-title m-0" id="modalCruceTitle">Confirmar cruce</h2>
                        <span class="mp-micro">Verifica el balance antes de identificar los pagos.</span>
                    </div>
                    <button type="button" class="btn-close mp-btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>

                <div class="modal-body p-3">
                    <div class="mp-balance-grid mb-2">
                        <div class="mp-balance-box">
                            <span class="mp-micro">Extractos Bancarios (<span id="modalBancoCount">0</span>)</span>
                            <div class="mp-balance-val mp-num" id="modalBancoTotal">$0,00</div>
                        </div>
                        <div class="mp-balance-box">
                            <span class="mp-micro">Cartera</span>
                            <div class="mp-balance-val mp-num" id="modalCarteraTotal">$0,00</div>
                        </div>
                    </div>

                    <div id="modalBalanceStatus" class="mp-balance-status mb-3"></div>

                    <div class="mp-modal-label mb-1">Movimientos</div>
                    <ul id="modalListaBancos" class="mp-modal-list mb-3"></ul>

                    <div class="mp-modal-label mb-1">Pago destino</div>
                    <div id="modalDetalleCartera" class="mp-modal-target"></div>
                </div>

                <div class="modal-footer mp-modal-foot">
                    <button type="button" class="mp-btn-ghost" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="mp-btn-mint" id="btnConfirmarCruceFinal">
                        Identificar pagos
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- Formulario Oculto --}}
    <form id="formConciliacionManual"
          action="{{ route('contabilidad.extractos.conciliacion-manual') }}"
          method="POST"
          style="display: none;">
        @csrf
        <input type="hidden" name="id_transacciones" id="manual_id_transacciones">
        <input type="hidden" name="id_comprobante" id="manual_id_comprobante">
    </form>

    @push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const moneyFmt = new Intl.NumberFormat('es-CO', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });

            const toCents = (val) => Math.round((parseFloat(val) || 0) * 100);
            const formatMoney = (cents) => '$' + moneyFmt.format(cents / 100);
            const formatSigned = (cents) => cents === 0
                ? '$0,00'
                : (cents > 0 ? '+' : '-') + formatMoney(Math.abs(cents));

            const esc = (str) => String(str ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');

            const normText = (str) => String(str ?? '')
                .toLowerCase()
                .normalize('NFD')
                .replace(/[\u0300-\u036f]/g, '')
                .replace(/\s+/g, ' ')
                .trim();

            const onlyDigits = (str) => String(str ?? '').replace(/\D+/g, '');

            // Referencias fijas (fuera de los paneles intercambiables)
            const formFiltros = document.getElementById('formFiltros');
            const inputPeriodo = document.getElementById('inputPeriodo');
            const selectBanco = document.getElementById('selectBanco');
            const inputSearch = document.getElementById('inputSearch');
            const btnClearSearch = document.getElementById('btnClearSearch');
            const searchKbd = document.getElementById('searchKbd');
            const btnResetFiltros = document.getElementById('btnResetFiltros');
            const switchGlobal = document.getElementById('switchGlobal');
            const labelGlobalPill = document.getElementById('labelGlobalPill');
            const labelGlobalText = document.getElementById('labelGlobalText');
            const progressLine = document.getElementById('mpProgressLine');
            const workspace = document.getElementById('mpWorkspace');

            const dock = document.getElementById('miDock');
            const dockCount = document.getElementById('dockCount');
            const dockKicker = document.getElementById('dockKicker');
            const dockTotal = document.getElementById('dockTotal');
            const btnDockJumpMatch = document.getElementById('btnDockJumpMatch');
            const dockMatchText = document.getElementById('dockMatchText');
            const btnDockFilterExact = document.getElementById('btnDockFilterExact');
            const btnDockClear = document.getElementById('btnDockClear');

            const modalEl = document.getElementById('modalConfirmarCruce');
            const modalInstance = (window.bootstrap && bootstrap.Modal && modalEl)
                ? bootstrap.Modal.getOrCreateInstance(modalEl)
                : null;
            const btnConfirmarCruceFinal = document.getElementById('btnConfirmarCruceFinal');
            const formManual = document.getElementById('formConciliacionManual');
            const inputIds = document.getElementById('manual_id_transacciones');
            const inputComp = document.getElementById('manual_id_comprobante');

            // Estado persistente entre búsquedas en vivo
            const selectedBankMap = new Map();
            let carteraMatchMode = 'all'; // 'all' | 'exact' | 'cedula'
            let pendingComprobante = null;
            let activeAbortController = null;
            let searchTimer = null;
            let hintTimer = null;

            // ==========================================================
            // 1. TOOLTIPS (SEGUROS Y CON LIMPIEZA EN CADA SWAP)
            // ==========================================================
            function disposeTooltips(scope) {
                if (!window.bootstrap || !bootstrap.Tooltip || !scope) return;
                scope.querySelectorAll('[data-bs-toggle="tooltip"], .js-detail-tooltip').forEach((el) => {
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
                        customClass: 'mp-tooltip'
                    });
                });

                scope.querySelectorAll('.js-detail-tooltip').forEach((el) => {
                    if (bootstrap.Tooltip.getInstance(el)) return;
                    new bootstrap.Tooltip(el, {
                        container: 'body',
                        html: true,
                        placement: 'top',
                        trigger: 'hover focus',
                        customClass: 'mp-tooltip',
                        title: function () {
                            const banco = esc(el.dataset.banco || 'No especificado');
                            const usuario = esc(el.dataset.usuario || 'Desconocido');
                            return `<div class="text-start py-1" style="min-width:160px;font-size:11px;line-height:1.45">
                                <div style="opacity:.75;font-size:9px;text-transform:uppercase;letter-spacing:.05em">Banco destino</div>
                                <div style="font-weight:600;margin-bottom:4px">${banco}</div>
                                <div style="opacity:.75;font-size:9px;text-transform:uppercase;letter-spacing:.05em">Subido por</div>
                                <div style="font-weight:600">${usuario}</div>
                            </div>`;
                        }
                    });
                });
            }

            // ==========================================================
            // 2. HELPERS DINÁMICOS DE LOS PANELES
            // ==========================================================
            const getBankRows = () => Array.from(document.querySelectorAll('#tbodyBanco .item-extracto'));
            const getCarteraRows = () => Array.from(document.querySelectorAll('#tbodyCartera .item-cartera'));

            function syncGlobalUI() {
                if (!switchGlobal) return;
                const on = switchGlobal.checked;
                if (inputPeriodo) {
                    inputPeriodo.classList.toggle('is-dimmed', on);
                    inputPeriodo.setAttribute('tabindex', on ? '-1' : '0');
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

            // ==========================================================
            // 3. RADAR AMBIENTAL 1:1
            // ==========================================================
            function computeAmbientRadar() {
                const bankRows = getBankRows();
                const carteraRows = getCarteraRows();
                const bankSet = new Set(bankRows.map((r) => toCents(r.dataset.amount)));
                const carteraSet = new Set(carteraRows.map((r) => toCents(r.dataset.amount)));
                let exactCount = 0;

                bankRows.forEach((r) => {
                    const dot = r.querySelector('.js-banco-dot');
                    const c = toCents(r.dataset.amount);
                    if (dot) dot.classList.toggle('d-none', !(c > 0 && carteraSet.has(c)));
                });

                carteraRows.forEach((r) => {
                    const dot = r.querySelector('.js-cartera-dot');
                    const c = toCents(r.dataset.amount);
                    const match = c > 0 && bankSet.has(c);
                    if (dot) dot.classList.toggle('d-none', !match);
                    if (match) exactCount++;
                });

                const numEl = document.getElementById('headerExactosNum');
                const wrapEl = document.getElementById('headerExactosWrap');
                if (numEl) numEl.textContent = exactCount;
                if (wrapEl) wrapEl.classList.toggle('is-muted', exactCount === 0);
            }

            // ==========================================================
            // 4. FILTRADO INSTANTÁNEO EN CLIENTE (0 MS)
            // ==========================================================
            function rowMatchesQuery(row, qNorm, qDigits) {
                if (!qNorm) return true;
                const hay = normText(row.dataset.search || row.textContent || '');
                if (hay.includes(qNorm)) return true;
                if (qDigits.length >= 2) {
                    const hayDigits = onlyDigits(hay);
                    if (hayDigits.includes(qDigits)) return true;
                }
                return false;
            }

            function applyInstantClientFilter() {
                const qRaw = inputSearch ? inputSearch.value : '';
                const qNorm = normText(qRaw);
                const qDigits = onlyDigits(qRaw);
                const selectedBankId = selectBanco ? selectBanco.value : '';
                const selectedOption = selectBanco ? selectBanco.options[selectBanco.selectedIndex] : null;
                const selectedBankName = selectedOption ? normText(selectedOption.dataset.bancoName || '') : '';

                // Lado izquierdo: filtra por banco + búsqueda
                const bankRows = getBankRows();
                let bankVisible = 0;
                bankRows.forEach((row) => {
                    let okBanco = true;
                    if (selectedBankId) {
                        const rowBankId = String(row.dataset.bancoId || '');
                        const rowBankName = normText(row.dataset.bancoName || '');
                        okBanco = (rowBankId && rowBankId === String(selectedBankId))
                            || (!rowBankId && selectedBankName && rowBankName.includes(selectedBankName));
                    }
                    const okSearch = rowMatchesQuery(row, qNorm, qDigits);
                    const show = okBanco && okSearch;
                    row.classList.toggle('is-search-hidden', !show);
                    if (show) bankVisible++;
                });

                const emptyBancoClient = document.getElementById('emptyBancoClient');
                if (emptyBancoClient) {
                    emptyBancoClient.classList.toggle('d-none', !(bankRows.length > 0 && bankVisible === 0));
                }

                const bancoLiveCount = document.getElementById('bancoLiveCount');
                if (bancoLiveCount) {
                    const filtered = (qNorm || selectedBankId) && bankRows.length > 0;
                    bancoLiveCount.classList.toggle('d-none', !filtered);
                    if (filtered) bancoLiveCount.textContent = `${bankVisible} vis.`;
                }

                // Lado derecho: búsqueda instantánea (combina con filtro exacto/C.C.)
                const carteraRows = getCarteraRows();
                carteraRows.forEach((row) => {
                    row.dataset.searchOk = rowMatchesQuery(row, qNorm, qDigits) ? '1' : '0';
                });

                updateWorkspace();
            }

            // ==========================================================
            // 5. MOTOR DE CRUCE, AUTO-ORDEN Y ESTADO VISUAL
            // ==========================================================
            function updateWorkspace() {
                const bankRows = getBankRows();
                const carteraRows = getCarteraRows();
                const tbodyCartera = document.getElementById('tbodyCartera');
                const emptyCarteraClient = document.getElementById('emptyCarteraClient');

                // Re-sincronizar clases de selección en las filas visibles
                bankRows.forEach((r) => {
                    const isSel = selectedBankMap.has(String(r.dataset.id));
                    r.classList.toggle('is-selected', isSel);
                    r.setAttribute('aria-checked', isSel ? 'true' : 'false');
                });

                let totalCents = 0;
                const selectedCedulas = new Set();
                selectedBankMap.forEach((item) => {
                    totalCents += item.cents;
                    if (item.cedula && item.cedula.length >= 5) selectedCedulas.add(item.cedula);
                });

                const count = selectedBankMap.size;
                const active = count > 0;

                if (dock) {
                    dockCount.textContent = count;
                    dockKicker.textContent = count === 1 ? '1 extracto bancario' : `${count} extractos bancarios`;
                    dockTotal.textContent = formatMoney(totalCents);
                    dock.classList.toggle('is-visible', active);
                    dock.setAttribute('aria-hidden', active ? 'false' : 'true');
                }

                let exactMatches = 0;
                let cedulaMatches = 0;

                const scored = carteraRows.map((row) => {
                    const origIdx = Number(row.dataset.origIndex || 0);
                    const rowCents = toCents(row.dataset.amount);
                    const rowCedula = row.dataset.cedula || '';
                    const diff = rowCents - totalCents;
                    const isExact = active && diff === 0;
                    const sameCC = active && rowCedula.length >= 5 && selectedCedulas.has(rowCedula);

                    if (isExact) exactMatches++;
                    if (sameCC) cedulaMatches++;

                    const diffEl = row.querySelector('.js-diff-badge');
                    const ccEl = row.querySelector('.js-cedula-match');
                    const btn = row.querySelector('.btn-vincular');
                    const btnTxt = row.querySelector('.js-btn-label');

                    if (ccEl) ccEl.classList.toggle('d-none', !sameCC);
                    row.classList.toggle('is-exact', isExact);
                    row.classList.toggle('is-cc-match', !isExact && sameCC);

                    if (!active) {
                        if (diffEl) {
                            diffEl.className = 'mp-diff js-diff-badge d-none mp-num';
                            diffEl.textContent = '';
                        }
                        if (btn) btn.classList.remove('is-ready', 'is-exact');
                        if (btnTxt) btnTxt.textContent = 'Cruzar';
                    } else if (isExact) {
                        if (diffEl) {
                            diffEl.className = 'mp-diff js-diff-badge is-exact mp-num';
                            diffEl.textContent = 'Exacto';
                        }
                        if (btn) {
                            btn.classList.add('is-exact');
                            btn.classList.remove('is-ready');
                        }
                        if (btnTxt) btnTxt.textContent = 'Identificar pagos';
                    } else {
                        if (diffEl) {
                            diffEl.className = 'mp-diff js-diff-badge mp-num';
                            diffEl.textContent = formatSigned(diff);
                        }
                        if (btn) {
                            btn.classList.add('is-ready');
                            btn.classList.remove('is-exact');
                        }
                        if (btnTxt) btnTxt.textContent = 'Cruzar';
                    }

                    // Prioridad de ordenamiento cuando hay selección
                    let priority = 3;
                    if (isExact && sameCC) priority = 0;
                    else if (isExact) priority = 1;
                    else if (sameCC) priority = 2;

                    return { row, origIdx, isExact, sameCC, priority, absDiff: Math.abs(diff) };
                });

                // Resetear modo si ya no hay coincidencias
                if (!active
                    || (carteraMatchMode === 'exact' && exactMatches === 0)
                    || (carteraMatchMode === 'cedula' && cedulaMatches === 0)) {
                    carteraMatchMode = 'all';
                }

                // Ordenar Cartera automáticamente cuando seleccionan extractos bancarios
                if (tbodyCartera && carteraRows.length > 1) {
                    const sorted = scored.slice().sort((a, b) => {
                        if (!active) return a.origIdx - b.origIdx;
                        if (a.priority !== b.priority) return a.priority - b.priority;
                        if (a.absDiff !== b.absDiff) return a.absDiff - b.absDiff;
                        return a.origIdx - b.origIdx;
                    });
                    sorted.forEach(({ row }) => tbodyCartera.appendChild(row));
                    if (emptyCarteraClient) tbodyCartera.appendChild(emptyCarteraClient);
                }

                // Aplicar visibilidad combinada (búsqueda + modo)
                let visibleCartera = 0;
                scored.forEach(({ row, isExact, sameCC }) => {
                    const searchOk = row.dataset.searchOk !== '0';
                    const modeOk = !active
                        || carteraMatchMode === 'all'
                        || (carteraMatchMode === 'exact' && isExact)
                        || (carteraMatchMode === 'cedula' && sameCC);
                    const show = searchOk && modeOk;
                    row.classList.toggle('is-hidden', !show);
                    if (show) visibleCartera++;
                });

                if (emptyCarteraClient) {
                    emptyCarteraClient.classList.toggle('d-none', !(carteraRows.length > 0 && visibleCartera === 0));
                }

                // Actualizar contador vivo en Cartera
                const carteraLiveCount = document.getElementById('carteraLiveCount');
                const hasQuery = Boolean(inputSearch && inputSearch.value.trim().length > 0);
                if (carteraLiveCount) {
                    const showCount = carteraRows.length > 0 && (hasQuery || carteraMatchMode !== 'all');
                    carteraLiveCount.classList.toggle('d-none', !showCount);
                    if (showCount) carteraLiveCount.textContent = `${visibleCartera} vis.`;
                }

                // Controles segmentados en cabecera de Cartera
                const segWrap = document.getElementById('carteraMatchFilters');
                const segExactCount = document.getElementById('segExactCount');
                const segCedulaCount = document.getElementById('segCedulaCount');
                const carteraHeaderSum = document.getElementById('carteraHeaderSum');
                const showSeg = active && (exactMatches > 0 || cedulaMatches > 0);

                if (segWrap) {
                    segWrap.classList.toggle('d-none', !showSeg);
                    if (segExactCount) segExactCount.textContent = exactMatches;
                    if (segCedulaCount) segCedulaCount.textContent = cedulaMatches;
                    segWrap.querySelectorAll('.mp-seg-btn').forEach((btn) => {
                        const mode = btn.dataset.mode;
                        btn.classList.toggle('is-active', mode === carteraMatchMode);
                        if (mode === 'exact') btn.classList.toggle('d-none', exactMatches === 0);
                        if (mode === 'cedula') btn.classList.toggle('d-none', cedulaMatches === 0);
                    });
                }
                if (carteraHeaderSum) carteraHeaderSum.classList.toggle('d-none', showSeg);

                // Dock buttons
                const showExactDock = active && exactMatches > 0;
                btnDockJumpMatch.classList.toggle('d-none', !showExactDock);
                btnDockFilterExact.classList.toggle('d-none', !showExactDock);
                dockMatchText.textContent = exactMatches === 1 ? '1 exacto' : `${exactMatches} exactos`;
                btnDockFilterExact.classList.toggle('is-active', carteraMatchMode === 'exact');
                btnDockFilterExact.setAttribute('aria-pressed', carteraMatchMode === 'exact' ? 'true' : 'false');
            }

            function toggleBankRow(row) {
                const rawId = String(row.dataset.id);
                const parsedId = /^\d+$/.test(rawId) ? Number(rawId) : rawId;

                if (selectedBankMap.has(rawId)) {
                    selectedBankMap.delete(rawId);
                } else {
                    selectedBankMap.set(rawId, {
                        id: parsedId,
                        cents: toCents(row.dataset.amount),
                        cedula: row.dataset.cedula || '',
                        cedulaRaw: row.dataset.cedulaRaw || 'N/A',
                        ref: row.dataset.ref || '—',
                        banco: row.dataset.banco || 'Sin banco',
                        fecha: row.dataset.fecha || '—'
                    });
                }
                updateWorkspace();

                // Si acaba de seleccionar y hay coincidencia exacta, llevar scroll arriba en Cartera
                if (selectedBankMap.size > 0) {
                    const scrollCartera = document.getElementById('scrollCartera');
                    if (scrollCartera) scrollCartera.scrollTo({ top: 0, behavior: 'smooth' });
                }
            }

            function clearSelection() {
                selectedBankMap.clear();
                carteraMatchMode = 'all';
                updateWorkspace();
            }

            // ==========================================================
            // 6. SINCRONIZACIÓN AJAX SILENCIOSA (TODA LA BASE, SIN SPINNER)
            // ==========================================================
            function buildFilterUrl(resetPage = true) {
                const base = formFiltros ? formFiltros.getAttribute('action') : window.location.pathname;
                const url = new URL(base, window.location.origin);

                if (inputPeriodo && inputPeriodo.value) {
                    url.searchParams.set('periodo', inputPeriodo.value);
                }
                if (selectBanco && selectBanco.value) {
                    url.searchParams.set('banco_id', selectBanco.value);
                }
                if (inputSearch && inputSearch.value.trim() !== '') {
                    url.searchParams.set('search', inputSearch.value.trim());
                }
                if (switchGlobal && switchGlobal.checked) {
                    url.searchParams.set('is_global', '1');
                }
                if (!resetPage) {
                    const current = new URL(window.location.href);
                    current.searchParams.forEach((v, k) => {
                        if (k === 'page' || k.endsWith('_page')) {
                            url.searchParams.set(k, v);
                        }
                    });
                }
                return url.toString();
            }

            async function fetchAndSwap(targetUrl, { clearSelected = false } = {}) {
                if (activeAbortController) {
                    activeAbortController.abort();
                }
                activeAbortController = new AbortController();

                if (progressLine) progressLine.classList.add('is-active');

                try {
                    const response = await fetch(targetUrl, {
                        method: 'GET',
                        signal: activeAbortController.signal,
                        headers: {
                            'Accept': 'text/html'
                        }
                    });

                    if (!response.ok) {
                        throw new Error('HTTP ' + response.status);
                    }

                    const html = await response.text();
                    const parser = new DOMParser();
                    const doc = parser.parseFromString(html, 'text/html');

                    const newExtractos = doc.getElementById('mpExtractosPane');
                    const newCartera = doc.getElementById('mpCarteraPane');
                    const curExtractos = document.getElementById('mpExtractosPane');
                    const curCartera = document.getElementById('mpCarteraPane');

                    if (!newExtractos || !newCartera || !curExtractos || !curCartera) {
                        window.location.href = targetUrl;
                        return;
                    }

                    // Limpiar tooltips antes de reemplazar
                    disposeTooltips(curExtractos);
                    disposeTooltips(curCartera);
                    const curStats = document.getElementById('mpWhisperStats');
                    const newStats = doc.getElementById('mpWhisperStats');
                    if (curStats && newStats) {
                        disposeTooltips(curStats);
                        curStats.innerHTML = newStats.innerHTML;
                        initTooltips(curStats);
                    }

                    curExtractos.innerHTML = newExtractos.innerHTML;
                    curCartera.innerHTML = newCartera.innerHTML;

                    // Actualizar estado del botón auto-identificar
                    const curAutoBtn = document.getElementById('btnAutoConciliacion');
                    const newAutoBtn = doc.getElementById('btnAutoConciliacion');
                    if (curAutoBtn && newAutoBtn) {
                        curAutoBtn.disabled = newAutoBtn.disabled;
                    }

                    if (clearSelected) {
                        selectedBankMap.clear();
                        carteraMatchMode = 'all';
                    }

                    syncGlobalUI();
                    initTooltips(curExtractos);
                    initTooltips(curCartera);
                    computeAmbientRadar();
                    updateWorkspace();

                    try {
                        window.history.replaceState(null, '', targetUrl);
                    } catch (_) {}
                } catch (err) {
                    if (err.name === 'AbortError') return;
                    // Fallback silencioso sin romper flujo
                    console.warn('No se pudo actualizar en tiempo real:', err);
                } finally {
                    if (progressLine) progressLine.classList.remove('is-active');
                }
            }

            function scheduleServerFilter(delayMs = 0, options = {}) {
                if (searchTimer) clearTimeout(searchTimer);
                searchTimer = setTimeout(() => {
                    fetchAndSwap(buildFilterUrl(true), options);
                }, delayMs);
            }

            // ==========================================================
            // 7. EVENTOS DE FILTRO EN TIEMPO REAL
            // ==========================================================
            if (inputSearch) {
                inputSearch.addEventListener('input', () => {
                    syncSearchControls();
                    applyInstantClientFilter();
                    scheduleServerFilter(220, { clearSelected: false });
                });
            }

            if (btnClearSearch) {
                btnClearSearch.addEventListener('click', () => {
                    inputSearch.value = '';
                    syncSearchControls();
                    applyInstantClientFilter();
                    scheduleServerFilter(0, { clearSelected: false });
                    inputSearch.focus();
                });
            }

            if (selectBanco) {
                selectBanco.addEventListener('change', () => {
                    applyInstantClientFilter();
                    scheduleServerFilter(0, { clearSelected: true });
                });
            }

            if (inputPeriodo) {
                inputPeriodo.addEventListener('change', () => {
                    scheduleServerFilter(0, { clearSelected: true });
                });
            }

            if (switchGlobal) {
                switchGlobal.addEventListener('change', () => {
                    syncGlobalUI();
                    scheduleServerFilter(0, { clearSelected: true });
                });
            }

            if (formFiltros) {
                formFiltros.addEventListener('submit', (e) => {
                    e.preventDefault();
                    scheduleServerFilter(0, { clearSelected: false });
                });
            }

            if (btnResetFiltros) {
                btnResetFiltros.addEventListener('click', (e) => {
                    e.preventDefault();
                    const resetUrl = btnResetFiltros.getAttribute('href');
                    if (inputSearch) inputSearch.value = '';
                    if (selectBanco) selectBanco.value = '';
                    if (switchGlobal) switchGlobal.checked = false;
                    syncSearchControls();
                    syncGlobalUI();
                    fetchAndSwap(resetUrl, { clearSelected: true });
                });
            }

            // ==========================================================
            // 8. DELEGACIÓN DE EVENTOS EN LA MESA (SOBREVIVE A SWAPS)
            // ==========================================================
            if (workspace) {
                workspace.addEventListener('click', (e) => {
                    // Copiar cédula
                    const copyBtn = e.target.closest('.mp-copy-btn');
                    if (copyBtn) {
                        e.stopPropagation();
                        const text = copyBtn.dataset.copy;
                        if (text && navigator.clipboard) {
                            navigator.clipboard.writeText(text).then(() => {
                                const ico = copyBtn.querySelector('i');
                                if (!ico) return;
                                ico.className = 'fas fa-check';
                                copyBtn.classList.add('is-copied');
                                setTimeout(() => {
                                    ico.className = 'far fa-copy';
                                    copyBtn.classList.remove('is-copied');
                                }, 1100);
                            }).catch(() => {});
                        }
                        return;
                    }

                    // Paginación instantánea AJAX
                    const pageLink = e.target.closest('.mp-pagination a.page-link');
                    if (pageLink && pageLink.href) {
                        e.preventDefault();
                        fetchAndSwap(pageLink.href, { clearSelected: false });
                        return;
                    }

                    // Chips segmentados (Todos | Exactos | C.C.)
                    const segBtn = e.target.closest('.mp-seg-btn');
                    if (segBtn) {
                        carteraMatchMode = segBtn.dataset.mode || 'all';
                        updateWorkspace();
                        return;
                    }

                    // Botón Cruzar / Identificar pagos
                    const vincularBtn = e.target.closest('.btn-vincular');
                    if (vincularBtn) {
                        openMatchModal(vincularBtn);
                        return;
                    }

                    // Selección de fila del banco
                    const bankRow = e.target.closest('.item-extracto');
                    if (bankRow) {
                        toggleBankRow(bankRow);
                    }
                });

                workspace.addEventListener('keydown', (e) => {
                    const bankRow = e.target.closest('.item-extracto');
                    if (bankRow && (e.key === ' ' || e.key === 'Enter')) {
                        e.preventDefault();
                        toggleBankRow(bankRow);
                    }
                });
            }

            // Botones del Dock
            btnDockClear.addEventListener('click', clearSelection);

            btnDockFilterExact.addEventListener('click', () => {
                carteraMatchMode = carteraMatchMode === 'exact' ? 'all' : 'exact';
                updateWorkspace();
            });

            btnDockJumpMatch.addEventListener('click', () => {
                const firstExact = getCarteraRows().find((r) => r.classList.contains('is-exact') && !r.classList.contains('is-hidden'));
                const scrollCartera = document.getElementById('scrollCartera');
                if (firstExact && scrollCartera) {
                    firstExact.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    firstExact.classList.add('is-pulse');
                    setTimeout(() => firstExact.classList.remove('is-pulse'), 850);
                }
            });

            // ==========================================================
            // 9. MODAL DE CONFIRMACIÓN
            // ==========================================================
            function openMatchModal(btn) {
                if (selectedBankMap.size === 0) {
                    const tableBanco = document.getElementById('tablaBanco');
                    if (tableBanco) {
                        tableBanco.classList.add('mp-shake');
                        setTimeout(() => tableBanco.classList.remove('mp-shake'), 420);
                    }
                    // Mostrar pista clara en el dock por 2s
                    if (dock && hintTimer) clearTimeout(hintTimer);
                    dockCount.textContent = '!';
                    dockKicker.textContent = 'Paso 1';
                    dockTotal.textContent = 'Selecciona un extracto ←';
                    dock.classList.add('is-visible');
                    hintTimer = setTimeout(() => updateWorkspace(), 1800);
                    return;
                }

                const row = btn.closest('.item-cartera');
                const compCents = toCents(row.dataset.amount);
                const modalListaBancos = document.getElementById('modalListaBancos');
                const modalDetalleCartera = document.getElementById('modalDetalleCartera');
                const modalBancoCount = document.getElementById('modalBancoCount');
                const modalBancoTotal = document.getElementById('modalBancoTotal');
                const modalCarteraTotal = document.getElementById('modalCarteraTotal');
                const modalBalanceStatus = document.getElementById('modalBalanceStatus');

                let bankTotalCents = 0;
                modalListaBancos.innerHTML = '';

                selectedBankMap.forEach((item) => {
                    bankTotalCents += item.cents;
                    const li = document.createElement('li');
                    li.className = 'mp-modal-row';

                    const left = document.createElement('div');
                    left.className = 'min-w-0';
                    const l1 = document.createElement('div');
                    l1.className = 'mp-main-txt text-truncate';
                    l1.textContent = `${item.fecha} · C.C. ${item.cedulaRaw}`;
                    const l2 = document.createElement('div');
                    l2.className = 'mp-micro text-truncate';
                    l2.textContent = `${item.ref} · ${item.banco}`;
                    left.append(l1, l2);

                    const right = document.createElement('span');
                    right.className = 'mp-amount mp-num flex-shrink-0 ms-2';
                    right.textContent = formatMoney(item.cents);

                    li.append(left, right);
                    modalListaBancos.appendChild(li);
                });

                modalDetalleCartera.innerHTML = '';
                const tLeft = document.createElement('div');
                tLeft.className = 'min-w-0';
                const t1 = document.createElement('div');
                t1.className = 'mp-main-txt text-truncate';
                t1.textContent = row.dataset.tercero || 'Tercero';
                const t2 = document.createElement('div');
                t2.className = 'mp-micro text-truncate';
                t2.textContent = `${row.dataset.fecha} · ${row.dataset.obligacion} · C${row.dataset.cuota}`;
                tLeft.append(t1, t2);

                const tRight = document.createElement('span');
                tRight.className = 'mp-amount mp-num flex-shrink-0 ms-2';
                tRight.textContent = formatMoney(compCents);
                modalDetalleCartera.append(tLeft, tRight);

                const diff = compCents - bankTotalCents;
                modalBancoCount.textContent = selectedBankMap.size;
                modalBancoTotal.textContent = formatMoney(bankTotalCents);
                modalCarteraTotal.textContent = formatMoney(compCents);

                modalBalanceStatus.className = 'mp-balance-status mb-3 ' + (diff === 0 ? 'is-exact' : 'is-diff');
                modalBalanceStatus.textContent = diff === 0
                    ? 'Cuadre exacto · Diferencia $0,00'
                    : `Diferencia detectada: ${formatSigned(diff)}`;

                pendingComprobante = btn.dataset.comprobanteId;
                btnConfirmarCruceFinal.disabled = false;
                btnConfirmarCruceFinal.textContent = diff === 0 ? 'Identificar pagos' : 'Identificar con diferencia';

                if (modalInstance) modalInstance.show();
            }

            btnConfirmarCruceFinal.addEventListener('click', () => {
                if (!pendingComprobante || selectedBankMap.size === 0) return;
                inputIds.value = JSON.stringify(Array.from(selectedBankMap.values()).map((i) => i.id));
                inputComp.value = pendingComprobante;
                btnConfirmarCruceFinal.disabled = true;
                btnConfirmarCruceFinal.textContent = 'Identificando pagos...';
                formManual.submit();
            });

            // Auto-identificar sin spinner
            const formAuto = document.getElementById('formAutoConciliacion');
            const btnAuto = document.getElementById('btnAutoConciliacion');
            if (formAuto && btnAuto) {
                formAuto.addEventListener('submit', () => {
                    btnAuto.disabled = true;
                    btnAuto.textContent = 'Procesando...';
                });
            }

            // Atajos de teclado ("/" buscar, "Esc" limpiar búsqueda o selección)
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
                        applyInstantClientFilter();
                        scheduleServerFilter(0, { clearSelected: false });
                    } else if (selectedBankMap.size > 0) {
                        clearSelection();
                    }
                }
            });

            // Inicialización
            syncGlobalUI();
            syncSearchControls();
            initTooltips(document.getElementById('mpRoot'));
            computeAmbientRadar();
            updateWorkspace();
        });
    </script>
    @endpush

    <style>
        /* ========================================================== */
        /* PALETA PASTEL CON CONTRASTE WCAG LEGIBLE                   */
        /* ========================================================== */
        .mp-shell {
            color-scheme: light;

            --mp-bg: #f6f7fa;
            --mp-surface: #ffffff;
            --mp-border: #e3e7ee;
            --mp-border-2: #cbd5e1;

            /* Jerarquía tipográfica nítida */
            --mp-ink: #1e293b;
            --mp-ink-2: #475569;
            --mp-ink-3: #586577;

            /* Pastel Cielo (Selección / Banco / Principal) */
            --mp-sky-bg: #e8f1ff;
            --mp-sky-bdr: #b8d1f7;
            --mp-sky-ink: #1e468a;
            --mp-sky-solid: #2b5cb0;

            /* Pastel Menta (Exacto / Cartera / Identificar pagos) */
            --mp-mint-bg: #e6f6ee;
            --mp-mint-bdr: #abdcc4;
            --mp-mint-ink: #145c3e;
            --mp-mint-solid: #1f7a55;
            --mp-mint-dot: #2e9c6f;

            /* Pastel Lavanda (Coincidencia C.C.) */
            --mp-lav-bg: #efeafd;
            --mp-lav-bdr: #c8bbf2;
            --mp-lav-ink: #44327c;

            /* Pastel Durazno (Global / Diferencia / Sin archivo) */
            --mp-peach-bg: #fdf0e6;
            --mp-peach-bdr: #e8c09d;
            --mp-peach-ink: #803f14;
            --mp-peach-solid: #b35c1e;

            background-color: var(--mp-bg);
            color: var(--mp-ink);
            min-height: 90vh;
            padding-bottom: 4.5rem !important;
            font-size: 12px;
        }

        .mp-num { font-variant-numeric: tabular-nums; letter-spacing: -0.01em; }
        .mp-sep { color: #94a3b8; font-size: 11px; }

        /* Tooltip legible sobre cualquier tema */
        .mp-tooltip .tooltip-inner {
            background-color: #1e293b !important;
            color: #ffffff !important;
            font-size: 11px;
            border-radius: 7px;
            padding: 5px 9px;
        }
        .mp-tooltip .tooltip-arrow::before {
            border-top-color: #1e293b !important;
            border-bottom-color: #1e293b !important;
        }

        /* Header */
        .mp-title {
            font-size: 1.05rem;
            font-weight: 700;
            letter-spacing: -0.02em;
            color: var(--mp-ink);
        }
        .mp-pill-live {
            align-items: center;
            gap: 5px;
            font-size: 0.68rem;
            font-weight: 600;
            color: var(--mp-mint-ink);
            background: var(--mp-mint-bg);
            border: 1px solid var(--mp-mint-bdr);
            padding: 2px 9px;
            border-radius: 999px;
        }
        .mp-dot-mint {
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: var(--mp-mint-dot);
            display: inline-block;
            flex-shrink: 0;
        }
        .mp-whisper-stats {
            font-size: 0.72rem;
            color: var(--mp-ink-2);
        }
        .mp-whisper-stats strong {
            color: var(--mp-ink);
            font-weight: 700;
        }
        .mp-stat-exact {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            color: var(--mp-mint-ink);
        }
        .mp-stat-exact strong { color: var(--mp-mint-ink); }
        .mp-stat-exact.is-muted { color: var(--mp-ink-3); }
        .mp-stat-exact.is-muted strong { color: var(--mp-ink-2); }
        .mp-stat-exact.is-muted .mp-dot-mint { background: #94a3b8; }

        /* Botones */
        .mp-btn-sky {
            background: var(--mp-sky-bg);
            color: var(--mp-sky-ink);
            border: 1px solid var(--mp-sky-bdr);
            border-radius: 7px;
            padding: 0.36rem 0.85rem;
            font-size: 0.75rem;
            font-weight: 600;
            line-height: 1.25;
            transition: background-color 0.14s ease, border-color 0.14s ease;
        }
        .mp-btn-sky:hover:not(:disabled) {
            background: #d8e7ff;
            border-color: #93b8f3;
        }
        .mp-btn-sky:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }

        .mp-btn-mint {
            background: var(--mp-mint-solid);
            color: #ffffff;
            border: 1px solid var(--mp-mint-solid);
            border-radius: 7px;
            padding: 0.38rem 0.95rem;
            font-size: 0.75rem;
            font-weight: 600;
            transition: filter 0.14s ease;
        }
        .mp-btn-mint:hover:not(:disabled) { filter: brightness(0.92); }
        .mp-btn-mint:disabled { opacity: 0.6; cursor: not-allowed; }

        .mp-btn-ghost {
            background: var(--mp-surface);
            color: var(--mp-ink);
            border: 1px solid var(--mp-border-2);
            border-radius: 7px;
            height: 34px;
            padding: 0 0.8rem;
            font-size: 0.74rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: all 0.14s ease;
        }
        .mp-btn-ghost:hover {
            background: #eef2f6;
            border-color: #94a3b8;
        }

        .mp-icon-btn {
            width: 32px;
            height: 32px;
            border-radius: 7px;
            background: var(--mp-surface);
            border: 1px solid var(--mp-border-2);
            color: var(--mp-ink-2);
            font-size: 12px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            transition: all 0.14s ease;
            flex-shrink: 0;
        }
        .mp-icon-btn:hover {
            background: #eef2f6;
            color: var(--mp-ink);
            border-color: #94a3b8;
        }
        .mp-icon-btn-sm {
            width: 34px;
            height: 34px;
        }

        /* Toolbar Única + Línea sutil de carga (no spinner) */
        .mp-toolbar {
            position: relative;
            background: var(--mp-surface);
            border: 1px solid var(--mp-border);
            border-radius: 10px;
            padding: 0.45rem;
            overflow: hidden;
        }
        .mp-progress-line {
            position: absolute;
            top: 0;
            left: 0;
            height: 2px;
            width: 100%;
            opacity: 0;
            pointer-events: none;
            background: linear-gradient(90deg, transparent, var(--mp-sky-solid), var(--mp-mint-dot), transparent);
            background-size: 200% 100%;
            transition: opacity 0.15s ease;
        }
        .mp-progress-line.is-active {
            opacity: 1;
            animation: mpSlide 1.1s linear infinite;
        }
        @keyframes mpSlide {
            0% { background-position: 150% 0; }
            100% { background-position: -150% 0; }
        }

        .mp-toolbar-grid {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 0.45rem;
        }
        .mp-col-month { width: 150px; flex-shrink: 0; }
        .mp-col-bank { width: 225px; flex-shrink: 0; }
        .mp-col-search { flex: 1 1 210px; min-width: 180px; }
        .mp-col-actions { flex-shrink: 0; }

        @media (max-width: 767.98px) {
            .mp-col-month, .mp-col-bank { flex: 1 1 calc(50% - 0.25rem); width: auto; }
            .mp-col-search { flex: 1 1 100%; }
            .mp-col-actions { width: 100%; justify-content: flex-end; }
        }

        /* Inputs & Selectblindados contra overrides de Metronic/Bootstrap */
        .mp-input {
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
            border: 1px solid var(--mp-border-2) !important;
            border-radius: 7px !important;
            outline: none !important;
            transition: border-color 0.14s ease, box-shadow 0.14s ease, background-color 0.14s ease;
        }
        .mp-input::placeholder {
            color: #64748b !important;
            -webkit-text-fill-color: #64748b !important;
            opacity: 1 !important;
        }
        .mp-input:focus {
            border-color: var(--mp-sky-solid) !important;
            box-shadow: 0 0 0 3px rgba(43, 92, 176, 0.14) !important;
            background-color: #ffffff !important;
        }
        .mp-input.is-dimmed {
            background-color: #f1f5f9 !important;
            color: #64748b !important;
            -webkit-text-fill-color: #64748b !important;
            border-style: dashed !important;
            pointer-events: none;
        }

        .mp-select {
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
        .mp-select option {
            background-color: #ffffff !important;
            color: #1e293b !important;
            padding: 6px 10px;
            font-size: 12.5px;
        }

        .mp-search-wrap { position: relative; }
        .mp-search-ico {
            position: absolute;
            left: 10px;
            top: 50%;
            transform: translateY(-50%);
            font-size: 11px;
            color: var(--mp-ink-3);
            pointer-events: none;
            z-index: 2;
        }
        .mp-search-input {
            padding: 0 32px 0 29px !important;
        }
        .mp-search-clear {
            position: absolute;
            right: 6px;
            top: 50%;
            transform: translateY(-50%);
            width: 22px;
            height: 22px;
            border: none;
            border-radius: 50%;
            background: transparent;
            color: var(--mp-ink-2);
            font-size: 11px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            z-index: 2;
        }
        .mp-search-clear:hover {
            background: #e2e8f0;
            color: var(--mp-ink);
        }
        .mp-kbd {
            position: absolute;
            right: 8px;
            top: 50%;
            transform: translateY(-50%);
            font-size: 10px;
            font-family: inherit;
            color: var(--mp-ink-2);
            background: #f1f5f9;
            border: 1px solid var(--mp-border-2);
            border-radius: 4px;
            padding: 0 6px;
            line-height: 1.5;
            pointer-events: none;
        }

        /* Toggle Global Pastel */
        .mp-global-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            height: 34px;
            padding: 0 11px;
            border-radius: 7px;
            border: 1px solid var(--mp-border-2);
            background: var(--mp-bg);
            font-size: 0.73rem;
            font-weight: 600;
            color: var(--mp-ink-2);
            cursor: pointer;
            user-select: none;
            white-space: nowrap;
            transition: all 0.16s ease;
        }
        .mp-global-pill.is-on {
            background: var(--mp-peach-bg);
            border-color: var(--mp-peach-bdr);
            color: var(--mp-peach-ink);
        }
        .mp-switch {
            width: 28px !important;
            height: 15px !important;
            cursor: pointer;
            border-color: #94a3b8;
        }
        .mp-switch:checked {
            background-color: var(--mp-peach-solid) !important;
            border-color: var(--mp-peach-solid) !important;
        }
        .mp-switch:focus { box-shadow: none; }

        /* Paneles Duales */
        .mp-pane {
            background: var(--mp-surface);
            border: 1px solid var(--mp-border);
            border-radius: 10px;
            min-height: 440px;
        }
        @media (min-width: 992px) {
            .mp-pane {
                height: calc(100vh - 180px);
                max-height: 820px;
            }
        }
        .mp-pane-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            padding: 0.5rem 0.8rem;
            border-bottom: 1px solid var(--mp-border);
            background: var(--mp-surface);
        }
        .mp-pane-title {
            font-size: 0.72rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: var(--mp-ink);
        }
        .mp-pane-meta {
            font-size: 0.72rem;
            font-weight: 600;
            color: var(--mp-ink-2);
            white-space: nowrap;
        }
        .mp-live-count {
            font-size: 0.65rem;
            font-weight: 600;
            color: var(--mp-ink-2);
            background: #f1f5f9;
            border-radius: 999px;
            padding: 1px 7px;
            white-space: nowrap;
        }

        .mp-tag-sky, .mp-tag-mint, .mp-tag-lav {
            font-size: 0.63rem;
            font-weight: 700;
            padding: 1px 6px;
            border-radius: 5px;
            letter-spacing: 0.02em;
            flex-shrink: 0;
        }
        .mp-tag-sky { background: var(--mp-sky-bg); color: var(--mp-sky-ink); border: 1px solid var(--mp-sky-bdr); }
        .mp-tag-mint { background: var(--mp-mint-bg); color: var(--mp-mint-ink); border: 1px solid var(--mp-mint-bdr); }
        .mp-tag-lav {
            background: var(--mp-lav-bg);
            color: var(--mp-lav-ink);
            border: 1px solid var(--mp-lav-bdr);
            padding: 0 5px;
            line-height: 1.45;
        }

        /* Selector segmentado (Todos | Exactos | C.C.) */
        .mp-seg {
            display: inline-flex;
            align-items: center;
            background: #f1f5f9;
            border: 1px solid var(--mp-border);
            border-radius: 999px;
            padding: 2px;
            gap: 2px;
        }
        .mp-seg-btn {
            border: none;
            background: transparent;
            color: var(--mp-ink-2);
            font-size: 0.66rem;
            font-weight: 600;
            padding: 2px 8px;
            border-radius: 999px;
            line-height: 1.3;
            transition: all 0.12s ease;
        }
        .mp-seg-btn:hover { color: var(--mp-ink); }
        .mp-seg-btn.is-active {
            background: var(--mp-surface);
            color: var(--mp-ink);
            box-shadow: 0 1px 2px rgba(30, 41, 59, 0.12);
        }

        /* Scrollbar Fina */
        .mp-scroll {
            overflow: auto;
            scrollbar-width: thin;
            scrollbar-color: #cbd5e1 transparent;
        }
        .mp-scroll::-webkit-scrollbar { width: 6px; height: 6px; }
        .mp-scroll::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 999px; }
        .mp-scroll::-webkit-scrollbar-track { background: transparent; }

        /* Tabla Ultra Compacta */
        .mp-table {
            border-collapse: separate;
            border-spacing: 0;
            table-layout: fixed;
            color: var(--mp-ink);
        }
        .mp-table thead th {
            position: sticky;
            top: 0;
            z-index: 3;
            background: #f1f5f9;
            color: var(--mp-ink-2);
            font-size: 0.63rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            padding: 0.44rem 0.55rem;
            border-bottom: 1px solid var(--mp-border);
            white-space: nowrap;
        }
        .mp-table tbody td {
            padding: 0.46rem 0.55rem;
            border-bottom: 1px solid #eef2f6;
            vertical-align: middle;
            background-color: var(--mp-surface);
            color: var(--mp-ink);
        }
        .mp-table tbody tr:last-child td { border-bottom: none; }

        .mp-trunc { max-width: 0; }
        .mp-main-txt {
            font-size: 0.76rem;
            font-weight: 600;
            color: var(--mp-ink);
            line-height: 1.3;
        }
        .mp-sub-strong {
            font-size: 0.72rem;
            font-weight: 600;
            color: var(--mp-ink-2);
            line-height: 1.25;
        }
        .mp-micro {
            font-size: 0.66rem;
            color: var(--mp-ink-3);
            line-height: 1.32;
        }
        .mp-amount {
            font-size: 0.8rem;
            font-weight: 700;
            color: var(--mp-ink);
            white-space: nowrap;
        }

        /* Filas Banco */
        .mp-row-bank { cursor: pointer; transition: background-color 0.1s ease; }
        .mp-row-bank:hover td { background-color: #f3f7fd !important; }
        .mp-row-bank:focus-visible { outline: 2px solid var(--mp-sky-solid); outline-offset: -2px; }
        .mp-row-bank.is-search-hidden { display: none; }
        .mp-row-bank.is-selected td {
            background-color: var(--mp-sky-bg) !important;
            color: var(--mp-ink) !important;
        }
        .mp-row-bank.is-selected td:first-child { box-shadow: inset 3px 0 0 var(--mp-sky-solid); }
        .mp-row-bank.is-selected .mp-main-txt,
        .mp-row-bank.is-selected .mp-amount { color: #0f172a !important; }
        .mp-row-bank.is-selected .mp-sub-strong,
        .mp-row-bank.is-selected .mp-micro { color: #2d4468 !important; }

        .mp-check-num {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 20px;
            height: 20px;
            border-radius: 50%;
            font-size: 0.64rem;
            font-weight: 600;
            color: var(--mp-ink-2);
            transition: all 0.12s ease;
        }
        .mp-chk-ico { display: none; font-size: 9px; }
        .mp-row-bank:hover .mp-check-num { background: #dce8fc; color: var(--mp-sky-ink); }
        .mp-row-bank.is-selected .mp-check-num {
            background: var(--mp-sky-solid);
            color: #ffffff;
        }
        .mp-row-bank.is-selected .mp-num-txt { display: none; }
        .mp-row-bank.is-selected .mp-chk-ico { display: inline-block; }

        /* Filas Cartera */
        .mp-row-cartera { transition: background-color 0.12s ease; }
        .mp-row-cartera:hover td { background-color: #f6faf8 !important; }
        .mp-row-cartera.is-exact td { background-color: var(--mp-mint-bg) !important; }
        .mp-row-cartera.is-exact td:first-child { box-shadow: inset 3px 0 0 var(--mp-mint-solid); }
        .mp-row-cartera.is-exact .mp-micro { color: #22543d !important; }
        .mp-row-cartera.is-cc-match td { background-color: #f7f4fe !important; }
        .mp-row-cartera.is-cc-match td:first-child { box-shadow: inset 3px 0 0 #6d58b8; }
        .mp-row-cartera.is-hidden { display: none; }
        .mp-row-cartera.is-pulse td { animation: mpPulse 0.85s ease; }
        @keyframes mpPulse {
            0%, 100% { filter: brightness(1); }
            50% { filter: brightness(0.94); }
        }

        .mp-ambient-dot {
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: var(--mp-mint-dot);
            flex-shrink: 0;
        }

        .mp-diff {
            font-size: 0.64rem;
            font-weight: 700;
            color: var(--mp-ink-2);
            line-height: 1.2;
            margin-top: 2px;
        }
        .mp-diff.is-exact { color: var(--mp-mint-ink); }

        /* Enlaces y botones inline */
        .mp-link, .mp-info-btn {
            font-size: 0.66rem;
            font-weight: 600;
            color: var(--mp-sky-ink);
            text-decoration: none;
            background: none;
            border: none;
            padding: 0;
            cursor: pointer;
        }
        .mp-link:hover, .mp-info-btn:hover { text-decoration: underline; }
        .mp-warn-txt { font-size: 0.66rem; color: var(--mp-peach-ink); font-weight: 600; }

        .mp-copy-btn {
            background: transparent;
            border: none;
            color: var(--mp-ink-2);
            font-size: 11px;
            padding: 0 3px;
            opacity: 0;
            transition: opacity 0.12s ease, color 0.12s ease;
            flex-shrink: 0;
        }
        .mp-row-bank:hover .mp-copy-btn,
        .mp-row-bank.is-selected .mp-copy-btn,
        .mp-copy-btn:focus-visible,
        .mp-copy-btn.is-copied { opacity: 1; }
        .mp-copy-btn.is-copied { color: var(--mp-mint-ink); }

        /* Botón Cruzar / Identificar pagos (100% legible siempre) */
        .mp-btn-match {
            background: #f8fafc;
            color: #334155;
            border: 1px solid var(--mp-border-2);
            border-radius: 6px;
            padding: 0.28rem 0.45rem;
            font-size: 0.69rem;
            font-weight: 600;
            transition: all 0.14s ease;
        }
        .mp-btn-match:hover {
            background: #eef2f6;
            color: var(--mp-ink);
            border-color: #94a3b8;
        }
        .mp-btn-match.is-ready {
            background: var(--mp-sky-bg);
            color: var(--mp-sky-ink);
            border-color: var(--mp-sky-bdr);
        }
        .mp-btn-match.is-ready:hover {
            background: #d8e7ff;
            border-color: #93b8f3;
        }
        .mp-btn-match.is-exact {
            background: var(--mp-mint-solid);
            border-color: var(--mp-mint-solid);
            color: #ffffff;
        }
        .mp-btn-match.is-exact:hover { filter: brightness(0.92); }

        /* Vacíos */
        .mp-empty { text-align: center; padding: 3.5rem 1rem !important; }
        .mp-empty-title { font-size: 0.8rem; font-weight: 600; color: var(--mp-ink); }
        .mp-empty-sub { font-size: 0.7rem; color: var(--mp-ink-3); margin-top: 3px; }

        /* Pie y Paginación */
        .mp-pane-foot {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            padding: 0.4rem 0.72rem;
            border-top: 1px solid var(--mp-border);
            background: var(--mp-surface);
        }
        .mp-foot-count { font-size: 0.68rem; font-weight: 600; color: var(--mp-ink-2); white-space: nowrap; }
        .mp-pagination .pagination { margin: 0; gap: 2px; }
        .mp-pagination .page-link {
            border: 1px solid transparent;
            border-radius: 5px !important;
            padding: 0.16rem 0.48rem;
            font-size: 0.69rem;
            color: var(--mp-ink-2);
            background: transparent;
        }
        .mp-pagination .page-link:hover { background: var(--mp-sky-bg); color: var(--mp-sky-ink); }
        .mp-pagination .page-item.active .page-link {
            background: var(--mp-sky-bg);
            color: var(--mp-sky-ink);
            border-color: var(--mp-sky-bdr);
            font-weight: 700;
        }
        .mp-pagination .page-item.disabled .page-link { color: #94a3b8; }

        /* Dock Cristal Pastel */
        .mp-dock {
            position: fixed;
            bottom: 16px;
            left: 50%;
            transform: translate(-50%, 130%);
            opacity: 0;
            pointer-events: none;
            z-index: 1040;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            background: rgba(255, 255, 255, 0.96);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border: 1px solid var(--mp-sky-bdr);
            border-radius: 999px;
            padding: 0.4rem 0.7rem 0.4rem 0.5rem;
            box-shadow: 0 10px 30px rgba(30, 70, 138, 0.14);
            transition: transform 0.2s cubic-bezier(0.22, 1, 0.36, 1), opacity 0.18s ease;
            max-width: calc(100vw - 24px);
        }
        .mp-dock.is-visible {
            transform: translate(-50%, 0);
            opacity: 1;
            pointer-events: auto;
        }
        .mp-dock-count {
            min-width: 24px;
            height: 24px;
            border-radius: 999px;
            background: var(--mp-sky-solid);
            color: #ffffff;
            font-size: 0.72rem;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 0 6px;
        }
        .mp-dock-kicker { font-size: 0.6rem; text-transform: uppercase; letter-spacing: 0.05em; color: var(--mp-ink-3); font-weight: 600; }
        .mp-dock-total { font-size: 0.82rem; font-weight: 700; color: var(--mp-ink); white-space: nowrap; }
        .mp-dock-sep { width: 1px; height: 20px; background: var(--mp-border); }
        .mp-dock-mint {
            background: var(--mp-mint-solid);
            color: #ffffff;
            border: 1px solid var(--mp-mint-solid);
            border-radius: 999px;
            padding: 0.26rem 0.7rem;
            font-size: 0.7rem;
            font-weight: 600;
            white-space: nowrap;
        }
        .mp-dock-ghost {
            background: var(--mp-surface);
            color: var(--mp-ink-2);
            border: 1px solid var(--mp-border-2);
            border-radius: 999px;
            padding: 0.24rem 0.66rem;
            font-size: 0.7rem;
            font-weight: 600;
            white-space: nowrap;
            transition: all 0.14s ease;
        }
        .mp-dock-ghost:hover, .mp-dock-ghost.is-active {
            background: var(--mp-sky-bg);
            color: var(--mp-sky-ink);
            border-color: var(--mp-sky-bdr);
        }

        /* Modal Pastel */
        .mp-modal {
            background: var(--mp-surface);
            color: var(--mp-ink);
            border: 1px solid var(--mp-border);
            border-radius: 12px;
            box-shadow: 0 18px 44px rgba(30, 41, 59, 0.16);
        }
        .mp-modal-head {
            padding: 0.85rem 1.1rem;
            border-bottom: 1px solid var(--mp-border);
            background: var(--mp-surface);
        }
        .mp-modal-title { font-size: 0.94rem; font-weight: 700; color: var(--mp-ink); }
        .mp-btn-close { filter: none !important; opacity: 0.7; }
        .mp-btn-close:hover { opacity: 1; }
        .mp-modal-label {
            font-size: 0.64rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: var(--mp-ink-2);
        }
        .mp-modal-foot {
            padding: 0.7rem 1rem;
            border-top: 1px solid var(--mp-border);
            background: var(--mp-bg);
            border-bottom-left-radius: 12px;
            border-bottom-right-radius: 12px;
        }
        .mp-balance-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 8px;
        }
        .mp-balance-box {
            border: 1px solid var(--mp-border);
            border-radius: 8px;
            padding: 0.52rem 0.75rem;
            background: var(--mp-bg);
        }
        .mp-balance-val { font-size: 0.92rem; font-weight: 700; color: var(--mp-ink); }
        .mp-balance-status {
            border-radius: 7px;
            padding: 0.42rem 0.75rem;
            font-size: 0.72rem;
            font-weight: 600;
        }
        .mp-balance-status.is-exact {
            background: var(--mp-mint-bg);
            color: var(--mp-mint-ink);
            border: 1px solid var(--mp-mint-bdr);
        }
        .mp-balance-status.is-diff {
            background: var(--mp-peach-bg);
            color: var(--mp-peach-ink);
            border: 1px solid var(--mp-peach-bdr);
        }
        .mp-modal-list {
            list-style: none;
            margin: 0;
            padding: 0;
            border: 1px solid var(--mp-border);
            border-radius: 8px;
            max-height: 155px;
            overflow-y: auto;
            background: var(--mp-surface);
        }
        .mp-modal-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0.45rem 0.68rem;
            border-bottom: 1px solid #eef2f6;
        }
        .mp-modal-row:last-child { border-bottom: none; }
        .mp-modal-target {
            display: flex;
            align-items: center;
            justify-content: space-between;
            border: 1px solid var(--mp-mint-bdr);
            border-radius: 8px;
            padding: 0.5rem 0.68rem;
            background: var(--mp-mint-bg);
        }

        .mp-shake { animation: mpShake 0.36s ease; }
        @keyframes mpShake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-3px); }
            75% { transform: translateX(3px); }
        }
    </style>
</x-base-layout>
