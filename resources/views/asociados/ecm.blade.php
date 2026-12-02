<x-base-layout>
    <div class="task-index-wrapper exec-ecm-board pb-5" style="background-color: #f8fafc; min-height: 100vh;">
        <!-- ==========================================
             MENÚ SUPERIOR MINIMALISTA DEL MÓDULO ECM
             ========================================== -->
        <nav aria-label="Navegación Módulo ECM" class="ecm-top-menubar d-flex flex-wrap align-items-center justify-content-between gap-2 pb-2 mb-3 border-bottom no-print">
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
             CABECERA INEQUÍVOCA DE ARCHIVO Y ECM
             ========================================== -->
        <header class="bg-white border rounded-3 p-3 px-md-4 mb-3 shadow-none no-print" style="border-color: #e2e8f0 !important; border-top: 3px solid #0f172a !important;">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-2">
                <div>
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                        <span class="badge bg-light text-dark border text-uppercase fw-bold" style="font-size: 0.66rem; letter-spacing: 0.6px;">
                            <i class="fas fa-server me-1 text-secondary"></i> Archivo y ECM
                        </span>
                        <span class="text-muted small" style="font-size: 0.75rem;">
                            ECM <span class="mx-1">/</span> <strong class="text-dark">Expedientes y Digitalización</strong>
                        </span>
                    </div>

                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <h1 class="h4 fw-bold m-0" style="color: #0f172a; letter-spacing: -0.4px;">
                            Control de Archivo Físico y Digital
                        </h1>
                        <span class="badge bg-light text-dark border font-monospace" style="font-size: 0.7rem;">
                            {{ number_format($asociados->total()) }} expedientes
                        </span>
                    </div>
                </div>

                <div class="d-flex flex-wrap align-items-center gap-2">
                    <button type="button" id="btn-toggle-all-sections" class="btn btn-sm btn-light border text-secondary fw-semibold" style="font-size: 0.75rem;">
                        <i class="fas fa-compress-alt me-1"></i><span>Encoger todo</span>
                    </button>
                    <button type="button" class="btn btn-sm btn-light border text-dark fw-semibold" onclick="window.print()" style="font-size: 0.75rem;">
                        <i class="fas fa-print me-1 text-muted"></i>Imprimir
                    </button>
                    <a href="{{ route('asociados.maestro.index') }}" class="btn btn-sm btn-dark fw-semibold px-3" style="font-size: 0.75rem;">
                        <i class="fas fa-address-book me-1 text-info"></i>Directorio General
                    </a>
                </div>
            </div>
        </header>

        <!-- ==========================================
             SECCIÓN 01: INDICADORES DE ARCHIVO Y ECM (ENCOGIBLE)
             ========================================== -->
        @php
            $baseEcm = max(1, (int) $digitalizadosEcm + (int) $pendientesArchivo);
            $pctEcm = round(((int) $digitalizadosEcm / $baseEcm) * 100);
            $pctVal = (int) $digitalizadosEcm > 0 ? round(((int) $validados / (int) $digitalizadosEcm) * 100) : 0;
        @endphp

        <div class="card shadow-none border mb-3 rounded-3 overflow-hidden" style="border-color: #e2e8f0 !important;">
            <div class="card-header bg-white border-0 p-0">
                <button type="button" class="sec-collapse-trigger w-100 text-start bg-white border-0 py-2 px-3 px-md-4 d-flex align-items-center justify-content-between" data-bs-toggle="collapse" data-bs-target="#collapseEcmMetrics" aria-expanded="true" aria-controls="collapseEcmMetrics">
                    <div class="d-flex align-items-center gap-2">
                        <span class="exec-sec-num">01</span>
                        <span class="text-dark fw-bold" style="font-size: 0.85rem;">Indicadores de Digitalización y Radicación</span>
                    </div>
                    <div class="d-flex align-items-center gap-3">
                        <span class="text-muted small d-none d-md-inline">
                            ECM: <strong>{{ number_format($digitalizadosEcm) }}</strong> · Validados: <strong>{{ number_format($validados) }}</strong> · Sin radicado: <strong>{{ number_format($pendientesArchivo) }}</strong>
                        </span>
                        <span class="sec-chevron-box text-secondary"><i class="fas fa-chevron-down"></i></span>
                    </div>
                </button>
            </div>

            <div id="collapseEcmMetrics" class="collapse show sec-collapsible-body">
                <div class="card-body border-top p-3">
                    <div class="row g-2">
                        <div class="col-md-4">
                            <div class="ecm-kpi-box accent-sky">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="ecm-kpi-label">Volumen Digitalizado (ECM)</span>
                                    <span class="ecm-kpi-tag">Indexados</span>
                                </div>
                                <div class="ecm-kpi-val">{{ number_format($digitalizadosEcm) }}</div>
                                <small class="text-muted" style="font-size: 0.72rem;">Expedientes cargados en plataforma ECM</small>
                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="ecm-kpi-box accent-emerald">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="ecm-kpi-label">Validados por Auditoría</span>
                                    <span class="ecm-kpi-tag tag-emerald">{{ $pctVal }}% de ECM</span>
                                </div>
                                <div class="ecm-kpi-val">{{ number_format($validados) }}</div>
                                <small class="text-muted" style="font-size: 0.72rem;">Aprobados en control de archivo</small>
                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="ecm-kpi-box accent-amber">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="ecm-kpi-label">Sin Radicación Física</span>
                                    <span class="ecm-kpi-tag tag-amber">Pendientes</span>
                                </div>
                                <div class="ecm-kpi-val">{{ number_format($pendientesArchivo) }}</div>
                                <small class="text-muted" style="font-size: 0.72rem;">Sin número de radicado asignado</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ==========================================
             SECCIÓN 02: FILTROS Y REPOSITORIO DE EXPEDIENTES (ENCOGIBLE)
             ========================================== -->
        <div class="card shadow-none border rounded-3 overflow-hidden" style="border-color: #e2e8f0 !important;">
            <div class="card-header bg-white border-0 p-0">
                <div class="d-flex flex-column flex-xl-row justify-content-between align-items-stretch align-items-xl-center px-3 px-md-4 py-2 gap-2">
                    <button type="button" class="sec-collapse-trigger text-start bg-white border-0 p-1 d-flex align-items-center gap-2" data-bs-toggle="collapse" data-bs-target="#collapseEcmTable" aria-expanded="true" aria-controls="collapseEcmTable">
                        <span class="exec-sec-num">02</span>
                        <span class="text-dark fw-bold" style="font-size: 0.85rem;">Repositorio de Expedientes y Trazabilidad</span>
                        @if(request()->anyFilled(['radicado', 'search', 'estado_digitalizacion']))
                            <span class="badge bg-dark text-white ms-1" style="font-size: 0.68rem;">Filtrado</span>
                        @endif
                        <span class="sec-chevron-box text-secondary ms-1"><i class="fas fa-chevron-down"></i></span>
                    </button>

                    <form action="{{ url()->current() }}" method="GET" class="d-flex flex-wrap align-items-center gap-2 no-print">
                        <div class="input-group input-group-sm" style="width: 175px;">
                            <span class="input-group-text bg-light text-muted border-end-0"><i class="fas fa-barcode"></i></span>
                            <input type="text" name="radicado" class="form-control border-start-0 font-monospace" placeholder="Radicado exacto" value="{{ request('radicado') }}">
                        </div>

                        <div class="input-group input-group-sm" style="width: 215px;">
                            <span class="input-group-text bg-light text-muted border-end-0"><i class="fas fa-search"></i></span>
                            <input type="text" name="search" class="form-control border-start-0" placeholder="Cédula o nombre..." value="{{ request('search') }}">
                        </div>

                        <select name="estado_digitalizacion" class="form-select form-select-sm text-dark" style="width: 165px;">
                            <option value="">Estado ECM</option>
                            <option value="1" {{ request('estado_digitalizacion') == '1' ? 'selected' : '' }}>Cargados ECM</option>
                            <option value="0" {{ request('estado_digitalizacion') == '0' ? 'selected' : '' }}>Sin Cargar ECM</option>
                        </select>

                        <button type="submit" class="btn btn-sm btn-dark fw-semibold px-3">
                            <i class="fas fa-filter me-1"></i>Filtrar
                        </button>

                        @if(request()->anyFilled(['radicado', 'search', 'estado_digitalizacion']))
                            <a href="{{ url()->current() }}" class="btn btn-sm btn-light border text-danger" title="Limpiar filtros">
                                <i class="fas fa-times"></i>
                            </a>
                        @endif
                    </form>
                </div>
            </div>

            <div id="collapseEcmTable" class="collapse show sec-collapsible-body">
                <div class="card-body border-top p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle m-0 ecm-table">
                            <thead class="table-light text-uppercase" style="font-size: 0.72rem; letter-spacing: 0.5px;">
                                <tr>
                                    <th class="ps-4">Radicado / Link ECM</th>
                                    <th>Titular del Expediente</th>
                                    <th>Ubicación Topográfica</th>
                                    <th>Progreso Digital (ECM)</th>
                                    <th>Custodia</th>
                                    <th class="text-end pe-4">Acciones</th>
                                </tr>
                            </thead>
                            <tbody style="font-size: 0.84rem;">
                                @forelse($asociados as $asociado)
                                    @php
                                        $score = 0;
                                        if($asociado->escaneado) $score += 33;
                                        if($asociado->cargado_ecm) $score += 33;
                                        if($asociado->validado_archivo) $score += 34;

                                        $progressColor = $score == 100 ? 'bg-success' : ($score > 30 ? 'bg-warning' : 'bg-danger');
                                        $textColor     = $score == 100 ? 'text-success' : ($score > 30 ? 'text-warning' : 'text-danger');
                                        $iniciales     = strtoupper(substr($asociado->nombre1, 0, 1) . substr($asociado->apellido1, 0, 1));
                                    @endphp
                                    <tr>
                                        <td class="ps-4 text-nowrap">
                                            <div class="d-flex align-items-center">
                                                <div class="radicado-icon me-2 {{ $asociado->radicado ? 'bg-light text-dark border' : 'bg-danger-subtle text-danger' }}">
                                                    <i class="fas {{ $asociado->ubicacion_ecm_link ? 'fa-link' : 'fa-barcode' }}"></i>
                                                </div>
                                                <div>
                                                    @if($asociado->ubicacion_ecm_link)
                                                        <a href="{{ $asociado->ubicacion_ecm_link }}" target="_blank" rel="noopener noreferrer" class="fw-bold text-dark text-decoration-none d-block font-monospace" data-bs-toggle="tooltip" title="Abrir en Plataforma ECM">
                                                            {{ $asociado->radicado ?: 'VER DOCUMENTO' }} <i class="fas fa-external-link-alt ms-1 text-muted" style="font-size: 0.68rem;"></i>
                                                        </a>
                                                    @else
                                                        <span class="fw-bold {{ $asociado->radicado ? 'text-dark font-monospace' : 'text-muted' }} d-block">
                                                            {{ $asociado->radicado ?: 'SIN ASIGNAR' }}
                                                        </span>
                                                    @endif
                                                    <small class="text-muted font-monospace" style="font-size: 0.7rem;">#{{ str_pad($asociado->id, 5, '0', STR_PAD_LEFT) }}</small>
                                                </div>
                                            </div>
                                        </td>

                                        <td>
                                            <div class="d-flex align-items-center">
                                                <div class="avatar-circle me-3">{{ $iniciales }}</div>
                                                <div>
                                                    <a href="{{ route('asociados.maestro.show', $asociado->id) }}" class="fw-bold text-dark text-decoration-none d-block">
                                                        {{ $asociado->nombre_completo }}
                                                    </a>
                                                    <small class="text-muted font-monospace">{{ $asociado->cedula }}</small>
                                                </div>
                                            </div>
                                        </td>

                                        <td class="text-nowrap">
                                            <div style="font-size: 0.78rem;">
                                                <span class="text-muted">Caja:</span> <strong class="text-dark font-monospace">{{ $asociado->numero_caja ?: '--' }}</strong>
                                                <span class="mx-1 text-muted">·</span>
                                                <span class="text-muted">Carpeta:</span> <strong class="text-dark">{{ $asociado->ubicacion_carpeta ?: '--' }}</strong>
                                            </div>
                                            <small class="text-muted">{{ $asociado->cantidad_folios ?? 0 }} folios · {{ $asociado->estado_conservacion ?: 'Sin evaluar' }}</small>
                                        </td>

                                        <td style="min-width: 165px;">
                                            <div class="d-flex justify-content-between align-items-center mb-1">
                                                <span class="small text-muted">Avance ECM</span>
                                                <span class="small fw-bold {{ $textColor }}" style="font-variant-numeric: tabular-nums;">{{ $score }}%</span>
                                            </div>
                                            <div class="progress" style="height: 5px; background-color: #f1f5f9;" data-bs-toggle="tooltip" title="Escaneado: {{ $asociado->escaneado ? 'Sí' : 'No' }} | Cargado ECM: {{ $asociado->cargado_ecm ? 'Sí' : 'No' }} | Validado: {{ $asociado->validado_archivo ? 'Sí' : 'No' }}">
                                                <div class="progress-bar {{ $progressColor }}" role="progressbar" style="width: {{ $score }}%" aria-valuenow="{{ $score }}" aria-valuemin="0" aria-valuemax="100"></div>
                                            </div>
                                        </td>

                                        <td class="text-nowrap">
                                            <span class="d-block fw-semibold text-dark" style="font-size: 0.82rem;">{{ $asociado->custodia_actual ?: 'Archivo Central' }}</span>
                                            <small class="text-muted">{{ $asociado->fecha_ingreso_archivo ? $asociado->fecha_ingreso_archivo->format('d/m/Y') : 'Sin fecha' }}</small>
                                        </td>

                                        <td class="text-end pe-4 text-nowrap no-print">
                                            <div class="btn-group btn-group-sm" role="group">
                                                <a href="{{ route('asociados.maestro.show', $asociado->id) }}" class="btn btn-light border" title="Auditar Expediente">
                                                    <i class="fas fa-eye text-dark"></i>
                                                </a>
                                                <a href="{{ route('asociados.maestro.edit', $asociado->id) }}" class="btn btn-light border" title="Editar Carpeta y ECM">
                                                    <i class="fas fa-pen text-secondary"></i>
                                                </a>
                                                @if($asociado->ubicacion_ecm_link)
                                                    <a href="{{ $asociado->ubicacion_ecm_link }}" target="_blank" rel="noopener noreferrer" class="btn btn-light border" title="Ver en Plataforma ECM">
                                                        <i class="fas fa-external-link-alt text-primary"></i>
                                                    </a>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="text-center py-5">
                                            <div class="py-3">
                                                <i class="fas fa-folder-open text-muted mb-2 d-block" style="font-size: 2rem; opacity: 0.5;"></i>
                                                <h6 class="text-dark fw-bold mb-1">Sin Resultados</h6>
                                                <p class="text-muted small mb-3">No existen expedientes que coincidan con los filtros actuales.</p>
                                                @if(request()->anyFilled(['radicado', 'search', 'estado_digitalizacion']))
                                                    <a href="{{ url()->current() }}" class="btn btn-sm btn-outline-dark">Limpiar Filtros</a>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                @if($asociados->hasPages())
                    <div class="card-footer bg-white border-top py-2 px-4 d-flex flex-column flex-sm-row justify-content-between align-items-center gap-2 no-print">
                        <small class="text-muted" style="font-size: 0.75rem;">
                            Mostrando {{ $asociados->firstItem() }} a {{ $asociados->lastItem() }} de {{ $asociados->total() }} expedientes
                        </small>
                        <div>
                            {{ $asociados->links() }}
                        </div>
                    </div>
                @endif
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

        .ecm-kpi-box {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 7px;
            padding: 0.65rem 0.85rem;
            height: 100%;
        }
        .ecm-kpi-box.accent-sky     { border-top: 2px solid #0284c7; }
        .ecm-kpi-box.accent-emerald { border-top: 2px solid #059669; }
        .ecm-kpi-box.accent-amber   { border-top: 2px solid #d97706; }

        .ecm-kpi-label {
            font-size: 0.68rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            color: #64748b;
        }
        .ecm-kpi-tag {
            font-size: 0.64rem;
            font-weight: 600;
            padding: 1px 6px;
            border-radius: 4px;
            background: #f1f5f9;
            color: #475569;
            font-variant-numeric: tabular-nums;
        }
        .ecm-kpi-tag.tag-emerald { background: #ecfdf5; color: #047857; }
        .ecm-kpi-tag.tag-amber   { background: #fffbeb; color: #b45309; }
        .ecm-kpi-val {
            font-size: 1.35rem;
            font-weight: 700;
            color: #0f172a;
            line-height: 1.15;
            font-variant-numeric: tabular-nums;
        }
    </style>

    @include('asociados.partials.styles')

    @push('scripts')
        <script>
            document.addEventListener("DOMContentLoaded", function () {
                const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
                tooltipTriggerList.map(function (tooltipTriggerEl) {
                    return new bootstrap.Tooltip(tooltipTriggerEl);
                });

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
            });
        </script>
    @endpush
</x-base-layout>
