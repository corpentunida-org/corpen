{{-- vista de previsualización de Excel - resources/views/asociados/excel-preview.blade.php --}}
<x-base-layout>
    <div class="task-index-wrapper exec-preview-board pb-5" style="background-color: #f8fafc; min-height: 100vh;">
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

        @php
            $totalEnMesa = count($filasProcesadas);
            $cantidadConflictos = collect($filasProcesadas)->filter(function ($fila) {
                return empty($fila['cedula']) || empty($fila['nombre1']) || empty($fila['apellido1']);
            })->count();
            $cantidadOmitidos = isset($errores) ? count($errores) : 0;
            $cantidadForzables = (int) ($cantidadForzables ?? 0);
            $totalConForzado = $totalEnMesa + $cantidadForzables;
        @endphp

        <!-- ==========================================
             CABECERA INEQUÍVOCA DE MESA DE CONFIRMACIÓN
             ========================================== -->
        <header class="bg-white border rounded-3 p-3 px-md-4 mb-3 shadow-none" style="border-color: #e2e8f0 !important; border-top: 3px solid #059669 !important;">
            <div class="d-flex flex-column flex-lg-row justify-content-between align-items-start align-items-lg-center gap-2">
                <div>
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                        <span class="badge bg-success-subtle text-success border border-success-subtle text-uppercase fw-bold" style="font-size: 0.66rem; letter-spacing: 0.6px;">
                            <i class="fas fa-shield-alt me-1"></i> Previsualización de Lote
                        </span>
                        <span class="text-muted small" style="font-size: 0.75rem;">
                            Sincronización <span class="mx-1">/</span> <strong class="text-dark">Mesa de Confirmación</strong>
                        </span>
                    </div>

                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <h1 class="h4 fw-bold m-0" style="color: #0f172a; letter-spacing: -0.4px;">
                            Mesa de Confirmación de Datos
                        </h1>
                        <span class="badge bg-light text-dark border font-monospace" style="font-size: 0.7rem;">
                            {{ number_format($totalEnMesa) }} en mesa
                        </span>
                    </div>
                </div>

                <div class="d-flex flex-wrap align-items-center gap-2">
                    <button type="button" id="btn-toggle-all-sections" class="btn btn-sm btn-light border text-secondary fw-semibold" style="font-size: 0.75rem;">
                        <i class="fas fa-compress-alt me-1"></i><span>Encoger todo</span>
                    </button>
                    <a href="{{ route('asociados.sincronizar.index') }}" class="btn btn-sm btn-light border text-danger fw-semibold" style="font-size: 0.75rem;">
                        <i class="fas fa-times me-1"></i>Cancelar Lote
                    </a>
                    <button type="button"
                        data-bs-toggle="modal"
                        data-bs-target="#confirmarLoteModal"
                        class="btn btn-sm btn-success fw-semibold px-3"
                        style="font-size: 0.75rem;"
                        {{ $totalEnMesa === 0 ? 'disabled' : '' }}>
                        <i class="fas fa-check-double me-1"></i>Revisar y aplicar cambios
                    </button>
                </div>
            </div>
        </header>

        {{-- REGISTROS OMITIDOS POR SEGURIDAD (ABIERTO POR DEFECTO SI HAY ERRORES) --}}
        @if($cantidadOmitidos > 0)
            <div class="card shadow-none border mb-3 rounded-3 overflow-hidden" style="border-color: #fde68a !important;">
                <div class="card-header bg-warning-subtle border-0 p-0">
                    <div class="d-flex flex-column flex-md-row align-items-stretch align-items-md-center justify-content-between px-3 px-md-4 py-2 gap-2">
                        <button type="button" class="sec-collapse-trigger text-start bg-warning-subtle border-0 p-0 d-flex align-items-center gap-2" data-bs-toggle="collapse" data-bs-target="#collapseOmitidos" aria-expanded="true" aria-controls="collapseOmitidos">
                            <span class="exec-sec-num bg-warning text-dark border-0">!</span>
                            <span class="text-dark fw-bold" style="font-size: 0.84rem;">
                                Registros omitidos por validación ({{ number_format($cantidadOmitidos) }})
                            </span>
                            <span class="text-muted small d-none d-lg-inline">· Errores de validación en columnas o duplicados</span>
                            <span class="sec-chevron-box text-dark ms-1"><i class="fas fa-chevron-down"></i></span>
                        </button>

                        @if($cantidadForzables > 0)
                            <form id="form-forzar-lote" action="{{ route('asociados.sincronizar.confirmar') }}" method="POST" class="d-inline" onsubmit="return confirm('¿Seguro que deseas saltar las validaciones y sobreescribir {{ number_format($totalConForzado) }} registros de todas maneras?');">
                                @csrf
                                <input type="hidden" name="forzar_sobreescritura" value="1">
                                <button type="submit" id="btn-forzar-sobreescritura" class="btn btn-sm btn-warning text-dark fw-bold border border-warning-subtle px-3" style="font-size: 0.75rem;">
                                    <i class="fas fa-forward me-1"></i>Saltar validación y sobreescribir de todas maneras ({{ number_format($totalConForzado) }})
                                </button>
                            </form>
                        @endif
                    </div>
                </div>

                <div id="collapseOmitidos" class="collapse show sec-collapsible-body">
                    <div class="card-body border-top bg-white p-3">
                        <ul class="mb-0 small text-dark ps-3" style="max-height: 220px; overflow-y: auto;">
                            @foreach($errores as $error)
                                <li class="mb-1">{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </div>
        @endif

        <!-- ==========================================
             SECCIÓN 01: RESUMEN DEL LOTE Y FILTRO DE CONFLICTOS (ENCOGIBLE)
             ========================================== -->
        <div class="card shadow-none border mb-3 rounded-3 overflow-hidden" style="border-color: #e2e8f0 !important;">
            <div class="card-header bg-white border-0 p-0">
                <button type="button" class="sec-collapse-trigger w-100 text-start bg-white border-0 py-2 px-3 px-md-4 d-flex align-items-center justify-content-between" data-bs-toggle="collapse" data-bs-target="#collapseLoteResumen" aria-expanded="true" aria-controls="collapseLoteResumen">
                    <div class="d-flex align-items-center gap-2">
                        <span class="exec-sec-num">01</span>
                        <span class="text-dark fw-bold" style="font-size: 0.85rem;">Resumen del Lote y Estado de Validación</span>
                    </div>
                    <div class="d-flex align-items-center gap-3">
                        <span class="text-muted small d-none d-md-inline">
                            Nuevos: <strong>{{ number_format($contadorNuevos) }}</strong> · Actualizar: <strong>{{ number_format($contadorActualizaciones) }}</strong> · Conflictos: <strong class="{{ $cantidadConflictos > 0 ? 'text-danger' : 'text-success' }}">{{ $cantidadConflictos }}</strong>
                        </span>
                        <span class="sec-chevron-box text-secondary"><i class="fas fa-chevron-down"></i></span>
                    </div>
                </button>
            </div>

            <div id="collapseLoteResumen" class="collapse show sec-collapsible-body">
                <div class="card-body border-top p-3">
                    <div class="row g-2 align-items-stretch">
                        <div class="col-md-4">
                            <div class="preview-kpi-box accent-emerald">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="pk-label">Nuevos a Crear</span>
                                    <span class="pk-tag tag-emerald">CREATE</span>
                                </div>
                                <div class="pk-val">{{ number_format($contadorNuevos) }}</div>
                                <small class="text-muted" style="font-size: 0.72rem;">Expedientes nuevos en maestro</small>
                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="preview-kpi-box accent-amber">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="pk-label">A Actualizar</span>
                                    <span class="pk-tag tag-amber">UPDATE</span>
                                </div>
                                <div class="pk-val">{{ number_format($contadorActualizaciones) }}</div>
                                <small class="text-muted" style="font-size: 0.72rem;">Cédulas existentes en maestro</small>
                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="preview-kpi-box {{ $cantidadConflictos > 0 ? 'accent-rose' : 'accent-emerald' }} d-flex flex-column justify-content-between">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="pk-label">Conflictos en Mesa</span>
                                    <span class="pk-tag {{ $cantidadConflictos > 0 ? 'tag-rose' : 'tag-emerald' }}">
                                        {{ $cantidadConflictos > 0 ? 'Revisar' : 'OK' }}
                                    </span>
                                </div>
                                <div class="d-flex align-items-center justify-content-between gap-2 mt-1">
                                    <span class="pk-val {{ $cantidadConflictos > 0 ? 'text-danger' : 'text-success' }}">{{ $cantidadConflictos }}</span>
                                    <button type="button" id="btnToggleConflictos"
                                        class="btn btn-sm {{ $cantidadConflictos > 0 ? 'btn-outline-danger' : 'btn-light border text-muted' }} fw-semibold py-1 px-2"
                                        style="font-size: 0.72rem;"
                                        {{ $cantidadConflictos == 0 ? 'disabled' : '' }}>
                                        <i class="fas fa-filter me-1"></i><span>Solo Conflictos</span>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ==========================================
             SECCIÓN 02: TABLA DE PREVISUALIZACIÓN Y CORRECCIÓN (ENCOGIBLE)
             ========================================== -->
        <form id="form-confirmar-lote" action="{{ route('asociados.sincronizar.confirmar') }}" method="POST">
            @csrf

            <div class="card shadow-none border rounded-3 overflow-hidden" style="border-color: #e2e8f0 !important;">
                <div class="card-header bg-white border-0 p-0">
                    <div class="d-flex flex-column flex-md-row justify-content-between align-items-stretch align-items-md-center px-3 px-md-4 py-2 gap-2">
                        <button type="button" class="sec-collapse-trigger text-start bg-white border-0 p-1 d-flex align-items-center gap-2" data-bs-toggle="collapse" data-bs-target="#collapseLoteTabla" aria-expanded="true" aria-controls="collapseLoteTabla">
                            <span class="exec-sec-num">02</span>
                            <span class="text-dark fw-bold" style="font-size: 0.85rem;">Detalle de Filas del Lote</span>
                            <span class="text-muted small d-none d-sm-inline">· Sincronización obligatoria con MaeTerceros</span>
                            <span class="sec-chevron-box text-secondary ms-1"><i class="fas fa-chevron-down"></i></span>
                        </button>

                        <button type="button"
                            data-bs-toggle="modal"
                            data-bs-target="#confirmarLoteModal"
                            class="btn btn-sm btn-dark fw-semibold px-3"
                            style="font-size: 0.74rem;"
                            {{ $totalEnMesa === 0 ? 'disabled' : '' }}>
                            <i class="fas fa-check-double me-1 text-success"></i>Confirmar Lote
                        </button>
                    </div>
                </div>

                <div id="collapseLoteTabla" class="collapse show sec-collapsible-body">
                    <div class="card-body border-top p-0">
                        <div class="table-responsive" style="max-height: 560px; overflow-y: auto;">
                            <table class="table table-hover align-middle m-0 ecm-table" id="tabla-previa">
                                <thead class="table-light text-uppercase sticky-top" style="font-size: 0.72rem; letter-spacing: 0.4px; z-index: 10;">
                                    <tr>
                                        <th class="ps-4 text-center" style="width: 8%;">Fila</th>
                                        <th style="width: 13%;">Estado</th>
                                        <th style="width: 17%;">Cédula</th>
                                        <th style="width: 28%;">Nombres y Apellidos</th>
                                        <th style="width: 19%;">Correo</th>
                                        <th class="pe-4" style="width: 15%;">Distrito</th>
                                    </tr>
                                </thead>
                                <tbody style="font-size: 0.83rem;">
                                    @forelse($filasProcesadas as $index => $fila)
                                        @php
                                            $tieneConflicto = empty($fila['cedula']) || empty($fila['nombre1']) || empty($fila['apellido1']);
                                        @endphp

                                        <tr class="{{ $tieneConflicto ? 'table-danger fila-conflicto' : 'fila-ok' }}">
                                            <td class="ps-4 text-center font-monospace">
                                                <span class="badge {{ $tieneConflicto ? 'bg-danger text-white' : 'bg-light text-dark border' }}">
                                                    #{{ $fila['linea'] }}
                                                </span>
                                            </td>

                                            <td class="text-nowrap">
                                                @if($tieneConflicto)
                                                    <span class="badge bg-danger text-white" style="font-size: 0.68rem;">
                                                        <i class="fas fa-exclamation-triangle me-1"></i>CONFLICTO
                                                    </span>
                                                @elseif($fila['accion'] == 'CREATE')
                                                    <span class="badge bg-success-subtle text-success border border-success-subtle" style="font-size: 0.68rem;">
                                                        NUEVO
                                                    </span>
                                                @else
                                                    <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle" style="font-size: 0.68rem;">
                                                        ACTUALIZAR
                                                    </span>
                                                @endif
                                            </td>

                                            <td>
                                                @if($tieneConflicto)
                                                    <div class="input-group input-group-sm">
                                                        <input type="text" name="correcciones[{{ $index }}][cedula]" class="form-control border-danger text-danger fw-bold font-monospace" value="{{ $fila['cedula'] ?? '' }}" placeholder="Cédula">
                                                    </div>
                                                    <input type="hidden" name="correcciones[{{ $index }}][linea]" value="{{ $fila['linea'] }}">
                                                @else
                                                    <span class="fw-bold font-monospace text-dark">{{ $fila['cedula'] }}</span>
                                                @endif
                                            </td>

                                            <td>
                                                @if($tieneConflicto)
                                                    <div class="input-group input-group-sm">
                                                        <input type="text" name="correcciones[{{ $index }}][nombre1]" class="form-control border-danger" value="{{ $fila['nombre1'] ?? '' }}" placeholder="1er Nombre">
                                                        <input type="text" name="correcciones[{{ $index }}][apellido1]" class="form-control border-danger" value="{{ $fila['apellido1'] ?? '' }}" placeholder="1er Apellido">
                                                    </div>
                                                @else
                                                    <span class="fw-semibold text-dark">
                                                        {{ trim(($fila['nombre1'] ?? '') . ' ' . ($fila['nombre2'] ?? '') . ' ' . ($fila['apellido1'] ?? '') . ' ' . ($fila['apellido2'] ?? '')) }}
                                                    </span>
                                                @endif
                                            </td>

                                            <td>
                                                <div class="text-truncate text-muted small" style="max-width: 185px;">
                                                    {{ !empty($fila['correo_pastor']) ? $fila['correo_pastor'] : '—' }}
                                                </div>
                                            </td>

                                            <td class="pe-4 text-nowrap">
                                                <span class="text-muted small font-monospace">
                                                    {{ $fila['distrito_actual'] ?? '—' }}
                                                </span>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="6" class="text-center py-4 text-muted small">
                                                <i class="fas fa-exclamation-circle text-warning me-1"></i>
                                                No hay registros válidos listos para aplicar. Revisa los errores en el panel superior, corrige el archivo Excel o usa el botón de saltar validación si deseas sobreescribir de todas maneras.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="card-footer bg-white border-top py-2 px-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <span class="text-muted small" style="font-size: 0.75rem;">
                            Total en lote: <strong class="text-dark">{{ number_format($totalEnMesa) }}</strong> registros
                        </span>
                        @if($totalEnMesa === 0)
                            <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-2 py-1" style="font-size: 0.72rem;">
                                Sin registros válidos para procesar
                            </span>
                        @elseif($cantidadConflictos > 0)
                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2 py-1" style="font-size: 0.72rem;">
                                {{ $cantidadConflictos }} por corregir
                            </span>
                        @else
                            <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1" style="font-size: 0.72rem;">
                                Lote listo para procesar
                            </span>
                        @endif
                    </div>
                </div>
            </div>
        </form>
    </div>

    <!-- MODAL DE CONFIRMACIÓN DE LOTE -->
    <div class="modal fade" id="confirmarLoteModal" tabindex="-1" aria-labelledby="confirmarLoteModalLabel" aria-hidden="true" data-bs-backdrop="static">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header bg-dark text-white">
                    <h5 class="modal-title fs-6 fw-bold" id="confirmarLoteModalLabel">
                        <i class="fas fa-clipboard-check me-2 text-success"></i> Confirmar cambios del lote
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body small">
                    <p class="mb-2 text-dark">Se procesarán <strong>{{ number_format($totalEnMesa) }}</strong> asociados:</p>
                    <ul class="mb-3">
                        <li><strong>{{ number_format($contadorNuevos) }}</strong> asociados nuevos.</li>
                        <li><strong>{{ number_format($contadorActualizaciones) }}</strong> asociados existentes por actualizar.</li>
                    </ul>
                    <p class="mb-2 text-dark">En la Base Maestra de Terceros (<strong>MaeTerceros</strong>):</p>
                    <ul class="mb-3">
                        <li><strong>{{ number_format($tercerosExistentesCount) }}</strong> terceros ya existen y se actualizarán.</li>
                        <li><strong>{{ number_format($tercerosACrearCount) }}</strong> terceros no existen y se crearán.</li>
                    </ul>
                    <p class="text-muted mb-0">La sincronización con terceros es obligatoria al aplicar el lote.</p>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-sm btn-light border px-3" data-bs-dismiss="modal">
                        Volver a revisar
                    </button>
                    <button type="submit" form="form-confirmar-lote" id="btn-confirmar-lote-submit" class="btn btn-sm btn-success px-4 fw-bold" {{ $totalEnMesa === 0 ? 'disabled' : '' }}>
                        <i class="fas fa-check-double me-1"></i> Confirmar y aplicar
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

        .preview-kpi-box {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 7px;
            padding: 0.65rem 0.85rem;
            height: 100%;
        }
        .preview-kpi-box.accent-emerald { border-top: 2px solid #059669; }
        .preview-kpi-box.accent-amber   { border-top: 2px solid #d97706; }
        .preview-kpi-box.accent-rose    { border-top: 2px solid #e11d48; }

        .pk-label {
            font-size: 0.68rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            color: #64748b;
        }
        .pk-tag {
            font-size: 0.63rem;
            font-weight: 600;
            padding: 1px 6px;
            border-radius: 4px;
            background: #f1f5f9;
            color: #475569;
        }
        .pk-tag.tag-emerald { background: #ecfdf5; color: #047857; }
        .pk-tag.tag-amber   { background: #fffbeb; color: #b45309; }
        .pk-tag.tag-rose    { background: #fff1f2; color: #be123c; }
        .pk-val {
            font-size: 1.3rem;
            font-weight: 700;
            color: #0f172a;
            line-height: 1.15;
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

                // Filtro visual de conflictos
                const btnToggle = document.getElementById('btnToggleConflictos');
                let mostrandoSoloConflictos = false;

                if (btnToggle) {
                    btnToggle.addEventListener('click', function () {
                        if (this.hasAttribute('disabled')) return;
                        mostrandoSoloConflictos = !mostrandoSoloConflictos;
                        const filasOk = document.querySelectorAll('.fila-ok');
                        const span = this.querySelector('span');

                        if (mostrandoSoloConflictos) {
                            filasOk.forEach(fila => fila.style.display = 'none');
                            if (span) span.textContent = 'Mostrar Todos';
                            this.classList.replace('btn-outline-danger', 'btn-danger');
                        } else {
                            filasOk.forEach(fila => fila.style.display = '');
                            if (span) span.textContent = 'Solo Conflictos';
                            this.classList.replace('btn-danger', 'btn-outline-danger');
                        }
                    });
                }

                // Evitar doble envío y restaurar botones si vuelve atrás (bfcache)
                const confirmSubmitBtn = document.getElementById('btn-confirmar-lote-submit');
                const loteForm = document.getElementById('form-confirmar-lote');
                const forzarForm = document.getElementById('form-forzar-lote');
                const forzarBtn = document.getElementById('btn-forzar-sobreescritura');
                const textoOriginalForzar = forzarBtn ? forzarBtn.innerHTML : '';
                const loteVacio = {{ $totalEnMesa === 0 ? 'true' : 'false' }};

                function resetLoteButtons() {
                    if (confirmSubmitBtn && !loteVacio) {
                        confirmSubmitBtn.disabled = false;
                        confirmSubmitBtn.classList.remove('disabled');
                    }
                    if (forzarBtn) {
                        forzarBtn.disabled = false;
                        forzarBtn.classList.remove('disabled');
                        forzarBtn.innerHTML = textoOriginalForzar;
                    }
                }
                resetLoteButtons();
                window.addEventListener('pageshow', resetLoteButtons);

                if (loteForm && confirmSubmitBtn) {
                    loteForm.addEventListener('submit', function () {
                        confirmSubmitBtn.disabled = true;
                        confirmSubmitBtn.classList.add('disabled');
                    });
                }

                if (forzarForm && forzarBtn) {
                    forzarForm.addEventListener('submit', function () {
                        forzarBtn.disabled = true;
                        forzarBtn.classList.add('disabled');
                        forzarBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i> Sobreescribiendo lote...';
                    });
                }
            });
        </script>
    @endpush
</x-base-layout>
