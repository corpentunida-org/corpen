{{-- View file: resources/views/contabilidad/cuentas/index.blade.php --}}
<x-base-layout>
    @include('partials.contabilidad-recaudo-sidebar')

    @php
        $totalEntidades = $cuentas->count();
        $totalActivas = $cuentas->where('estado', 'Activa')->count();
        $totalInactivas = max(0, $totalEntidades - $totalActivas);
        $totalConvenios = $cuentas->filter(fn ($c) => trim((string) ($c->convenios ?? '')) !== '')->count();
        $sinSiasoft = $cuentas->filter(fn ($c) => trim((string) ($c->num_siasoft ?? '')) === '')->count();
        $tiposDisponibles = $cuentas->pluck('tipo_cuenta')
            ->filter(fn ($t) => trim((string) $t) !== '')
            ->unique()
            ->sort()
            ->values();
        $resumenGeneral = [
            'total_extractos' => $resumenesPorCuenta->sum('total_extractos'),
            'valor_extractos' => $resumenesPorCuenta->sum('valor_extractos'),
            'total_identificados' => $resumenesPorCuenta->sum('total_identificados'),
            'valor_identificados' => $resumenesPorCuenta->sum('valor_identificados'),
            'total_con_recibo' => $resumenesPorCuenta->sum('total_con_recibo'),
            'valor_con_recibo' => $resumenesPorCuenta->sum('valor_con_recibo'),
        ];
        $avatarTones = ['sky', 'mint', 'lav', 'peach', 'rose'];
    @endphp

    <div class="cb-shell flex-grow-1 d-flex flex-column py-3 px-3 px-lg-4" id="cbRoot">

        {{-- ========================================================== --}}
        {{-- 1. BARRA SUPERIOR COMPACTA                                 --}}
        {{-- ========================================================== --}}
        <header class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2 cb-no-print">
            <div class="d-flex align-items-center gap-2 min-w-0">
                <span class="cb-brand-icon" aria-hidden="true">
                    <i class="fas fa-university"></i>
                </span>

                <h1 class="cb-title m-0 text-truncate">Cuentas Bancarias</h1>

                <span class="cb-tag-lav d-none d-sm-inline-flex">Catálogo maestro</span>
            </div>

            <div class="d-flex align-items-center gap-2 flex-wrap">
                <button type="button"
                        id="btnPrintCuentas"
                        class="cb-btn-ghost"
                        data-bs-toggle="tooltip"
                        title="Imprimir listado visible">
                    <i class="fas fa-print me-1" style="font-size: 11px;"></i>Imprimir
                </button>

                <button type="button"
                        id="btnExportCsv"
                        class="cb-btn-mint"
                        {{ $totalEntidades === 0 ? 'disabled' : '' }}
                        data-bs-toggle="tooltip"
                        title="Descargar filas visibles como CSV compatible con Excel">
                    <i class="fas fa-file-excel me-1" style="font-size: 11px;"></i>Excel
                </button>

                <button type="button"
                        class="cb-btn-sky-solid"
                        data-bs-toggle="modal"
                        data-bs-target="#modalCrearCuenta">
                    <i class="fas fa-plus me-1" style="font-size: 10px;"></i>Registrar banco
                </button>
            </div>
        </header>

        {{-- Encabezado solo visible al imprimir --}}
        <div class="cb-print-header d-none">
            <strong>Listado Maestro de Cuentas Bancarias</strong>
            <span>Total registradas: {{ $totalEntidades }} · Activas: {{ $totalActivas }} · Mes: {{ $periodo }}</span>
        </div>

        {{-- ========================================================== --}}
        {{-- 2. CINTA COMPACTA DE KPIs INTERACTIVOS                     --}}
        {{-- ========================================================== --}}
        <section class="cb-kpi-strip mb-2 cb-no-print" aria-label="Resumen de cuentas bancarias">
            <button type="button"
                    class="cb-kpi-item js-kpi-filter is-active"
                    data-mode="all"
                    aria-pressed="true">
                <span class="cb-kpi-label">Total entidades</span>
                <div class="cb-kpi-value-row">
                    <span class="cb-kpi-value cb-num">{{ number_format($totalEntidades, 0, ',', '.') }}</span>
                    <span class="cb-kpi-meta">Registradas</span>
                </div>
            </button>

            <button type="button"
                    class="cb-kpi-item js-kpi-filter"
                    data-mode="activa"
                    aria-pressed="false">
                <span class="cb-kpi-label">Cuentas activas</span>
                <div class="cb-kpi-value-row">
                    <span class="cb-kpi-value is-mint cb-num">{{ number_format($totalActivas, 0, ',', '.') }}</span>
                    <span class="cb-kpi-pill is-mint">Operativas</span>
                </div>
            </button>

            <button type="button"
                    class="cb-kpi-item js-kpi-filter"
                    data-mode="inactiva"
                    aria-pressed="false">
                <span class="cb-kpi-label">Inactivas / otras</span>
                <div class="cb-kpi-value-row">
                    <span class="cb-kpi-value {{ $totalInactivas > 0 ? 'is-rose' : '' }} cb-num">{{ number_format($totalInactivas, 0, ',', '.') }}</span>
                    <span class="cb-kpi-meta">No activas</span>
                </div>
            </button>

            <button type="button"
                    class="cb-kpi-item js-kpi-filter"
                    data-mode="convenio"
                    aria-pressed="false">
                <span class="cb-kpi-label">Con convenio</span>
                <div class="cb-kpi-value-row">
                    <span class="cb-kpi-value is-sky cb-num">{{ number_format($totalConvenios, 0, ',', '.') }}</span>
                    <span class="cb-kpi-meta">Recaudo pactado</span>
                </div>
            </button>
        </section>

        {{-- ========================================================== --}}
        {{-- 3. BARRA ÚNICA DE FILTROS (0 MS EN TIEMPO REAL)            --}}
        {{-- ========================================================== --}}
        <div class="cb-toolbar mb-2 cb-no-print">
            <div class="cb-toolbar-grid">
                <div class="cb-search-wrap cb-col-search">
                    <i class="fas fa-search cb-search-ico" aria-hidden="true"></i>
                    <input type="text"
                           id="tableSearch"
                           class="cb-input cb-search-input w-100"
                           placeholder="Buscar banco, número de cuenta, Siasoft o convenio..."
                           autocomplete="off">
                    <button type="button"
                            id="btnClearSearch"
                            class="cb-search-clear d-none"
                            aria-label="Borrar búsqueda"
                            title="Borrar búsqueda">
                        <i class="fas fa-times"></i>
                    </button>
                    <kbd class="cb-kbd d-none d-lg-inline-flex" id="searchKbd">/</kbd>
                </div>

                <div class="cb-col-select">
                    <select id="filterEstado" aria-label="Filtrar por estado" class="cb-input cb-select w-100">
                        <option value="">Todos los estados</option>
                        <option value="Activa">Activa</option>
                        <option value="__otras__">Inactiva / otras</option>
                    </select>
                </div>

                <div class="cb-col-select">
                    <select id="filterTipo" aria-label="Filtrar por tipo de cuenta" class="cb-input cb-select w-100">
                        <option value="">Todos los tipos</option>
                        @foreach($tiposDisponibles as $tipo)
                            <option value="{{ $tipo }}">{{ $tipo }}</option>
                        @endforeach
                    </select>
                </div>

                <form method="GET" action="{{ route('contabilidad.cuentas-bancarias.index') }}" class="cb-month-filter">
                    <label for="filterPeriodo">Mes</label>
                    <input type="month"
                           id="filterPeriodo"
                           name="periodo"
                           value="{{ $periodo }}"
                           class="cb-input"
                           aria-label="Filtrar movimientos por mes">
                    <button type="submit"
                            class="cb-icon-btn"
                            aria-label="Ver movimientos del mes"
                            title="Ver movimientos del mes">
                        <i class="fas fa-arrow-right" aria-hidden="true"></i>
                    </button>
                </form>

                <button type="button"
                        id="btnResetFiltros"
                        class="cb-icon-btn d-none"
                        aria-label="Limpiar filtros"
                        data-bs-toggle="tooltip"
                        title="Limpiar filtros">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        </div>

        {{-- ========================================================== --}}
        {{-- 4. PANEL PRINCIPAL: TABLA COMPACTA DE CUENTAS              --}}
        {{-- ========================================================== --}}
        <section class="cb-pane d-flex flex-column flex-grow-1 overflow-hidden">
            <div class="cb-pane-head flex-wrap">
                <div class="d-flex align-items-center gap-2 min-w-0">
                    <span class="cb-pane-title">Listado maestro</span>
                    <span class="cb-count-pill cb-num" id="visibleCounter">
                        {{ $totalEntidades }} {{ $totalEntidades === 1 ? 'cuenta' : 'cuentas' }}
                    </span>
                </div>
                <span class="cb-micro cb-no-print d-none d-sm-inline">
                    Pasa el cursor sobre la cuenta para copiarla
                </span>
            </div>

            <div class="table-responsive flex-grow-1 cb-scroll">
                <table class="cb-table w-100" id="cuentasTable">
                    <thead>
                        <tr>
                            <th style="width: 42px;" class="text-center">#</th>
                            <th style="min-width: 210px;">Banco</th>
                            <th style="min-width: 190px;">N.° cuenta</th>
                            <th style="width: 130px;">Tipo</th>
                            <th style="width: 120px;">Estado</th>
                            <th style="width: 120px;">Siasoft</th>
                            <th style="min-width: 160px;">Convenios</th>
                            <th style="min-width: 245px;">Movimientos · {{ $periodo }}</th>
                            <th style="width: 90px;" class="text-end cb-no-print">Acciones</th>
                        </tr>
                    </thead>
                    <tbody id="tbodyCuentas">
                        @forelse($cuentas as $index => $cuenta)
                            @php
                                $bancoNombre = trim((string) ($cuenta->banco ?? ''));
                                $inicial = $bancoNombre !== '' ? mb_strtoupper(mb_substr($bancoNombre, 0, 1)) : '?';
                                $toneAvatar = $avatarTones[abs(crc32(mb_strtolower($bancoNombre))) % count($avatarTones)];

                                $numeroCuenta = trim((string) ($cuenta->numero_cuenta ?? ''));
                                $tipoCuenta = trim((string) ($cuenta->tipo_cuenta ?? ''));
                                $estadoCuenta = trim((string) ($cuenta->estado ?? ''));
                                $esActiva = $estadoCuenta === 'Activa';
                                $numSiasoft = trim((string) ($cuenta->num_siasoft ?? ''));
                                $convenios = trim((string) ($cuenta->convenios ?? ''));
                                $tieneConvenio = $convenios !== '';
                                $resumenMes = $resumenesPorCuenta->get($cuenta->id);

                                $searchBlob = trim(implode(' ', [
                                    $bancoNombre,
                                    $numeroCuenta,
                                    $tipoCuenta,
                                    $estadoCuenta,
                                    $numSiasoft,
                                    $convenios,
                                    $tieneConvenio ? 'convenio' : '',
                                    $numSiasoft === '' ? 'sin codigo' : '',
                                ]));
                            @endphp

                            <tr class="cb-row"
                                data-estado="{{ $estadoCuenta }}"
                                data-tipo="{{ $tipoCuenta }}"
                                data-convenio="{{ $tieneConvenio ? '1' : '0' }}"
                                data-search="{{ $searchBlob }}"
                                data-export-banco="{{ $bancoNombre }}"
                                data-export-numero="{{ $numeroCuenta }}"
                                data-export-tipo="{{ $tipoCuenta }}"
                                data-export-estado="{{ $estadoCuenta }}"
                                data-export-siasoft="{{ $numSiasoft }}"
                                data-export-convenios="{{ $convenios }}"
                                data-export-extractos="{{ $resumenMes?->total_extractos ?? 0 }}"
                                data-export-valor-extractos="{{ $resumenMes?->valor_extractos ?? 0 }}"
                                data-export-identificados="{{ $resumenMes?->total_identificados ?? 0 }}"
                                data-export-valor-identificados="{{ $resumenMes?->valor_identificados ?? 0 }}"
                                data-export-con-recibo="{{ $resumenMes?->total_con_recibo ?? 0 }}"
                                data-export-valor-con-recibo="{{ $resumenMes?->valor_con_recibo ?? 0 }}">

                                <td class="text-center cb-cell-idx cb-num">{{ $index + 1 }}</td>

                                <td>
                                    <div class="d-flex align-items-center gap-2 min-w-0">
                                        <span class="cb-avatar is-{{ $toneAvatar }} cb-no-print" aria-hidden="true">{{ $inicial }}</span>
                                        <span class="cb-main-txt text-truncate" title="{{ $bancoNombre }}">{{ $bancoNombre ?: 'Sin nombre' }}</span>
                                    </div>
                                </td>

                                <td>
                                    <div class="d-flex align-items-center gap-1 min-w-0">
                                        <span class="cb-account-num cb-num text-truncate">{{ $numeroCuenta ?: '—' }}</span>
                                        @if($numeroCuenta !== '')
                                            <button type="button"
                                                    class="cb-copy-btn cb-no-print"
                                                    data-copy="{{ $numeroCuenta }}"
                                                    data-copy-label="Número de cuenta copiado"
                                                    aria-label="Copiar número de cuenta"
                                                    title="Copiar número">
                                                <i class="far fa-copy"></i>
                                            </button>
                                        @endif
                                    </div>
                                </td>

                                <td>
                                    @if($tipoCuenta !== '')
                                        <span class="cb-tag-lav">{{ $tipoCuenta }}</span>
                                    @else
                                        <span class="cb-muted">—</span>
                                    @endif
                                </td>

                                <td>
                                    <span class="cb-status-badge {{ $esActiva ? 'is-mint' : 'is-rose' }}">
                                        <span class="cb-dot {{ $esActiva ? 'is-mint' : 'is-rose' }}"></span>
                                        {{ $estadoCuenta ?: 'Sin estado' }}
                                    </span>
                                </td>

                                <td>
                                    @if($numSiasoft !== '')
                                        <span class="cb-tag-sky cb-num">#{{ $numSiasoft }}</span>
                                    @else
                                        <span class="cb-tag-peach" data-bs-toggle="tooltip" title="Asigna el código Siasoft antes de conciliar pagos">
                                            Sin código
                                        </span>
                                    @endif
                                </td>

                                <td class="cb-trunc">
                                    <span class="cb-sub-txt text-truncate d-block" title="{{ $convenios }}">
                                        {{ $convenios !== '' ? $convenios : '—' }}
                                    </span>
                                </td>

                                <td>
                                    <div class="cb-month-stats">
                                        <div class="cb-month-line">
                                            <span>Extractos</span>
                                            <strong>{{ number_format((int) ($resumenMes?->total_extractos ?? 0), 0, ',', '.') }}</strong>
                                            <span class="cb-month-amount">${{ number_format((float) ($resumenMes?->valor_extractos ?? 0), 0, ',', '.') }}</span>
                                        </div>
                                        <div class="cb-month-line">
                                            <span>Identificados</span>
                                            <strong>{{ number_format((int) ($resumenMes?->total_identificados ?? 0), 0, ',', '.') }}</strong>
                                            <span class="cb-month-amount">${{ number_format((float) ($resumenMes?->valor_identificados ?? 0), 0, ',', '.') }}</span>
                                        </div>
                                        <div class="cb-month-line">
                                            <span>Con recibo</span>
                                            <strong>{{ number_format((int) ($resumenMes?->total_con_recibo ?? 0), 0, ',', '.') }}</strong>
                                            <span class="cb-month-amount">${{ number_format((float) ($resumenMes?->valor_con_recibo ?? 0), 0, ',', '.') }}</span>
                                        </div>
                                    </div>
                                </td>

                                <td class="text-end cb-no-print">
                                    <div class="d-inline-flex align-items-center gap-1">
                                        @if($numeroCuenta !== '')
                                            <button type="button"
                                                    class="cb-row-btn cb-copy-mobile d-sm-none"
                                                    data-copy="{{ $numeroCuenta }}"
                                                    data-copy-label="Número de cuenta copiado"
                                                    aria-label="Copiar número de cuenta">
                                                <i class="far fa-copy"></i>
                                            </button>
                                        @endif

                                        <button type="button"
                                                class="cb-row-btn btn-edit-cuenta"
                                                aria-label="Editar {{ $bancoNombre }}"
                                                data-bs-toggle="tooltip"
                                                title="Editar cuenta"
                                                data-id="{{ $cuenta->id }}"
                                                data-banco="{{ $cuenta->banco }}"
                                                data-numero="{{ $cuenta->numero_cuenta }}"
                                                data-tipo="{{ $cuenta->tipo_cuenta }}"
                                                data-siasoft="{{ $cuenta->num_siasoft }}"
                                                data-estado="{{ $cuenta->estado }}"
                                                data-convenios="{{ $cuenta->convenios }}">
                                            <i class="fas fa-pen"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="cb-empty">
                                    <div class="cb-empty-ico mb-2"><i class="fas fa-university"></i></div>
                                    <div class="cb-empty-title">No hay cuentas configuradas</div>
                                    <div class="cb-empty-sub mb-3">Registra la primera cuenta bancaria para habilitar la identificación de pagos.</div>
                                    <button type="button"
                                            class="cb-btn-sky-solid"
                                            data-bs-toggle="modal"
                                            data-bs-target="#modalCrearCuenta">
                                        <i class="fas fa-plus me-1" style="font-size: 10px;"></i>Registrar banco
                                    </button>
                                </td>
                            </tr>
                        @endforelse

                        <tr id="emptyClientRow" class="d-none">
                            <td colspan="9" class="cb-empty">
                                <div class="cb-empty-title">Sin coincidencias para estos filtros</div>
                                <div class="cb-empty-sub">Ajusta la búsqueda o limpia los filtros para ver todas las cuentas.</div>
                            </td>
                        </tr>
                    </tbody>
                    <tfoot>
                        <tr class="cb-total-row">
                            <td colspan="7">
                                <strong>Total general</strong>
                                <span id="totalGeneralCuentas">{{ $totalEntidades }} {{ $totalEntidades === 1 ? 'cuenta' : 'cuentas' }}</span>
                            </td>
                            <td>
                                <div class="cb-month-stats">
                                    <div class="cb-month-line">
                                        <span>Extractos</span>
                                        <strong id="totalGeneralExtractos">{{ number_format((int) $resumenGeneral['total_extractos'], 0, ',', '.') }}</strong>
                                        <span class="cb-month-amount" id="totalGeneralValorExtractos">${{ number_format((float) $resumenGeneral['valor_extractos'], 0, ',', '.') }}</span>
                                    </div>
                                    <div class="cb-month-line">
                                        <span>Identificados</span>
                                        <strong id="totalGeneralIdentificados">{{ number_format((int) $resumenGeneral['total_identificados'], 0, ',', '.') }}</strong>
                                        <span class="cb-month-amount" id="totalGeneralValorIdentificados">${{ number_format((float) $resumenGeneral['valor_identificados'], 0, ',', '.') }}</span>
                                    </div>
                                    <div class="cb-month-line">
                                        <span>Con recibo</span>
                                        <strong id="totalGeneralConRecibo">{{ number_format((int) $resumenGeneral['total_con_recibo'], 0, ',', '.') }}</strong>
                                        <span class="cb-month-amount" id="totalGeneralValorConRecibo">${{ number_format((float) $resumenGeneral['valor_con_recibo'], 0, ',', '.') }}</span>
                                    </div>
                                </div>
                            </td>
                            <td class="cb-no-print"></td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <footer class="cb-pane-foot cb-no-print">
                <div class="cb-foot-count cb-num">
                    Mostrando <strong id="footVisible">{{ $totalEntidades }}</strong> de <strong>{{ $totalEntidades }}</strong> cuentas
                </div>
                <div class="cb-micro">
                    @if($sinSiasoft > 0)
                        <span class="cb-warn-inline">
                            <i class="fas fa-exclamation-circle me-1"></i>{{ $sinSiasoft }} sin código Siasoft
                        </span>
                    @else
                        Todas con código Siasoft asignado
                    @endif
                </div>
            </footer>
        </section>

        {{-- Recordatorio compacto (reemplaza la tarjeta lateral) --}}
        <div class="cb-tip-strip mt-2 cb-no-print">
            <i class="fas fa-lightbulb flex-shrink-0" aria-hidden="true"></i>
            <span>
                Verifica los <strong>Códigos Siasoft</strong> de cada cuenta antes de iniciar la identificación automática de pagos.
            </span>
        </div>
    </div>

    {{-- Modales existentes --}}
    @include('contabilidad.cuentas.partials.modal_crear')
    @include('contabilidad.cuentas.partials.modal_editar')

    {{-- Toast minimalista pastel --}}
    <div id="cbToast" class="cb-toast" role="status" aria-live="polite" aria-hidden="true"></div>

    @push('scripts')
    <style>
        /* ========================================================== */
        /* PALETA PASTEL SERENA · COMPACTA · SCOPED (.cb-shell)       */
        /* ========================================================== */
        .cb-shell {
            color-scheme: light;

            --cb-bg: #f6f7fa;
            --cb-surface: #ffffff;
            --cb-border: #e3e7ee;
            --cb-border-2: #cbd5e1;

            --cb-ink: #1e293b;
            --cb-ink-2: #475569;
            --cb-ink-3: #586577;

            /* Pastel Cielo */
            --cb-sky-bg: #e8f1ff;
            --cb-sky-bdr: #b8d1f7;
            --cb-sky-ink: #1e468a;
            --cb-sky-solid: #2b5cb0;

            /* Pastel Menta */
            --cb-mint-bg: #e6f6ee;
            --cb-mint-bdr: #abdcc4;
            --cb-mint-ink: #145c3e;
            --cb-mint-dot: #2e9c6f;

            /* Pastel Lavanda */
            --cb-lav-bg: #efeafd;
            --cb-lav-bdr: #c8bbf2;
            --cb-lav-ink: #44327c;

            /* Pastel Durazno */
            --cb-peach-bg: #fdf0e6;
            --cb-peach-bdr: #e8c09d;
            --cb-peach-ink: #803f14;

            /* Pastel Rosa */
            --cb-rose-bg: #fceef0;
            --cb-rose-bdr: #f2c4cb;
            --cb-rose-ink: #9b2638;

            background-color: var(--cb-bg);
            color: var(--cb-ink);
            min-height: 92vh;
            font-size: 12.5px;
        }

        .cb-num { font-variant-numeric: tabular-nums; letter-spacing: -0.01em; }
        .cb-muted { color: #94a3b8; }

        /* Tooltip legible */
        .cb-tooltip .tooltip-inner {
            background-color: #1e293b !important;
            color: #ffffff !important;
            font-size: 11px;
            border-radius: 7px;
            padding: 5px 9px;
        }
        .cb-tooltip .tooltip-arrow::before {
            border-top-color: #1e293b !important;
            border-bottom-color: #1e293b !important;
        }

        /* Header */
        .cb-brand-icon {
            width: 30px;
            height: 30px;
            border-radius: 8px;
            background: var(--cb-sky-bg);
            border: 1px solid var(--cb-sky-bdr);
            color: var(--cb-sky-ink);
            font-size: 13px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .cb-title {
            font-size: 1.05rem;
            font-weight: 700;
            letter-spacing: -0.02em;
            color: var(--cb-ink);
        }

        /* Botones */
        .cb-btn-sky-solid, .cb-btn-mint, .cb-btn-ghost {
            border-radius: 7px;
            height: 32px;
            padding: 0 0.85rem;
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
        .cb-btn-sky-solid {
            background: var(--cb-sky-solid);
            color: #ffffff;
            border: 1px solid var(--cb-sky-solid);
        }
        .cb-btn-sky-solid:hover { filter: brightness(0.92); color: #ffffff; }
        .cb-btn-mint {
            background: var(--cb-mint-bg);
            color: var(--cb-mint-ink);
            border: 1px solid var(--cb-mint-bdr);
        }
        .cb-btn-mint:hover:not(:disabled) { background: #d6f0e3; border-color: #82cca9; }
        .cb-btn-mint:disabled { opacity: 0.5; cursor: not-allowed; }
        .cb-btn-ghost {
            background: var(--cb-surface);
            color: var(--cb-ink);
            border: 1px solid var(--cb-border-2);
        }
        .cb-btn-ghost:hover { background: #eef2f6; border-color: #94a3b8; }

        .cb-icon-btn {
            width: 34px;
            height: 34px;
            border-radius: 7px;
            background: var(--cb-surface);
            border: 1px solid var(--cb-border-2);
            color: var(--cb-ink-2);
            font-size: 12px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            flex-shrink: 0;
            transition: all 0.14s ease;
        }
        .cb-icon-btn:hover { background: #eef2f6; color: var(--cb-ink); border-color: #94a3b8; }

        /* Cinta KPI */
        .cb-kpi-strip {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            background: var(--cb-surface);
            border: 1px solid var(--cb-border);
            border-radius: 10px;
            overflow: hidden;
        }
        .cb-kpi-item {
            background: transparent;
            border: none;
            border-right: 1px solid var(--cb-border);
            padding: 0.62rem 0.9rem;
            text-align: left;
            cursor: pointer;
            transition: background-color 0.14s ease, box-shadow 0.14s ease;
        }
        .cb-kpi-item:last-child { border-right: none; }
        .cb-kpi-item:hover { background: #f8fafc; }
        .cb-kpi-item.is-active {
            background: var(--cb-sky-bg);
            box-shadow: inset 0 -2px 0 var(--cb-sky-solid);
        }
        .cb-kpi-label {
            display: block;
            font-size: 0.62rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: var(--cb-ink-3);
            margin-bottom: 2px;
        }
        .cb-kpi-value-row {
            display: flex;
            align-items: baseline;
            justify-content: space-between;
            gap: 8px;
            flex-wrap: wrap;
        }
        .cb-kpi-value { font-size: 1.18rem; font-weight: 700; color: var(--cb-ink); line-height: 1.15; }
        .cb-kpi-value.is-mint { color: var(--cb-mint-ink); }
        .cb-kpi-value.is-sky { color: var(--cb-sky-ink); }
        .cb-kpi-value.is-rose { color: var(--cb-rose-ink); }
        .cb-kpi-meta { font-size: 0.67rem; color: var(--cb-ink-2); }
        .cb-kpi-pill {
            font-size: 0.63rem;
            font-weight: 700;
            padding: 1px 7px;
            border-radius: 999px;
        }
        .cb-kpi-pill.is-mint { background: var(--cb-mint-bg); color: var(--cb-mint-ink); border: 1px solid var(--cb-mint-bdr); }

        @media (max-width: 991.98px) {
            .cb-kpi-strip { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .cb-kpi-item:nth-child(2) { border-right: none; }
            .cb-kpi-item:nth-child(1),
            .cb-kpi-item:nth-child(2) { border-bottom: 1px solid var(--cb-border); }
        }

        /* Toolbar */
        .cb-toolbar {
            background: var(--cb-surface);
            border: 1px solid var(--cb-border);
            border-radius: 10px;
            padding: 0.45rem;
        }
        .cb-toolbar-grid {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 0.45rem;
        }
        .cb-col-search { flex: 1 1 240px; min-width: 190px; }
        .cb-col-select { width: 185px; flex-shrink: 0; }
        .cb-month-filter {
            display: flex;
            align-items: center;
            gap: 0.4rem;
            width: 225px;
            flex-shrink: 0;
        }
        .cb-month-filter label { margin: 0; font-size: 0.7rem; font-weight: 600; color: var(--cb-ink-2); }
        .cb-month-filter .cb-input { flex: 1; min-width: 0; }
        @media (max-width: 767.98px) {
            .cb-col-search { flex: 1 1 100%; }
            .cb-col-select { flex: 1 1 calc(50% - 0.25rem); width: auto; min-width: 130px; }
            .cb-month-filter { flex: 1 1 100%; width: auto; }
        }

        /* Inputs y select blindados */
        .cb-input {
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
            border: 1px solid var(--cb-border-2) !important;
            border-radius: 7px !important;
            outline: none !important;
            transition: border-color 0.14s ease, box-shadow 0.14s ease;
        }
        .cb-input::placeholder {
            color: #64748b !important;
            -webkit-text-fill-color: #64748b !important;
            opacity: 1 !important;
        }
        .cb-input:focus {
            border-color: var(--cb-sky-solid) !important;
            box-shadow: 0 0 0 3px rgba(43, 92, 176, 0.14) !important;
        }
        .cb-select {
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
        .cb-select option { background-color: #ffffff !important; color: #1e293b !important; }

        .cb-search-wrap { position: relative; }
        .cb-search-ico {
            position: absolute;
            left: 10px;
            top: 50%;
            transform: translateY(-50%);
            font-size: 11px;
            color: var(--cb-ink-3);
            pointer-events: none;
            z-index: 2;
        }
        .cb-search-input { padding: 0 32px 0 29px !important; }
        .cb-search-clear {
            position: absolute;
            right: 6px;
            top: 50%;
            transform: translateY(-50%);
            width: 22px;
            height: 22px;
            border: none;
            border-radius: 50%;
            background: transparent;
            color: var(--cb-ink-2);
            font-size: 11px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            z-index: 2;
        }
        .cb-search-clear:hover { background: #e2e8f0; color: var(--cb-ink); }
        .cb-kbd {
            position: absolute;
            right: 8px;
            top: 50%;
            transform: translateY(-50%);
            font-size: 10px;
            font-family: inherit;
            color: var(--cb-ink-2);
            background: #f1f5f9;
            border: 1px solid var(--cb-border-2);
            border-radius: 4px;
            padding: 0 6px;
            line-height: 1.5;
            pointer-events: none;
        }

        /* Panel y tabla */
        .cb-pane {
            background: var(--cb-surface);
            border: 1px solid var(--cb-border);
            border-radius: 10px;
            min-height: 300px;
        }
        .cb-pane-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            padding: 0.5rem 0.85rem;
            border-bottom: 1px solid var(--cb-border);
            background: var(--cb-surface);
        }
        .cb-pane-title {
            font-size: 0.72rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: var(--cb-ink);
        }
        .cb-count-pill {
            font-size: 0.66rem;
            font-weight: 600;
            color: var(--cb-ink-2);
            background: #f1f5f9;
            border-radius: 999px;
            padding: 1px 8px;
        }
        .cb-micro { font-size: 0.66rem; color: var(--cb-ink-3); }

        .cb-scroll {
            overflow: auto;
            max-height: 62vh;
            scrollbar-width: thin;
            scrollbar-color: #cbd5e1 transparent;
        }
        .cb-scroll::-webkit-scrollbar { width: 7px; height: 7px; }
        .cb-scroll::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 999px; }

        .cb-table {
            border-collapse: separate;
            border-spacing: 0;
            color: var(--cb-ink);
        }
        .cb-table thead th {
            position: sticky;
            top: 0;
            z-index: 3;
            background: #f1f5f9;
            color: var(--cb-ink-2);
            font-size: 0.62rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            padding: 0.5rem 0.7rem;
            border-bottom: 1px solid var(--cb-border);
            white-space: nowrap;
        }
        .cb-table tbody td {
            padding: 0.52rem 0.7rem;
            border-bottom: 1px solid #eef2f6;
            vertical-align: middle;
            background-color: var(--cb-surface);
        }
        .cb-table tbody tr:last-child td { border-bottom: none; }
        .cb-table tbody tr.cb-row.is-striped td { background-color: #f8fafc; }
        .cb-table tfoot td {
            position: sticky;
            bottom: 0;
            z-index: 2;
            padding: 0.6rem 0.7rem;
            border-top: 2px solid var(--cb-sky-bdr);
            background: var(--cb-sky-bg);
        }
        .cb-total-row > td:first-child strong {
            display: block;
            color: var(--cb-sky-ink);
            font-size: 0.72rem;
            text-transform: uppercase;
        }
        .cb-total-row > td:first-child span { color: var(--cb-ink-2); font-size: 0.66rem; }

        .cb-row { transition: background-color 0.12s ease; }
        .cb-row:hover td { background-color: #f4f8ff !important; }
        .cb-row.is-hidden { display: none; }
        .cb-month-stats { display: grid; gap: 3px; }
        .cb-month-line {
            display: grid;
            grid-template-columns: minmax(78px, 1fr) 34px auto;
            align-items: center;
            gap: 7px;
            font-size: 0.66rem;
        }
        .cb-month-line > span:first-child { color: var(--cb-ink-2); }
        .cb-month-line strong { text-align: right; color: var(--cb-ink); }
        .cb-month-amount { min-width: 75px; text-align: right; color: var(--cb-ink-3); font-variant-numeric: tabular-nums; }

        .cb-cell-idx { font-size: 0.66rem; font-weight: 600; color: var(--cb-ink-3); }
        .cb-main-txt { font-size: 0.79rem; font-weight: 700; color: var(--cb-ink); }
        .cb-account-num {
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            font-size: 0.78rem;
            font-weight: 600;
            color: var(--cb-ink);
            letter-spacing: 0.02em;
        }
        .cb-sub-txt { font-size: 0.73rem; color: var(--cb-ink-2); }
        .cb-trunc { max-width: 240px; }

        /* Avatar inicial pastel */
        .cb-avatar {
            width: 28px;
            height: 28px;
            border-radius: 50%;
            font-size: 0.72rem;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            border: 1px solid transparent;
        }
        .cb-avatar.is-sky { background: var(--cb-sky-bg); color: var(--cb-sky-ink); border-color: var(--cb-sky-bdr); }
        .cb-avatar.is-mint { background: var(--cb-mint-bg); color: var(--cb-mint-ink); border-color: var(--cb-mint-bdr); }
        .cb-avatar.is-lav { background: var(--cb-lav-bg); color: var(--cb-lav-ink); border-color: var(--cb-lav-bdr); }
        .cb-avatar.is-peach { background: var(--cb-peach-bg); color: var(--cb-peach-ink); border-color: var(--cb-peach-bdr); }
        .cb-avatar.is-rose { background: var(--cb-rose-bg); color: var(--cb-rose-ink); border-color: var(--cb-rose-bdr); }

        /* Tags y badges */
        .cb-tag-lav, .cb-tag-sky, .cb-tag-peach {
            display: inline-flex;
            align-items: center;
            font-size: 0.64rem;
            font-weight: 700;
            padding: 2px 7px;
            border-radius: 5px;
            border: 1px solid transparent;
            white-space: nowrap;
        }
        .cb-tag-lav { background: var(--cb-lav-bg); color: var(--cb-lav-ink); border-color: var(--cb-lav-bdr); }
        .cb-tag-sky { background: var(--cb-sky-bg); color: var(--cb-sky-ink); border-color: var(--cb-sky-bdr); }
        .cb-tag-peach { background: var(--cb-peach-bg); color: var(--cb-peach-ink); border-color: var(--cb-peach-bdr); }

        .cb-status-badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            border-radius: 999px;
            padding: 2px 9px;
            font-size: 0.65rem;
            font-weight: 700;
            border: 1px solid transparent;
            white-space: nowrap;
        }
        .cb-status-badge.is-mint { background: var(--cb-mint-bg); color: var(--cb-mint-ink); border-color: var(--cb-mint-bdr); }
        .cb-status-badge.is-rose { background: var(--cb-rose-bg); color: var(--cb-rose-ink); border-color: var(--cb-rose-bdr); }
        .cb-dot { width: 6px; height: 6px; border-radius: 50%; flex-shrink: 0; }
        .cb-dot.is-mint { background: var(--cb-mint-dot); }
        .cb-dot.is-rose { background: var(--cb-rose-ink); }

        /* Copiado rápido y botón editar */
        .cb-copy-btn {
            background: transparent;
            border: none;
            color: var(--cb-ink-3);
            font-size: 11px;
            padding: 2px 4px;
            border-radius: 5px;
            opacity: 0;
            cursor: pointer;
            transition: opacity 0.12s ease, color 0.12s ease, background-color 0.12s ease;
            flex-shrink: 0;
        }
        .cb-row:hover .cb-copy-btn,
        .cb-copy-btn:focus-visible,
        .cb-copy-btn.is-copied { opacity: 1; }
        .cb-copy-btn:hover { background: var(--cb-sky-bg); color: var(--cb-sky-ink); }
        .cb-copy-btn.is-copied { color: var(--cb-mint-ink); }

        .cb-row-btn {
            width: 28px;
            height: 28px;
            border-radius: 7px;
            border: 1px solid var(--cb-border-2);
            background: var(--cb-surface);
            color: var(--cb-ink-2);
            font-size: 11px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.13s ease;
        }
        .cb-row-btn:hover {
            background: var(--cb-sky-bg);
            color: var(--cb-sky-ink);
            border-color: var(--cb-sky-bdr);
        }

        /* Vacíos */
        .cb-empty { text-align: center; padding: 3.5rem 1rem !important; background: var(--cb-surface) !important; }
        .cb-empty-ico {
            width: 44px;
            height: 44px;
            border-radius: 50%;
            background: var(--cb-sky-bg);
            color: var(--cb-sky-ink);
            border: 1px solid var(--cb-sky-bdr);
            font-size: 17px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        .cb-empty-title { font-size: 0.84rem; font-weight: 700; color: var(--cb-ink); }
        .cb-empty-sub { font-size: 0.72rem; color: var(--cb-ink-3); margin-top: 2px; }

        /* Pie & recordatorio */
        .cb-pane-foot {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            padding: 0.45rem 0.85rem;
            border-top: 1px solid var(--cb-border);
            background: var(--cb-surface);
        }
        .cb-foot-count { font-size: 0.69rem; color: var(--cb-ink-2); }
        .cb-foot-count strong { color: var(--cb-ink); }
        .cb-warn-inline { color: var(--cb-peach-ink); font-weight: 600; }

        .cb-tip-strip {
            display: flex;
            align-items: center;
            gap: 8px;
            background: var(--cb-peach-bg);
            border: 1px solid var(--cb-peach-bdr);
            color: var(--cb-peach-ink);
            border-radius: 9px;
            padding: 0.5rem 0.85rem;
            font-size: 0.73rem;
        }

        /* Toast pastel */
        .cb-toast {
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
        .cb-toast.is-visible { opacity: 1; transform: translateY(0); }
        .cb-toast.is-error { background: var(--cb-rose-ink); }

        /* Impresión limpia */
        @media print {
            .cb-no-print,
            .nxl-navigation,
            .nxl-header,
            .cb-toast { display: none !important; }
            .cb-shell { background: #ffffff !important; padding: 0 !important; min-height: auto !important; }
            .cb-pane { border: none !important; }
            .cb-scroll { max-height: none !important; overflow: visible !important; }
            .cb-print-header {
                display: flex !important;
                justify-content: space-between;
                align-items: baseline;
                border-bottom: 1px solid #cbd5e1;
                padding-bottom: 8px;
                margin-bottom: 10px;
                font-size: 13px;
            }
            .cb-table thead th,
            .cb-table tbody td,
            .cb-table tfoot td {
                border-bottom: 1px solid #e2e8f0 !important;
                padding: 6px 8px !important;
                font-size: 11px !important;
            }
            .cb-table tfoot td { position: static; background: #f1f5f9 !important; }
            .cb-row.is-hidden { display: none !important; }
        }
    </style>

    <script>
        (function () {
            let toastTimer = null;
            const updateUrlTemplate = "{{ route('contabilidad.cuentas-bancarias.update', ['conCuentaBancaria' => ':id']) }}";

            const norm = (str) => String(str ?? '')
                .toLowerCase()
                .normalize('NFD')
                .replace(/[\u0300-\u036f]/g, '')
                .replace(/\s+/g, ' ')
                .trim();

            const onlyDigits = (str) => String(str ?? '').replace(/\D+/g, '');

            document.addEventListener('DOMContentLoaded', function () {
                const root = document.getElementById('cbRoot');
                const searchInput = document.getElementById('tableSearch');
                const btnClearSearch = document.getElementById('btnClearSearch');
                const searchKbd = document.getElementById('searchKbd');
                const filterEstado = document.getElementById('filterEstado');
                const filterTipo = document.getElementById('filterTipo');
                const btnResetFiltros = document.getElementById('btnResetFiltros');
                const tbody = document.getElementById('tbodyCuentas');
                const emptyClientRow = document.getElementById('emptyClientRow');
                const visibleCounter = document.getElementById('visibleCounter');
                const footVisible = document.getElementById('footVisible');
                const totalGeneralCuentas = document.getElementById('totalGeneralCuentas');
                const totalGeneralExtractos = document.getElementById('totalGeneralExtractos');
                const totalGeneralValorExtractos = document.getElementById('totalGeneralValorExtractos');
                const totalGeneralIdentificados = document.getElementById('totalGeneralIdentificados');
                const totalGeneralValorIdentificados = document.getElementById('totalGeneralValorIdentificados');
                const totalGeneralConRecibo = document.getElementById('totalGeneralConRecibo');
                const totalGeneralValorConRecibo = document.getElementById('totalGeneralValorConRecibo');
                const btnPrint = document.getElementById('btnPrintCuentas');
                const btnExport = document.getElementById('btnExportCsv');
                const toastEl = document.getElementById('cbToast');

                const kpiButtons = Array.from(document.querySelectorAll('.js-kpi-filter'));
                const rows = Array.from(document.querySelectorAll('#tbodyCuentas tr.cb-row'));
                const numberFormat = new Intl.NumberFormat('es-CO', { maximumFractionDigits: 0 });

                let kpiMode = 'all'; // 'all' | 'activa' | 'inactiva' | 'convenio'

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

                // Tooltips seguros
                if (window.bootstrap && bootstrap.Tooltip && root) {
                    root.querySelectorAll('[data-bs-toggle="tooltip"]').forEach((el) => {
                        new bootstrap.Tooltip(el, {
                            container: 'body',
                            trigger: 'hover focus',
                            customClass: 'cb-tooltip'
                        });
                    });
                }

                function syncControls(hasAnyFilter) {
                    const hasText = Boolean(searchInput && searchInput.value.trim().length > 0);
                    btnClearSearch?.classList.toggle('d-none', !hasText);
                    searchKbd?.classList.toggle('d-lg-none', hasText);
                    btnResetFiltros?.classList.toggle('d-none', !hasAnyFilter);

                    kpiButtons.forEach((btn) => {
                        const active = btn.dataset.mode === kpiMode;
                        btn.classList.toggle('is-active', active);
                        btn.setAttribute('aria-pressed', active ? 'true' : 'false');
                    });
                }

                function applyFilters() {
                    const qRaw = searchInput ? searchInput.value : '';
                    const qNorm = norm(qRaw);
                    const qDigits = onlyDigits(qRaw);
                    const estSel = filterEstado ? filterEstado.value : '';
                    const tipoSel = filterTipo ? filterTipo.value : '';

                    let visible = 0;
                    let totalExtractos = 0;
                    let valorExtractos = 0;
                    let totalIdentificados = 0;
                    let valorIdentificados = 0;
                    let totalConRecibo = 0;
                    let valorConRecibo = 0;

                    rows.forEach((row) => {
                        const rowEstado = row.dataset.estado || '';
                        const rowTipo = row.dataset.tipo || '';
                        const hasConvenio = row.dataset.convenio === '1';

                        let show = true;

                        // 1. KPI rápido
                        if (kpiMode === 'activa') show = rowEstado === 'Activa';
                        else if (kpiMode === 'inactiva') show = rowEstado !== 'Activa';
                        else if (kpiMode === 'convenio') show = hasConvenio;

                        // 2. Select Estado
                        if (show && estSel) {
                            show = estSel === '__otras__' ? rowEstado !== 'Activa' : rowEstado === estSel;
                        }

                        // 3. Select Tipo
                        if (show && tipoSel) {
                            show = rowTipo === tipoSel;
                        }

                        // 4. Búsqueda libre (sin tildes / soporta solo dígitos)
                        if (show && qNorm) {
                            const hay = norm(row.dataset.search || row.textContent || '');
                            show = hay.includes(qNorm) || (qDigits.length >= 2 && onlyDigits(hay).includes(qDigits));
                        }

                        row.classList.toggle('is-hidden', !show);
                        row.classList.toggle('is-striped', show && visible % 2 === 1);
                        if (show) {
                            visible++;
                            totalExtractos += Number(row.dataset.exportExtractos) || 0;
                            valorExtractos += Number(row.dataset.exportValorExtractos) || 0;
                            totalIdentificados += Number(row.dataset.exportIdentificados) || 0;
                            valorIdentificados += Number(row.dataset.exportValorIdentificados) || 0;
                            totalConRecibo += Number(row.dataset.exportConRecibo) || 0;
                            valorConRecibo += Number(row.dataset.exportValorConRecibo) || 0;
                        }
                    });

                    if (emptyClientRow) {
                        emptyClientRow.classList.toggle('d-none', !(rows.length > 0 && visible === 0));
                    }

                    if (visibleCounter) {
                        visibleCounter.textContent = `${visible} ${visible === 1 ? 'cuenta' : 'cuentas'}`;
                    }
                    if (footVisible) {
                        footVisible.textContent = visible;
                    }
                    if (totalGeneralCuentas) {
                        totalGeneralCuentas.textContent = `${visible} ${visible === 1 ? 'cuenta' : 'cuentas'}`;
                    }
                    if (totalGeneralExtractos) totalGeneralExtractos.textContent = numberFormat.format(totalExtractos);
                    if (totalGeneralValorExtractos) totalGeneralValorExtractos.textContent = `$${numberFormat.format(valorExtractos)}`;
                    if (totalGeneralIdentificados) totalGeneralIdentificados.textContent = numberFormat.format(totalIdentificados);
                    if (totalGeneralValorIdentificados) totalGeneralValorIdentificados.textContent = `$${numberFormat.format(valorIdentificados)}`;
                    if (totalGeneralConRecibo) totalGeneralConRecibo.textContent = numberFormat.format(totalConRecibo);
                    if (totalGeneralValorConRecibo) totalGeneralValorConRecibo.textContent = `$${numberFormat.format(valorConRecibo)}`;
                    if (btnExport) {
                        btnExport.disabled = visible === 0;
                    }

                    const hasAny = Boolean(qNorm || estSel || tipoSel || kpiMode !== 'all');
                    syncControls(hasAny);
                }

                function resetAll() {
                    if (searchInput) searchInput.value = '';
                    if (filterEstado) filterEstado.value = '';
                    if (filterTipo) filterTipo.value = '';
                    kpiMode = 'all';
                    applyFilters();
                }

                // Listeners de filtros
                searchInput?.addEventListener('input', applyFilters);

                btnClearSearch?.addEventListener('click', () => {
                    searchInput.value = '';
                    applyFilters();
                    searchInput.focus();
                });

                filterEstado?.addEventListener('change', () => {
                    if (filterEstado.value === 'Activa') kpiMode = 'activa';
                    else if (filterEstado.value === '__otras__') kpiMode = 'inactiva';
                    else if (kpiMode === 'activa' || kpiMode === 'inactiva') kpiMode = 'all';
                    applyFilters();
                });

                filterTipo?.addEventListener('change', applyFilters);
                btnResetFiltros?.addEventListener('click', resetAll);

                kpiButtons.forEach((btn) => {
                    btn.addEventListener('click', () => {
                        const mode = btn.dataset.mode || 'all';
                        kpiMode = (kpiMode === mode && mode !== 'all') ? 'all' : mode;
                        if (filterEstado) {
                            if (kpiMode === 'activa') filterEstado.value = 'Activa';
                            else if (kpiMode === 'inactiva') filterEstado.value = '__otras__';
                            else filterEstado.value = '';
                        }
                        applyFilters();
                    });
                });

                // Imprimir
                btnPrint?.addEventListener('click', () => window.print());

                // Exportar filas visibles a CSV (compatible con Excel en español)
                function csvCell(value) {
                    let s = String(value ?? '').replace(/\r?\n/g, ' ');
                    if (/^[=+\-@\t\r]/.test(s)) {
                        s = "'" + s;
                    }
                    return '"' + s.replace(/"/g, '""') + '"';
                }

                btnExport?.addEventListener('click', () => {
                    const visibleRows = rows.filter((r) => !r.classList.contains('is-hidden'));
                    if (visibleRows.length === 0) {
                        showToast('No hay filas visibles para exportar.', true);
                        return;
                    }

                    const headers = [
                        'Banco', 'Numero de Cuenta', 'Tipo', 'Estado', 'Codigo Siasoft', 'Convenios',
                        `Extractos ${document.getElementById('filterPeriodo')?.value || ''}`,
                        'Valor extractos', 'Identificados', 'Valor identificados', 'Con recibo', 'Valor con recibo'
                    ];
                    const lines = [headers.map(csvCell).join(';')];

                    visibleRows.forEach((r) => {
                        lines.push([
                            r.dataset.exportBanco || '',
                            r.dataset.exportNumero || '',
                            r.dataset.exportTipo || '',
                            r.dataset.exportEstado || '',
                            r.dataset.exportSiasoft || '',
                            r.dataset.exportConvenios || '',
                            r.dataset.exportExtractos || '0',
                            r.dataset.exportValorExtractos || '0',
                            r.dataset.exportIdentificados || '0',
                            r.dataset.exportValorIdentificados || '0',
                            r.dataset.exportConRecibo || '0',
                            r.dataset.exportValorConRecibo || '0'
                        ].map(csvCell).join(';'));
                    });

                    const blob = new Blob(['\uFEFF' + lines.join('\r\n')], { type: 'text/csv;charset=utf-8;' });
                    const url = URL.createObjectURL(blob);
                    const a = document.createElement('a');
                    const today = new Date().toISOString().slice(0, 10);
                    a.href = url;
                    a.download = `cuentas_bancarias_${today}.csv`;
                    document.body.appendChild(a);
                    a.click();
                    a.remove();
                    setTimeout(() => URL.revokeObjectURL(url), 1000);

                    showToast(`Exportadas ${visibleRows.length} cuentas a CSV.`);
                });

                // Delegación en tbody: Copiar y Editar
                tbody?.addEventListener('click', (e) => {
                    const copyBtn = e.target.closest('.cb-copy-btn, .cb-copy-mobile');
                    if (copyBtn) {
                        const text = copyBtn.dataset.copy;
                        if (!text || !navigator.clipboard) {
                            showToast('No se pudo copiar.', true);
                            return;
                        }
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
                            showToast(copyBtn.dataset.copyLabel || 'Copiado.');
                        }).catch(() => showToast('No se pudo copiar.', true));
                        return;
                    }

                    const editBtn = e.target.closest('.btn-edit-cuenta');
                    if (editBtn) {
                        const d = editBtn.dataset;
                        const setVal = (id, val) => {
                            const el = document.getElementById(id);
                            if (el) el.value = val ?? '';
                        };

                        setVal('edit_banco', d.banco);
                        setVal('edit_numero_cuenta', d.numero);
                        setVal('edit_tipo_cuenta', d.tipo);
                        setVal('edit_num_siasoft', d.siasoft);
                        setVal('edit_estado', d.estado);
                        setVal('edit_convenios', d.convenios);

                        const formEditar = document.getElementById('formEditarCuenta');
                        if (formEditar) {
                            formEditar.setAttribute('action', updateUrlTemplate.replace(':id', encodeURIComponent(d.id || '')));
                        }

                        const modalEditarEl = document.getElementById('modalEditarCuenta');
                        if (modalEditarEl) {
                            if (window.bootstrap && bootstrap.Modal) {
                                bootstrap.Modal.getOrCreateInstance(modalEditarEl).show();
                            } else if (typeof window.$ === 'function') {
                                window.$(modalEditarEl).modal('show');
                            }
                        }
                    }
                });

                // Atajos de teclado ("/" enfocar búsqueda, "Esc" limpiar búsqueda)
                document.addEventListener('keydown', (e) => {
                    const tag = (document.activeElement?.tagName || '').toLowerCase();
                    const typing = tag === 'input' || tag === 'textarea' || tag === 'select';
                    const modalOpen = Boolean(document.querySelector('.modal.show'));
                    if (modalOpen) return;

                    if (e.key === '/' && !typing && searchInput) {
                        e.preventDefault();
                        searchInput.focus();
                    } else if (e.key === 'Escape' && document.activeElement === searchInput && searchInput.value !== '') {
                        searchInput.value = '';
                        applyFilters();
                    }
                });

                applyFilters();
            });
        })();
    </script>
    @endpush
</x-base-layout>
