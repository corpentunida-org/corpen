@php
    /** @var int|null $idAreaAgente */
    /** @var int|null $idCargoAgente */
@endphp

<style>
    /* 0. ANIMACIONES Y ESTILOS BASE */
    @keyframes fadeIn {
        from {
            opacity: 0;
        }

        to {
            opacity: 1;
        }
    }

    .category-container {
        border: 1px solid #EFF0F6;
        border-radius: 6px;
        overflow: hidden;
    }

    .category-title {
        font-size: 1.1rem;
        font-weight: 600;
    }

    .form-label {
        font-weight: 500;
        font-size: 0.85rem;
        margin-bottom: 0.4rem;
    }

    .form-control,
    .form-select {
        border: 1px solid #EFF0F6;
        border-radius: 4px;
        padding: 0.6rem 0.8rem;
        font-size: 0.95rem;
        transition: var(--transition-fast);
        box-shadow: none !important;
    }

    /* =================================================================
       1. ESTILOS GLOBALES Y TABLAS (Google Sheets Style)
       ================================================================= */
    .table-gsheets {
        width: 100%;
        border-collapse: collapse;
        font-size: 11px;
        color: #3c4043;
        table-layout: fixed;
    }

    .table-gsheets thead th {
        background-color: #f8f9fa;
        border: 1px solid #dadce0;
        padding: 6px 8px;
        font-weight: bold;
        color: #5f6368;
        text-align: left;
        text-transform: uppercase;
        font-size: 9px;
    }

    .table-gsheets tbody td {
        border: 1px solid #dadce0;
        padding: 5px 8px;
        vertical-align: middle;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .table-gsheets .col-index {
        background-color: #f8f9fa;
        text-align: center;
        font-weight: bold;
        border-right: 2px solid #dadce0 !important;
        color: #5f6368;
    }

    /* Selección de filas */
    .selected-row td {
        background-color: #e8f0fe !important;
        border-top: 1px solid #1a73e8 !important;
        border-bottom: 1px solid #1a73e8 !important;
    }

    .selected-row .col-index {
        background-color: #1a73e8 !important;
        color: white !important;
    }

    .cursor-pointer {
        cursor: pointer;
    }

    .transition-2ms {
        transition: all 0.2s;
    }

    .bg-light-soft {
        background-color: #fcfcfc;
    }

    .font-monospace {
        font-family: 'Roboto Mono', monospace !important;
    }

    .border-dashed {
        border-style: dashed !important;
    }

    /* =================================================================
       2. COMPONENTES CUSTOM (Tarjetas, Drag & Drop, Listas, Tags)
       ================================================================= */
    .visual-card {
        border-radius: 6px;
        cursor: pointer;
        transition: var(--transition-fast);
        border-color: #EFF0F6;
    }

    .visual-card:hover {
        background-color: #F1F1FC;
    }

    .visual-card:checked {
        background-color: #3454D1;
    }

    .option-card-titular input:checked+label {
        border: 1px dashed #3454D1;
    }

    .btn-check:checked+.visual-card {
        color: #3454D1;
    }

    .btn-check:checked+.visual-card .card-icon {
        color: #3454D1 !important;
    }

    .check-badge {
        transition: var(--transition-fast);
        opacity: 0;
    }

    .btn-check:checked+label .check-badge {
        opacity: 1;
    }

    .smart-tag {
        border: 1px solid #64748B;
        background: #EFF0F6;
        border-radius: 4px;
    }

    .btn-check:checked+.smart-tag {
        background-color: #64748B;
        color: white;
    }

    .drop-zone-custom {
        border: 2px dashed #dbdfe9;
        border-radius: 8px;
        transition: all 0.3s ease;
        background-color: #f9fafb;
        height: 85px;
    }

    .drop-zone-custom:hover,
    .drop-zone-custom.dragover {
        border-color: #198754;
        background-color: #e8f5e9;
    }

    .custom-dropdown-list {
        z-index: 1060;
        max-height: 180px;
        overflow-y: auto;
        top: 100%;
        left: 0;
        margin-top: 5px;
        background: #fff;
        border: 1px solid #e4e6ef;
        border-radius: 0.475rem;
    }

    .custom-dropdown-list button:hover {
        background-color: #f1f1f4;
        color: #181c32;
    }

    .drop-zone-pro {
        border: 1px dashed var(--border-hover);
        background: var(--bg-card);
        transition: var(--transition-fast);
    }

    .drop-zone-pro:hover {
        border-color: var(--crm-primary);
        background: var(--crm-primary-light);
    }

    /* =================================================================
       3. TIMELINE Y PROGRESO
       ================================================================= */
    .timeline-item {
        position: relative;
        margin-bottom: 1.5rem;
    }

    .timeline-marker {
        position: absolute;
        left: -25px;
        top: 4px;
        width: 10px;
        height: 10px;
        border-radius: 50%;
        background: var(--bg-card);
        border: 2px solid var(--crm-primary);
        z-index: 2;
    }

    /* =================================================================
       4. VALIDACIÓN VISUAL Y OVERLAYS
       ================================================================= */
    .input-error,
    .select2-error+.select2-container .select2-selection {
        border-color: var(--crm-danger) !important;
    }

    #loading-overlay {
        background: rgba(255, 255, 255, 0.9);
        transition: opacity 0.3s ease;
    }

    #btn-submit-interaccion:disabled {
        background-color: #64748B !important;
        border-color: #64748B !important;
        cursor: not-allowed;
        opacity: 0.8;
    }

    /* Resaltar en rojo los campos obligatorios del modal MIENTRAS ESTÉN VACÍOS */
    #modalComprobante .form-control:required:invalid {
        border-color: #f1416c !important;
        border-left: 4px solid #f1416c !important;
        background-color: #fff8fa !important;
    }

    /* Resaltar el área de arrastrar archivo si es obligatorio y está vacío */
    #modalComprobante input[type="file"]:required:invalid+label {
        border: 2px dashed #f1416c !important;
        background-color: #fff8fa !important;
        border-radius: 8px;
    }

    /* Hacer que los asteriscos de los labels obligatorios en el modal sean rojos nativamente */
    #modalComprobante label:has(+ input:required),
    #modalComprobante label:has(+ div input:required) {
        color: #181c32;
    }
</style>

{{-- Generamos el UUID único para esta sesión de trabajo --}}
@php $miTokenSesion = (string) \Illuminate\Support\Str::uuid(); @endphp

