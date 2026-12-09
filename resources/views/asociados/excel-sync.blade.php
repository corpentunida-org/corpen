{{-- resources/views/asociados/excel-sync.blade.php --}}
<x-base-layout>
    <div class="task-index-wrapper exec-sync-board pb-5" style="background-color: #f8fafc; min-height: 100vh;">
        <!-- ==========================================
             MENÚ SUPERIOR MINIMALISTA DEL MÓDULO ECM
             ========================================== -->
        <nav aria-label="Navegación Módulo ECM" class="ecm-top-menubar d-flex flex-wrap align-items-center justify-content-between gap-2 pb-2 mb-3 border-bottom">
            <div class="d-flex flex-wrap align-items-center gap-1">
                <span class="fw-bold text-uppercase me-2 px-2 py-1 rounded bg-dark text-white" style="font-size: 0.68rem; letter-spacing: 0.8px;">
                    ECM
                </span>

                <a href="{{ route('asociados.dashboard') }}" class="ecm-nav-link {{ request()->routeIs('asociados.dashboard') ? 'active' : '' }}">
                    Tablero
                </a>
                <a href="{{ route('asociados.maestro.index') }}" class="ecm-nav-link {{ request()->routeIs('asociados.maestro.index') ? 'active' : '' }}">
                    Directorio
                </a>
                <a href="{{ route('asociados.ecm.index') }}" class="ecm-nav-link {{ request()->routeIs('asociados.ecm.*') ? 'active' : '' }}">
                    Expedientes
                </a>
                @candirect('ecm.sincronizacionmasiva.index')
                    <a href="{{ route('asociados.sincronizar.index') }}" class="ecm-nav-link {{ request()->routeIs('asociados.sincronizar.*') ? 'active' : '' }}">
                        Sincronización
                    </a>
                @endcandirect
            </div>

            <a href="{{ route('asociados.maestro.create') }}" class="btn btn-sm btn-link text-decoration-none fw-semibold text-primary px-2 py-1" style="font-size: 0.78rem;">
                <i class="bi bi-plus-lg me-1"></i>Nuevo Asociado
            </a>
        </nav>

        <!-- ==========================================
             CABECERA INEQUÍVOCA DE SINCRONIZACIÓN MASIVA
             ========================================== -->
        <header class="bg-white border rounded-3 p-3 px-md-4 mb-3 shadow-none" style="border-color: #e2e8f0 !important; border-top: 3px solid #059669 !important;">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-2">
                <div>
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                        <span class="badge bg-success-subtle text-success border border-success-subtle text-uppercase fw-bold" style="font-size: 0.66rem; letter-spacing: 0.6px;">
                            <i class="fas fa-sync-alt me-1"></i> Sincronización Masiva
                        </span>
                        <span class="text-muted small" style="font-size: 0.75rem;">
                            ECM <span class="mx-1">/</span> <strong class="text-dark">Excel y Cuadratura de Estados (MaeTerceros)</strong>
                        </span>
                    </div>

                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <h1 class="h4 fw-bold m-0" style="color: #0f172a; letter-spacing: -0.4px;">
                            Gestión Masiva y Cuadratura de Estados
                        </h1>
                    </div>
                </div>

                <div class="d-flex flex-wrap align-items-center gap-2">
                    <button type="button" id="btn-toggle-all-sections" class="btn btn-sm btn-light border text-secondary fw-semibold" style="font-size: 0.75rem;">
                        <i class="fas fa-compress-alt me-1"></i><span>Encoger todo</span>
                    </button>
                    <a href="{{ route('asociados.maestro.index') }}" class="btn btn-sm btn-light border text-dark fw-semibold" style="font-size: 0.75rem;">
                        <i class="fas fa-arrow-left me-1 text-muted"></i>Directorio
                    </a>
                </div>
            </div>
        </header>

        {{-- Alertas del Sistema --}}
        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show border-0 border-start border-success border-3 py-2 px-3 small" role="alert">
                <i class="fas fa-check-circle me-1"></i> {{ session('success') }}
                <button type="button" class="btn-close btn-sm" data-bs-dismiss="alert" aria-label="Cerrar"></button>
            </div>
        @endif

        @if(session('error'))
            <div class="alert alert-danger alert-dismissible fade show border-0 border-start border-danger border-3 py-2 px-3 small" role="alert">
                <strong>Error:</strong> {{ session('error') }}
                <button type="button" class="btn-close btn-sm" data-bs-dismiss="alert" aria-label="Cerrar"></button>
            </div>
        @endif

        @if($errors->any())
            <div class="card shadow-none border mb-3 rounded-3 overflow-hidden" style="border-color: #fde68a !important;">
                <div class="card-header bg-warning-subtle border-0 p-0">
                    <button type="button" class="sec-collapse-trigger w-100 text-start bg-warning-subtle border-0 py-2 px-3 px-md-4 d-flex align-items-center justify-content-between" data-bs-toggle="collapse" data-bs-target="#collapseSyncErrors" aria-expanded="true" aria-controls="collapseSyncErrors">
                        <div class="d-flex align-items-center gap-2">
                            <span class="exec-sec-num bg-warning text-dark border-0">!</span>
                            <span class="text-dark fw-bold" style="font-size: 0.84rem;">Errores detectados en el archivo ({{ count($errors) }})</span>
                        </div>
                        <span class="sec-chevron-box text-dark"><i class="fas fa-chevron-down"></i></span>
                    </button>
                </div>
                <div id="collapseSyncErrors" class="collapse show sec-collapsible-body">
                    <div class="card-body border-top bg-white p-3">
                        <ul class="mb-0 small text-dark ps-3" style="max-height: 150px; overflow-y: auto;">
                            @foreach($errors->all() as $error)
                                <li class="mb-1">{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </div>
        @endif

        <!-- =====================================================================
             SECCIÓN 01: CARGA Y EXPORTACIÓN MASIVA POR EXCEL (ENCOGIBLE)
             ===================================================================== -->
        <div class="card shadow-none border mb-3 rounded-3 overflow-hidden" style="border-color: #e2e8f0 !important;">
            <div class="card-header bg-white border-0 p-0">
                <button type="button" class="sec-collapse-trigger w-100 text-start bg-white border-0 py-2 px-3 px-md-4 d-flex align-items-center justify-content-between" data-bs-toggle="collapse" data-bs-target="#collapseExcelBlock" aria-expanded="true" aria-controls="collapseExcelBlock">
                    <div class="d-flex align-items-center gap-2">
                        <span class="exec-sec-num">01</span>
                        <span class="text-dark fw-bold" style="font-size: 0.85rem;">Carga y Exportación Masiva por Excel</span>
                    </div>
                    <div class="d-flex align-items-center gap-3">
                        <span class="text-muted small d-none d-md-inline">Paso 1: Exportar · Paso 2: Subir y previsualizar</span>
                        <span class="sec-chevron-box text-secondary"><i class="fas fa-chevron-down"></i></span>
                    </div>
                </button>
            </div>

            <div id="collapseExcelBlock" class="collapse show sec-collapsible-body">
                <div class="card-body border-top p-3 p-md-4">
                    <div class="row g-3">
                        {{-- Paso 1: Descargar --}}
                        <div class="col-md-6">
                            <div class="border rounded-3 p-3 p-md-4 bg-white h-100 d-flex flex-column justify-content-between" style="border-color: #e2e8f0 !important;">
                                <div>
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <span class="badge bg-light text-dark border font-monospace" style="font-size: 0.68rem;">PASO 01</span>
                                        <i class="fas fa-file-excel text-success"></i>
                                    </div>
                                    <h6 class="fw-bold text-dark mb-1" style="font-size: 0.95rem;">Exportar Plantilla Oficial</h6>
                                    <p class="text-muted small mb-4">
                                        Descarga el archivo <code>.xlsx</code> con los expedientes actuales para registrar o actualizar cualquiera de sus columnas de forma masiva.
                                    </p>
                                </div>
                                <a href="{{ route('asociados.sincronizar.descargar') }}" data-no-loading class="btn btn-sm btn-dark w-100 py-2 fw-semibold">
                                    <i class="fas fa-download me-1 text-info"></i> Descargar Base Actual (.xlsx)
                                </a>
                            </div>
                        </div>

                        {{-- Paso 2: Subir --}}
                        <div class="col-md-6">
                            <div class="border rounded-3 p-3 p-md-4 bg-white h-100 d-flex flex-column justify-content-between" style="border-color: #e2e8f0 !important;">
                                <div>
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <span class="badge bg-success-subtle text-success border border-success-subtle font-monospace" style="font-size: 0.68rem;">PASO 02</span>
                                        <i class="fas fa-cloud-upload-alt text-success"></i>
                                    </div>
                                    <h6 class="fw-bold text-dark mb-1" style="font-size: 0.95rem;">Subir y Previsualizar Lote</h6>
                                    <p class="text-muted small mb-3">
                                        Sube el archivo (<code>.xlsx</code>, <code>.xls</code> o <code>.csv</code>). Se validarán <strong>todas las columnas</strong> (fechas, correos, URLs, booleanos, distrito, ciudad, longitudes, cédulas y duplicados) antes de aplicar.
                                    </p>
                                </div>

                                <form action="{{ route('asociados.sincronizar.subir') }}" method="POST" enctype="multipart/form-data" id="formSubirExcel">
                                    @csrf
                                    <input type="hidden" name="progreso_token" id="progresoTokenExcel">
                                    <div class="input-group input-group-sm mb-2">
                                        <span class="input-group-text bg-light text-muted border-end-0"><i class="fas fa-file-excel"></i></span>
                                        <input type="file" name="excel_file" class="form-control border-start-0" accept=".xlsx,.xls,.csv" required>
                                    </div>
                                    <button type="submit" id="btnSubirExcel" class="btn btn-sm btn-success w-100 py-2 fw-semibold">
                                        <i class="fas fa-cogs me-1"></i> Procesar y Validar Lote
                                    </button>
                                    <div id="progresoPanelExcel" class="d-none mt-3" role="status" aria-live="polite">
                                        <div class="d-flex justify-content-between align-items-center gap-2 mb-1">
                                            <span id="progresoMensajeExcel" class="small fw-semibold text-secondary">Preparando el archivo...</span>
                                            <span id="progresoPorcentajeExcel" class="small fw-bold text-secondary">0%</span>
                                        </div>
                                        <div class="progress" style="height: 8px;" role="progressbar" aria-label="Progreso de lectura y validación del Excel" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0">
                                            <div id="progresoBarraExcel" class="progress-bar progress-bar-striped progress-bar-animated bg-success" style="width: 0%; transition: width .3s ease;"></div>
                                        </div>
                                        <div id="progresoConteoExcel" class="small text-muted text-end mt-1">Calculando total de filas...</div>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- =====================================================================
             SECCIÓN 02: CUADRATURA DE ESTADOS DESDE TERCEROS (ENCOGIBLE)
             ===================================================================== -->
        <div class="card shadow-none border mb-4 rounded-3 overflow-hidden" style="border-color: #e2e8f0 !important;">
            <div class="card-header bg-white border-0 p-0">
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-stretch align-items-md-center px-3 px-md-4 py-2 gap-2">
                    <button type="button" class="sec-collapse-trigger text-start bg-white border-0 p-1 d-flex align-items-center gap-2" data-bs-toggle="collapse" data-bs-target="#collapseEstadosBlock" aria-expanded="true" aria-controls="collapseEstadosBlock">
                        <span class="exec-sec-num">02</span>
                        <span class="text-dark fw-bold" style="font-size: 0.85rem;">Cuadratura de Estados (estado ↔ estado_pastor desde MaeTerceros)</span>
                        <span class="text-muted small d-none d-sm-inline">· <code>cedula = cod_ter</code></span>
                        <span class="sec-chevron-box text-secondary ms-1"><i class="fas fa-chevron-down"></i></span>
                    </button>

                    <form action="{{ route('asociados.sincronizar.validar-estados') }}" method="POST" class="d-inline">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-light border text-dark fw-semibold px-3" style="font-size: 0.74rem;">
                            <i class="fas fa-search me-1 text-primary"></i>Auditar Diferencias
                        </button>
                    </form>
                </div>
            </div>

            <div id="collapseEstadosBlock" class="collapse show sec-collapsible-body">
                <div class="card-body border-top p-3 p-md-4">
                    {{-- Resumen rápido de discrepancias (si se ejecutó la auditoría) --}}
                    @isset($resumenEstados)
                        <div class="row g-2 mb-3">
                            <div class="col-sm-4">
                                <div class="sync-kpi-box accent-amber">
                                    <span class="sk-label">Con Diferencia</span>
                                    <div class="sk-val text-warning">{{ number_format($resumenEstados['diferencias'] ?? 0) }}</div>
                                </div>
                            </div>
                            <div class="col-sm-4">
                                <div class="sync-kpi-box">
                                    <span class="sk-label">Sin Coincidencia</span>
                                    <div class="sk-val text-secondary">{{ number_format($resumenEstados['sin_tercero'] ?? 0) }}</div>
                                </div>
                            </div>
                            <div class="col-sm-4">
                                <div class="sync-kpi-box accent-emerald">
                                    <span class="sk-label">Ya Sincronizados</span>
                                    <div class="sk-val text-success">{{ number_format($resumenEstados['iguales'] ?? 0) }}</div>
                                </div>
                            </div>
                        </div>
                    @endisset

                    <form action="{{ route('asociados.sincronizar.actualizar-estados') }}" method="POST" id="formActualizarEstados">
                        @csrf

                        <div class="row g-3 align-items-end">
                            <div class="col-md-5">
                                <label class="form-label small fw-semibold text-secondary mb-1">Alcance de cuadratura</label>
                                <select name="alcance" class="form-select form-select-sm" required>
                                    <option value="diferencias" selected>Solo registros donde estado difiere de MaeTerceros</option>
                                    <option value="todos">Todos los asociados que existan en MaeTerceros</option>
                                </select>
                            </div>
                            <div class="col-md-5">
                                <label class="form-label small fw-semibold text-secondary mb-1">Regla simétrica (estado y estado_pastor)</label>
                                <div class="form-control form-control-sm bg-light text-muted" style="font-size: 0.76rem;">
                                    <code>A / ACTIVO / 1</code> → <strong>Activo</strong> · <code>I / INACTIVO / 0</code> → <strong>Inactivo</strong> (cuadra <code>estado_pastor</code>)
                                </div>
                            </div>
                            <div class="col-md-2 d-grid">
                                <button type="button" class="btn btn-sm btn-dark fw-semibold py-2" id="btnAbrirModalEstados">
                                    <i class="fas fa-check-double me-1 text-info"></i>Cuadrar
                                </button>
                            </div>
                        </div>

                        {{-- Tabla de previsualización de diferencias cuando existan --}}
                        @if(!empty($diferenciasEstado) && count($diferenciasEstado) > 0)
                            <div class="table-responsive mt-4 border rounded-3" style="max-height: 340px; overflow-y: auto;">
                                <table class="table table-sm table-hover align-middle mb-0">
                                    <thead class="table-light sticky-top" style="font-size: 0.72rem;">
                                        <tr>
                                            <th class="ps-3">Cédula</th>
                                            <th>Asociado</th>
                                            <th>Estado Actual</th>
                                            <th>Estado en Terceros</th>
                                            <th class="pe-3">Cuadratura Propuesta</th>
                                        </tr>
                                    </thead>
                                    <tbody style="font-size: 0.82rem;">
                                        @foreach($diferenciasEstado as $row)
                                            <tr>
                                                <td class="ps-3 fw-bold font-monospace">{{ $row['cedula'] }}</td>
                                                <td>{{ $row['nombre'] }}</td>
                                                <td><span class="badge bg-light text-dark border">{{ $row['estado_actual'] ?? 'Sin estado' }}</span></td>
                                                <td><code class="small">{{ $row['estado_tercero_raw'] ?? 'NULL' }}</code></td>
                                                <td class="pe-3">
                                                    <span class="badge bg-dark text-white">{{ $row['estado_normalizado'] }}</span>
                                                    <small class="text-muted ms-1">→ <code>estado_pastor</code> simétrico</small>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @elseif(isset($diferenciasEstado))
                            <div class="alert alert-light border text-muted small mb-0 mt-3 py-2">
                                <i class="fas fa-info-circle me-1"></i> No se encontraron diferencias de estado entre los asociados y <code>MaeTerceros</code>.
                            </div>
                        @endif
                    </form>
                </div>
            </div>
        </div>
    </div>

    {{-- =====================================================================
         MODAL: CONFIRMACIÓN DE ASOCIADOS A CUADRAR POR ESTADO
         ===================================================================== --}}
    <div class="modal fade" id="modalConfirmarEstados" tabindex="-1" aria-labelledby="modalConfirmarEstadosLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg rounded-3">
                <div class="modal-header bg-dark text-white py-3">
                    <h5 class="modal-title fs-6 fw-bold" id="modalConfirmarEstadosLabel">
                        <i class="fas fa-user-check text-info me-2"></i>Confirmar Cuadratura de Estados
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body py-3 small">
                    <p class="text-muted mb-3">
                        Se cuadrarán <strong>estado</strong> y <strong>estado_pastor</strong> de forma simétrica desde <code>MaeTerceros</code> según el alcance seleccionado:
                    </p>

                    <div class="p-3 rounded-3 bg-light border text-center mb-3">
                        <div class="text-muted text-uppercase fw-bold" style="font-size: 0.68rem;">Expedientes que serán cuadrados</div>
                        <div class="display-6 fw-bold text-dark my-1 font-monospace" id="cantidadAsociadosEditar">
                            {{ $conteoEstados['diferencias'] ?? (isset($diferenciasEstado) ? count($diferenciasEstado) : 0) }}
                        </div>
                        <div class="text-muted" id="descripcionAlcanceModal">
                            Solo registros con diferencia frente a MaeTerceros
                        </div>
                    </div>

                    <div class="alert alert-warning py-2 px-3 mb-0 border-0">
                        <i class="fas fa-info-circle me-1"></i>
                        Esta acción actualizará <code>estado</code> y cuadrará <code>estado_pastor</code> en <code>mae_asociados</code>.
                    </div>
                </div>
                <div class="modal-footer bg-light py-2">
                    <button type="button" class="btn btn-sm btn-light border px-3" data-bs-dismiss="modal">
                        Cancelar
                    </button>
                    <button type="button" class="btn btn-sm btn-dark fw-semibold px-4" id="btnConfirmarEnvioEstados">
                        <i class="fas fa-check me-1 text-success"></i> Sí, Cuadrar Estados
                    </button>
                </div>
            </div>
        </div>
    </div>

    <style>
        .ecm-top-menubar .ecm-nav-link {
            display: inline-flex;
            align-items: center;
            padding: 0.35rem 0.65rem;
            border-radius: 6px;
            font-size: 0.78rem;
            font-weight: 600;
            color: #64748b;
            text-decoration: none;
            transition: background-color 0.15s ease, color 0.15s ease;
        }
        .ecm-top-menubar .ecm-nav-link:hover {
            background-color: #f1f5f9;
            color: #0f172a;
        }
        .ecm-top-menubar .ecm-nav-link.active {
            background-color: #0f172a;
            color: #ffffff;
        }

        .exec-sec-num {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: #0f172a;
            color: #ffffff;
            font-size: 0.7rem;
            font-weight: 700;
            width: 24px;
            height: 24px;
            border-radius: 5px;
            font-variant-numeric: tabular-nums;
            flex-shrink: 0;
        }

        .sec-collapse-trigger {
            cursor: pointer;
        }
        .sec-chevron-box {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 22px;
            height: 22px;
            font-size: 0.7rem;
            transition: transform 0.2s ease;
        }
        .sec-collapse-trigger[aria-expanded="false"] .sec-chevron-box {
            transform: rotate(-90deg);
        }

        .sync-kpi-box {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 7px;
            padding: 0.6rem 0.8rem;
        }
        .sync-kpi-box.accent-amber   { border-top: 2px solid #d97706; }
        .sync-kpi-box.accent-emerald { border-top: 2px solid #059669; }
        .sk-label {
            display: block;
            font-size: 0.68rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            color: #64748b;
        }
        .sk-val {
            font-size: 1.25rem;
            font-weight: 700;
            line-height: 1.2;
            font-variant-numeric: tabular-nums;
        }
    </style>

    @include('asociados.partials.styles')

    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const collapsibleBodies = document.querySelectorAll('.sec-collapsible-body');
                const toggleAllBtn = document.getElementById('btn-toggle-all-sections');

                function updateToggleAllLabel() {
                    if (!toggleAllBtn) return;
                    const anyOpen = Array.from(collapsibleBodies).some(el => el.classList.contains('show'));
                    const icon = toggleAllBtn.querySelector('i');
                    const span = toggleAllBtn.querySelector('span');
                    if (anyOpen) {
                        if (icon) icon.className = 'fas fa-compress-alt me-1';
                        if (span) span.textContent = 'Encoger todo';
                    } else {
                        if (icon) icon.className = 'fas fa-expand-alt me-1';
                        if (span) span.textContent = 'Expandir todo';
                    }
                }

                collapsibleBodies.forEach(el => {
                    el.addEventListener('shown.bs.collapse', updateToggleAllLabel);
                    el.addEventListener('hidden.bs.collapse', updateToggleAllLabel);
                });
                updateToggleAllLabel();

                if (toggleAllBtn) {
                    toggleAllBtn.addEventListener('click', function () {
                        const anyOpen = Array.from(collapsibleBodies).some(el => el.classList.contains('show'));
                        collapsibleBodies.forEach(el => {
                            const instance = bootstrap.Collapse.getOrCreateInstance(el, { toggle: false });
                            if (anyOpen) {
                                instance.hide();
                            } else {
                                instance.show();
                            }
                        });
                    });
                }

                // Modal de confirmación de cuadratura de estados
                const form = document.getElementById('formActualizarEstados');
                const selectAlcance = form ? form.querySelector('select[name="alcance"]') : null;
                const btnAbrir = document.getElementById('btnAbrirModalEstados');
                const btnConfirmar = document.getElementById('btnConfirmarEnvioEstados');
                const btnSubirExcel = document.getElementById('btnSubirExcel');
                const formSubirExcel = document.getElementById('formSubirExcel');
                const progresoPanelExcel = document.getElementById('progresoPanelExcel');
                const progresoTokenExcel = document.getElementById('progresoTokenExcel');
                const progresoMensajeExcel = document.getElementById('progresoMensajeExcel');
                const progresoPorcentajeExcel = document.getElementById('progresoPorcentajeExcel');
                const progresoConteoExcel = document.getElementById('progresoConteoExcel');
                const progresoBarraExcel = document.getElementById('progresoBarraExcel');
                const progresoTrackExcel = progresoPanelExcel ? progresoPanelExcel.querySelector('[role="progressbar"]') : null;
                const modalEl = document.getElementById('modalConfirmarEstados');
                const countEl = document.getElementById('cantidadAsociadosEditar');
                const descEl = document.getElementById('descripcionAlcanceModal');

                const textoOriginalSubir = btnSubirExcel ? btnSubirExcel.innerHTML : '';
                const textoOriginalConfirmar = btnConfirmar ? btnConfirmar.innerHTML : '';

                const conteos = {
                    diferencias: {{ (int) ($conteoEstados['diferencias'] ?? (isset($diferenciasEstado) ? count($diferenciasEstado) : 0)) }},
                    todos: {{ (int) ($conteoEstados['todos'] ?? 0) }}
                };

                function resetSyncButtons() {
                    if (btnConfirmar) {
                        btnConfirmar.disabled = false;
                        btnConfirmar.classList.remove('disabled');
                        btnConfirmar.innerHTML = textoOriginalConfirmar;
                    }
                    if (btnSubirExcel) {
                        btnSubirExcel.disabled = false;
                        btnSubirExcel.classList.remove('disabled');
                        btnSubirExcel.innerHTML = textoOriginalSubir;
                    }
                }
                resetSyncButtons();
                window.addEventListener('pageshow', resetSyncButtons);

                function actualizarTextoModal() {
                    const alcance = selectAlcance ? selectAlcance.value : 'diferencias';
                    if (alcance === 'todos') {
                        countEl.textContent = conteos.todos;
                        descEl.textContent = 'Todos los asociados con estado válido en MaeTerceros';
                    } else {
                        countEl.textContent = conteos.diferencias;
                        descEl.textContent = 'Solo registros con diferencia frente a MaeTerceros';
                    }
                }

                if (selectAlcance) {
                    selectAlcance.addEventListener('change', actualizarTextoModal);
                }

                if (form && btnAbrir && modalEl) {
                    btnAbrir.addEventListener('click', function () {
                        actualizarTextoModal();
                        if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
                            const modalInstance = bootstrap.Modal.getOrCreateInstance(modalEl);
                            modalInstance.show();
                        } else {
                            form.submit();
                        }
                    });
                }

                if (btnConfirmar && form) {
                    btnConfirmar.addEventListener('click', function () {
                        btnConfirmar.disabled = true;
                        btnConfirmar.classList.add('disabled');
                        btnConfirmar.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i> Cuadrando estados...';
                        form.submit();
                    });
                }

                if (formSubirExcel && btnSubirExcel) {
                    formSubirExcel.addEventListener('submit', function (event) {
                        event.preventDefault();

                        const token = window.crypto && window.crypto.randomUUID
                            ? window.crypto.randomUUID()
                            : 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, function (char) {
                                const random = Math.random() * 16 | 0;
                                return (char === 'x' ? random : (random & 0x3 | 0x8)).toString(16);
                            });

                        progresoTokenExcel.value = token;
                        progresoPanelExcel.classList.remove('d-none');
                        progresoBarraExcel.style.width = '0%';
                        progresoBarraExcel.classList.add('progress-bar-animated');
                        progresoBarraExcel.classList.remove('bg-danger');
                        progresoBarraExcel.classList.add('bg-success');
                        progresoPorcentajeExcel.textContent = '0%';
                        progresoConteoExcel.textContent = 'Calculando total de filas...';
                        progresoMensajeExcel.textContent = 'Subiendo archivo para lectura...';

                        btnSubirExcel.disabled = true;
                        btnSubirExcel.classList.add('disabled');
                        btnSubirExcel.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i> Procesando filas...';

                        let consultandoProgreso = true;
                        let temporizadorProgreso;
                        const detenerConsulta = function () {
                            consultandoProgreso = false;
                            window.clearTimeout(temporizadorProgreso);
                        };

                        const consultarProgreso = async function () {
                            if (!consultandoProgreso) return;

                            try {
                                const datosConsulta = new FormData();
                                datosConsulta.append('_token', formSubirExcel.querySelector('input[name="_token"]').value);
                                datosConsulta.append('consultar_progreso', '1');
                                datosConsulta.append('token', token);

                                const respuesta = await fetch(
                                    formSubirExcel.action,
                                    {
                                        method: 'POST',
                                        body: datosConsulta,
                                        headers: { 'Accept': 'application/json' },
                                        cache: 'no-store'
                                    }
                                );

                                if (respuesta.status === 404) {
                                    temporizadorProgreso = window.setTimeout(consultarProgreso, 500);
                                    return;
                                }
                                if (!respuesta.ok) throw new Error('No se pudo consultar el avance del proceso.');

                                const progreso = await respuesta.json();
                                const porcentaje = Math.max(0, Math.min(100, Number(progreso.porcentaje) || 0));
                                const total = Number(progreso.total) || 0;
                                const procesadas = Number(progreso.procesadas) || 0;

                                progresoBarraExcel.style.width = porcentaje + '%';
                                progresoPorcentajeExcel.textContent = porcentaje + '%';
                                progresoMensajeExcel.textContent = progreso.mensaje || 'Procesando filas...';
                                progresoConteoExcel.textContent = total > 0
                                    ? Math.min(procesadas, total).toLocaleString('es-CO') + ' de ' + total.toLocaleString('es-CO') + ' filas'
                                    : 'Calculando total de filas...';
                                if (progresoTrackExcel) progresoTrackExcel.setAttribute('aria-valuenow', String(porcentaje));

                                if (progreso.estado === 'error') {
                                    progresoBarraExcel.classList.remove('progress-bar-animated', 'bg-success');
                                    progresoBarraExcel.classList.add('bg-danger');
                                    consultandoProgreso = false;
                                    return;
                                }
                                if (progreso.estado === 'completado') {
                                    progresoBarraExcel.classList.remove('progress-bar-animated');
                                    consultandoProgreso = false;
                                    return;
                                }
                            } catch (error) {
                                progresoMensajeExcel.textContent = error.message || 'Esperando avance del servidor...';
                            }

                            if (consultandoProgreso) {
                                temporizadorProgreso = window.setTimeout(consultarProgreso, 700);
                            }
                        };

                        consultarProgreso();

                        fetch(formSubirExcel.action, {
                            method: 'POST',
                            body: new FormData(formSubirExcel),
                            headers: { 'Accept': 'application/json' }
                        })
                            .then(async function (respuesta) {
                                const resultado = await respuesta.json();
                                if (!respuesta.ok) {
                                    throw new Error(resultado.message || 'El servidor no pudo completar la validación del Excel.');
                                }
                                if (!resultado.redirect) {
                                    throw new Error('El servidor no devolvió la vista de previsualización.');
                                }
                                detenerConsulta();
                                window.location.assign(resultado.redirect);
                            })
                            .catch(function (error) {
                                detenerConsulta();
                                progresoMensajeExcel.textContent = error.message;
                                progresoBarraExcel.classList.remove('progress-bar-animated', 'bg-success');
                                progresoBarraExcel.classList.add('bg-danger');
                                btnSubirExcel.disabled = false;
                                btnSubirExcel.classList.remove('disabled');
                                btnSubirExcel.innerHTML = textoOriginalSubir;
                            });
                    });
                }
            });
        </script>
    @endpush
</x-base-layout>
