<x-base-layout>
    <div class="task-index-wrapper exec-show-board pb-5" style="background-color: #f8fafc; min-height: 100vh;">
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
            $soportesMap = [
                'Form. Afiliación' => $maeAsociado->doc_formulario_afiliacion ?? 'Pendiente',
                'Habeas Data'      => $maeAsociado->doc_autorizacion_datos ?? 'Pendiente',
                'CC Pastor'        => $maeAsociado->doc_cedula_pastor ?? 'Pendiente',
                'CC Esposa'        => $maeAsociado->doc_cedula_esposa ?? 'Pendiente',
                'Licencia'         => $maeAsociado->doc_licencia_pastoral ?? 'Pendiente',
                'Reg. Matrimonio'  => $maeAsociado->doc_registro_matrimonio ?? 'Pendiente',
                'ID Hijos'         => $maeAsociado->doc_id_hijos ?? 'Pendiente',
            ];
            $soportesOkCount = collect($soportesMap)->filter(fn($v) => strtolower(trim((string)$v)) === 'entregado')->count();
            $soportesTotal   = count($soportesMap);
        @endphp

        <!-- ==========================================
             CABECERA INEQUÍVOCA DE FICHA DE AUDITORÍA (SOLO LECTURA)
             ========================================== -->
        <header class="bg-white border rounded-3 p-3 px-md-4 mb-3 shadow-none" style="border-color: #e2e8f0 !important; border-top: 3px solid #0f172a !important;">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-2">
                <div>
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                        <span class="badge bg-light text-dark border text-uppercase fw-bold" style="font-size: 0.66rem; letter-spacing: 0.6px;">
                            <i class="fas fa-eye me-1 text-secondary"></i> Ficha de Auditoría
                        </span>
                        <span class="text-muted small" style="font-size: 0.75rem;">
                            Expedientes <span class="mx-1">/</span>
                            <button type="button" class="btn btn-link p-0 text-decoration-none font-monospace text-dark fw-semibold copy-inline-btn" data-copy="{{ $maeAsociado->cedula }}" title="Copiar cédula" style="font-size: 0.75rem;">
                                {{ $maeAsociado->cedula }} <i class="far fa-copy text-muted ms-1"></i>
                            </button>
                            <span class="mx-1">/</span> <strong class="text-dark">Detalle</strong>
                        </span>
                    </div>

                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <h1 class="h4 fw-bold m-0" style="color: #0f172a; letter-spacing: -0.4px;">
                            {{ $maeAsociado->nombre_completo }}
                        </h1>
                        <span class="badge {{ $maeAsociado->estado == 'Activo' ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' }} fw-semibold" style="font-size: 0.68rem;">
                            {{ strtoupper($maeAsociado->estado ?? 'ACTIVO') }}
                        </span>
                        <span class="badge bg-light text-dark border font-monospace" style="font-size: 0.68rem;">
                            Radicado: {{ $maeAsociado->radicado ?: 'SIN ASIGNAR' }}
                        </span>
                    </div>
                </div>

                <div class="d-flex flex-wrap align-items-center gap-2">
                    <span class="text-muted small me-1">
                        Soportes: <strong class="{{ $soportesOkCount === $soportesTotal ? 'text-success' : 'text-dark' }}">{{ $soportesOkCount }} / {{ $soportesTotal }}</strong>
                    </span>
                    <button type="button" id="btn-toggle-all-sections" class="btn btn-sm btn-light border text-secondary fw-semibold" style="font-size: 0.75rem;">
                        <i class="fas fa-expand-alt me-1"></i><span>Expandir todo</span>
                    </button>
                    <a href="{{ route('asociados.maestro.index') }}" class="btn btn-sm btn-light border text-dark fw-semibold" style="font-size: 0.75rem;">
                        <i class="fas fa-arrow-left me-1 text-muted"></i>Volver
                    </a>
                    <a href="{{ route('asociados.maestro.edit', $maeAsociado->id) }}" class="btn btn-sm btn-dark fw-semibold px-3" style="font-size: 0.75rem;">
                        <i class="fas fa-pen me-1 text-warning"></i>Editar Expediente
                    </a>
                </div>
            </div>
        </header>

        {{-- Alerta de éxito tras actualizar --}}
        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show border-0 border-start border-success border-3 py-2 px-3 small" role="alert">
                <i class="fas fa-check-circle me-1"></i> {{ session('success') }}
                <button type="button" class="btn-close btn-sm" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        <!-- =========================================================================
             SECCIÓN 01: IDENTIDAD Y DEMOGRÁFICOS (ENCOGIDA POR DEFECTO)
             ========================================================================= -->
        <div class="card shadow-none border mb-2 rounded-3 overflow-hidden" style="border-color: #e2e8f0 !important;">
            <div class="card-header bg-white border-0 p-0">
                <button type="button" class="sec-collapse-trigger w-100 text-start bg-white border-0 py-3 px-3 px-md-4 d-flex align-items-center justify-content-between collapsed" data-bs-toggle="collapse" data-bs-target="#collapseShow01" aria-expanded="false" aria-controls="collapseShow01">
                    <div class="d-flex align-items-center gap-3">
                        <span class="exec-sec-num">01</span>
                        <div>
                            <span class="text-dark fw-bold d-block" style="font-size: 0.92rem;">Identidad y Demográficos</span>
                            <span class="text-muted" style="font-size: 0.76rem;">Documento de identidad, fecha de nacimiento y estado civil</span>
                        </div>
                    </div>
                    <div class="d-flex align-items-center gap-3">
                        <span class="text-muted small d-none d-md-inline">CC {{ $maeAsociado->cedula }} · {{ $maeAsociado->estado_civil ?? 'Sin estado civil' }}</span>
                        <span class="sec-chevron-box text-secondary"><i class="fas fa-chevron-down"></i></span>
                    </div>
                </button>
            </div>

            <div id="collapseShow01" class="collapse sec-collapsible-body">
                <div class="card-body border-top p-4 bg-white">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <div class="readonly-field-box">
                                <span class="readonly-label">Cédula y Expedición</span>
                                <div class="readonly-val font-monospace text-dark">{{ $maeAsociado->cedula }}</div>
                                <small class="text-muted d-block mt-1">
                                    {{ $maeAsociado->ciudad?->nombre ?? $maeAsociado->lugar_expedicion_cedula ?? 'Lugar N/A' }}
                                    ({{ $maeAsociado->fecha_expedicion ? $maeAsociado->fecha_expedicion->format('d/m/Y') : 'Fecha N/A' }})
                                </small>
                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="readonly-field-box">
                                <span class="readonly-label">Nombre Completo</span>
                                <div class="readonly-val text-dark">{{ $maeAsociado->nombre_completo }}</div>
                                <small class="text-muted d-block mt-1">Registro maestro de asociado</small>
                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="readonly-field-box">
                                <span class="readonly-label">Nacimiento y Estado Civil</span>
                                <div class="readonly-val text-dark">
                                    {{ $maeAsociado->fecha_nacimiento ? $maeAsociado->fecha_nacimiento->format('d/m/Y') : 'N/A' }}
                                    @if($maeAsociado->fecha_nacimiento)
                                        <span class="text-muted fw-normal small">({{ $maeAsociado->fecha_nacimiento->age }} años)</span>
                                    @endif
                                </div>
                                <small class="text-muted d-block mt-1">Estado civil: <strong class="text-dark">{{ $maeAsociado->estado_civil ?? 'N/A' }}</strong></small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- =========================================================================
             SECCIÓN 02: CONTACTO Y NÚCLEO FAMILIAR (ENCOGIDA POR DEFECTO)
             ========================================================================= -->
        <div class="card shadow-none border mb-2 rounded-3 overflow-hidden" style="border-color: #e2e8f0 !important;">
            <div class="card-header bg-white border-0 p-0">
                <button type="button" class="sec-collapse-trigger w-100 text-start bg-white border-0 py-3 px-3 px-md-4 d-flex align-items-center justify-content-between collapsed" data-bs-toggle="collapse" data-bs-target="#collapseShow02" aria-expanded="false" aria-controls="collapseShow02">
                    <div class="d-flex align-items-center gap-3">
                        <span class="exec-sec-num">02</span>
                        <div>
                            <span class="text-dark fw-bold d-block" style="font-size: 0.92rem;">Contacto y Núcleo Familiar</span>
                            <span class="text-muted" style="font-size: 0.76rem;">Canales del asociado y datos registrados del cónyuge</span>
                        </div>
                    </div>
                    <div class="d-flex align-items-center gap-3">
                        <span class="text-muted small d-none d-md-inline">
                            {{ $maeAsociado->whatsapp ?: ($maeAsociado->celular_pastor ?: 'Sin teléfono') }}
                            @if($maeAsociado->nombre_esposa) · Cónyuge registrado @endif
                        </span>
                        <span class="sec-chevron-box text-secondary"><i class="fas fa-chevron-down"></i></span>
                    </div>
                </button>
            </div>

            <div id="collapseShow02" class="collapse sec-collapsible-body">
                <div class="card-body border-top p-4 bg-white">
                    <h6 class="text-uppercase text-muted fw-bold mb-3" style="font-size: 0.72rem; letter-spacing: 0.6px;">Contacto del Asociado</h6>
                    <div class="row g-3 mb-4">
                        <div class="col-md-4">
                            <div class="readonly-field-box">
                                <span class="readonly-label">Correo Electrónico</span>
                                <div class="readonly-val text-dark">{{ $maeAsociado->correo_pastor ?? 'N/A' }}</div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="readonly-field-box">
                                <span class="readonly-label">Celular Principal</span>
                                <div class="readonly-val font-monospace text-dark">{{ $maeAsociado->celular_pastor ?? 'N/A' }}</div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="readonly-field-box">
                                <span class="readonly-label">WhatsApp</span>
                                <div class="readonly-val font-monospace text-dark">
                                    {{ $maeAsociado->whatsapp ?? 'N/A' }}
                                    @if($maeAsociado->whatsapp)
                                        <a href="https://wa.me/57{{ preg_replace('/[^0-9]/', '', $maeAsociado->whatsapp) }}" target="_blank" rel="noopener noreferrer" class="ms-2 text-success small text-decoration-none" title="Abrir chat en WhatsApp">
                                            <i class="fab fa-whatsapp"></i> Chat
                                        </a>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>

                    <h6 class="text-uppercase text-muted fw-bold mb-3 pt-2 border-top" style="font-size: 0.72rem; letter-spacing: 0.6px;">Núcleo Familiar (Cónyuge)</h6>
                    <div class="row g-3">
                        <div class="col-md-4">
                            <div class="readonly-field-box">
                                <span class="readonly-label">Nombre Esposa</span>
                                <div class="readonly-val text-dark">{{ $maeAsociado->nombre_esposa ?? 'N/A' }}</div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="readonly-field-box">
                                <span class="readonly-label">Cédula Esposa</span>
                                <div class="readonly-val font-monospace text-dark">{{ $maeAsociado->cedula_esposa ?? 'N/A' }}</div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="readonly-field-box">
                                <span class="readonly-label">Contacto Esposa</span>
                                <div class="readonly-val text-dark">{{ $maeAsociado->celular_esposa ?? 'N/A' }}</div>
                                @if($maeAsociado->correo_esposa)
                                    <small class="text-muted d-block mt-1">{{ $maeAsociado->correo_esposa }}</small>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- =========================================================================
             SECCIÓN 03: INFORMACIÓN CORPENTUNIDA (ENCOGIDA POR DEFECTO)
             ========================================================================= -->
        <div class="card shadow-none border mb-2 rounded-3 overflow-hidden" style="border-color: #e2e8f0 !important;">
            <div class="card-header bg-white border-0 p-0">
                <button type="button" class="sec-collapse-trigger w-100 text-start bg-white border-0 py-3 px-3 px-md-4 d-flex align-items-center justify-content-between collapsed" data-bs-toggle="collapse" data-bs-target="#collapseShow03" aria-expanded="false" aria-controls="collapseShow03">
                    <div class="d-flex align-items-center gap-3">
                        <span class="exec-sec-num">03</span>
                        <div>
                            <span class="text-dark fw-bold d-block" style="font-size: 0.92rem;">Información Corpentunida</span>
                            <span class="text-muted" style="font-size: 0.76rem;">Distrito eclesiástico, congregación, rol y licencia pastoral</span>
                        </div>
                    </div>
                    <div class="d-flex align-items-center gap-3">
                        <span class="text-muted small d-none d-md-inline">{{ $maeAsociado->especificacion ?? 'Sin rol' }} · {{ $maeAsociado->distrito?->NOM_DIST ?? $maeAsociado->distrito_actual ?? 'Sin distrito' }}</span>
                        <span class="sec-chevron-box text-secondary"><i class="fas fa-chevron-down"></i></span>
                    </div>
                </button>
            </div>

            <div id="collapseShow03" class="collapse sec-collapsible-body">
                <div class="card-body border-top p-4 bg-white">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <div class="readonly-field-box">
                                <span class="readonly-label">Distrito / Iglesia</span>
                                <div class="readonly-val text-dark">{{ $maeAsociado->distrito?->NOM_DIST ?? $maeAsociado->distrito_actual ?? 'N/A' }}</div>
                                <small class="text-muted d-block mt-1">
                                    {{ $maeAsociado->iglesia_actual ?? 'Sin congregación' }} · {{ $maeAsociado->ciudad?->nombre ?? $maeAsociado->ciudad_distrito ?? '' }}
                                </small>
                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="readonly-field-box">
                                <span class="readonly-label">Rol y Licencia Pastoral</span>
                                <div class="readonly-val text-dark">{{ $maeAsociado->especificacion ?? 'N/A' }}</div>
                                <small class="text-muted d-block mt-1">Licencia: <strong class="text-dark">{{ $maeAsociado->licencia ?? 'N/A' }}</strong></small>
                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="readonly-field-box">
                                <span class="readonly-label">Estado Ministerial y Afiliación</span>
                                <div class="readonly-val text-dark">{{ $maeAsociado->estado_pastor ?? 'N/A' }}</div>
                                <small class="text-muted d-block mt-1">
                                    Afiliado: {{ $maeAsociado->fecha_afiliacion ? $maeAsociado->fecha_afiliacion->format('d/m/Y') : 'N/A' }}
                                </small>
                            </div>
                        </div>

                        @if($maeAsociado->direccion_distrito || $maeAsociado->pais)
                            <div class="col-12">
                                <div class="readonly-field-box">
                                    <span class="readonly-label">Dirección Eclesiástica / País</span>
                                    <div class="readonly-val text-dark fw-normal" style="font-size: 0.85rem;">
                                        {{ $maeAsociado->direccion_distrito ?? 'Sin dirección registrada' }}
                                        @if($maeAsociado->pais) <span class="text-muted">({{ $maeAsociado->pais }})</span> @endif
                                    </div>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <!-- =========================================================================
             SECCIÓN 04: CONTROL DE ARCHIVO Y ECM (ENCOGIDA POR DEFECTO)
             ========================================================================= -->
        <div class="card shadow-none border mb-2 rounded-3 overflow-hidden" style="border-color: #cbd5e1 !important;">
            <div class="card-header bg-white border-0 p-0">
                <button type="button" class="sec-collapse-trigger w-100 text-start bg-white border-0 py-3 px-3 px-md-4 d-flex align-items-center justify-content-between collapsed" data-bs-toggle="collapse" data-bs-target="#collapseShow04" aria-expanded="false" aria-controls="collapseShow04">
                    <div class="d-flex align-items-center gap-3">
                        <span class="exec-sec-num">04</span>
                        <div>
                            <span class="text-dark fw-bold d-block" style="font-size: 0.92rem;">Control de Archivo y ECM</span>
                            <span class="text-muted" style="font-size: 0.76rem;">Topografía física, trazabilidad digital y checklist de 7 soportes</span>
                        </div>
                    </div>
                    <div class="d-flex align-items-center gap-3">
                        <span class="text-muted small d-none d-md-inline">
                            {{ $maeAsociado->validado_archivo ? 'Validado ECM' : ($maeAsociado->cargado_ecm ? 'Cargado ECM' : 'Pendiente ECM') }}
                            · {{ $soportesOkCount }}/{{ $soportesTotal }} soportes
                        </span>
                        <span class="sec-chevron-box text-secondary"><i class="fas fa-chevron-down"></i></span>
                    </div>
                </button>
            </div>

            <div id="collapseShow04" class="collapse sec-collapsible-body">
                <div class="card-body border-top p-4" style="background-color: #f8fafc;">
                    <div class="row g-3 mb-4">
                        <!-- Archivo Físico -->
                        <div class="col-md-6">
                            <div class="bg-white border rounded-3 p-3 h-100">
                                <h6 class="text-uppercase text-muted fw-bold mb-3" style="font-size: 0.72rem; letter-spacing: 0.6px;">
                                    <i class="fas fa-box-archive me-1"></i> Archivo Físico
                                </h6>
                                <div class="row g-2 small">
                                    <div class="col-6">
                                        <span class="text-muted d-block">Radicado</span>
                                        <strong class="font-monospace text-dark">{{ $maeAsociado->radicado ?? 'N/A' }}</strong>
                                    </div>
                                    <div class="col-6">
                                        <span class="text-muted d-block">Ubicación / Caja</span>
                                        <strong class="text-dark">Carpeta {{ $maeAsociado->ubicacion_carpeta ?? 'N/A' }} · Caja {{ $maeAsociado->numero_caja ?? 'N/A' }}</strong>
                                    </div>
                                    <div class="col-6 mt-2">
                                        <span class="text-muted d-block">Volumen y Estado</span>
                                        <strong class="text-dark">{{ $maeAsociado->cantidad_folios ?? '0' }} Folios ({{ $maeAsociado->estado_conservacion ?? 'N/A' }})</strong>
                                    </div>
                                    <div class="col-6 mt-2">
                                        <span class="text-muted d-block">Custodia / Ingreso</span>
                                        <strong class="text-dark">{{ $maeAsociado->custodia_actual ?? 'N/A' }} ({{ $maeAsociado->fecha_ingreso_archivo ? $maeAsociado->fecha_ingreso_archivo->format('d/m/Y') : 'N/A' }})</strong>
                                    </div>
                                    <div class="col-12 mt-2 pt-2 border-top">
                                        <span class="text-muted d-block">Observaciones Físicas</span>
                                        <span class="text-dark fst-italic">{{ $maeAsociado->observaciones_archivo ?? 'Sin observaciones registradas.' }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Digitalización ECM -->
                        <div class="col-md-6">
                            <div class="bg-white border rounded-3 p-3 h-100 d-flex flex-column justify-content-between">
                                <div>
                                    <h6 class="text-uppercase text-muted fw-bold mb-3" style="font-size: 0.72rem; letter-spacing: 0.6px;">
                                        <i class="fas fa-cloud me-1"></i> Trazabilidad Digital (ECM)
                                    </h6>
                                    <div class="d-flex flex-column gap-2 small">
                                        <div class="d-flex align-items-center justify-content-between p-2 rounded bg-light">
                                            <span class="fw-semibold text-dark">1. Documento Escaneado</span>
                                            <span class="badge {{ $maeAsociado->escaneado ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' }}">
                                                {{ $maeAsociado->escaneado ? 'Sí' : 'Pendiente' }}
                                            </span>
                                        </div>
                                        <div class="d-flex align-items-center justify-content-between p-2 rounded bg-light">
                                            <span class="fw-semibold text-dark">2. Cargado en Plataforma ECM</span>
                                            <span class="badge {{ $maeAsociado->cargado_ecm ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' }}">
                                                {{ $maeAsociado->cargado_ecm ? 'Sí' : 'Pendiente' }}
                                            </span>
                                        </div>
                                        <div class="d-flex align-items-center justify-content-between p-2 rounded bg-light">
                                            <span class="fw-semibold text-dark">3. Validado por Auditoría</span>
                                            <span class="badge {{ $maeAsociado->validado_archivo ? 'bg-success-subtle text-success' : 'bg-warning-subtle text-warning-emphasis' }}">
                                                {{ $maeAsociado->validado_archivo ? 'Validado' : 'Sin Validar' }}
                                            </span>
                                        </div>
                                    </div>
                                </div>

                                <div class="mt-3 pt-2 border-top">
                                    @if($maeAsociado->ubicacion_ecm_link)
                                        <a href="{{ $maeAsociado->ubicacion_ecm_link }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-dark w-100 fw-semibold">
                                            <i class="fas fa-external-link-alt me-1 text-info"></i> Abrir Expediente en Plataforma ECM
                                        </a>
                                    @else
                                        <span class="text-muted small fst-italic"><i class="fas fa-unlink me-1"></i> Sin enlace ECM vinculado</span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Checklist de 7 Soportes -->
                    <div class="bg-white border rounded-3 p-3">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h6 class="text-uppercase text-muted fw-bold m-0" style="font-size: 0.72rem; letter-spacing: 0.6px;">
                                Checklist de Soportes Documentales ({{ $soportesOkCount }} de {{ $soportesTotal }})
                            </h6>
                        </div>
                        <div class="row g-2">
                            @foreach($soportesMap as $docLabel => $docEstado)
                                @php
                                    $estadoNorm = strtolower(trim((string)$docEstado));
                                    $badgeClass = $estadoNorm === 'entregado'
                                        ? 'bg-success-subtle text-success border-success-subtle'
                                        : ($estadoNorm === 'no aplica' ? 'bg-light text-secondary' : 'bg-warning-subtle text-warning-emphasis border-warning-subtle');
                                @endphp
                                <div class="col-6 col-md-4 col-xl-3">
                                    <div class="border rounded p-2 d-flex justify-content-between align-items-center" style="font-size: 0.78rem;">
                                        <span class="text-dark fw-semibold text-truncate pe-2">{{ $docLabel }}</span>
                                        <span class="badge border {{ $badgeClass }}" style="font-size: 0.66rem;">{{ $docEstado }}</span>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- =========================================================================
             SECCIÓN 05: RESULTADOS Y OBSERVACIONES GENERALES (ENCOGIDA POR DEFECTO)
             ========================================================================= -->
        <div class="card shadow-none border mb-4 rounded-3 overflow-hidden" style="border-color: #e2e8f0 !important;">
            <div class="card-header bg-white border-0 p-0">
                <button type="button" class="sec-collapse-trigger w-100 text-start bg-white border-0 py-3 px-3 px-md-4 d-flex align-items-center justify-content-between collapsed" data-bs-toggle="collapse" data-bs-target="#collapseShow05" aria-expanded="false" aria-controls="collapseShow05">
                    <div class="d-flex align-items-center gap-3">
                        <span class="exec-sec-num">05</span>
                        <div>
                            <span class="text-dark fw-bold d-block" style="font-size: 0.92rem;">Resultados y Cierre</span>
                            <span class="text-muted" style="font-size: 0.76rem;">Estado final del expediente y observaciones generales</span>
                        </div>
                    </div>
                    <div class="d-flex align-items-center gap-3">
                        <span class="text-muted small d-none d-md-inline">
                            {{ $maeAsociado->observaciones_generales ? 'Con observaciones' : 'Sin observaciones' }}
                        </span>
                        <span class="sec-chevron-box text-secondary"><i class="fas fa-chevron-down"></i></span>
                    </div>
                </button>
            </div>

            <div id="collapseShow05" class="collapse sec-collapsible-body">
                <div class="card-body border-top p-4 bg-white">
                    <div class="row g-3">
                        <div class="col-md-3">
                            <div class="readonly-field-box">
                                <span class="readonly-label">Estado del Expediente</span>
                                <div class="readonly-val {{ $maeAsociado->estado == 'Activo' ? 'text-success' : 'text-danger' }}">
                                    {{ strtoupper($maeAsociado->estado ?? 'ACTIVO') }}
                                </div>
                            </div>
                        </div>
                        <div class="col-md-9">
                            <div class="readonly-field-box">
                                <span class="readonly-label">Observaciones Generales</span>
                                <div class="readonly-val fw-normal text-dark" style="font-size: 0.86rem;">
                                    {{ $maeAsociado->observaciones_generales ?? 'Ninguna observación general registrada.' }}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <style>
        /* Barra superior plana y limpia */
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
            background: #f1f5f9;
            color: #0f172a;
            border: 1px solid #e2e8f0;
            font-size: 0.72rem;
            font-weight: 700;
            width: 28px;
            height: 28px;
            border-radius: 6px;
            font-variant-numeric: tabular-nums;
            flex-shrink: 0;
        }
        .sec-collapse-trigger[aria-expanded="true"] .exec-sec-num {
            background: #0f172a;
            color: #ffffff;
            border-color: #0f172a;
        }

        .sec-collapse-trigger {
            cursor: pointer;
            transition: background-color 0.15s ease;
        }
        .sec-collapse-trigger:hover {
            background-color: #f8fafc !important;
        }
        .sec-chevron-box {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 24px;
            height: 24px;
            font-size: 0.72rem;
            transition: transform 0.2s ease;
        }
        .sec-collapse-trigger[aria-expanded="false"] .sec-chevron-box {
            transform: rotate(-90deg);
        }

        /* Cajas de lectura limpia (solo lectura) */
        .readonly-field-box {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 7px;
            padding: 0.65rem 0.85rem;
            height: 100%;
        }
        .readonly-label {
            display: block;
            font-size: 0.68rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            color: #64748b;
            margin-bottom: 0.2rem;
        }
        .readonly-val {
            font-size: 0.92rem;
            font-weight: 700;
            line-height: 1.3;
        }
    </style>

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

                // Copiar cédula al portapapeles desde la cabecera
                document.querySelectorAll('.copy-inline-btn').forEach(btn => {
                    btn.addEventListener('click', function () {
                        const text = this.getAttribute('data-copy');
                        if (!text) return;
                        navigator.clipboard.writeText(text).then(() => {
                            const icon = this.querySelector('i');
                            if (icon) {
                                icon.className = 'fas fa-check text-success ms-1';
                                setTimeout(() => { icon.className = 'far fa-copy text-muted ms-1'; }, 1200);
                            }
                        });
                    });
                });
            });
        </script>
    @endpush

    @include('asociados.partials.styles')
</x-base-layout>