<form id="interaction-form" method="POST"
    action="{{ $modoEdicion ? route('interactions.update', $interaction->id) : route('interactions.store') }}"
    enctype="multipart/form-data">
    @csrf

    <input type="hidden" id="interaction_temp_token" name="temp_token" value="{{ $miTokenSesion }}">

    @if ($modoEdicion)
        @method('PUT')
    @endif

    <!-- ============================================================
         HEADER DE LA INTERACCIÓN
         ============================================================ -->
    <div
        class="bg-white border-bottom p-4 mb-4 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
        <div class="d-flex align-items-center gap-3">
            <div><i class="bi bi-headset fs-2"></i></div>
            <div>
                <h4 class="fw-bold mb-1 text-dark" style="font-size: 1.25rem;">
                    {{ $modoEdicion ? 'Editar Interacción #' . $interaction->id : 'Registro de Seguimiento Diario' }}
                </h4>
                <p class="text-muted small mb-0"><i class="bi bi-clock me-1"></i> Sesión iniciada • Completa la gestión
                </p>
            </div>
        </div>

        @if ($modoEdicion && $interaction->id)
            <div>
                <a href="{{ route('interactions.show', $interaction->id) }}"
                    class="btn btn-outline-secondary px-3 py-2 d-inline-flex align-items-center gap-2">
                    <i class="bi bi-eye"></i> Ver Detalles
                </a>
            </div>
        @endif
    </div>

    <!-- ============================================================
         TABS Y BARRA DE PROGRESO
         ============================================================ -->
    <ul class="nav nav-tabs w-100 text-center customers-nav-tabs" id="TabMenu" role="tablist">
        <li class="nav-item flex-fill" role="presentation">
            <button class="nav-link active border-0 w-100" id="home-tab" data-bs-toggle="tab"
                data-bs-target="#principal-tab" type="button" role="tab" data-progress="50">
                <i class="bi bi-info-circle"></i> Principal
            </button>
        </li>
        <li class="nav-item flex-fill" role="presentation">
            <button class="nav-link border-0 w-100" id="profile-tab" data-bs-toggle="tab"
                data-bs-target="#resultado-tab" type="button" role="tab" data-progress="100">
                <i class="bi bi-check2-circle"></i> Resultado
            </button>
        </li>
    </ul>

    <div class="progress mt-0 mb-4" style="height: 2px; border-radius: 0; background-color: var(--border-color);">
        <div id="form-progress" class="progress-bar bg-primary" role="progressbar"
            style="width: 50%; transition: width 0.3s ease;" aria-valuenow="50" aria-valuemin="0" aria-valuemax="100">
        </div>
    </div>

    <!-- ============================================================
         CONTENIDO DE LOS TABS
         ============================================================ -->
    <div class="tab-content position-relative px-4">

        <!-- ============================================================
             TAB 1: PRINCIPAL
             ============================================================ -->
        <div class="tab-pane fade show active" id="principal-tab" role="tabpanel">

            <!-- Origen del Contacto -->
            <div class="category-container mb-4">
                <div class="category-header p-3 d-flex justify-content-between align-items-center cursor-pointer"
                    data-bs-toggle="collapse" data-bs-target="#originCollapse" aria-expanded="true"
                    aria-controls="originCollapse" style="user-select: none;">
                    <h5 class="category-title mb-0">Origen del Contacto</h5>
                    <i class="bi bi-chevron-down text-muted accordion-arrow transition-all"></i>
                </div>

                <div class="collapse show" id="originCollapse">
                    <div class="category-content p-4">
                        <label class="form-label text-muted text-uppercase mb-3">¿Quién inicia la interacción?</label>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="border border-dashed rounded-3 option-card-titular">
                                    <input type="radio" class="btn-check" name="caller_type" id="caller_client"
                                        value="client" checked>
                                    <label
                                        class="visual-card d-flex flex-row align-items-center p-3 gap-3 position-relative h-100"
                                        for="caller_client">
                                        <i class="bi bi-person card-icon mb-0 fs-3 text-muted"></i>
                                        <div class="text-start flex-grow-1">
                                            <div class="fw-bold mb-0 text-dark">Titular</div>
                                            <small class="text-muted">Cliente registrado</small>
                                        </div>
                                        <i class="bi bi-check L check-badge fs-5 position-absolute end-0 me-3 text-dark"
                                            style="opacity: 0;"></i>
                                    </label>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="border border-dashed rounded-3 option-card-titular">
                                    <input type="radio" class="btn-check" name="caller_type" id="caller_third"
                                        value="third_party">
                                    <label
                                        class="visual-card d-flex flex-row align-items-center p-3 gap-3 position-relative h-100"
                                        for="caller_third">
                                        <i class="bi bi-people card-icon mb-0 fs-3 text-muted"></i>
                                        <div class="text-start flex-grow-1">
                                            <div class="fw-bold mb-0 text-dark">Tercero</div>
                                            <small class="text-muted">Familiar o autorizado</small>
                                        </div>
                                        <i class="bi bi-check check-badge fs-5 position-absolute end-0 me-3 text-dark"
                                            style="opacity: 0;"></i>
                                    </label>
                                </div>
                            </div>
                        </div>

                        <div id="third-party-fields" class="mt-4 p-4 bg-light border"
                            style="display: none; border-radius: 4px;">
                            <h6 class="text-dark fw-bold small text-uppercase mb-3">Datos de quien llama</h6>
                            <div class="row g-3">
                                <div class="col-md-4">
                                    <label class="form-label">Nombre Completo <span
                                            class="text-muted">*</span></label>
                                    <input type="text" class="form-control" id="nombre_quien_llama"
                                        name="nombre_quien_llama" placeholder="Ej. Juan Pérez">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Identificación <span class="text-muted">*</span></label>
                                    <input type="text" class="form-control" id="cedula_quien_llama"
                                        name="cedula_quien_llama" placeholder="Número de documento">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Teléfono <span class="text-muted">*</span></label>
                                    <input type="text" class="form-control" id="celular_quien_llama"
                                        name="celular_quien_llama" placeholder="Número de contacto">
                                </div>
                                <div class="col-12 pt-2" id="container-parentesco">
                                    <label class="form-label mb-2">Relación con el titular: <span
                                            class="text-muted">*</span></label>
                                    <div class="d-flex flex-wrap gap-2">
                                        @foreach (['familiar' => 'Familiar', 'amigo' => 'Amigo', 'representante' => 'Representante', 'empleado' => 'Empleado', 'IPUC CAN' => 'IPUC CAN', 'otro' => 'Otro'] as $v => $l)
                                            <input type="radio" class="btn-check" name="parentesco_quien_llama"
                                                id="rel_{{ $v }}" value="{{ $v }}">
                                            <label class="smart-tag py-1 px-3 small cursor-pointer"
                                                for="rel_{{ $v }}">{{ $l }}</label>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Cliente y Agente -->
            <div class="category-container mb-4 p-4">
                <div class="row align-items-start g-4">
                    <div class="col-md-8">
                        <label for="client_id" class="form-label required-field text-uppercase text-muted mb-2">
                            Buscar Cliente <span class="text-muted">*</span>
                        </label>
                        <select class="form-select select2" id="client_id" name="client_id" required>
                            <option value="">Buscar por nombre, documento o código...</option>
                            @if ($modoEdicion && $interaction->client_id)
                                <option value="{{ $interaction->client_id }}" selected>
                                    {{ $interaction->client->nom_ter }}</option>
                            @endif
                        </select>
                        <div id="error-client-msg" class="text-danger small mt-2" style="display:none;">Debes
                            seleccionar un cliente.</div>
                    </div>

                    {{-- Bloque comentado mantenido intacto por requerimiento --}}
                    {{-- <div class="col-md-4">
                        <div class="bg-white border p-3 d-flex flex-column justify-content-center h-100" style="border-radius: 4px;">
                            <div class="d-flex align-items-center mb-2">
                                <div class="lh-sm">
                                    <div class="small text-muted" style="font-size: 0.70rem;">AGENTE RESPONSABLE</div>
                                    <div class="fw-bold text-dark text-truncate" style="max-width: 150px;" title="{{ auth()->user()->name }}">{{ auth()->user()->name }}</div>
                                </div>
                            </div>
                            <div class="border-top pt-2 mt-1 d-flex justify-content-between align-items-center">
                                <div>
                                    <small class="text-muted d-block" style="font-size: 0.70rem;">DURACIÓN</small>
                                    <div class="d-flex align-items-center mt-1">
                                        <span id="timer-indicator" class="me-2" style="width: 8px; height: 8px; background-color: #333; border-radius: 50%;"></span>
                                        <div class="fw-bold text-dark font-monospace fs-5 lh-1" id="timer">00:00</div>
                                    </div>
                                </div>
                                <div class="d-flex gap-1">
                                    <button type="button" class="btn btn-sm btn-light border py-1 px-2" id="btn-timer-toggle" title="Pausar/Reanudar"><i class="bi bi-pause"></i></button>
                                    <button type="button" class="btn btn-sm btn-light border py-1 px-2" id="btn-timer-reset" title="Reiniciar"><i class="bi bi-arrow-counterclockwise"></i></button>
                                </div>
                            </div>
                        </div>
                        <input type="hidden" name="agent_id" value="{{ auth()->user()->id }}">
                        <input type="hidden" name="interaction_date" value="{{ now()->toDateTimeString() }}">
                        <input type="hidden" name="duration" id="duration" value="0">
                    </div> --}}

                    <div class="col-md-4">
                        <div class="bg-white border p-2 mt-4 d-flex align-items-center justify-content-between h-100"
                            style="border-radius: 4px;">
                            <div class="d-flex align-items-center flex-grow-1 pe-2">
                                <div class="lh-sm">
                                    <div class="small text-muted">Agente Responsable</div>
                                    <div class="fw-bold text-dark" style="max-width: 120px;"
                                        title="{{ auth()->user()->name }}">{{ auth()->user()->name }}</div>
                                </div>
                            </div>

                            <div class="border-start h-75 mx-2"></div>

                            <div class="d-flex align-items-center flex-grow-1">
                                <div class="me-auto">
                                    <small class="text-muted d-block"
                                        style="font-size: 0.65rem; text-transform: uppercase;">Duración</small>
                                    <div class="d-flex align-items-center">
                                        <span id="timer-indicator" class="me-1"
                                            style="width: 7px; height: 7px; background-color: #333; border-radius: 50%;"></span>
                                        <div class="fw-bold text-dark fs-6 lh-1" id="timer">00:00</div>
                                    </div>
                                </div>

                                <div class="d-flex gap-1 ms-2">
                                    <button type="button" class="btn btn-sm btn-light border p-1"
                                        id="btn-timer-toggle" title="Pausar/Reanudar"><i class="bi bi-pause"
                                            style="font-size: 0.8rem;"></i></button>
                                    <button type="button" class="btn btn-sm btn-light border p-1"
                                        id="btn-timer-reset" title="Reiniciar"><i
                                            class="bi bi-arrow-counterclockwise"
                                            style="font-size: 0.8rem;"></i></button>
                                </div>
                            </div>
                        </div>
                        <input type="hidden" name="agent_id" value="{{ auth()->user()->id }}">
                        <input type="hidden" name="interaction_date" value="{{ now()->toDateTimeString() }}">
                        <input type="hidden" name="duration" id="duration" value="0">
                    </div>

                    <!-- Tarjeta de Información del Cliente -->
                    <div id="client-info-card" class="col-12 mt-4" style="display:none;">
                        <div class="border p-4 bg-light"
                            style="border-radius: 4px; border-left: 3px solid var(--text-main) !important;">
                            <div class="row align-items-center" id="client-info-content">
                                <div class="col-md-5 border-end border-secondary border-opacity-10">
                                    <div class="d-flex align-items-center mb-3">
                                        <div>
                                            <h6 class="fw-bold text-dark mb-1" id="info-nombre">Nombre Cliente</h6>
                                            <div class="text-muted small">ID: <span id="info-id"
                                                    class="text-dark">-</span></div>
                                        </div>
                                    </div>
                                    <div class="d-flex gap-2">
                                        <span class="smart-tag px-2 py-1 small border"><span
                                                id="info-categoria">Cat</span></span>
                                        <span class="smart-tag px-2 py-1 small border"><span
                                                id="info-distrito">Zona</span></span>
                                    </div>
                                </div>
                                <div class="col-md-7 ps-md-4 mt-3 mt-md-0">
                                    <div class="row g-2">
                                        <div class="col-sm-4">
                                            <label class="small text-muted d-block mb-0">Email</label>
                                            <span class="text-dark small" id="info-email">...</span>
                                        </div>
                                        <div class="col-sm-4">
                                            <label class="small text-muted d-block mb-0">Teléfono</label>
                                            <span class="text-dark small" id="info-telefono">...</span>
                                        </div>
                                        <div class="col-4">
                                            <label class="small text-muted d-block mb-0">Dirección</label>
                                            <span class="text-dark small" id="info-direccion">...</span>
                                        </div>
                                    </div>
                                    <div class="d-flex justify-content-end gap-2 mt-2 pt-2 border-top">
                                        <a id="btn-editar-cliente" href="#" target="_blank"
                                            class="btn btn-sm btn-light border text-dark">Editar</a>
                                        <a id="btn-ver-cliente" href="#" target="_blank"
                                            class="btn btn-sm btn-dark">Ver Ficha</a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Historial del Cliente -->
            <div class="category-container mb-4">
                <div class="category-header p-3 d-flex justify-content-between align-items-center cursor-pointer"
                    data-bs-toggle="collapse" data-bs-target="#historyCollapse" aria-expanded="false"
                    aria-controls="historyCollapse" style="user-select: none;">
                    <h5 class="category-title mb-0">Historial del Cliente</h5>
                    <i class="bi bi-chevron-down text-muted accordion-arrow transition-all"></i>
                </div>

                <div class="collapse m-2" id="historyCollapse">
                    <div id="history-content" class="position-relative bg-white">
                        <div>
                            <div id="interaction-history-list" class="history-list"
                                style="max-height: 300px; overflow-y: auto; min-height: 100px;">
                                <div id="history-loading-skeleton" class="py-3 px-2 text-muted small">Cargando
                                    historial...</div>
                                <div id="history-empty-state" class="text-center py-4 d-none">
                                    <p class="text-muted small mb-0">No se encontraron interacciones previas.</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Parametrización -->
            <div class="category-container mb-4">
                <div class="category-header p-3 d-flex justify-content-between align-items-center cursor-pointer"
                    data-bs-toggle="collapse" data-bs-target="#paramCollapse" aria-expanded="true"
                    aria-controls="paramCollapse" style="user-select: none;">
                    <h5 class="category-title mb-0">Parametrización</h5>
                    <i class="bi bi-chevron-down text-muted accordion-arrow transition-all"></i>
                </div>

                <div class="collapse show" id="paramCollapse">
                    <div class="category-content p-4">

                        <div class="mb-4" id="container-channel">
                            <label class="form-label text-uppercase text-muted mb-2 d-block">Canal de Entrada <span
                                    class="text-muted">*</span></label>
                            <div class="grid-gallery d-flex flex-wrap gap-2">
                                @foreach ($channels as $channel)
                                    <div class="position-relative">
                                        <input type="radio" class="btn-check" name="interaction_channel"
                                            id="ch_{{ $channel->id }}" value="{{ $channel->id }}"
                                            {{ old('interaction_channel', $interaction->interaction_channel ?? '') == $channel->id ? 'checked' : '' }}
                                            required>
                                        <label
                                            class="smart-tag py-1 px-3 border cursor-pointer text-center transition-all"
                                            for="ch_{{ $channel->id }}">
                                            <span class="small">{{ $channel->name }}</span>
                                        </label>
                                    </div>
                                @endforeach
                            </div>
                            @error('interaction_channel')
                                <div class="text-danger small mt-2">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-2" id="container-type">
                            <label class="form-label text-uppercase text-muted mb-2 d-block">Motivo / Tipificación
                                <span class="text-muted">*</span></label>
                            <div class="input-group input-group-sm mb-4" style="width: 300px;">
                                <div class="input-group-text"><i class="bi bi-search small"></i></div>
                                <input class="form-control" id="search-type"
                                    placeholder="Buscar motivo / tipificacion..." type="text" name="name">
                            </div>
                            <div class="d-flex flex-wrap gap-2" id="container-list-types">
                                @foreach ($types as $type)
                                    <input type="radio" class="btn-check type-trigger" name="interaction_type"
                                        id="tp_{{ $type->id }}" value="{{ $type->id }}"
                                        {{ old('interaction_type', $interaction->interaction_type ?? '') == $type->id ? 'checked' : '' }}
                                        required>
                                    <label class="smart-tag py-1 px-3 border cursor-pointer transition-all small"
                                        for="tp_{{ $type->id }}">
                                        {{ $type->name }}
                                    </label>
                                @endforeach
                            </div>
                            @error('interaction_type')
                                <div class="text-danger small mt-2">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>
            </div>

            <!-- Asignación y Contexto -->
            <div class="category-container mb-4">
                <div class="category-header p-3">
                    <h5 class="category-title mb-1">Asignación y Contexto</h5>
                </div>
                <div class="category-content p-4">
                    <div class="mb-4">
                        <label class="form-label text-muted mb-3 d-block">¿Quién es el responsable de esta
                            gestión?</label>

                        <div class="d-flex gap-3 mb-4">
                            <div>
                                <input type="radio" class="btn-check" name="handled_by_agent" id="handled_by_me"
                                    value="yes" checked>
                                <label class="btn btn-outline-dark px-4 py-2" for="handled_by_me">Yo me
                                    encargo</label>
                            </div>
                            <div>
                                <input type="radio" class="btn-check" name="handled_by_agent"
                                    id="handled_by_other" value="no">
                                <label class="btn btn-outline-secondary px-4 py-2" for="handled_by_other">Delegar a
                                    otro</label>
                            </div>
                        </div>

                        <div id="panel-me">
                            <div class="bg-light border px-3 py-2 rounded">
                                <p class="text-dark small mb-0">Asignado a ti:
                                    <strong>{{ Auth::user()->name ?? '' }}</strong> -
                                    <strong>{{ $idCargoAgente ? $cargos[$idCargoAgente] ?? 'Cargo' : 'Sin Cargo' }}</strong>
                                </p>
                                <input type="hidden" name="id_user_asignacion" id="assigned_user_hidden" required>
                            </div>
                        </div>

                        <div id="panel-other" style="display: none;">
                            <div class="bg-white border rounded p-3">
                                <label for="id_user_asignacion" class="form-label small">Buscar Usuario <span
                                        class="text-muted">*</span></label>
                                <select class="form-select" id="id_user_asignacion">
                                    <option value="">Buscar usuario por nombre o correo...</option>
                                    <option value="{{ Auth::id() }}" id="option-me">-</option>
                                    @if (isset($interaction) && $interaction->usuarioAsignado)
                                        <option value="{{ $interaction->id_user_asignacion }}" selected>
                                            {{ $interaction->usuarioAsignado->name }}</option>
                                    @endif
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex flex-wrap gap-3 align-items-center" id="container-lineas">
                        <div class="linea-item-wrapper d-flex align-items-center gap-2" style="width: 320px;">
                            <div class="flex-grow-1" style="min-width: 0;">
                                <select class="form-select select2-linea" name="id_linea_de_obligacion[]" required>
                                    <option value="">Selecciona la línea...</option>
                                    @if (isset($lineasCredito))
                                        @foreach ($lineasCredito as $id => $nombre)
                                            <option value="{{ $id }}">{{ $nombre }}</option>
                                        @endforeach
                                    @endif
                                </select>
                            </div>
                        </div>
                        <button type="button"
                            class="btn btn-primary rounded-circle shadow-sm d-flex align-items-center justify-content-center"
                            id="btn-add-linea" style="width: 32px; height: 32px; flex-shrink: 0;">
                            <i class="bi bi-plus-lg"></i>
                        </button>
                    </div>
                </div>
            </div>

            <div class="text-end mb-4">
                <button type="button" class="btn btn-dark px-4 py-2" id="btn-siguiente-paso">Continuar</button>
            </div>
        </div>

        <!-- ============================================================
             TAB 2: RESULTADO
             ============================================================ -->
        <div class="tab-pane fade" id="resultado-tab" role="tabpanel">

            <!-- Documentación de Soporte -->
            <div class="category-container mb-4 p-4">
                <div class="mb-4 pb-2 border-bottom">
                    <h5 class="fw-bold text-dark mb-0">Documentación de Soporte (Opcional)</h5>
                </div>
                <div class="row g-4">
                    <div class="col-lg-6">
                        <label class="form-label text-muted d-block">Archivo Físico</label>
                        <div class="drop-zone-pro position-relative bg-light p-4 text-center cursor-pointer"
                            id="drop-zone" style="border-radius: 4px;">
                            <input type="file" id="attachment" name="attachment"
                                class="drop-zone-input position-absolute w-100 h-100 top-0 start-0 opacity-0 cursor-pointer @error('attachment') is-invalid @enderror"
                                accept="image/*,.pdf,.doc,.docx" onchange="handleFileSelect(this)">
                            <div class="dz-message d-flex flex-column align-items-center justify-content-center"
                                style="min-height: 80px;" id="upload-icon-wrapper">
                                <h6 class="text-dark mb-1" id="file-label">Adjuntar archivo</h6>
                                <p class="text-muted small mb-0">PDF, Word, Imagen (Max 5MB)</p>
                            </div>
                        </div>

                        @error('attachment')
                            <div class="text-danger small mt-2">{{ $message }}</div>
                        @enderror

                        <div id="image-preview-wrapper" class="mt-3 text-center" style="display: none;">
                            <img id="img-preview-element" class="img-fluid border p-1"
                                style="max-height: 100px; object-fit: contain;" alt="Vista Previa">
                        </div>

                        @if ($modoEdicion)
                            @php
                                // El adjunto vive en el seguimiento, nunca en la interacción
                                // (interactions.attachment_urls no es una columna real) — mismo
                                // criterio que show.blade.php: el primer seguimiento que tenga uno.
                                $seguimientoConArchivo = $interaction->seguimientos
                                    ->first(fn ($s) => !empty($s->attachment_urls));
                            @endphp
                            @if ($seguimientoConArchivo)
                                <div class="mt-3">
                                    <label class="form-label small text-dark">Archivo Guardado</label>
                                    <div class="d-flex align-items-center p-2 bg-light border">
                                        <div class="flex-grow-1 overflow-hidden me-2">
                                            <div class="text-dark text-truncate small">
                                                {{ basename(is_array($seguimientoConArchivo->attachment_urls) ? ($seguimientoConArchivo->attachment_urls[0] ?? '') : $seguimientoConArchivo->attachment_urls) }}
                                            </div>
                                        </div>
                                        <div class="d-flex gap-1">
                                            <a href="{{ $seguimientoConArchivo->getFile($seguimientoConArchivo->attachment_urls) }}"
                                                class="btn btn-sm btn-light border" target="_blank">Descargar</a>
                                        </div>
                                    </div>
                                </div>
                            @endif
                        @endif
                    </div>

                    <div class="col-lg-6">
                        <label class="form-label text-muted d-block">Enlace Externo (URL)</label>
                        <input type="url" class="form-control @error('interaction_url') is-invalid @enderror"
                            id="interaction_url" name="interaction_url" placeholder="https://..."
                            value="{{ old('interaction_url', $interaction->interaction_url ?? '') }}">
                        @error('interaction_url')
                            <div class="text-danger small mt-1">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
            </div>

            <!-- Vincular a Caso Anterior -->
            <div class="category-container mb-4">
                <div class="category-header p-3 bg-light d-flex justify-content-between align-items-center">
                    <h5 class="category-title mb-0">Vincular a Caso Anterior</h5>
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="refresh-history"
                        title="Recargar lista">Actualizar</button>
                </div>

                <div class="category-content p-0">
                    <div id="no-client-selected" class="text-center py-4 bg-white">
                        <p class="text-muted small mb-0">Busca un cliente en la pestaña "Principal" para cargar su
                            historial.</p>
                    </div>
                    <div id="history-section" style="display:none;">
                        <input type="hidden" id="parent_interaction_id" name="parent_interaction_id"
                            value="">
                        <div class="p-3 bg-white border-bottom">
                            <div id="selected-parent-info"
                                class="bg-light border p-2 d-flex align-items-center justify-content-between"
                                style="display:none; border-radius: 4px;">
                                <div class="small">
                                    <strong class="text-dark">Escalando de:</strong> <span id="selected-parent-text"
                                        class="text-muted">...</span>
                                </div>
                                <button type="button" class="btn btn-sm btn-light border text-danger"
                                    id="clear-parent-selection">Desvincular</button>
                            </div>
                        </div>
                        <div id="history-content" class="p-3 bg-white">
                            <div id="interaction-history-list-bottom" class="history-list"
                                style="max-height: 250px; overflow-y: auto;"></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Cierre de Gestión -->
            <div class="category-container mb-4 p-4">
                <div class="mb-4 pb-3 border-bottom">
                    <h5 class="fw-bold text-dark mb-0">Cierre de Gestión</h5>
                </div>
                <div class="row g-4">
                    <div class="col-lg-6">
                        <div class="border h-100 bg-white" style="border-radius: 4px;">
                            <div class="p-4">
                                <label class="form-label text-muted text-uppercase mb-3">Resultado de Interacción <span
                                        class="text-muted">*</span></label>
                                <div class="row g-2">
                                    @foreach ($outcomes as $outcome)
                                        <div class="col-sm-6">
                                            <input type="radio" class="btn-check outcome-radio" name="outcome"
                                                id="outcome_{{ $outcome->id }}" value="{{ $outcome->id }}"
                                                data-requires-planning="{{ !$outcome->estado ? 'true' : 'false' }}"
                                                data-motivo-no-efectivo="{{ strtolower(trim($outcome->name)) === 'no efectivo' ? 'true' : 'false' }}"
                                                {{ old('outcome', $interaction->outcome ?? '') == $outcome->id ? 'checked' : '' }}
                                                required>
                                            <label class="btn btn-outline-secondary w-100 text-start "
                                                for="outcome_{{ $outcome->id }}">{{ $outcome->name }}</label>
                                        </div>
                                    @endforeach
                                </div>
                                @error('outcome')
                                    <div class="text-danger small mt-2">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-6" id="planning-section" style="display:none;">
                        <div class="border h-100 bg-light" style="border-radius: 4px;">
                            <div class="p-4">
                                <div class="mb-3 border-bottom pb-2">
                                    <h6 class="text-dark mb-0">Agenda de Seguimiento</h6>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label small text-muted">Acción a realizar</label>
                                    <div class="row g-2">
                                        @foreach ($nextActions as $action)
                                            <div class="col-6 col-sm-4">
                                                <input type="radio" class="btn-check" name="next_action_type"
                                                    id="action_{{ $action->id }}" value="{{ $action->id }}"
                                                    {{ old('next_action_type', $interaction->next_action_type ?? '') == $action->id ? 'checked' : '' }}>
                                                <label class="btn btn-outline-dark w-100 border small text-truncate"
                                                    for="action_{{ $action->id }}"
                                                    title="{{ $action->name }}">{{ $action->name }}</label>
                                            </div>
                                        @endforeach
                                    </div>
                                    @error('next_action_type')
                                        <div class="text-danger small mt-1">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="mb-3">
                                    <label for="next_action_date" class="form-label small text-muted">Fecha y Hora
                                        Programada</label>
                                    <input type="datetime-local"
                                        class="form-control @error('next_action_date') is-invalid @enderror"
                                        id="next_action_date" name="next_action_date"
                                        value="{{ old('next_action_date', $interaction->next_action_date ?? '') }}">

                                    <div class="d-flex gap-2 mt-2">
                                        <button type="button" class="btn btn-sm btn-light border flex-grow-1"
                                            onclick="addDays(1)">Mañana</button>
                                        <button type="button" class="btn btn-sm btn-light border flex-grow-1"
                                            onclick="addDays(3)">En 3 días</button>
                                        <button type="button" class="btn btn-sm btn-light border flex-grow-1"
                                            onclick="addDays(7)">En 1 sem</button>
                                    </div>
                                    @error('next_action_date')
                                        <div class="text-danger small mt-1">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row g-4 mt-1" id="motivo-no-efectivo-section" style="display:none;">
                    <div class="col-12">
                        <div class="border h-100 bg-light" style="border-radius: 4px;">
                            <div class="p-4">
                                <label for="motivo_no_efectivo_id" class="form-label small text-muted mb-2">Motivo de
                                    No Efectivo <span class="text-muted">*</span></label>
                                <select class="form-select @error('motivo_no_efectivo_id') is-invalid @enderror"
                                    id="motivo_no_efectivo_id" name="motivo_no_efectivo_id">
                                    <option value="">Seleccione un motivo...</option>
                                    @foreach ($motivosNoEfectivo as $motivo)
                                        <option value="{{ $motivo->id }}"
                                            {{ old('motivo_no_efectivo_id', $interaction->motivo_no_efectivo_id ?? '') == $motivo->id ? 'selected' : '' }}>
                                            {{ $motivo->name }}</option>
                                    @endforeach
                                </select>
                                @error('motivo_no_efectivo_id')
                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Notas Finales -->
            <div class="row mb-4">
                <div class="col-12">
                    <label class="form-label text-muted d-block">Notas Finales <span
                            class="text-muted">*</span></label>
                    <textarea class="form-control bg-white" name="notes" id="notes" rows="4" lang="es"
                        spellcheck="true" autocorrect="on" autocapitalize="sentences" placeholder="Resumen de la interacción..."
                        required>{{ old('notes', $interaction->notes ?? '') }}</textarea>
                    @error('notes')
                        <div class="text-danger small mt-1">{{ $message }}</div>
                    @enderror
                </div>
            </div>

            <!-- Botones de Acción -->
            <div class="d-flex justify-content-between mb-4">
                <button type="button" class="btn btn-light border px-4" id="btn-volver">Volver</button>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-light border text-danger px-3 btn-limpiar-borrador"><i
                            class="bi bi-trash me-1"></i> Borrar Borrador</button>
                    <button type="submit" id="btn-submit-interaccion"
                        class="btn btn-dark px-4">{{ $modoEdicion ? 'Actualizar' : 'Guardar' }}</button>
                </div>
            </div>

        </div>

        <!-- Overlays de Carga -->
        <div id="loading-overlay" class="d-none"
            style="position: fixed; top: 0; left: 0; width: 100%; height: 100%; z-index: 9999; display: flex; flex-direction: column; align-items: center; justify-content: center;">
            <div class="spinner-border text-dark" role="status"></div>
            <div class="mt-2 small text-dark">Procesando...</div>
        </div>

        <div id="ajax-loader" class="ajax-loader" aria-hidden="true"
            style="display:none;position:fixed;top:0;left:0;right:0;bottom:0;background:rgba(255,255,255,0.9);z-index:9999;align-items:center;justify-content:center;">
            <div class="text-center p-4">
                <div class="spinner-border text-dark mb-2" role="status"></div>
                <div class="small text-muted">Consultando base de datos...</div>
            </div>
        </div>

    </div>
</form>

<!-- ============================================================
     MODAL 1: COMPROBANTE DE PAGO
     ============================================================ -->
<div class="modal fade" id="modalComprobante" data-bs-backdrop="static" aria-hidden="true" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 12px; overflow: hidden;">

            <div
                class="modal-header border-0 pb-0 pt-8 px-8 d-flex flex-column align-items-start text-white bg-success">
                <div class="d-flex align-items-center justify-content-between w-100">
                    <div class="d-flex align-items-center">
                        <div class="symbol symbol-45px me-3">
                            <div class="symbol-label bg-white bg-opacity-25"><i
                                    class="fas fa-file-invoice-dollar fs-2x text-white"></i></div>
                        </div>
                        <div>
                            <h3 class="fw-bolder m-0 text-white">Registrar Soporte de Pago</h3>
                            <span class="text-white opacity-75 fs-9">Sesión:
                                {{ substr($miTokenSesion ?? '', 0, 8) }}...</span>
                        </div>
                    </div>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
                        aria-label="Close"></button>
                </div>
                <div class="separator separator-dashed w-100 mt-5 opacity-25"></div>
            </div>

            <div class="modal-body p-8">
                <form id="formModalComprobante" action="{{ route('cartera.comprobantes.store') }}" method="POST"
                    enctype="multipart/form-data">
                    @csrf
                    <input type="hidden" name="id_interaccion" value="{{ $interaction->id ?? 0 }}">
                    <input type="hidden" name="temp_token" value="{{ $miTokenSesion ?? '' }}">
                    <div class="row g-5">
                        <!-- Columna Izquierda -->
                        <div class="col-md-6">
                            <div class="fv-row mb-4">
                                <label class="form-label fw-bold text-gray-700 fs-7 text-uppercase">Código Tercero*</label>
                                <div class="input-group input-group-solid border border-gray-300 rounded shadow-sm">
                                    <span class="input-group-text bg-transparent border-0"><i
                                            class="fas fa-id-card text-muted"></i></span>
                                    <input type="number" id="cod_tercero" name="cod_ter_MaeTerceros"
                                        class="form-control border-0 gen-hash fw-bolder" readonly required>
                                </div>
                            </div>

                            <div class="fv-row mb-4 position-relative">
                                <label class="form-label fw-bold text-gray-700 fs-7 text-uppercase">Obligación / Línea
                                    de Crédito *</label>
                                <div class="input-group input-group-solid border border-gray-300 rounded shadow-sm">
                                    <span class="input-group-text bg-transparent border-0"><i
                                            class="fas fa-search text-muted"></i></span>
                                    <input type="text" id="search_obligacion" class="form-control border-0"
                                        placeholder="Escribe para buscar..." autocomplete="off" required>
                                    <input type="hidden" id="id_obligacion" name="id_obligacion">
                                </div>
                                <div class="list-group position-absolute w-100 shadow-lg d-none custom-dropdown-list"
                                    id="list_obligacion">
                                    @if (isset($lineasCredito))
                                        @foreach ($lineasCredito as $id => $nombre)
                                            <button type="button"
                                                class="list-group-item list-group-item-action py-2 px-4 fs-8 border-0 border-bottom"
                                                data-id="{{ $id }}">{{ $nombre }}</button>
                                        @endforeach
                                    @endif
                                </div>
                            </div>

                            <div class="fv-row mb-0">
                                <label class="form-label fw-bold text-gray-700 fs-7 text-uppercase">Monto Pagado
                                    *</label>
                                <div class="input-group input-group-solid border border-gray-300 rounded shadow-sm">
                                    <span class="input-group-text bg-transparent border-0 fw-bold">$</span>
                                    <input type="text" id="monto_pagado_display"
                                        class="form-control border-0 fw-bolder text-success gen-hash" placeholder="0"
                                        required>
                                    <input type="hidden" id="monto_pagado" name="monto_pagado">
                                </div>
                            </div>

                            <div class="fv-row mt-4 position-relative">
                                <label class="form-label fw-bold text-gray-700 fs-7 text-uppercase">Tipo de Pago
                                    <span class="text-muted normal-case fw-normal">(opcional)</span></label>
                                <div class="input-group input-group-solid border border-gray-300 rounded shadow-sm">
                                    <span class="input-group-text bg-transparent border-0"><i
                                            class="fas fa-search text-muted"></i></span>
                                    <input type="text" id="search_tipo_pago" class="form-control border-0"
                                        placeholder="Busca el tipo de pago..." autocomplete="off">
                                    <input type="hidden" id="tipo_pago" name="tipo_pago">
                                </div>
                                @php
                                    $tiposPago = [
                                        'Pago normal',
                                        'Pago parcial',
                                        'Pago total',
                                        'Pago anticipado',
                                        'Pago de cuota atrasada',
                                        'Abono a capital',
                                        'Pago de intereses',
                                        'Pago mixto',
                                        'Pago acuerdo de pago',
                                        'Pago refinanciación',
                                        'Pago reestructuración',
                                        'Pago cobro jurídico',
                                        'Pago extraordinario',
                                        'Pago con descuento',
                                        'Ajuste de pago',
                                        'Reverso de pago',
                                        'Condonación',
                                    ];
                                @endphp
                                <div class="list-group position-absolute w-100 shadow-lg d-none custom-dropdown-list"
                                    id="list_tipo_pago">
                                    @foreach ($tiposPago as $tipo)
                                        <button type="button"
                                            class="list-group-item list-group-item-action py-2 px-4 fs-8 border-0 border-bottom"
                                            data-id="{{ $tipo }}">{{ $tipo }}</button>
                                    @endforeach
                                </div>
                            </div>
                        </div>

                        <!-- Columna Derecha -->
                        <div class="col-md-6">
                            <div class="fv-row mb-4">
                                <label class="form-label fw-bold text-gray-700 fs-7 text-uppercase">Fecha y Hora de
                                    Pago *</label>
                                <input type="datetime-local" id="fecha_pago" name="fecha_pago"
                                    class="form-control form-control-solid border border-gray-300 gen-hash" required>
                                {{-- 'Y-m-d\TH:i' --}}
                            </div>

                            <div class="fv-row mb-4 position-relative">
                                <label class="form-label fw-bold text-gray-700 fs-7 text-uppercase">Banco *</label>
                                <div class="input-group input-group-solid border border-gray-300 rounded shadow-sm">
                                    <span class="input-group-text bg-transparent border-0"><i
                                            class="fas fa-search text-muted"></i></span>
                                    <input type="text" id="search_banco" class="form-control border-0"
                                        placeholder="Escribe para buscar banco..." autocomplete="off" required>
                                    <input type="hidden" id="id_banco" name="id_banco">
                                </div>
                                <div class="list-group position-absolute w-100 shadow-lg d-none custom-dropdown-list"
                                    id="list_banco">
                                    @if (isset($idBanco))
                                        @foreach ($idBanco as $idb)
                                            <button type="button"
                                                class="list-group-item list-group-item-action py-2 px-4 fs-8 border-0 border-bottom"
                                                data-id="{{ $idb->id }}">{{ $idb->numero_cuenta }} -
                                                {{ $idb->banco }}</button>
                                        @endforeach
                                    @endif
                                </div>
                            </div>

                            <div class="fv-row">
                                <label class="form-label fw-bold text-gray-700 fs-7 text-uppercase">Documento Soporte*</label>
                                <div class="drop-zone-custom position-relative" id="drop_zone_area" tabindex="0">
                                    <input type="file" id="archivo_soporte" name="archivo_soporte" class="d-none"
                                        accept=".pdf,.jpg,.jpeg,.png" required>
                                    <label for="archivo_soporte"
                                        class="w-100 h-100 cursor-pointer d-flex flex-column align-items-center justify-content-center py-2 text-center">
                                        <i class="fas fa-cloud-upload-alt fs-4 text-primary mb-1"></i>
                                        <span class="fs-9 text-gray-800 fw-bold">Clic, Arrastra o Pega (Ctrl+V)</span>
                                    </label>
                                </div>
                            </div>
                            <div id="preview_container" class="col-12 d-none mt-1">
                            <div
                                class="bg-light rounded p-1 d-flex align-items-center border border-dashed border-gray-400">
                                <div class="symbol symbol-50px me-4">
                                    <img id="image_preview" src="" class="d-none shadow-sm rounded"
                                        style="width: 50px; height: 50px; object-fit: cover;">
                                    <div id="pdf_preview_icon" class="symbol-label bg-white d-none shadow-sm"><i
                                            class="fas fa-file-pdf text-danger fs-2"></i></div>
                                </div>
                                <div class="flex-grow-1 overflow-hidden">
                                    <span id="file_name_preview"
                                        class="text-gray-800 fw-bolder fs-8 d-block text-truncate">Nombre.pdf</span>
                                </div>
                                <button type="button"
                                    class="btn btn-icon btn-sm btn-active-light-danger border-0 ms-2"
                                    onclick="resetFile()"><i class="fas fa-times"></i></button>
                            </div>
                        </div>
                        </div>

                        <!-- Fila Inferior Completa -->
                        <div class="col-12 mt-2">
                            <div class="p-4 bg-light-soft border border-dashed border-gray-300 rounded-3">
                                <div class="row g-3">
                                    <div class="col-md-3">
                                        <label class="form-label fw-bold text-gray-600 fs-9 text-uppercase">Desde
                                            Cuota</label>
                                        <input type="number" name="numero_cuota" id="numero_cuota"
                                            class="form-control form-control-sm border-gray-300 bg-white"
                                            placeholder="Ej: 1">
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label fw-bold text-gray-600 fs-9 text-uppercase">Hasta
                                            Cuota</label>
                                        <input type="number" name="hasta_cuota" id="hasta_cuota"
                                            class="form-control form-control-sm border-gray-300 bg-white"
                                            placeholder="Ej: 1">
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label fw-bold text-gray-600 fs-9 text-uppercase">PR</label>
                                        <input type="number" name="pr" id="pr"
                                            class="form-control form-control-sm border-gray-300 bg-white"
                                            placeholder="0">
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label fw-bold text-gray-600 fs-9 text-uppercase">CCO</label>
                                        <input type="number" name="cco" id="cco"
                                            class="form-control form-control-sm border-gray-300 bg-white"
                                            placeholder="0">
                                    </div>
                                </div>
                                <div class="form-text fs-9 text-muted mt-1">Al llenar "Desde Cuota" se copia automáticamente a "Hasta Cuota" — solo cámbiala si el pago cubre varias cuotas seguidas.</div>
                            </div>
                        </div>

                        <div class="col-12 mt-4">
                            <div class="fv-row">
                                <label class="form-label fw-bold text-gray-700 fs-7 text-uppercase">Observación</label>
                                <textarea name="observacion" id="observacion"
                                    class="form-control form-control-solid border border-gray-300 shadow-sm" rows="1"
                                    placeholder="Agrega un comentario u observación opcional..." maxlength="255"></textarea>
                            </div>
                        </div>                        

                        <div class="col-12">
                            <div
                                class="bg-light-primary rounded-pill px-4 py-2 border border-primary border-dashed d-flex align-items-center">
                                <i class="fas fa-fingerprint text-primary me-2"></i>
                                <span class="fs-9 text-primary fw-bold me-2 uppercase">Integridad (Hash):</span>
                                <input type="text" id="hash_transaccion" name="hash_transaccion"
                                    class="bg-transparent border-0 p-0 text-primary fs-9 font-monospace w-100" readonly
                                    placeholder="Calculando...">
                            </div>
                        </div>
                    </div>
                </form>
            </div>

            <div class="modal-footer bg-light py-4 px-8 border-0">
                <button type="button" class="btn btn-light fw-bold rounded-pill px-6"
                    data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" form="formModalComprobante"
                    class="btn btn-success rounded-pill fw-bolder px-10 shadow-sm" id="btnSubmitComprobante">
                    <i class="fas fa-save me-2 text-white"></i> Guardar y Vincular Pago
                </button>
            </div>
        </div>
    </div>
</div>

<!-- ============================================================
     MODAL 2: IDENTIFICACIÓN BANCOS (BUSCADOR Y CRUCE)
     ============================================================ -->
<div class="modal fade" id="modalIdentificacionBancos" tabindex="-1" data-bs-backdrop="static" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg"
            style="border-radius: 12px; overflow: hidden; background-color: #f8f9fa;">

            <div
                class="modal-header border-bottom border-gray-200 py-3 px-5 bg-white d-flex justify-content-between align-items-center">
                <div class="d-flex align-items-center">
                    <div class="symbol symbol-35px me-3">
                        <div class="symbol-label bg-light-primary text-primary rounded-circle"><i
                                class="fas fa-search-dollar fs-5"></i></div>
                    </div>
                    <div>
                        <h3 class="fw-bolder m-0 text-dark fs-5">Identificación de pagos</h3>
                        <span class="text-muted fs-9">Vincula movimientos bancarios con pagos de cartera</span>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="bg-white px-5 py-4 border-bottom border-gray-200 shadow-sm">
                <div class="d-flex gap-2">
                    <div class="input-group input-group-solid">
                        <span class="input-group-text"><i class="fas fa-search fs-4"></i></span>
                        <input type="text" id="modalBuscadorGlobal" class="form-control ps-0 fs-6 fw-bold"
                            placeholder="Escribe Cédula, Nombre del Cliente, Valor o Hash...">
                    </div>
                    <button class="btn btn-primary fw-bolder px-8" type="button" id="btnBuscarModal">BUSCAR</button>
                </div>
                <div class="mt-2 ps-1">
                    <span class="text-muted fs-10 text-uppercase fw-bolder">Sugerencia: Puedes buscar por valores
                        exactos sin puntos ni comas para mayor precisión.</span>
                </div>
            </div>

            <div class="modal-body p-3">
                <div class="row g-2">
                    <div class="col-lg-5">
                        <div class="bg-white shadow-sm border border-gray-300 rounded-3 overflow-hidden d-flex flex-column"
                            style="height: 55vh;">
                            <div class="bg-gray-100 border-bottom border-gray-300 px-3 py-2">
                                <span class="fw-bold text-primary fs-9 text-uppercase"><i
                                        class="fas fa-university me-1"></i> Extractos Bancarios</span>
                            </div>
                            <div class="table-responsive flex-grow-1">
                                <table class="table-gsheets table-hover m-0">
                                    <thead class="sticky-top bg-white">
                                        <tr>
                                            <th class="col-index" style="width: 30px;">#</th>
                                            <th style="width: 70px;">FECHA</th>
                                            <th>REFERENCIA / BANCO</th>
                                            <th class="text-end" style="width: 100px;">VALOR</th>
                                        </tr>
                                    </thead>
                                    <tbody id="tbodyBancosModal">
                                        <tr class="empty-placeholder">
                                            <td colspan="4" class="text-center py-10 text-muted">
                                                <i class="fas fa-arrow-up d-block fs-1 opacity-25 mb-2"></i> Escribe
                                                algo arriba para buscar
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-7">
                        <div class="bg-white shadow-sm border border-gray-300 rounded-3 overflow-hidden d-flex flex-column"
                            style="height: 55vh;">
                            <div class="bg-gray-100 border-bottom border-gray-300 px-3 py-2">
                                <span class="fw-bold text-info fs-9 text-uppercase"><i
                                        class="fas fa-receipt me-1"></i> Pagos en Cartera</span>
                            </div>
                            <div class="table-responsive flex-grow-1">
                                <table class="table-gsheets table-hover m-0">
                                    <thead class="sticky-top bg-white">
                                        <tr>
                                            <th class="col-index" style="width: 30px;">#</th>
                                            <th style="width: 70px;">FECHA</th>
                                            <th>CLIENTE / OBLIGACIÓN</th>
                                            <th class="text-end" style="width: 90px;">MONTO</th>
                                            <th class="text-center" style="width: 80px;">ACCIÓN</th>
                                        </tr>
                                    </thead>
                                    <tbody id="tbodyCarteraModal">
                                        <tr class="empty-placeholder">
                                            <td colspan="5" class="text-center py-10 text-muted">
                                                <i class="fas fa-search d-block fs-1 opacity-25 mb-2"></i> Resultados
                                                de cartera aparecerán aquí
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="modal-footer bg-light py-2 px-5 border-0">
                <button type="button" class="btn btn-sm btn-secondary fw-bold rounded-pill"
                    data-bs-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>

{{-- Formulario Oculto para procesar el cruce --}}
<form id="formConciliacionModal" action="{{ route('contabilidad.extractos.conciliacion-manual') }}" method="POST"
    style="display: none;">
    @csrf
    <input type="hidden" name="id_interaccion" value="{{ $interaction->id ?? 0 }}">
    <input type="hidden" name="id_transacciones" id="modal_input_transacciones">
    <input type="hidden" name="id_comprobante" id="modal_input_comprobante">
</form>


<script>
    /**
     * =========================================================================
     * 1. UTILIDADES GLOBALES Y ESTADO
     * =========================================================================
     */
    // Exponer función global para calcular fechas automáticas de la agenda
    window.addDays = function(days) {
        const date = new Date();
        date.setDate(date.getDate() + days);
        const tzOffset = (new Date()).getTimezoneOffset() * 60000;
        const localISOTime = (new Date(date - tzOffset)).toISOString().slice(0, 16);
        const $dateInput = $('#next_action_date');
        $dateInput.val(localISOTime).trigger('change');
        $dateInput.removeClass('is-invalid input-error').addClass('is-valid');
    };

    const myUserId = "{{ Auth::id() }}";

    function toggleAssignment() {
        if ($('#handled_by_me').is(':checked')) {
            $('#panel-me').show();
            $('#panel-other').hide();
            $('#assigned_user_hidden').val(myUserId);
            $('#id_user_asignacion').prop('required', false).val(myUserId).trigger('change');
        } else {
            $('#panel-me').hide();
            $('#panel-other').show();
            $('#assigned_user_hidden').val(
                $('#id_user_asignacion').val()
            );
            $('#id_user_asignacion').prop('required', true).val('').trigger('change');
        }
    }

    // Latido Anti-desconexión
    setInterval(function() {
        fetch(window.location.href, {
            method: 'HEAD',
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        }).catch(() => {});
    }, 60000);


    /**
     * =========================================================================
     * 2. APP DE INTERACCIONES CRM (Arquitectura Modular Escalable)
     * =========================================================================
     */
    const CRMApp = (function($) {
        'use strict';

        // --- Configuración ---
        const CONFIG = {
            urls: {
                searchClients: @json(route('interactions.search-clients') ?? '')
            }
        };

        const DOM = {
            form: '#interaction-form',
            loader: '#ajax-loader',
            overlay: '#loading-overlay',
            timer: '#timer',
            durationInp: '#duration',
            durationDisp: '#duration-display',
            startTimeInp: '#start_time',
            btnSiguiente1: '#btn-siguiente-paso',
            clientSelect: '#client_id',
            clientCard: '#client-info-card',
            thirdFields: '#third-party-fields',
            thirdPartyCheck: '#caller_third',
            handledByMe: '#handled_by_me',
            handledByOther: '#handled_by_other',
            panelMe: '#panel-me',
            panelOther: '#panel-other',
            areaSelect: '#id_area_de_asignacion',
            cargoSelect: '#id_cargo_asignacion',
            lineaSelect: 'select[name="id_linea_de_obligacion[]"]',
            distritoSelect: '#id_distrito_interaccion',
            btnSyncFrom: '#sync-from-client-btn',
            btnSyncTo: '#sync-to-client-btn',
            outcome: '#outcome',
            planningSection: '#planning-section',
            historySection: '#history-section',
            historyList: '#interaction-history-list',
            parentIdInp: '#parent_interaction_id'
        };

        let state = {
            startTimeInterval: null,
            startTime: null,
            accumulatedTime: 0,
            isPaused: false
        };

        // --- Módulo UI ---
        const UI = {
            showLoader: () => $(DOM.loader).show(),
            hideLoader: () => $(DOM.loader).hide(),
            markError: function(element, isWrapper = false) {
                const $el = $(element);
                if (!$el.prop('required') && !isWrapper) return;
                if (isWrapper || $el.hasClass('grid-gallery') || $el.hasClass('bg-light')) {
                    $el.addClass(isWrapper ? 'sync-wrapper-error' : 'container-error');
                } else if ($el.hasClass('select2-hidden-accessible')) {
                    $el.next('.select2-container').addClass('select2-error');
                } else {
                    $el.addClass('input-error is-invalid').removeClass('is-valid');
                }
            },
            cleanError: function(element, isWrapper = false) {
                const $el = $(element);
                if (isWrapper || $el.hasClass('grid-gallery') || $el.hasClass('bg-light')) {
                    $el.removeClass('sync-wrapper-error container-error');
                } else if ($el.hasClass('select2-hidden-accessible')) {
                    $el.next('.select2-container').removeClass('select2-error');
                } else {
                    $el.removeClass('input-error is-invalid');
                    if ($el.prop('required')) $el.addClass('is-valid');
                    else $el.removeClass('is-valid');
                }
            },
            showTab: function(tabId) {
                let tabElement = (tabId === 'resultado-tab') ? document.getElementById('profile-tab') :
                    document.getElementById('home-tab');
                new bootstrap.Tab(tabElement).show();
                const progress = tabId === 'principal-tab' ? 50 : 100;
                $('#form-progress').css('width', progress + '%').attr('aria-valuenow', progress);
            },
            handleFileSelect: function(input) {
                const label = document.getElementById('file-label');
                const dropZone = document.getElementById('drop-zone');
                const previewWrapper = document.getElementById('image-preview-wrapper');
                const previewImg = document.getElementById('img-preview-element');

                if (input.files && input.files[0]) {
                    let file = input.files[0];
                    label.innerHTML =
                        `<span class="text-success fw-bold"><i class="bi bi-check-circle-fill me-1"></i> ${file.name}</span>`;
                    dropZone.style.borderColor = '#198754';
                    dropZone.style.backgroundColor = '#f8fff9';

                    if (file.type.startsWith('image/')) {
                        const reader = new FileReader();
                        reader.onload = e => {
                            previewImg.src = e.target.result;
                            previewWrapper.style.display = 'block';
                        }
                        reader.readAsDataURL(file);
                    } else {
                        previewWrapper.style.display = 'none';
                    }
                } else {
                    label.innerText = 'Adjuntar archivo';
                    label.classList.remove('text-success');
                    dropZone.style.borderColor = '';
                    dropZone.style.backgroundColor = '';
                    previewWrapper.style.display = 'none';
                }
            }
        };

        // --- Módulo Clientes ---
        const ClientManager = {
            toggleThirdParty: function() {
                const isThird = $(DOM.thirdPartyCheck).is(':checked');
                $(DOM.thirdFields).toggle(isThird);
                if (!isThird) {
                    ['#nombre_quien_llama', '#cedula_quien_llama', '#celular_quien_llama'].forEach(s =>
                        UI.cleanError(s));
                    UI.cleanError('#container-parentesco', true);
                }
            },
            generateAvatar: function(name) {
                const colors = ['#6B9BD1', '#7FA9D3', '#93B7D5', '#A7C5D7', '#BBD3D9'];
                const initials = name.split(' ').map(n => n.charAt(0)).join('').toUpperCase().substring(
                    0, 2);
                return {
                    initials: initials || '—',
                    color: colors[name.charCodeAt(0) % colors.length]
                };
            },
            updateClientCard: function(clientId) {
                if (!clientId) {
                    $(DOM.clientCard).fadeOut();
                    $(DOM.historySection).fadeOut();
                    Timer.reset();
                    return;
                }
                UI.cleanError(DOM.clientSelect);
                $('#error-client-msg').hide();
                Timer.start();
                UI.showLoader();

                const url = @json(route('interactions.cliente.show', ['cod_ter' => ':cod_ter']) ?? '').replace(':cod_ter', clientId);
                $(DOM.historyList).html(
                    '<div class="text-center py-4 small"><div class="spinner-border spinner-border-sm text-dark"></div> Cargando datos...</div>'
                );

                $.ajax({
                        url: url,
                        type: 'GET',
                        dataType: 'json',
                        timeout: 15000
                    })
                    .done(data => {
                        if (data.error) throw new Error(data.error);
                        $('#info-nombre').text(data.nom_ter || 'No registrado');
                        $('#info-id').text(`${data.cod_ter || 'N/A'}`);
                        $('#info-distrito').text(data.distrito?.NOM_DIST || 'No registrado');
                        $('#info-categoria').text(data.maeTipos?.nombre || 'No registrado');
                        $('#info-email').text(data.email || 'No registrado');
                        $('#info-telefono').text(data.tel1 || 'No registrado');
                        $('#info-direccion').text(data.dir || 'No registrado');
                        $('#btn-editar-cliente').attr('href',
                            `/maestras/terceros/${data.cod_ter}/edit`);
                        $('#btn-ver-cliente').attr('href', `/maestras/terceros/${data.cod_ter}`);
                        HistoryManager.renderFull(data.history);
                        $(DOM.clientCard).fadeIn();
                        ClientManager.toggleThirdParty();
                        toastr.success('Información cargada');
                    })
                    .fail(HistoryManager.handleAjaxError)
                    .always(() => UI.hideLoader());
            }
        };

        // --- Módulo Cronómetro ---
        const Timer = {
            start: function(resume = false) {
                if (!resume) {
                    this.stop();
                    state.startTime = new Date();
                    state.accumulatedTime = 0;
                    $(DOM.startTimeInp).val(state.startTime.toISOString());
                } else {
                    state.startTime = new Date();
                }
                state.isPaused = false;
                $('#timer-indicator').css({
                    'background-color': '#059669'
                });
                $('#btn-timer-toggle').html('<i class="bi bi-pause"></i>').attr('title', 'Pausar');

                state.startTimeInterval = setInterval(() => {
                    if (!state.isPaused) {
                        const now = new Date();
                        const diff = Math.round((now - state.startTime) / 1000) + state
                            .accumulatedTime;
                        this.updateDisplay(diff);
                    }
                }, 1000);
            },
            pause: function() {
                if (state.isPaused) {
                    this.start(true);
                } else {
                    state.isPaused = true;
                    clearInterval(state.startTimeInterval);
                    const now = new Date();
                    state.accumulatedTime += Math.round((now - state.startTime) / 1000);
                    $('#timer-indicator').css({
                        'background-color': '#D97706'
                    });
                    $('#btn-timer-toggle').html('<i class="bi bi-play"></i>').attr('title', 'Reanudar');
                }
            },
            stop: function() {
                if (state.startTimeInterval) clearInterval(state.startTimeInterval);
                state.startTimeInterval = null;
            },
            reset: function() {
                this.stop();
                state.startTime = null;
                state.accumulatedTime = 0;
                state.isPaused = false;
                $(DOM.startTimeInp).val('');
                this.updateDisplay(0);
                $('#timer-indicator').css({
                    'background-color': '#333'
                });
                $('#btn-timer-toggle').html('<i class="bi bi-pause"></i>').attr('title', 'Pausar');
            },
            updateDisplay: function(seconds) {
                $(DOM.durationInp).val(seconds);
                $(DOM.durationDisp).val(`${seconds} segundos`);
                const mins = Math.floor(seconds / 60);
                const secs = seconds % 60;
                $(DOM.timer).text(`${mins < 10 ? '0' + mins : mins}:${secs < 10 ? '0' + secs : secs}`);
            }
        };

        // --- Módulo Historial ---
        const HistoryManager = {
            renderFull: function(historyData) {
                const $list = $(DOM.historyList);
                const $listBottom = $('#interaction-history-list-bottom');
                $list.empty();
                if ($listBottom.length) $listBottom.empty();

                if (historyData && historyData.length > 0) {
                    const html = historyData.map(item => this.buildCardHtml(item)).join('');
                    $list.html(html);
                    if ($listBottom.length) $listBottom.html(html);
                    $(DOM.historySection).fadeIn();
                    this.restoreParentSelection();
                } else {
                    const emptyHtml =
                        `<div class="text-center py-4 text-muted small"><p>No hay interacciones previas.</p></div>`;
                    $list.html(emptyHtml);
                    if ($listBottom.length) $listBottom.html(emptyHtml);
                }
            },
            buildCardHtml: function(item) {
                const url = `/interactions/${item.id}/show`;
                const isSuccess = ['2', '3', '5'].includes(item.outcome);
                const isPending = ['1', '4'].includes(item.outcome);
                const badgeColor = isSuccess ? '#39C666' : (isPending ? '#FFA21D' : '#596CD8');
                const safeNotes = item.notes ? $('<div>').text(item.notes).html() :
                    '<em>Sin notas.</em>';

                return `
            <div class="history-item mb-3 timeline-item" id="history-item-${item.id}">
                <div class="border" style="border-radius: 4px;">
                    <div class="bg-light d-flex justify-content-between align-items-center py-2 px-3 collapsed" 
                         data-bs-toggle="collapse" data-bs-target="#collapseInteraction-${item.id}" style="cursor:pointer">
                        <div class="d-flex align-items-center gap-2 small">                                
                            <span style="color: ${badgeColor}; font-weight: bold;">[${item.outcome}]</span>
                            <span class="text-muted border-start ps-2">${item.type}</span>
                        </div>
                        <small class="text-muted">${item.date}</small>
                    </div>
                    <div id="collapseInteraction-${item.id}" class="collapse">
                        <div class="p-3 bg-white border-top">
                            <div class="mb-2"><div class="small text-dark">${safeNotes}</div></div>
                            <div class="d-flex justify-content-between align-items-end pt-2 border-top mt-2">
                                <div class="small text-muted">Gestor: <strong>${item.agent}</strong></div>
                                <div class="d-flex gap-2">
                                    <a href="${url}" target="_blank" class="text-primary small text-decoration-none">Ver caso</a>
                                    <a href="javascript:void(0)" class="text-dark small text-decoration-none fw-bold btn-escalate" 
                                       data-id="${item.id}" data-info="${item.type} - ${item.date}">Vincular</a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>`;
            },
            selectParent: function(id, info) {
                $(DOM.parentIdInp).val(id);
                $('#selected-parent-text').text(info);
                $('#selected-parent-info').fadeIn();
                $('.history-item > div').removeClass('border-dark');
                $(`.history-list #history-item-${id} > div`).addClass('border-dark');
                toastr.info('Interacción vinculada');
            },
            clearParent: function() {
                $(DOM.parentIdInp).val('');
                $('#selected-parent-info').fadeOut();
                $('.history-item > div').removeClass('border-dark');
            },
            restoreParentSelection: function() {
                const parentId = $(DOM.parentIdInp).val();
                if (parentId) {
                    const $items = $(`.history-list #history-item-${parentId} > div`);
                    if ($items.length) {
                        $items.addClass('border-dark');
                        $('#selected-parent-info').show();
                    }
                }
            },
            handleAjaxError: function(xhr, status, error) {
                const msg = xhr.responseJSON?.error || (status === 'timeout' ? 'Timeout.' :
                    'Error de conexión.');
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: msg,
                    confirmButtonColor: '#111827'
                });
            }
        };

        // --- Módulo Sincronización ---
        const SyncManager = {
            syncFromClient: function() {
                const clientId = $(DOM.clientSelect).val();
                if (!clientId) return Swal.fire('Aviso', 'Selecciona un cliente.', 'warning');
                const btn = $(DOM.btnSyncFrom);
                const ogHtml = btn.html();
                btn.html('<span class="spinner-border spinner-border-sm"></span>');
                setTimeout(() => {
                    Swal.fire({
                        toast: true,
                        position: 'top-end',
                        icon: 'success',
                        title: 'Datos cargados',
                        showConfirmButton: false,
                        timer: 3000
                    });
                    btn.html(ogHtml);
                }, 800);
            },
            syncToClient: function() {
                const clientId = $(DOM.clientSelect).val();
                const distId = $(DOM.distritoSelect).val();
                if (!clientId) return Swal.fire('Aviso', 'Falta cliente', 'warning');
                if (!distId) return Swal.fire('Aviso', 'Selecciona dato a guardar', 'warning');
                Swal.fire({
                    title: 'Actualizar',
                    text: '¿Guardar este dato permanentemente en el cliente?',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonText: 'Sí',
                    confirmButtonColor: '#111827'
                }).then(res => {
                    if (res.isConfirmed) {
                        const btn = $(DOM.btnSyncTo);
                        const ogHtml = btn.html();
                        btn.html('<span class="spinner-border spinner-border-sm"></span>');
                        setTimeout(() => {
                            Swal.fire('Guardado', 'Actualizado con éxito', 'success');
                            btn.html(ogHtml);
                        }, 1000);
                    }
                });
            }
        };

        // --- Módulo Validación ---
        const Validation = {
            toggleResponsibility: function() {
                UI.cleanError(DOM.areaSelect);
                UI.cleanError(DOM.cargoSelect);
                if ($(DOM.handledByMe).is(':checked')) {
                    $(DOM.panelMe).show();
                    $(DOM.panelOther).hide();
                } else {
                    $(DOM.panelMe).hide();
                    $(DOM.panelOther).show();
                }
            },
            validateStep1: function() {
                let isValid = true;
                let firstErr = null;
                if (!$(DOM.clientSelect).val()) {
                    UI.markError(DOM.clientSelect);
                    $('#error-client-msg').show();
                    isValid = false;
                    firstErr = firstErr || $(DOM.clientSelect).parent();
                }
                if ($(DOM.thirdPartyCheck).is(':checked')) {
                    ['#nombre_quien_llama', '#cedula_quien_llama', '#celular_quien_llama'].forEach(
                        id => {
                            if (!$(id).val().trim()) {
                                UI.markError(id);
                                isValid = false;
                                firstErr = firstErr || $(id);
                            }
                        });
                    if (!$('input[name="parentesco_quien_llama"]:checked').length) {
                        UI.markError('#container-parentesco', true);
                        isValid = false;
                        firstErr = firstErr || $('#container-parentesco');
                    }
                }
                if (!$('input[name="interaction_channel"]:checked').length) {
                    UI.markError('#container-channel .grid-gallery', true);
                    isValid = false;
                    firstErr = firstErr || $('#container-channel');
                }
                if (!$('input[name="interaction_type"]:checked').length) {
                    UI.markError('#container-type', true);
                    isValid = false;
                    firstErr = firstErr || $('#container-type');
                }

                let allLineasValid = true;
                const $allLineas = $(DOM.lineaSelect);
                $allLineas.each(function() {
                    if (!$(this).val()) {
                        UI.markError(this);
                        allLineasValid = false;
                    } else {
                        UI.cleanError(this);
                    }
                });
                if (!allLineasValid) {
                    isValid = false;
                    firstErr = firstErr || $allLineas.filter(function() {
                        return !$(this).val();
                    }).first();
                }

                if ($(DOM.handledByOther).is(':checked') && !$('#id_user_asignacion').val()) {
                    UI.markError('#id_user_asignacion');
                    isValid = false;
                    firstErr = firstErr || $('#id_user_asignacion').parent();
                }
                return {
                    isValid,
                    firstErr
                };
            },
            submitForm: function(e) {
                e.preventDefault();
                // OJO: Timer.stop() va DENTRO del "si confirma" — antes se llamaba aquí arriba,
                // antes de siquiera mostrar el diálogo, así que si la persona daba "Cancelar" el
                // cronómetro quedaba apagado para siempre (stop() no acumula el tiempo transcurrido
                // ni se reanuda solo, a diferencia de pause()): la duración dejaba de registrarse
                // aunque siguiera trabajando en la interacción. Mientras el diálogo está abierto el
                // tiempo sigue corriendo con normalidad; solo se congela si de verdad va a guardar.
                Swal.fire({
                    title: 'Confirmar guardado',
                    text: "¿Deseas guardar la interacción ahora?",
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonText: 'Guardar',
                    cancelButtonText: 'Cancelar',
                    confirmButtonColor: '#111827',
                    cancelButtonColor: '#d1d5db',
                    allowOutsideClick: false,
                    allowEscapeKey: false
                }).then((result) => {
                    if (result.isConfirmed || result.value || result === true) {
                        Timer.stop();
                        // El botón se deshabilita justo aquí, al confirmar de verdad — no antes.
                        // Antes había un listener aparte que lo deshabilitaba apenas se disparaba
                        // el submit nativo (el primer clic en "Guardar", antes de este diálogo
                        // siquiera abrirse). El problema: form.submit() llamado por código (como
                        // aquí abajo) NO vuelve a disparar el evento "submit", así que si la
                        // persona cancelaba el diálogo el botón quedaba deshabilitado para
                        // siempre, sin nada que lo reactivara. Deshabilitarlo solo cuando SÍ se
                        // va a enviar de verdad evita el problema de raíz.
                        const btn = document.getElementById('btn-submit-interaccion');
                        if (btn) btn.disabled = true;
                        document.querySelector(DOM.form).submit();
                    }
                });
            }
        };

        // --- Inicialización Plugins y Eventos ---
        function initPlugins() {
            $('.select2').select2({
                theme: 'bootstrap-5',
                dropdownParent: $('body')
            });
            $(DOM.clientSelect).select2({
                theme: 'bootstrap-5',
                placeholder: 'Buscar...',
                allowClear: true,
                minimumInputLength: 2,
                ajax: {
                    url: CONFIG.urls.searchClients,
                    dataType: 'json',
                    delay: 250,
                    data: p => ({
                        q: p.term,
                        page: p.page || 1
                    }),
                    processResults: d => ({
                        results: d.results.map(i => ({
                            id: i.cod_ter,
                            text: `${i.cod_ter} - ${i.apl1} ${i.apl2} ${i.nom1} ${i.nom2}`
                        })),
                        pagination: {
                            more: d.pagination.more
                        }
                    })
                }
            });
            $('#id_user_asignacion').select2({
                theme: 'bootstrap-5',
                placeholder: 'Buscar usuario...',
                allowClear: true,
                minimumInputLength: 3,
                ajax: {
                    url: '/interactions/search-users',
                    dataType: 'json',
                    delay: 250,
                    data: p => ({
                        q: p.term,
                        page: p.page || 1
                    }),
                    processResults: d => ({
                        results: d.results,
                        pagination: {
                            more: d.pagination.more
                        }
                    })
                },
                language: {
                    inputTooShort: () => 'Ingresa 3 letras...',
                    noResults: () => 'No hay usuarios.',
                    searching: () => 'Buscando...'
                }
            });
            toastr.options = {
                "positionClass": "toast-bottom-right",
                "timeOut": "2500"
            };
        }

        function bindEvents() {
            // Interacción Tabs (General y Formulario)
            $('.tab-button').on('click', function() {
                UI.showTab($(this).data('tab'));
            });
            const showTabLinks = document.querySelectorAll('#TabMenu .nav-link');
            const formprogress = document.getElementById('form-progress');
            showTabLinks.forEach(btn => {
                btn.addEventListener('click', function() {
                    formprogress.style.width = this.getAttribute('data-progress') + '%';
                    showTabLinks.forEach(b => b.classList.remove('active'));
                    this.classList.add('active');
                });
            });

            $(DOM.form).on('input change', 'input, textarea, select', function() {
                UI.cleanError(this);
            });
            $(DOM.form).on('select2:select', '.select2', function() {
                UI.cleanError(this);
            });

            $(DOM.clientSelect).on('change', function() {
                ClientManager.updateClientCard($(this).val());
            });
            $('input[name="caller_type"]').on('change', ClientManager.toggleThirdParty);
            $(DOM.btnSiguiente1).on('click', e => {
                e.preventDefault();
                const v = Validation.validateStep1();
                v.isValid ? UI.showTab('resultado-tab') : v.firstErr[0].scrollIntoView({
                    behavior: 'smooth',
                    block: 'center'
                });
            });

            $('input[name="handled_by_agent"]').on('change', toggleAssignment);
            $(DOM.handledByMe + ', ' + DOM.handledByOther).on('change', Validation.toggleResponsibility);
            $(DOM.btnSyncFrom).on('click', SyncManager.syncFromClient);
            $(DOM.btnSyncTo).on('click', SyncManager.syncToClient);

            $('#btn-timer-toggle').on('click', () => Timer.pause());
            $('#btn-timer-reset').on('click', () => Timer.reset());

            const radioNames = ['interaction_channel', 'interaction_type', 'parentesco_quien_llama'];
            radioNames.forEach(name => {
                $(`input[name="${name}"]`).on('change', function() {
                    const map = {
                        interaction_channel: '#container-channel',
                        interaction_type: '#container-type',
                        parentesco_quien_llama: '#container-parentesco'
                    };
                    UI.cleanError($(map[name]).find('.grid-gallery, .bg-light')[0] || map[name],
                        true);
                });
            });

            $('input[name="outcome"]').on('change', function() {
                const val = $(this).next('label').text().trim().toLowerCase();
                const reqPlan = $(this).data('requires-planning') === true || $(this).data(
                    'requires-planning') === 'true';
                if (reqPlan || val.includes('pendiente') || val.includes('no contesta') || val.includes(
                        'seguimiento')) {
                    $('#planning-section').slideDown();
                } else {
                    $('#planning-section').slideUp();
                }

                const esNoEfectivo = $(this).data('motivo-no-efectivo') === true || $(this).data(
                    'motivo-no-efectivo') === 'true';
                const $selectMotivo = $('#motivo_no_efectivo_id');
                if (esNoEfectivo) {
                    $('#motivo-no-efectivo-section').slideDown();
                    $selectMotivo.prop('required', true);
                } else {
                    $('#motivo-no-efectivo-section').slideUp();
                    $selectMotivo.prop('required', false).val('');
                }
            });

            $(document).on('click', '.btn-escalate', function() {
                HistoryManager.selectParent($(this).data('id'), $(this).data('info'));
            });
            $('#clear-parent-selection').on('click', HistoryManager.clearParent);
            $('#refresh-history').on('click', () => ClientManager.updateClientCard($(DOM.clientSelect).val()));
            $(DOM.form).on('submit', Validation.submitForm);

            // Limpiar Borrador
            $(document).on('click', '.btn-limpiar-borrador', function(e) {
                e.preventDefault();
                Swal.fire({
                    title: '¿Limpiar el borrador?',
                    text: "Se perderán todos los datos que hayas escrito.",
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#111827',
                    cancelButtonColor: '#d33',
                    confirmButtonText: 'Sí, borrar',
                    cancelButtonText: 'Cancelar'
                }).then((r) => {
                    if (r.isConfirmed || r.value || r === true) {
                        $('#interaction-form').off();
                        window.location.reload();
                    }
                });
            });
        }

        function init() {
            initPlugins();
            bindEvents();
            Validation.toggleResponsibility();
            if (!$(DOM.clientSelect).val()) Timer.reset();
            $('input[name="outcome"]:checked').trigger('change');
        }

        return {
            init,
            showTab: UI.showTab,
            handleFileSelect: UI.handleFileSelect,
            selectParentInteraction: HistoryManager.selectParent,
            clearParentSelection: HistoryManager.clearParent
        };
    })(jQuery);

    document.addEventListener("DOMContentLoaded", CRMApp.init);
    window.handleFileSelect = CRMApp.handleFileSelect;
    window.selectParentInteraction = CRMApp.selectParentInteraction;
    window.clearParentSelection = CRMApp.clearParentSelection;


    /**
     * =========================================================================
     * 3. LÓGICA DE MODALES: COMPROBANTE DE PAGO Y BANCOS
     * =========================================================================
     */
    document.addEventListener('DOMContentLoaded', function() {

        // --- 3.1. Funciones Globales para Archivos en Modales ---
        window.resetFile = function() {
            const fileInput = document.getElementById('archivo_soporte');
            if (fileInput) fileInput.value = '';
            const prev = document.getElementById('preview_container');
            if (prev) prev.classList.add('d-none');
            ['numero_cuota', 'hasta_cuota', 'pr', 'cco', 'id_obligacion', 'id_banco', 'search_obligacion', 'search_banco',
                'monto_pagado', 'monto_pagado_display', 'tipo_pago', 'search_tipo_pago', 'observacion'
            ].forEach(id => {
                const el = document.getElementById(id);
                if (el) el.value = '';
            });

            // Reset validación visual obligatoria
            const ccoInput = document.getElementById('cco');
            if (ccoInput) {
                ccoInput.removeAttribute('required');
                ccoInput.previousElementSibling.innerHTML = 'CCO';
            }
            const cuotaInput = document.getElementById('numero_cuota');
            if (cuotaInput) {
                cuotaInput.removeAttribute('required');
                cuotaInput.previousElementSibling.innerHTML = 'Desde Cuota';
            }
            const hastaCuotaInput = document.getElementById('hasta_cuota');
            if (hastaCuotaInput) {
                hastaCuotaInput.removeAttribute('required');
                hastaCuotaInput.previousElementSibling.innerHTML = 'Hasta Cuota';
            }
            const prInput = document.getElementById('pr');
            if (prInput) {
                prInput.removeAttribute('required');
                prInput.previousElementSibling.innerHTML = 'PR';
            }
        };

        // --- 3.2. MODAL IDENTIFICACIÓN BANCOS (BUSCADOR Y CRUCE) ---
        let selectedModalIds = [];
        const btnBuscar = document.getElementById('btnBuscarModal');
        const inputBuscar = document.getElementById('modalBuscadorGlobal');

        function buscarGlobal() {
            const valor = inputBuscar.value.trim();
            if (valor.length < 2) return;
            btnBuscar.disabled = true;

            fetch(`{{ route('contabilidad.extractos.buscar-modal') }}?search=${valor}`)
                .then(res => {
                    if (!res.ok) throw new Error(`Error HTTP: ${res.status}`);
                    return res.json();
                })
                .then(data => {
                    selectedModalIds = [];
                    const arrayBancos = data.bancos || (data.data && data.data.bancos) || [];
                    const arrayCartera = data.cartera || (data.data && data.data.cartera) || [];

                    // Lado Banco
                    const tbodyBanco = document.getElementById('tbodyBancosModal');
                    tbodyBanco.innerHTML = arrayBancos.length ? '' :
                        '<tr><td colspan="4" class="text-center py-5">No hay resultados en bancos</td></tr>';

                    function formatearFecha(fechaStr) {
                        const date = new Date(fechaStr);
                        // Ajusta el formato según prefieras: 'es-CO' es útil para Colombia
                        return date.toLocaleDateString('es-CO', {
                            year: '2-digit',
                            month: '2-digit',
                            day: '2-digit'
                        });
                    }

                    arrayBancos.forEach((b, i) => {
                        tbodyBanco.innerHTML += `
                        <tr class="item-extracto cursor-pointer transition-2ms" data-id="${b.id}">
                            <td class="col-index">${i+1}</td>
                            <td class="text-center fw-bold fs-9">${b.fecha}</td>
                            <td><span class="text-dark fw-bold d-block fs-9">${b.oficina || 'N/A'}</span><span class="text-primary fs-10">${b.banco || ''}</span></td>
                            <td class="text-end fw-bold text-success">$${b.valor}</td>
                        </tr>`;
                    });

                    // Lado Cartera
                    const tbodyCartera = document.getElementById('tbodyCarteraModal');
                    tbodyCartera.innerHTML = arrayCartera.length ? '' :
                        '<tr><td colspan="5" class="text-center py-5">No hay resultados en cartera</td></tr>';
                    arrayCartera.forEach((c, i) => {
                        let archivoIcon = c.url_archivo ?
                            `<a href="${c.url_archivo}" target="_blank" class="ms-2 text-info"><i class="fas fa-file-pdf"></i></a>` :
                            '';
                        tbodyCartera.innerHTML += `
                        <tr class="transition-2ms">
                            <td class="col-index">${i+1}</td>
                            <td class="text-center fs-9">${c.fecha}</td>
                            <td><span class="text-dark fw-bold d-block fs-9">Oblig: ${c.obligacion || 'N/A'}</span><span class="text-muted fs-10">Cuota: ${c.cuota || ''} ${archivoIcon}</span></td>
                            <td class="text-end fw-bold">$${c.valor}</td>
                            <td class="text-center"><button type="button" class="btn btn-sm btn-outline-info py-0 px-2 fs-10 fw-bold btn-cruce" data-id="${c.id}">CRUZAR</button></td>
                        </tr>`;
                    });
                })
                .catch(err => Swal.fire('Error', 'No se pudo completar la búsqueda.', 'error'))
                .finally(() => {
                    btnBuscar.disabled = false;
                });
        }

        if (btnBuscar && inputBuscar) {
            btnBuscar.addEventListener('click', buscarGlobal);
            inputBuscar.addEventListener('keyup', e => {
                if (e.key === 'Enter') buscarGlobal();
            });
        }

        $('#tbodyBancosModal').on('click', '.item-extracto', function() {
            const id = $(this).data('id');
            $(this).toggleClass('selected-row');
            const idx = selectedModalIds.indexOf(id);
            if (idx > -1) selectedModalIds.splice(idx, 1);
            else selectedModalIds.push(id);
        });

        $('#tbodyCarteraModal').on('click', '.btn-cruce', function() {
            const idComp = $(this).data('id');
            if (!selectedModalIds.length) return Swal.fire({
                icon: 'warning',
                title: 'Atención',
                text: 'Selecciona movimientos.',
                target: '#modalIdentificacionBancos'
            });

            Swal.fire({
                title: '¿Confirmar Cruce?',
                text: `Vincularás ${selectedModalIds.length} movimiento(s) con este pago.`,
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Sí, Cruzar',
                target: '#modalIdentificacionBancos'
            }).then(res => {
                if (res.value || res.isConfirmed || res === true) {
                    const form = document.getElementById('formConciliacionModal');
                    const fd = new FormData(form);
                    fd.append('id_transacciones', JSON.stringify(selectedModalIds));
                    fd.append('id_comprobante', idComp);
                    fetch(form.action, {
                            method: 'POST',
                            body: fd,
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest'
                            }
                        })
                        .then(r => r.json())
                        .then(data => {
                            if (data.success) {
                                Swal.fire('¡Éxito!', 'Cruce realizado', 'success');
                                $('#modalIdentificacionBancos').modal('hide');
                            }
                        });
                }
            });
        });

        $('#modalIdentificacionBancos').on('hidden.bs.modal', function() {
            selectedModalIds = [];
            if (inputBuscar) inputBuscar.value = '';
            const tbBancos = document.getElementById('tbodyBancosModal');
            const tbCartera = document.getElementById('tbodyCarteraModal');
            if (tbBancos) tbBancos.innerHTML =
                '<tr class="empty-placeholder"><td colspan="4" class="text-center py-10 text-muted">Escribe algo arriba para buscar</td></tr>';
            if (tbCartera) tbCartera.innerHTML =
                '<tr class="empty-placeholder"><td colspan="5" class="text-center py-10 text-muted">Resultados aparecerán aquí</td></tr>';
        });

        const formBancos = document.getElementById('formModalIdentificacionBancos');
        if (formBancos) {
            formBancos.addEventListener('submit', function(e) {
                e.preventDefault();
                const btnSubmit = document.getElementById('btnSubmitBancos');
                btnSubmit.disabled = true;

                const inputVisible = document.getElementById('input_transaccion_visible').value;
                const inputHidden = document.getElementById('id_transacciones_bancos');
                if (inputVisible) inputHidden.value = JSON.stringify([parseInt(inputVisible)]);

                fetch(this.action, {
                        method: 'POST',
                        body: new FormData(this),
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-CSRF-TOKEN': document.querySelector('input[name="_token"]').value,
                            'Accept': 'application/json'
                        }
                    })
                    .then(async res => {
                        if (!res.ok) {
                            const err = await res.json().catch(() => ({}));
                            throw new Error(err.message || 'Error interno');
                        }
                        return res.json();
                    })
                    .then(data => {
                        const modalInst = bootstrap.Modal.getInstance(document.getElementById(
                            'modalIdentificacionBancos'));
                        if (modalInst) modalInst.hide();
                        formBancos.reset();
                        Swal.fire({
                            title: '¡Pago identificado!',
                            text: data.message ||
                                'La transacción se ha vinculado correctamente.',
                            icon: 'success',
                            confirmButtonColor: '#198754'
                        });
                    })
                    .catch(error => Swal.fire('Error', error.message, 'error'))
                    .finally(() => {
                        btnSubmit.disabled = false;
                    });
            });
        }

        // --- 3.3. MODAL COMPROBANTE DE PAGO ---
        const modalElement = document.getElementById('modalComprobante');
        if (!modalElement) return;

        // ------------------------------------------
        modalElement.addEventListener('show.bs.modal', function() {
            const fechaInput = document.getElementById('fecha_pago');
            if (fechaInput) {
                fechaInput.value = ''; // Esto fuerza que esté en blanco al abrir
            }
        });
        // Asegura que el foco quede dentro de la zona de adjuntos para que Ctrl+V
        // se capture de forma fiable en navegadores que restringen 'paste' a
        // elementos enfocados (no solo al modal en sí).
        modalElement.addEventListener('shown.bs.modal', function() {
            const dz = document.getElementById('drop_zone_area');
            if (dz) dz.focus();
        });
        // ------------------------------------------

        let myModal;
        if (typeof bootstrap !== 'undefined') myModal = new bootstrap.Modal(modalElement);

        const formComprobante = document.getElementById('formModalComprobante');
        const modalCodTercero = document.getElementById('cod_tercero');
        const displayInput = document.getElementById('monto_pagado_display');
        const hiddenInput = document.getElementById('monto_pagado');
        const hashTarget = document.getElementById('hash_transaccion');
        const fileInput = document.getElementById('archivo_soporte');
        const dropZone = document.getElementById('drop_zone_area');
        const fechaPagoInput = document.getElementById('fecha_pago');

        // Reset Tipificación al cancelar
        modalElement.querySelectorAll('[data-bs-dismiss="modal"]').forEach(btn => {
            btn.addEventListener('click', function() {
                const searchType = document.getElementById('search-type');
                if (searchType) searchType.value = '';
                document.querySelectorAll('.type-trigger').forEach(radio => radio.checked =
                    false);
                document.querySelectorAll('#container-list-types label').forEach(tag => tag
                    .classList.remove('d-none'));
            });
        });

        // Buscadores Nativos Modal
        function setupBuscadorNativo(inputId, hiddenId, listId) {
            const input = document.getElementById(inputId);
            const hidden = document.getElementById(hiddenId);
            const list = document.getElementById(listId);
            if (!input || !list) return;

            const items = list.querySelectorAll('button');
            input.addEventListener('focus', () => {
                if (items.length > 0) {
                    items.forEach(i => i.style.display = 'block');
                    list.classList.remove('d-none');
                }
            });
            input.addEventListener('input', function() {
                const val = this.value.toLowerCase().trim();
                let hasVisible = false;
                hidden.value = '';
                if (hiddenId !== 'tipo_pago') actualizarHash();
                items.forEach(item => {
                    if (item.textContent.toLowerCase().includes(val)) {
                        item.style.display = 'block';
                        hasVisible = true;
                    } else {
                        item.style.display = 'none';
                    }
                });
                hasVisible ? list.classList.remove('d-none') : list.classList.add('d-none');
            });
            items.forEach(item => {
                item.addEventListener('click', function(e) {
                    e.preventDefault();
                    input.value = this.textContent.trim();
                    hidden.value = this.getAttribute('data-id');
                    list.classList.add('d-none');
                    if (hiddenId !== 'tipo_pago') actualizarHash();
                    hidden.dispatchEvent(new Event('change', {
                        bubbles: true
                    }));
                });
            });
            document.addEventListener('click', (e) => {
                if (!input.contains(e.target) && !list.contains(e.target)) list.classList.add('d-none');
            });
        }
        setupBuscadorNativo('search_obligacion', 'id_obligacion', 'list_obligacion');
        setupBuscadorNativo('search_banco', 'id_banco', 'list_banco');
        setupBuscadorNativo('search_tipo_pago', 'tipo_pago', 'list_tipo_pago');

        // Sincronización automática línea crédito y campos requeridos
        const idObligacionInput = document.getElementById('id_obligacion');
        if (idObligacionInput) {
            idObligacionInput.addEventListener('change', function() {
                const idLineaModal = this.value;
                if (!idLineaModal) return;

                const ccoInput = document.getElementById('cco');
                const ccoLabel = ccoInput ? ccoInput.previousElementSibling : null;
                if (idLineaModal === "5" && ccoInput) {
                    ccoInput.setAttribute('required', 'required');
                    if (!ccoLabel.innerHTML.includes('*')) ccoLabel.innerHTML =
                        'CCO <span class="text-danger fw-bolder">*</span>';
                } else if (ccoInput) {
                    ccoInput.removeAttribute('required');
                    ccoLabel.innerHTML = 'CCO';
                }

                const cuotaInput = document.getElementById('numero_cuota');
                const cuotaLabel = cuotaInput ? cuotaInput.previousElementSibling : null;
                const hastaCuotaInput = document.getElementById('hasta_cuota');
                const hastaCuotaLabel = hastaCuotaInput ? hastaCuotaInput.previousElementSibling : null;
                const prInput = document.getElementById('pr');
                const prLabel = prInput ? prInput.previousElementSibling : null;
                const lineasRequeridas = ["1", "2", "3", "4", "5", "6", "7", "8", "9", "10", "11", "12",
                    "13", "14"
                ];

                if (lineasRequeridas.includes(idLineaModal)) {
                    if (cuotaInput) {
                        cuotaInput.setAttribute('required', 'required');
                        if (!cuotaLabel.innerHTML.includes('*')) cuotaLabel.innerHTML =
                            'Desde Cuota <span class="text-danger fw-bolder">*</span>';
                    }
                    // "Hasta Cuota" no se pide requerida aparte: en cuanto se llena "Desde" se
                    // autocompleta sola (ver el listener de input más abajo), así que a efectos
                    // prácticos siempre queda llena cuando "Desde" también lo está.
                    if (prInput) {
                        prInput.setAttribute('required', 'required');
                        if (!prLabel.innerHTML.includes('*')) prLabel.innerHTML =
                            'PR <span class="text-danger fw-bolder">*</span>';
                    }
                } else {
                    if (cuotaInput) {
                        cuotaInput.removeAttribute('required');
                        cuotaLabel.innerHTML = 'Desde Cuota';
                    }
                    if (hastaCuotaInput) {
                        hastaCuotaLabel.innerHTML = 'Hasta Cuota';
                    }
                    if (prInput) {
                        prInput.removeAttribute('required');
                        prLabel.innerHTML = 'PR';
                    }
                }

                // Sincronización con los selects del formulario principal
                const $selects = $('.select2-linea');
                let yaExiste = false;
                let $selectVacio = null;
                $selects.each(function() {
                    if ($(this).val() == idLineaModal) yaExiste = true;
                    if (!$(this).val() && !$selectVacio) $selectVacio = $(this);
                });
                if (yaExiste) return;
                if ($selectVacio) {
                    $selectVacio.val(idLineaModal).trigger('change');
                } else {
                    $('#btn-add-linea').trigger('click');
                    $('.select2-linea').last().val(idLineaModal).trigger('change');
                }
            });
        }

        // "Desde Cuota" → "Hasta Cuota": al llenar Desde se copia a Hasta automáticamente, para
        // el caso más común (pago de una sola cuota). Solo mientras Hasta no se haya tocado a
        // mano — si la persona ya la cambió para cubrir varias cuotas seguidas, no se la pisa
        // en cada tecla que escriba en Desde.
        (function() {
            const desdeCuotaInput = document.getElementById('numero_cuota');
            const hastaCuotaInput = document.getElementById('hasta_cuota');
            if (!desdeCuotaInput || !hastaCuotaInput) return;

            let hastaTocadaAMano = false;
            hastaCuotaInput.addEventListener('input', () => hastaTocadaAMano = true);

            desdeCuotaInput.addEventListener('input', function() {
                if (!hastaTocadaAMano) hastaCuotaInput.value = this.value;
            });

            // Al limpiar el modal (resetFile) también se limpia el flag, para que el próximo
            // registro vuelva a autocompletar desde cero.
            const modalComprobanteEl = document.getElementById('modalComprobante');
            if (modalComprobanteEl) {
                modalComprobanteEl.addEventListener('hidden.bs.modal', () => hastaTocadaAMano = false);
            }
        })();

        function actualizarHash() {
            const banco = document.getElementById('id_banco')?.value;
            const fechaVal = fechaPagoInput?.value;
            const monto = hiddenInput?.value;
            const tercero = modalCodTercero?.value;
            if (!fechaVal) return;
            let fechaLimpia = fechaVal.replace(/[^0-9]/g, '');
            if (fechaLimpia.length === 12) fechaLimpia += '00';

            if (banco && fechaLimpia && monto && tercero && hashTarget) {
                hashTarget.value = `${banco}-${fechaLimpia}-${monto}-${tercero}`;
            } else if (hashTarget) {
                hashTarget.value = '';
            }
        }

        if (displayInput) {
            displayInput.addEventListener('input', function() {
                let val = this.value.replace(/\./g, '').replace(/[^0-9,]/g, '').replace(',', '.');
                const parts = val.split('.');
                if (parts.length > 2) val = parts[0] + '.' + parts.slice(1).join('');
                if (parts[1] !== undefined && parts[1].length > 2) val = parts[0] + '.' + parts[1]
                    .substring(0, 2);
                hiddenInput.value = val;

                if (val !== '') {
                    let [entero, decimales] = val.split('.');
                    let visual = new Intl.NumberFormat('es-CO').format(parseInt(entero) || 0);
                    if (val.includes('.')) visual += ',' + (decimales !== undefined ? decimales : '');
                    this.value = visual;
                } else {
                    this.value = '';
                }
                actualizarHash();
            });
        }

        document.querySelectorAll('#modalComprobante .gen-hash').forEach(el => {
            el.addEventListener('input', actualizarHash);
            el.addEventListener('change', actualizarHash);
        });

        // Envío del Modal Comprobante
        if (formComprobante) {
            formComprobante.addEventListener('submit', function(e) {
                e.preventDefault();
                if (!document.getElementById('id_obligacion').value || !document.getElementById(
                        'id_banco').value) {
                    return Swal.fire('Atención', 'Selecciona Obligación y Banco válidos.', 'warning');
                }
                ejecutarEnvioComprobante(false);
            });
        }

        function ejecutarEnvioComprobante(forceSave = false) {
            const btnSubmit = document.getElementById('btnSubmitComprobante');
            btnSubmit.disabled = true;

            const formData = new FormData(formComprobante);
            if (!formData.get('id_interaccion') || formData.get('id_interaccion') === '') formData.set(
                'id_interaccion', '0');
            if (forceSave) formData.append('force_save', '1');
            ['numero_cuota', 'hasta_cuota', 'pr', 'cco', 'observacion'].forEach(f => {
                if (!formData.get(f)) formData.delete(f);
            });

            fetch(formComprobante.action, {
                    method: 'POST',
                    body: formData,
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': document.querySelector('input[name="_token"]').value,
                        'Accept': 'application/json'
                    }
                })
                .then(async res => {
                    if (!res.ok) {
                        if (res.status === 419) throw new Error(
                            'La sesión ha caducado por inactividad. Por favor, recarga.');
                        const errData = await res.json().catch(() => ({}));
                        throw new Error(errData.message || 'Error interno del servidor');
                    }
                    return res.json();
                })
                .then(data => {
                    if (data.success) {
                        if (myModal) myModal.hide();
                        Swal.fire({
                            title: '¡Pago Vinculado!',
                            text: "¿Deseas adjuntar otro comprobante?",
                            icon: 'success',
                            showCancelButton: true,
                            confirmButtonText: 'Sí, otro',
                            cancelButtonText: 'Terminar',
                            confirmButtonColor: '#198754'
                        }).then((result) => {                            
                            if (result.value) {
                                const clieID = modalCodTercero.value;
                                formComprobante.reset();
                                if (typeof window.resetFile === 'function') {
                                    window.resetFile();
                                }
                                modalCodTercero.value = clieID;
                                const ahora = new Date();
                                ahora.setMinutes(ahora.getMinutes() - ahora.getTimezoneOffset());
                                fechaPagoInput.value = ahora.toISOString().slice(0, 16);
                                actualizarHash();
                                // esperar un poco antes de abrir
                                setTimeout(() => {
                                    myModal.show();
                                }, 300);
                            } else {
                                myModal.hide();
                            }
                        });
                    } else if (data.is_duplicate) {
                        Swal.fire({
                            title: '¿Duplicado?',
                            text: data.message,
                            icon: 'warning',
                            showCancelButton: true,
                            confirmButtonText: 'Sí, forzar',
                            confirmButtonColor: '#f1416c'
                        }).then((r) => {
                            if (r.isConfirmed) ejecutarEnvioComprobante(true);
                        });
                    } else {
                        Swal.fire('Error', data.message, 'error');
                    }
                })
                .catch(error => Swal.fire('Error', error.message !== 'Failed to fetch' ? error.message :
                    'Error de red o servidor no responde', 'error'))
                .finally(() => {
                    btnSubmit.disabled = false;
                });
        }

        // Funciones Drag & Drop para Modal
        function procesarArchivo(file) {
            if (!file) return;
            const valid = ['image/jpeg', 'image/png', 'application/pdf'];
            if (!valid.includes(file.type)) return Swal.fire('Error', 'Solo imágenes o PDF.', 'warning');

            const dt = new DataTransfer();
            dt.items.add(file);
            if (fileInput) fileInput.files = dt.files;

            const previewContainer = document.getElementById('preview_container');
            if (previewContainer) previewContainer.classList.remove('d-none');
            const fileNameEl = document.getElementById('file_name_preview');
            if (fileNameEl) fileNameEl.textContent = file.name;

            const img = document.getElementById('image_preview');
            const pdf = document.getElementById('pdf_preview_icon');
            if (file.type.startsWith('image/')) {
                const reader = new FileReader();
                reader.onload = (e) => {
                    if (img) {
                        img.src = e.target.result;
                        img.classList.remove('d-none');
                    }
                    if (pdf) pdf.classList.add('d-none');
                };
                reader.readAsDataURL(file);
            } else {
                if (img) img.classList.add('d-none');
                if (pdf) pdf.classList.remove('d-none');
            }
        }

        if (fileInput) fileInput.addEventListener('change', e => {
            if (e.target.files.length) procesarArchivo(e.target.files[0]);
        });
        window.addEventListener('paste', e => {
            if (!modalElement || !modalElement.classList.contains('show')) return;
            const cd = e.clipboardData || window.clipboardData;
            if (cd && cd.files && cd.files.length) {
                e.preventDefault();
                procesarArchivo(cd.files[0]);
            }
        });

        if (dropZone) {
            dropZone.addEventListener('dragover', e => {
                e.preventDefault();
                dropZone.classList.add('dragover');
            });
            dropZone.addEventListener('dragleave', () => dropZone.classList.remove('dragover'));
            dropZone.addEventListener('drop', e => {
                e.preventDefault();
                dropZone.classList.remove('dragover');
                if (e.dataTransfer.files.length) procesarArchivo(e.dataTransfer.files[0]);
            });
        }
    });


    /**
     * =========================================================================
     * 4. EVENTOS ADICIONALES DEL FORMULARIO Y TIPOLOGÍAS
     * =========================================================================
     */
    document.addEventListener("DOMContentLoaded", function() {

        // Botón Volver
        const btnVolver = document.getElementById('btn-volver');
        if (btnVolver) btnVolver.addEventListener('click', function() {
            document.getElementById('home-tab').click();
        });


        // Buscador Motivo / Tipificación
        const searchType = document.getElementById('search-type');
        if (searchType) {
            searchType.addEventListener('input', function(e) {
                const term = e.target.value.toLowerCase();
                document.querySelectorAll('#container-list-types label').forEach(label => {
                    const text = label.textContent.toLowerCase();
                    const input = document.getElementById(label.getAttribute('for'));
                    if (text.includes(term)) {
                        label.classList.remove('d-none');
                        if (input) input.classList.remove('d-none');
                    } else {
                        label.classList.add('d-none');
                        if (input) input.classList.add('d-none');
                    }
                });
            });
        }

        // Lógica para pegar archivos globalmente (Portapapeles) en el input attachment
        document.addEventListener('paste', function(e) {
            // Si hay un modal abierto (p.ej. Comprobante de Pago), ese modal tiene su
            // propio manejo de Ctrl+V sobre su propio input; no interferir aquí.
            if (document.querySelector('.modal.show')) return;
            const cd = e.clipboardData || window.clipboardData;
            let pastedFiles = cd ? cd.files : null;
            if (!pastedFiles || pastedFiles.length === 0) return;
            let inputDocumento = document.getElementById('attachment');
            if (inputDocumento) {
                const dt = new DataTransfer();
                dt.items.add(pastedFiles[0]);
                inputDocumento.files = dt.files;
                if (window.handleFileSelect) window.handleFileSelect(inputDocumento);
                if (typeof toastr !== 'undefined') toastr.success(
                    "¡Archivo adjuntado desde el portapapeles!");
            }
        });

        // Gestión de Tipificación (Apertura de Modales desde las opciones)
        document.querySelectorAll('.type-trigger').forEach(radio => {
            radio.addEventListener('change', function() {
                const labelText = this.nextElementSibling.textContent.trim().toLowerCase();
                const cID = document.getElementById('client_id')?.value || '';

                // Soporte de pago (ID 3)
                if (this.value == '3' || labelText === 'soporte de pago') {
                    if (!cID) {
                        Swal.fire('Error', 'Selecciona un cliente.', 'warning');
                        this.checked = false;
                        return;
                    }
                    const modalCodTercero = document.getElementById('cod_tercero');
                    if (modalCodTercero) modalCodTercero.value = cID;
                    const modalElement = document.getElementById('modalComprobante');
                    if (modalElement) {
                        let modalInst = bootstrap.Modal.getInstance(modalElement) ||
                            new bootstrap.Modal(modalElement);
                        modalInst.show();
                    }
                }

                // Identificación Bancos (ID 20)
                if (this.value == '20' || labelText === 'identificación bancos' || labelText ===
                    'identificacion bancos') {
                    if (!cID) {
                        Swal.fire('Error', 'Selecciona un cliente primero.', 'warning');
                        this.checked = false;
                        return;
                    }
                    const modalCodTerceroBancos = document.getElementById('bancos_cod_tercero');
                    if (modalCodTerceroBancos) modalCodTerceroBancos.value = cID;
                    const modalBancosElement = document.getElementById(
                        'modalIdentificacionBancos');
                    if (modalBancosElement) {
                        let modalBancos = bootstrap.Modal.getInstance(modalBancosElement) ||
                            new bootstrap.Modal(modalBancosElement);
                        modalBancos.show();
                    }
                }
            });
        });
    });


    /**
     * =========================================================================
     * 5. LÓGICA DE JQUERY PARA LÍNEAS DE OBLIGACIÓN MULTIPLES (Select2 dinámico)
     * =========================================================================
     */
    $(document).ready(function() {
        const select2Options = {
            theme: 'bootstrap-5',
            placeholder: 'Selecciona la línea...',
            width: '100%',
            allowClear: true
        };
        $('.select2-linea').select2(select2Options);

        $('#btn-add-linea').on('click', function() {
            let $firstRow = $('.linea-item-wrapper').first();
            $firstRow.find('.select2-linea').select2('destroy');

            let $newRow = $firstRow.clone();
            $newRow.find('select').val('');

            let btnDelete = `
            <button type="button" class="btn btn-outline-danger border-0 ps-1 pe-1 btn-remove-linea" title="Eliminar">
                <i class="bi bi-x-circle-fill"></i>
            </button>`;

            $newRow.find('.btn-remove-linea').remove();
            $newRow.append(btnDelete);
            $(this).before($newRow);

            $firstRow.find('.select2-linea').select2(select2Options);
            $newRow.find('.select2-linea').select2(select2Options);
        });

        $(document).on('click', '.btn-remove-linea', function(e) {
            e.preventDefault();
            $(this).closest('.linea-item-wrapper').remove();
        });
    });
</script>
