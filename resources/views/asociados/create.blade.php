<x-base-layout>
    <div class="task-index-wrapper exec-create-board pb-5" style="background-color: #f8fafc; min-height: 100vh;">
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

            <span class="badge bg-primary-subtle text-primary border border-primary-subtle fw-semibold px-2 py-1" style="font-size: 0.72rem;">
                <i class="bi bi-plus-circle me-1"></i>Apertura en curso
            </span>
        </nav>

        <!-- ==========================================
             CABECERA INEQUÍVOCA DE APERTURA (NUEVO REGISTRO)
             ========================================== -->
        <header class="bg-white border rounded-3 p-3 px-md-4 mb-3 shadow-none" style="border-color: #e2e8f0 !important; border-top: 3px solid #2563eb !important;">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-2">
                <div>
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle text-uppercase fw-bold" style="font-size: 0.66rem; letter-spacing: 0.6px;">
                            <i class="fas fa-folder-plus me-1"></i> Nuevo Registro
                        </span>
                        <span class="text-muted small" style="font-size: 0.75rem;">
                            Expedientes <span class="mx-1">/</span> <strong class="text-dark">Apertura</strong>
                        </span>
                    </div>

                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <h1 class="h4 fw-bold m-0" style="color: #0f172a; letter-spacing: -0.4px;">
                            Apertura de Expediente
                        </h1>
                        <span class="text-muted small d-none d-sm-inline">· Consulte la cédula para autocompletar desde Terceros</span>
                    </div>
                </div>

                <div class="d-flex align-items-center gap-2">
                    <span class="text-muted small me-1">
                        Soportes: <strong id="badge-soportes-progress" class="text-dark">0 / 7</strong>
                    </span>
                    <button type="button" id="btn-toggle-all-sections" class="btn btn-sm btn-light border text-secondary fw-semibold" style="font-size: 0.75rem;">
                        <i class="fas fa-expand-alt me-1"></i><span>Expandir todo</span>
                    </button>
                    <a href="{{ route('asociados.maestro.index') }}" class="btn btn-sm btn-light border text-dark fw-semibold" style="font-size: 0.75rem;">
                        <i class="fas fa-times me-1 text-muted"></i>Cancelar
                    </a>
                </div>
            </div>
        </header>

        {{-- Alerta general de error --}}
        @if (session('error'))
            <div class="alert alert-danger alert-dismissible fade show border-0 border-start border-danger border-3 py-2 px-3 small" role="alert">
                <strong>Error:</strong> {{ session('error') }}
                <button type="button" class="btn-close btn-sm" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        {{-- Alerta de validación general --}}
        @if ($errors->any())
            <div class="alert alert-danger alert-dismissible fade show border-0 border-start border-danger border-3 py-2 px-3 small" role="alert">
                <div class="fw-bold mb-1">Revise los siguientes campos:</div>
                <ul class="mb-0 ps-3">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
                <button type="button" class="btn-close btn-sm" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        {{-- Banner de resultado de búsqueda en MaeTerceros --}}
        <div id="tercero-lookup-banner" class="alert py-2 px-3 small d-none mb-3 border-0 border-start border-3" role="alert"></div>

        <form action="{{ route('asociados.maestro.store') }}" method="POST" id="form-expediente">
            @csrf

            {{-- DATALISTS GLOBALES --}}
            <datalist id="ciudades_list">
                @foreach($ciudades as $ciudad)
                    <option data-id="{{ $ciudad->id_ciudad }}" value="{{ $ciudad->nombre }}, {{ $ciudad->subregion->nombre ?? 'Sin región' }}"></option>
                @endforeach
            </datalist>

            <datalist id="distritos_list">
                @foreach($distritos as $distrito)
                    <option data-id="{{ $distrito->COD_DIST }}" value="{{ $distrito->NOM_DIST }}"></option>
                @endforeach
            </datalist>

            <datalist id="congregaciones_list">
                @foreach($congregaciones as $congre)
                    <option data-id="{{ $congre->codigo }}" value="{{ $congre->nombre }}"></option>
                @endforeach
            </datalist>

            {{-- =========================================================================
            SECCIÓN 01: IDENTIDAD Y DEMOGRÁFICOS (ABIERTA POR DEFECTO PARA BÚSQUEDA DE CÉDULA)
            ========================================================================= --}}
            <div id="sec-identidad" class="card shadow-none border mb-2 rounded-3 overflow-hidden" style="border-color: #e2e8f0 !important;">
                <div class="card-header bg-white border-0 p-0">
                    <button type="button" class="sec-collapse-trigger w-100 text-start bg-white border-0 py-3 px-3 px-md-4 d-flex align-items-center justify-content-between" data-bs-toggle="collapse" data-bs-target="#collapseCreate01" aria-expanded="true" aria-controls="collapseCreate01">
                        <div class="d-flex align-items-center gap-3">
                            <span class="exec-sec-num">01</span>
                            <div>
                                <span class="text-dark fw-bold d-block" style="font-size: 0.92rem;">Identidad y Demográficos</span>
                                <span class="text-muted" style="font-size: 0.76rem;">Ingrese cédula para autocompletar, nombres, apellidos y estado civil</span>
                            </div>
                        </div>
                        <div class="d-flex align-items-center gap-3">
                            <span class="badge bg-light text-danger border fw-semibold d-none d-md-inline" style="font-size: 0.68rem;">Obligatorio *</span>
                            <span class="sec-chevron-box text-secondary"><i class="fas fa-chevron-down"></i></span>
                        </div>
                    </button>
                </div>

                <div id="collapseCreate01" class="collapse show sec-collapsible-body">
                    <div class="card-body border-top p-4">
                        <div class="row g-3">
                            <div class="col-md-3">
                                <label class="form-label fw-semibold text-secondary small mb-1">Cédula <span class="text-danger">*</span></label>
                                <div class="input-group input-group-sm has-validation">
                                    <span class="input-group-text bg-light text-muted border-end-0"><i class="far fa-id-badge"></i></span>
                                    <input type="text" name="cedula" id="cedula" class="form-control border-start-0 font-monospace fw-semibold @error('cedula') is-invalid @enderror" value="{{ old('cedula') }}" required placeholder="No. de documento" autofocus>
                                    <button class="btn btn-dark px-3" type="button" id="btn-buscar-cedula" title="Consultar en MaeTerceros" style="z-index: 0;">
                                        <i class="fas fa-search" id="icon-buscar"></i>
                                        <i class="fas fa-spinner fa-spin d-none" id="spinner-buscar"></i>
                                    </button>
                                    @error('cedula') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                            </div>

                            <div class="col-md-3">
                                <label class="form-label fw-semibold text-secondary small mb-1">Lugar de Expedición</label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text bg-light text-primary border-end-0"><i class="fas fa-map-marker-alt"></i></span>
                                    <input type="hidden" name="lugar_expedicion_cedula" id="hidden_lugar_expedicion" value="{{ old('lugar_expedicion_cedula') }}">
                                    <input type="text" list="ciudades_list" id="input_lugar_expedicion"
                                        class="form-control border-start-0 datalist-validated @error('lugar_expedicion_cedula') is-invalid @enderror"
                                        placeholder="Escriba para buscar..." autocomplete="off">
                                    <span class="input-group-text bg-white border-start-0 datalist-status-icon text-muted"><i class="fas fa-search small"></i></span>
                                </div>
                                <div class="datalist-error-msg text-danger small mt-1 d-none" style="font-size: 0.72rem;">Seleccione una ciudad válida de la lista.</div>
                                @error('lugar_expedicion_cedula') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-md-3">
                                <label class="form-label fw-semibold text-secondary small mb-1">Fecha de Expedición</label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text bg-light text-muted border-end-0"><i class="far fa-calendar-check"></i></span>
                                    <input type="date" name="fecha_expedicion" id="fecha_expedicion" class="form-control border-start-0 @error('fecha_expedicion') is-invalid @enderror" value="{{ old('fecha_expedicion') }}">
                                    @error('fecha_expedicion') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                            </div>

                            <div class="col-md-3">
                                <label class="form-label fw-semibold text-secondary small mb-1">Estado Civil</label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text bg-light text-muted border-end-0"><i class="fas fa-ring"></i></span>
                                    <select name="estado_civil" id="estado_civil" class="form-select border-start-0 @error('estado_civil') is-invalid @enderror">
                                        <option value="">Seleccione...</option>
                                        <option value="Soltero" {{ old('estado_civil') == 'Soltero' ? 'selected' : '' }}>Soltero(a)</option>
                                        <option value="Casado" {{ old('estado_civil') == 'Casado' ? 'selected' : '' }}>Casado(a)</option>
                                        <option value="Viudo" {{ old('estado_civil') == 'Viudo' ? 'selected' : '' }}>Viudo(a)</option>
                                    </select>
                                    @error('estado_civil') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                            </div>

                            <div class="col-md-3">
                                <label class="form-label fw-semibold text-secondary small mb-1">Primer Nombre <span class="text-danger">*</span></label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text bg-light text-muted border-end-0"><i class="fas fa-user"></i></span>
                                    <input type="text" name="nombre1" id="nombre1" class="form-control border-start-0 @error('nombre1') is-invalid @enderror" value="{{ old('nombre1') }}" required placeholder="Primer nombre">
                                    @error('nombre1') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                            </div>

                            <div class="col-md-3">
                                <label class="form-label fw-semibold text-secondary small mb-1">Segundo Nombre</label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text bg-light text-muted border-end-0"><i class="far fa-user"></i></span>
                                    <input type="text" name="nombre2" id="nombre2" class="form-control border-start-0" value="{{ old('nombre2') }}" placeholder="Segundo nombre (Opcional)">
                                </div>
                            </div>

                            <div class="col-md-3">
                                <label class="form-label fw-semibold text-secondary small mb-1">Primer Apellido <span class="text-danger">*</span></label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text bg-light text-muted border-end-0"><i class="fas fa-user-tag"></i></span>
                                    <input type="text" name="apellido1" id="apellido1" class="form-control border-start-0 @error('apellido1') is-invalid @enderror" value="{{ old('apellido1') }}" required placeholder="Primer apellido">
                                    @error('apellido1') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                            </div>

                            <div class="col-md-3">
                                <label class="form-label fw-semibold text-secondary small mb-1">Segundo Apellido</label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text bg-light text-muted border-end-0"><i class="fas fa-user-tag" style="opacity: 0.6;"></i></span>
                                    <input type="text" name="apellido2" id="apellido2" class="form-control border-start-0" value="{{ old('apellido2') }}" placeholder="Segundo apellido">
                                </div>
                            </div>

                            <div class="col-md-3">
                                <label class="form-label fw-semibold text-secondary small mb-1">Fecha de Nacimiento</label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text bg-light text-muted border-end-0"><i class="fas fa-birthday-cake"></i></span>
                                    <input type="date" name="fecha_nacimiento" id="fecha_nacimiento" class="form-control border-start-0 @error('fecha_nacimiento') is-invalid @enderror" value="{{ old('fecha_nacimiento') }}">
                                    @error('fecha_nacimiento') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- =========================================================================
            SECCIÓN 02: CONTACTO Y NÚCLEO FAMILIAR (ENCOGIDA POR DEFECTO)
            ========================================================================= --}}
            <div id="sec-contacto" class="card shadow-none border mb-2 rounded-3 overflow-hidden" style="border-color: #e2e8f0 !important;">
                <div class="card-header bg-white border-0 p-0">
                    <button type="button" class="sec-collapse-trigger w-100 text-start bg-white border-0 py-3 px-3 px-md-4 d-flex align-items-center justify-content-between collapsed" data-bs-toggle="collapse" data-bs-target="#collapseCreate02" aria-expanded="false" aria-controls="collapseCreate02">
                        <div class="d-flex align-items-center gap-3">
                            <span class="exec-sec-num">02</span>
                            <div>
                                <span class="text-dark fw-bold d-block" style="font-size: 0.92rem;">Contacto y Núcleo Familiar</span>
                                <span class="text-muted" style="font-size: 0.76rem;">Registrar canales del pastor e información del cónyuge</span>
                            </div>
                        </div>
                        <div class="d-flex align-items-center gap-3">
                            <span class="text-muted small d-none d-md-inline">Opcional</span>
                            <span class="sec-chevron-box text-secondary"><i class="fas fa-chevron-down"></i></span>
                        </div>
                    </button>
                </div>

                <div id="collapseCreate02" class="collapse sec-collapsible-body">
                    <div class="card-body border-top p-4">
                        <div class="border-bottom pb-2 mb-3">
                            <h6 class="text-secondary fw-bold mb-0" style="font-size: 0.84rem; letter-spacing: 0.3px;">
                                <i class="fas fa-user-tie me-2 text-muted"></i>Datos de Contacto del Pastor
                            </h6>
                        </div>

                        <div class="row g-3 mb-4">
                            <div class="col-md-4">
                                <label class="form-label fw-semibold text-secondary small mb-1">Correo Electrónico</label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text bg-light text-muted border-end-0"><i class="fas fa-envelope"></i></span>
                                    <input type="email" name="correo_pastor" id="correo_pastor" class="form-control border-start-0 @error('correo_pastor') is-invalid @enderror" value="{{ old('correo_pastor') }}" placeholder="ejemplo@dominio.com">
                                    @error('correo_pastor') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="form-text small"><i class="fas fa-info-circle"></i> Si el asociado ya tiene cuenta en la aplicación, este será también su correo de inicio de sesión.</div>
                            </div>

                            <div class="col-md-4">
                                <label class="form-label fw-semibold text-secondary small mb-1">Celular Principal</label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text bg-light text-muted border-end-0"><i class="fas fa-mobile-alt"></i></span>
                                    <input type="text" name="celular_pastor" id="celular_pastor" class="form-control border-start-0" value="{{ old('celular_pastor') }}" placeholder="300 000 0000">
                                </div>
                            </div>

                            <div class="col-md-4">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <label class="form-label fw-semibold text-secondary small mb-0">WhatsApp</label>
                                    <button type="button" id="btn-copy-celular-wa" class="btn btn-link p-0 text-decoration-none" style="font-size: 0.72rem;" title="Copiar celular principal">
                                        <i class="far fa-copy me-1"></i>Igual al celular
                                    </button>
                                </div>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text bg-light text-muted border-end-0"><i class="fab fa-whatsapp fw-bold text-success"></i></span>
                                    <input type="text" name="whatsapp" id="whatsapp" class="form-control border-start-0" value="{{ old('whatsapp') }}" placeholder="300 000 0000">
                                </div>
                            </div>
                        </div>

                        <div id="bloque-esposa-wrapper" class="transition-opacity">
                            <div class="border-bottom pb-2 mb-3 mt-4 d-flex justify-content-between align-items-center">
                                <h6 class="text-secondary fw-bold mb-0" style="font-size: 0.84rem; letter-spacing: 0.3px;">
                                    <i class="fas fa-female me-2 text-muted"></i>Datos de la Esposa <span class="fw-normal text-muted small">(Si aplica)</span>
                                </h6>
                                <span id="badge-esposa-no-aplica" class="badge bg-light text-secondary border d-none" style="font-size: 0.68rem;">
                                    Estado civil: Soltero(a)
                                </span>
                            </div>

                            <div class="row g-3">
                                <div class="col-md-3">
                                    <label class="form-label fw-semibold text-secondary small mb-1">Cédula Esposa</label>
                                    <div class="input-group input-group-sm">
                                        <span class="input-group-text bg-light text-muted border-end-0"><i class="far fa-id-card"></i></span>
                                        <input type="text" name="cedula_esposa" id="cedula_esposa" class="form-control border-start-0 font-monospace" value="{{ old('cedula_esposa') }}" placeholder="Número de documento">
                                    </div>
                                </div>

                                <div class="col-md-3">
                                    <label class="form-label fw-semibold text-secondary small mb-1">Nombre Completo</label>
                                    <div class="input-group input-group-sm">
                                        <span class="input-group-text bg-light text-muted border-end-0"><i class="fas fa-user"></i></span>
                                        <input type="text" name="nombre_esposa" id="nombre_esposa" class="form-control border-start-0" value="{{ old('nombre_esposa') }}" placeholder="Nombres y apellidos">
                                    </div>
                                </div>

                                <div class="col-md-3">
                                    <label class="form-label fw-semibold text-secondary small mb-1">Celular Esposa</label>
                                    <div class="input-group input-group-sm">
                                        <span class="input-group-text bg-light text-muted border-end-0"><i class="fas fa-phone"></i></span>
                                        <input type="text" name="celular_esposa" id="celular_esposa" class="form-control border-start-0" value="{{ old('celular_esposa') }}" placeholder="Número telefónico">
                                    </div>
                                </div>

                                <div class="col-md-3">
                                    <label class="form-label fw-semibold text-secondary small mb-1">Correo Esposa</label>
                                    <div class="input-group input-group-sm">
                                        <span class="input-group-text bg-light text-muted border-end-0"><i class="fas fa-at"></i></span>
                                        <input type="email" name="correo_esposa" id="correo_esposa" class="form-control border-start-0 @error('correo_esposa') is-invalid @enderror" value="{{ old('correo_esposa') }}" placeholder="esposa@dominio.com">
                                        @error('correo_esposa') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- =========================================================================
            SECCIÓN 03: INFORMACIÓN MINISTERIAL Y CORPORATIVA (ENCOGIDA POR DEFECTO)
            ========================================================================= --}}
            <div id="sec-ministerial" class="card shadow-none border mb-2 rounded-3 overflow-hidden" style="border-color: #e2e8f0 !important;">
                <div class="card-header bg-white border-0 p-0">
                    <button type="button" class="sec-collapse-trigger w-100 text-start bg-white border-0 py-3 px-3 px-md-4 d-flex align-items-center justify-content-between collapsed" data-bs-toggle="collapse" data-bs-target="#collapseCreate03" aria-expanded="false" aria-controls="collapseCreate03">
                        <div class="d-flex align-items-center gap-3">
                            <span class="exec-sec-num">03</span>
                            <div>
                                <span class="text-dark fw-bold d-block" style="font-size: 0.92rem;">Información Corpentunida</span>
                                <span class="text-muted" style="font-size: 0.76rem;">Asignar afiliación, licencia pastoral, distrito y congregación</span>
                            </div>
                        </div>
                        <div class="d-flex align-items-center gap-3">
                            <span class="text-muted small d-none d-md-inline">País: Colombia</span>
                            <span class="sec-chevron-box text-secondary"><i class="fas fa-chevron-down"></i></span>
                        </div>
                    </button>
                </div>

                <div id="collapseCreate03" class="collapse sec-collapsible-body">
                    <div class="card-body border-top p-4">
                        <div class="row g-3">
                            <div class="col-md-3">
                                <label class="form-label fw-semibold text-secondary small mb-1">Fecha de Afiliación</label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text bg-light text-muted border-end-0"><i class="far fa-calendar-alt"></i></span>
                                    <input type="date" name="fecha_afiliacion" id="fecha_afiliacion" class="form-control border-start-0 @error('fecha_afiliacion') is-invalid @enderror" value="{{ old('fecha_afiliacion') }}">
                                    @error('fecha_afiliacion') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                            </div>

                            <div class="col-md-3">
                                <label class="form-label fw-semibold text-secondary small mb-1">Estado Asociado</label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text bg-light text-muted border-end-0"><i class="fas fa-user-check"></i></span>
                                    <select name="estado_pastor" id="estado_pastor" class="form-select border-start-0 @error('estado_pastor') is-invalid @enderror">
                                        <option value="">Seleccione...</option>
                                        <option value="Activo" {{ old('estado_pastor') == 'Activo' ? 'selected' : '' }}>Activo</option>
                                        <option value="Inactivo" {{ old('estado_pastor') == 'Inactivo' ? 'selected' : '' }}>Inactivo</option>
                                        <option value="Retirado" {{ old('estado_pastor') == 'Retirado' ? 'selected' : '' }}>Retirado</option>
                                    </select>
                                    @error('estado_pastor') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                            </div>

                            <div class="col-md-3">
                                <label class="form-label fw-semibold text-secondary small mb-1">Licencia Pastoral</label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text bg-light text-muted border-end-0"><i class="fas fa-certificate"></i></span>
                                    <input type="text" name="licencia" id="licencia" class="form-control border-start-0" value="{{ old('licencia') }}" placeholder="Ej: Ordenado, Licenciado...">
                                </div>
                            </div>

                            <div class="col-md-3">
                                <label class="form-label fw-semibold text-secondary small mb-1">Especificación</label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text bg-light text-muted border-end-0"><i class="fas fa-tag"></i></span>
                                    <input type="text" name="especificacion" id="especificacion" class="form-control border-start-0" value="{{ old('especificacion') }}" placeholder="Cargo o rol específico">
                                </div>
                            </div>

                            <div class="col-md-3">
                                <label class="form-label fw-semibold text-secondary small mb-1">País</label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text bg-light text-muted border-end-0"><i class="fas fa-globe-americas"></i></span>
                                    <input type="text" name="pais" id="pais" class="form-control border-start-0" value="{{ old('pais', 'Colombia') }}">
                                </div>
                            </div>

                            <div class="col-md-3">
                                <label class="form-label fw-semibold text-secondary small mb-1">Distrito Actual</label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text bg-light text-muted border-end-0"><i class="fas fa-map-marked-alt"></i></span>
                                    <input type="hidden" name="distrito_actual" id="hidden_distrito_actual" value="{{ old('distrito_actual') }}">
                                    <input type="text" list="distritos_list" id="input_distrito_actual"
                                        class="form-control border-start-0 datalist-validated @error('distrito_actual') is-invalid @enderror"
                                        placeholder="Escriba para buscar..." autocomplete="off">
                                    <span class="input-group-text bg-white border-start-0 datalist-status-icon text-muted"><i class="fas fa-search small"></i></span>
                                </div>
                                <div class="datalist-error-msg text-danger small mt-1 d-none" style="font-size: 0.72rem;">Seleccione un distrito válido de la lista.</div>
                                @error('distrito_actual') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-md-3">
                                <label class="form-label fw-semibold text-secondary small mb-1">Ciudad del Distrito</label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text bg-light text-success border-end-0"><i class="fas fa-city"></i></span>
                                    <input type="hidden" name="ciudad_distrito" id="hidden_ciudad_distrito" value="{{ old('ciudad_distrito') }}">
                                    <input type="text" list="ciudades_list" id="input_ciudad_distrito"
                                        class="form-control border-start-0 datalist-validated @error('ciudad_distrito') is-invalid @enderror"
                                        placeholder="Escriba para buscar..." autocomplete="off">
                                    <span class="input-group-text bg-white border-start-0 datalist-status-icon text-muted"><i class="fas fa-search small"></i></span>
                                </div>
                                <div class="datalist-error-msg text-danger small mt-1 d-none" style="font-size: 0.72rem;">Seleccione una ciudad válida de la lista.</div>
                                @error('ciudad_distrito') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-md-3">
                                <label class="form-label fw-semibold text-secondary small mb-1">Iglesia / Congregación</label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text bg-light text-muted border-end-0"><i class="fas fa-place-of-worship"></i></span>
                                    <input type="hidden" name="iglesia_actual" id="hidden_iglesia_actual" value="{{ old('iglesia_actual') }}">
                                    <input type="text" list="congregaciones_list" id="input_iglesia_actual" class="form-control border-start-0 datalist-validated" placeholder="Escriba para buscar..." autocomplete="off">
                                    <span class="input-group-text bg-white border-start-0 datalist-status-icon text-muted"><i class="fas fa-search small"></i></span>
                                </div>
                                <div class="datalist-error-msg text-danger small mt-1 d-none" style="font-size: 0.72rem;">Seleccione una congregación válida de la lista.</div>
                            </div>

                            <div class="col-md-12">
                                <label class="form-label fw-semibold text-secondary small mb-1">Dirección Eclesiástica / Distrito</label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text bg-light text-muted border-end-0"><i class="fas fa-map-marker-alt"></i></span>
                                    <input type="text" name="direccion_distrito" id="direccion_distrito" class="form-control border-start-0" value="{{ old('direccion_distrito') }}" placeholder="Dirección completa">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- =========================================================================
            SECCIÓN 04: GESTIÓN DE ARCHIVO FÍSICO Y DIGITAL (ENCOGIDA POR DEFECTO)
            ========================================================================= --}}
            <div id="sec-archivo" class="card shadow-none border mb-2 rounded-3 overflow-hidden" style="border-color: #cbd5e1 !important; background-color: #ffffff;">
                <div class="card-header bg-white border-0 p-0">
                    <button type="button" class="sec-collapse-trigger w-100 text-start bg-white border-0 py-3 px-3 px-md-4 d-flex align-items-center justify-content-between collapsed" data-bs-toggle="collapse" data-bs-target="#collapseCreate04" aria-expanded="false" aria-controls="collapseCreate04">
                        <div class="d-flex align-items-center gap-3">
                            <span class="exec-sec-num">04</span>
                            <div>
                                <span class="text-dark fw-bold d-block" style="font-size: 0.92rem;">Control de Archivo y ECM</span>
                                <span class="text-muted" style="font-size: 0.76rem;">Registrar soportes entregados, ubicación física y enlace digital</span>
                            </div>
                        </div>
                        <div class="d-flex align-items-center gap-3">
                            <span class="text-muted small d-none d-md-inline">Custodia: Archivo Central</span>
                            <span class="sec-chevron-box text-secondary"><i class="fas fa-chevron-down"></i></span>
                        </div>
                    </button>
                </div>

                <div id="collapseCreate04" class="collapse sec-collapsible-body">
                    <div class="card-body border-top p-4" style="background-color: #f8fafc;">
                        {{-- Subsección: Soportes Documentales --}}
                        <div class="border-bottom pb-2 mb-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                            <h6 class="text-secondary fw-bold mb-0" style="font-size: 0.84rem; letter-spacing: 0.3px;">
                                <i class="fas fa-folder-plus me-2 text-muted"></i>Soportes Documentales Entregados
                            </h6>
                            <div class="d-flex align-items-center gap-2">
                                <span id="label-soportes-summary" class="small fw-semibold text-muted">0 de 7 entregados</span>
                                <button type="button" id="btn-mark-all-docs" class="btn btn-sm btn-outline-dark fw-semibold py-0 px-2" style="font-size: 0.72rem;">
                                    <i class="fas fa-check-double me-1 text-success"></i> Marcar 7 como Entregados
                                </button>
                            </div>
                        </div>

                        <div class="row g-2 mb-4 bg-white p-3 rounded-3 border">
                            @php
                                $documentos = [
                                    'doc_formulario_afiliacion' => ['label' => 'Form. Afiliación', 'icon' => 'fa-file-signature'],
                                    'doc_autorizacion_datos' => ['label' => 'Habeas Data', 'icon' => 'fa-user-shield'],
                                    'doc_cedula_pastor' => ['label' => 'CC Pastor', 'icon' => 'fa-id-card'],
                                    'doc_cedula_esposa' => ['label' => 'CC Esposa', 'icon' => 'fa-id-card'],
                                    'doc_licencia_pastoral' => ['label' => 'Licencia Pastoral', 'icon' => 'fa-certificate'],
                                    'doc_registro_matrimonio' => ['label' => 'Reg. Matrimonio', 'icon' => 'fa-ring'],
                                    'doc_id_hijos' => ['label' => 'Docs Hijos', 'icon' => 'fa-child']
                                ];
                            @endphp

                            @foreach($documentos as $campo => $data)
                                <div class="col-md-3">
                                    <label class="form-label fw-semibold text-secondary mb-1" style="font-size:0.78rem;">
                                        <i class="fas {{ $data['icon'] }} text-muted me-1"></i>{{ $data['label'] }}
                                    </label>
                                    <div class="input-group input-group-sm">
                                        <span class="input-group-text bg-light text-muted border-end-0 doc-status-dot"><i class="fas fa-circle" style="font-size: 0.5rem;"></i></span>
                                        <select name="{{ $campo }}" class="form-select border-start-0 fw-semibold doc-select-field" style="font-size: 0.82rem;">
                                            <option value="Pendiente" {{ old($campo) == 'Pendiente' ? 'selected' : '' }}>Pendiente</option>
                                            <option value="Entregado" {{ old($campo) == 'Entregado' ? 'selected' : '' }}>Entregado</option>
                                            <option value="No Aplica" {{ old($campo) == 'No Aplica' ? 'selected' : '' }}>No Aplica</option>
                                        </select>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        {{-- Subsección: Archivo Físico --}}
                        <div class="border-bottom pb-2 mb-3 mt-4">
                            <h6 class="text-secondary fw-bold mb-0" style="font-size: 0.84rem; letter-spacing: 0.3px;">
                                <i class="fas fa-boxes me-2 text-muted"></i>Localización de Archivo Físico
                            </h6>
                        </div>

                        <div class="row g-3 mb-4 bg-white p-3 rounded-3 border">
                            <div class="col-md-3">
                                <label class="form-label fw-semibold text-secondary small mb-1">Nº Radicado</label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text bg-light text-muted border-end-0"><i class="fas fa-barcode"></i></span>
                                    <input type="text" name="radicado" class="form-control border-start-0 font-monospace fw-bold text-dark" value="{{ old('radicado') }}" placeholder="EXP-000">
                                </div>
                            </div>

                            <div class="col-md-3">
                                <label class="form-label fw-semibold text-secondary small mb-1">Ubicación Carpeta</label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text bg-light text-muted border-end-0"><i class="fas fa-folder-open"></i></span>
                                    <input type="text" name="ubicacion_carpeta" class="form-control border-start-0" value="{{ old('ubicacion_carpeta') }}" placeholder="Ej. Estante A, Fila 2">
                                </div>
                            </div>

                            <div class="col-md-2">
                                <label class="form-label fw-semibold text-secondary small mb-1">Número de Caja</label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text bg-light text-muted border-end-0"><i class="fas fa-box"></i></span>
                                    <input type="text" name="numero_caja" class="form-control border-start-0" value="{{ old('numero_caja') }}" placeholder="Caja No.">
                                </div>
                            </div>

                            <div class="col-md-2">
                                <label class="form-label fw-semibold text-secondary small mb-1">Cant. Folios</label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text bg-light text-muted border-end-0"><i class="fas fa-layer-group"></i></span>
                                    <input type="number" name="cantidad_folios" class="form-control border-start-0 @error('cantidad_folios') is-invalid @enderror" value="{{ old('cantidad_folios', 0) }}" min="0">
                                    @error('cantidad_folios') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                            </div>

                            <div class="col-md-2">
                                <label class="form-label fw-semibold text-secondary small mb-1">Estado Papel</label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text bg-light text-muted border-end-0"><i class="fas fa-file-alt"></i></span>
                                    <select name="estado_conservacion" class="form-select border-start-0">
                                        <option value="Bueno" {{ old('estado_conservacion') == 'Bueno' ? 'selected' : '' }}>Bueno</option>
                                        <option value="Regular" {{ old('estado_conservacion') == 'Regular' ? 'selected' : '' }}>Regular</option>
                                        <option value="Malo" {{ old('estado_conservacion') == 'Malo' ? 'selected' : '' }}>Malo</option>
                                    </select>
                                </div>
                            </div>

                            <div class="col-md-3">
                                <label class="form-label fw-semibold text-secondary small mb-1">Fecha Ingreso Archivo</label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text bg-light text-muted border-end-0"><i class="far fa-calendar-plus"></i></span>
                                    <input type="date" name="fecha_ingreso_archivo" class="form-control border-start-0" value="{{ old('fecha_ingreso_archivo') }}">
                                </div>
                            </div>

                            <div class="col-md-3">
                                <label class="form-label fw-semibold text-secondary small mb-1">Custodia Actual</label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text bg-light text-muted border-end-0"><i class="fas fa-building"></i></span>
                                    <input type="text" name="custodia_actual" class="form-control border-start-0" value="{{ old('custodia_actual', 'Archivo Central') }}">
                                </div>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-semibold text-secondary small mb-1">Observaciones Archivo Físico</label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text bg-light text-muted border-end-0"><i class="fas fa-comment"></i></span>
                                    <input type="text" name="observaciones_archivo" class="form-control border-start-0" value="{{ old('observaciones_archivo') }}" placeholder="Notas sobre el estado físico de la carpeta...">
                                </div>
                            </div>
                        </div>

                        {{-- Subsección: Archivo Digital (ECM) --}}
                        <div class="border-bottom pb-2 mb-3 mt-4">
                            <h6 class="text-secondary fw-bold mb-0" style="font-size: 0.84rem; letter-spacing: 0.3px;">
                                <i class="fas fa-cloud me-2 text-muted"></i>Integración ECM (Digital)
                            </h6>
                        </div>

                        <div class="row g-3 bg-white p-3 rounded-3 border">
                            <div class="col-md-12">
                                <div class="d-flex flex-wrap align-items-center gap-4 bg-light p-3 rounded border">
                                    <div class="form-check form-switch m-0">
                                        <input class="form-check-input" type="checkbox" role="switch" name="escaneado" id="es1" value="1" {{ old('escaneado') ? 'checked' : '' }}>
                                        <label class="form-check-label text-secondary fw-bold small" for="es1">
                                            <i class="fas fa-print me-1"></i>1. Documentos escaneados
                                        </label>
                                    </div>
                                    <i class="fas fa-chevron-right text-muted small d-none d-md-inline"></i>
                                    <div class="form-check form-switch m-0">
                                        <input class="form-check-input" type="checkbox" role="switch" name="cargado_ecm" id="ec1" value="1" {{ old('cargado_ecm') ? 'checked' : '' }}>
                                        <label class="form-check-label text-dark fw-bold small" for="ec1">
                                            <i class="fas fa-cloud-upload-alt me-1"></i>2. Cargados al ECM
                                        </label>
                                    </div>
                                    <i class="fas fa-chevron-right text-muted small d-none d-md-inline"></i>
                                    <div class="form-check form-switch m-0">
                                        <input class="form-check-input" type="checkbox" role="switch" name="validado_archivo" id="va1" value="1" {{ old('validado_archivo') ? 'checked' : '' }}>
                                        <label class="form-check-label text-success fw-bold small" for="va1">
                                            <i class="fas fa-check-double me-1"></i>3. Expediente Validado
                                        </label>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-12">
                                <label class="form-label fw-semibold text-secondary small mb-1">Enlace / URL de Plataforma ECM</label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text bg-light text-dark border-end-0"><i class="fas fa-link"></i></span>
                                    <input type="url" name="ubicacion_ecm_link" id="ubicacion_ecm_link" class="form-control border-start-0 @error('ubicacion_ecm_link') is-invalid @enderror" value="{{ old('ubicacion_ecm_link') }}" placeholder="https://ruta-del-servidor.com/expediente-digital">
                                    <a href="{{ old('ubicacion_ecm_link') ?: '#' }}" target="_blank" rel="noopener noreferrer" id="btn-test-ecm-link" class="btn btn-outline-dark {{ old('ubicacion_ecm_link') ? '' : 'disabled' }}" title="Abrir enlace en pestaña nueva">
                                        <i class="fas fa-external-link-alt me-1"></i> Probar enlace
                                    </a>
                                    @error('ubicacion_ecm_link') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- =========================================================================
            SECCIÓN 05: RESULTADOS Y CIERRE (ENCOGIDA POR DEFECTO)
            ========================================================================= --}}
            <div id="sec-cierre" class="card shadow-none border mb-5 rounded-3 overflow-hidden" style="border-color: #e2e8f0 !important;">
                <div class="card-header bg-white border-0 p-0">
                    <button type="button" class="sec-collapse-trigger w-100 text-start bg-white border-0 py-3 px-3 px-md-4 d-flex align-items-center justify-content-between collapsed" data-bs-toggle="collapse" data-bs-target="#collapseCreate05" aria-expanded="false" aria-controls="collapseCreate05">
                        <div class="d-flex align-items-center gap-3">
                            <span class="exec-sec-num">05</span>
                            <div>
                                <span class="text-dark fw-bold d-block" style="font-size: 0.92rem;">Resultados y Cierre</span>
                                <span class="text-muted" style="font-size: 0.76rem;">Estado inicial del expediente y observaciones de apertura</span>
                            </div>
                        </div>
                        <div class="d-flex align-items-center gap-3">
                            <span class="text-muted small d-none d-md-inline">Estado: Activo</span>
                            <span class="sec-chevron-box text-secondary"><i class="fas fa-chevron-down"></i></span>
                        </div>
                    </button>
                </div>

                <div id="collapseCreate05" class="collapse sec-collapsible-body">
                    <div class="card-body border-top p-4">
                        <div class="row g-3">
                            <div class="col-md-3">
                                <label class="form-label fw-semibold text-secondary small mb-1">Estado del Expediente</label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text bg-light text-muted border-end-0"><i class="fas fa-toggle-on"></i></span>
                                    <select name="estado" id="estado_expediente" class="form-select border-start-0 fw-bold text-dark">
                                        <option value="Activo" {{ old('estado', 'Activo') == 'Activo' ? 'selected' : '' }}>ACTIVO</option>
                                        <option value="Inactivo" {{ old('estado') == 'Inactivo' ? 'selected' : '' }}>INACTIVO</option>
                                    </select>
                                </div>
                            </div>

                            <div class="col-md-9">
                                <label class="form-label fw-semibold text-secondary small mb-1">Observaciones Generales</label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text bg-light text-muted border-end-0"><i class="fas fa-comment-dots"></i></span>
                                    <textarea name="observaciones_generales" class="form-control border-start-0" rows="2" placeholder="Cualquier nota adicional sobre la apertura o estado de este expediente...">{{ old('observaciones_generales') }}</textarea>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- =========================================================================
            BOTÓN DE ENVÍO (STICKY BOTTOM)
            ========================================================================= --}}
            <div class="sticky-bottom bg-white px-4 py-3 border-top d-flex flex-wrap justify-content-between align-items-center gap-2" style="bottom: 0; z-index: 1000; margin-left: -1rem; margin-right: -1rem;">
                <div class="d-none d-md-flex align-items-center gap-3">
                    <span id="unsaved-indicator" class="badge bg-primary-subtle text-primary border border-primary-subtle d-none">
                        Borrador en curso
                    </span>
                    <span class="text-muted small">
                        Atajo: <kbd class="bg-light text-dark border">Ctrl</kbd> + <kbd class="bg-light text-dark border">S</kbd>
                    </span>
                </div>

                <div class="d-flex gap-2 ms-auto">
                    <a href="{{ route('asociados.maestro.index') }}" class="btn btn-light border px-4 py-2 fw-semibold text-secondary">
                        Cancelar
                    </a>
                    <button type="submit" id="btn-submit" class="btn btn-dark px-5 py-2 fw-bold d-flex align-items-center justify-content-center" style="min-width: 230px; border-radius: 6px;">
                        <span id="btn-text"><i class="fas fa-folder-plus me-2 text-primary"></i> Crear Expediente</span>
                        <span id="btn-spinner" class="d-none"><i class="fas fa-circle-notch fa-spin me-2 text-primary"></i> Creando...</span>
                    </button>
                </div>
            </div>
        </form>
    </div>

    <!-- MODAL DE SINCRONIZACIÓN -->
    <div class="modal fade" id="syncModal" tabindex="-1" aria-labelledby="syncModalLabel" aria-hidden="true" data-bs-backdrop="static">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header bg-dark text-white">
                    <h5 class="modal-title fs-6 fw-bold" id="syncModalLabel">
                        <i class="fas fa-sync-alt me-2 text-primary"></i> Confirmar Apertura y Sincronización
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p class="mb-2 text-dark">Para crear el expediente, los datos se sincronizarán con la <strong>Base de Datos Maestra de Terceros (MaeTerceros)</strong>.</p>
                    <div class="bg-light p-2 rounded border small text-muted">
                        <i class="fas fa-info-circle me-1"></i> Si la cédula ya existe en terceros, su información será actualizada automáticamente con los datos de este formulario.
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-sm btn-light border px-3" data-bs-dismiss="modal">Revisar de nuevo</button>
                    <button type="button" class="btn btn-sm btn-dark px-4 fw-bold" id="btn-confirm-sync">
                        <i class="fas fa-check me-1 text-success"></i> Sincronizar y crear
                    </button>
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

        .form-control:focus, .form-select:focus {
            border-color: #0f172a;
            box-shadow: 0 0 0 0.15rem rgba(15, 23, 42, 0.12);
        }
        .datalist-is-valid {
            border-color: #059669 !important;
            background-color: #f0fdf4 !important;
        }
        .datalist-is-invalid {
            border-color: #e11d48 !important;
            background-color: #fff1f2 !important;
        }
    </style>

    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const form = document.getElementById('form-expediente');
                const submitBtn = document.getElementById('btn-submit');
                const btnText = document.getElementById('btn-text');
                const btnSpinner = document.getElementById('btn-spinner');
                let hasUnsavedChanges = false;
                let isSyncHandled = false;

                // Restaurar estado del botón al cargar o volver con botón "Atrás" (bfcache)
                function resetSubmitButtonState() {
                    isSyncHandled = false;
                    if (submitBtn) {
                        submitBtn.classList.remove('disabled');
                        submitBtn.disabled = false;
                        submitBtn.style.pointerEvents = '';
                    }
                    btnText?.classList.remove('d-none');
                    btnSpinner?.classList.add('d-none');
                }

                resetSubmitButtonState();
                window.addEventListener('pageshow', resetSubmitButtonState);

                // Control de encoger / expandir todas las secciones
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

                // Si Laravel devolvió errores de validación, abrir automáticamente las secciones con error
                document.querySelectorAll('.is-invalid').forEach(invalidField => {
                    const parentCollapse = invalidField.closest('.sec-collapsible-body');
                    if (parentCollapse && !parentCollapse.classList.contains('show')) {
                        bootstrap.Collapse.getOrCreateInstance(parentCollapse, { toggle: false }).show();
                    }
                });

                // Detectar cambios sin guardar
                form.addEventListener('change', () => {
                    hasUnsavedChanges = true;
                    document.getElementById('unsaved-indicator')?.classList.remove('d-none');
                });
                form.addEventListener('input', () => {
                    hasUnsavedChanges = true;
                    document.getElementById('unsaved-indicator')?.classList.remove('d-none');
                });

                window.addEventListener('beforeunload', function (e) {
                    if (hasUnsavedChanges && !isSyncHandled) {
                        e.preventDefault();
                        e.returnValue = '';
                    }
                });

                // Atajo Ctrl + S para guardar
                document.addEventListener('keydown', function (e) {
                    if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's') {
                        e.preventDefault();
                        form.requestSubmit();
                    }
                });

                // 1. LÓGICA DE DATALISTS CON VALIDACIÓN VISUAL ESTRICTA
                const datalistFields = [
                    { vis: 'input_lugar_expedicion', hid: 'hidden_lugar_expedicion', list: 'ciudades_list' },
                    { vis: 'input_distrito_actual',  hid: 'hidden_distrito_actual',  list: 'distritos_list' },
                    { vis: 'input_ciudad_distrito',  hid: 'hidden_ciudad_distrito',  list: 'ciudades_list' },
                    { vis: 'input_iglesia_actual',   hid: 'hidden_iglesia_actual',   list: 'congregaciones_list' }
                ];

                function updateDatalistVisualState(visibleEl, state) {
                    const group = visibleEl.closest('.input-group');
                    const iconSpan = group?.querySelector('.datalist-status-icon');
                    const errMsg = visibleEl.closest('div[class*="col-"]')?.querySelector('.datalist-error-msg');

                    visibleEl.classList.remove('datalist-is-valid', 'datalist-is-invalid');
                    if (errMsg) errMsg.classList.add('d-none');

                    if (state === 'valid') {
                        visibleEl.classList.add('datalist-is-valid');
                        if (iconSpan) iconSpan.innerHTML = '<i class="fas fa-check text-success small"></i>';
                    } else if (state === 'invalid') {
                        visibleEl.classList.add('datalist-is-invalid');
                        if (iconSpan) iconSpan.innerHTML = '<i class="fas fa-exclamation-circle text-danger small"></i>';
                        if (errMsg) errMsg.classList.remove('d-none');
                    } else {
                        if (iconSpan) iconSpan.innerHTML = '<i class="fas fa-search text-muted small"></i>';
                    }
                }

                function setDatalistValue(hiddenId, visibleId, listId, valueToSet) {
                    const hiddenEl = document.getElementById(hiddenId);
                    const visibleEl = document.getElementById(visibleId);
                    const dataList = document.getElementById(listId);
                    if (!hiddenEl || !visibleEl) return;

                    hiddenEl.value = valueToSet;

                    if (valueToSet && dataList) {
                        const option = Array.from(dataList.options).find(opt => opt.getAttribute('data-id') == valueToSet);
                        if (option) {
                            visibleEl.value = option.value;
                            updateDatalistVisualState(visibleEl, 'valid');
                        } else {
                            visibleEl.value = valueToSet;
                            updateDatalistVisualState(visibleEl, 'neutral');
                        }
                    } else {
                        visibleEl.value = '';
                        updateDatalistVisualState(visibleEl, 'neutral');
                    }
                }

                datalistFields.forEach(item => {
                    const inputVisible = document.getElementById(item.vis);
                    const inputHidden  = document.getElementById(item.hid);
                    const dataList     = document.getElementById(item.list);

                    if (!inputVisible || !inputHidden || !dataList) return;

                    if (inputHidden.value) {
                        setDatalistValue(item.hid, item.vis, item.list, inputHidden.value);
                    }

                    inputVisible.addEventListener('input', function () {
                        const val = this.value.trim();
                        if (val === '') {
                            inputHidden.value = '';
                            updateDatalistVisualState(this, 'neutral');
                            return;
                        }

                        const option = Array.from(dataList.options).find(opt => opt.value.toLowerCase() === val.toLowerCase());
                        if (option) {
                            inputHidden.value = option.getAttribute('data-id');
                            this.value = option.value;
                            updateDatalistVisualState(this, 'valid');
                        } else {
                            inputHidden.value = '';
                            updateDatalistVisualState(this, 'invalid');
                        }
                    });
                });

                // 2. BÚSQUEDA DE CÉDULA EN MAETERCEROS VIA AJAX
                const btnBuscar    = document.getElementById('btn-buscar-cedula');
                const inputCedula  = document.getElementById('cedula');
                const lookupBanner = document.getElementById('tercero-lookup-banner');

                function showLookupBanner(type, htmlMessage) {
                    if (!lookupBanner) return;
                    lookupBanner.className = `alert py-2 px-3 small mb-3 border-0 border-start border-3 alert-${type} border-${type}`;
                    lookupBanner.innerHTML = htmlMessage;
                    lookupBanner.classList.remove('d-none');
                }

                function limpiarCamposFormulario() {
                    const camposALimpiar = [
                        'nombre1', 'nombre2', 'apellido1', 'apellido2',
                        'fecha_nacimiento', 'fecha_expedicion', 'hidden_lugar_expedicion', 'input_lugar_expedicion',
                        'estado_civil', 'correo_pastor', 'celular_pastor', 'whatsapp',
                        'hidden_distrito_actual', 'input_distrito_actual', 'hidden_ciudad_distrito', 'input_ciudad_distrito',
                        'hidden_iglesia_actual', 'input_iglesia_actual', 'fecha_afiliacion',
                        'cedula_esposa', 'nombre_esposa', 'correo_esposa', 'celular_esposa'
                    ];

                    camposALimpiar.forEach(id => {
                        const elemento = document.getElementById(id);
                        if (elemento) elemento.value = '';
                    });

                    datalistFields.forEach(item => {
                        const visEl = document.getElementById(item.vis);
                        if (visEl) updateDatalistVisualState(visEl, 'neutral');
                    });

                    const pais = document.getElementById('pais');
                    if (pais) pais.value = 'Colombia';

                    inputCedula.classList.remove('is-valid');
                    lookupBanner?.classList.add('d-none');
                    syncEstadoCivilUI();
                }

                inputCedula.addEventListener('input', function () {
                    if (this.value.trim() === '') {
                        limpiarCamposFormulario();
                    }
                });

                inputCedula.addEventListener('keydown', function (e) {
                    if (e.key === 'Enter') {
                        e.preventDefault();
                        btnBuscar.click();
                    }
                });

                btnBuscar.addEventListener('click', async function () {
                    const cedula = inputCedula.value.trim();
                    limpiarCamposFormulario();

                    if (!cedula) {
                        showLookupBanner('warning', '<i class="fas fa-exclamation-circle me-1"></i> Ingrese un número de cédula antes de consultar.');
                        inputCedula.focus();
                        return;
                    }

                    document.getElementById('icon-buscar').classList.add('d-none');
                    document.getElementById('spinner-buscar').classList.remove('d-none');
                    btnBuscar.disabled = true;

                    try {
                        const response = await fetch(`/asociados/buscar-tercero/${encodeURIComponent(cedula)}`);

                        if (response.ok) {
                            const res = await response.json();
                            if (res.status === 'success' && res.data) {
                                const data = res.data;

                                document.getElementById('nombre1').value = data.nom1 || '';
                                document.getElementById('nombre2').value = data.nom2 || '';
                                document.getElementById('apellido1').value = data.apl1 || '';
                                document.getElementById('apellido2').value = data.apl2 || '';

                                if (data.fec_nac) document.getElementById('fecha_nacimiento').value = data.fec_nac.split('T')[0];
                                if (data.fec_expcc) document.getElementById('fecha_expedicion').value = data.fec_expcc.split('T')[0];

                                document.getElementById('estado_civil').value = data.est_civil || '';
                                document.getElementById('correo_pastor').value = data.email || '';
                                document.getElementById('celular_pastor').value = data.tel || '';
                                document.getElementById('whatsapp').value = data.cel || '';

                                document.getElementById('pais').value = data.pais || 'Colombia';
                                if (data.fec_minis) document.getElementById('fecha_afiliacion').value = data.fec_minis.split('T')[0];

                                document.getElementById('cedula_esposa').value = data.id_conyuge || '';
                                document.getElementById('nombre_esposa').value = data.nom_conyug || '';
                                document.getElementById('correo_esposa').value = data.mail_conyu || '';
                                document.getElementById('celular_esposa').value = data.tel1 || '';

                                setDatalistValue('hidden_distrito_actual', 'input_distrito_actual', 'distritos_list', data.cod_dist || '');
                                setDatalistValue('hidden_iglesia_actual', 'input_iglesia_actual', 'congregaciones_list', data.congrega || '');
                                setDatalistValue('hidden_lugar_expedicion', 'input_lugar_expedicion', 'ciudades_list', data.lugar_expcc || '');

                                inputCedula.classList.add('is-valid');
                                syncEstadoCivilUI();
                                showLookupBanner('success', '<i class="fas fa-check-circle me-1"></i> <strong>Tercero encontrado:</strong> Datos precargados en las secciones 01, 02 y 03.');
                            } else {
                                showLookupBanner('info', '<i class="fas fa-info-circle me-1"></i> Cédula no encontrada en MaeTerceros. Complete los datos manualmente.');
                            }
                        } else {
                            showLookupBanner('info', '<i class="fas fa-info-circle me-1"></i> Cédula no encontrada en MaeTerceros. Complete los datos manualmente.');
                        }
                    } catch (error) {
                        console.error('Error buscando cédula:', error);
                        showLookupBanner('danger', '<i class="fas fa-exclamation-triangle me-1"></i> No se pudo consultar la base de datos maestra.');
                    } finally {
                        document.getElementById('icon-buscar').classList.remove('d-none');
                        document.getElementById('spinner-buscar').classList.add('d-none');
                        btnBuscar.disabled = false;
                    }
                });

                // 3. COPIAR CELULAR A WHATSAPP
                const copyWaBtn = document.getElementById('btn-copy-celular-wa');
                if (copyWaBtn) {
                    copyWaBtn.addEventListener('click', function () {
                        const cel = document.getElementById('celular_pastor').value.trim();
                        if (cel) {
                            const waInput = document.getElementById('whatsapp');
                            waInput.value = cel;
                            waInput.dispatchEvent(new Event('input', { bubbles: true }));
                        }
                    });
                }

                // 4. ATENUAR BLOQUE DE ESPOSA SI ESTADO CIVIL ES SOLTERO
                const estadoCivilSel = document.getElementById('estado_civil');
                const esposaWrapper  = document.getElementById('bloque-esposa-wrapper');
                const badgeEsposaNA  = document.getElementById('badge-esposa-no-aplica');

                function syncEstadoCivilUI() {
                    if (!estadoCivilSel || !esposaWrapper) return;
                    const isSoltero = estadoCivilSel.value === 'Soltero';
                    esposaWrapper.style.opacity = isSoltero ? '0.6' : '1';
                    badgeEsposaNA?.classList.toggle('d-none', !isSoltero);
                }
                if (estadoCivilSel) {
                    estadoCivilSel.addEventListener('change', syncEstadoCivilUI);
                    syncEstadoCivilUI();
                }

                // 5. CONTADOR DINÁMICO DE 7 SOPORTES DOCUMENTALES Y BOTÓN MASIVO
                const docSelects      = document.querySelectorAll('.doc-select-field');
                const badgeProgress   = document.getElementById('badge-soportes-progress');
                const summaryLabel    = document.getElementById('label-soportes-summary');
                const btnMarkAllDocs  = document.getElementById('btn-mark-all-docs');

                function refreshDocsProgress() {
                    let entregados = 0;
                    docSelects.forEach(sel => {
                        const dot = sel.closest('.input-group')?.querySelector('.doc-status-dot');
                        sel.classList.remove('text-success', 'text-warning', 'text-secondary');
                        if (dot) dot.classList.remove('text-success', 'text-warning', 'text-muted');

                        if (sel.value === 'Entregado') {
                            entregados++;
                            sel.classList.add('text-success');
                            if (dot) dot.classList.add('text-success');
                        } else if (sel.value === 'Pendiente') {
                            sel.classList.add('text-warning');
                            if (dot) dot.classList.add('text-warning');
                        } else {
                            sel.classList.add('text-secondary');
                            if (dot) dot.classList.add('text-muted');
                        }
                    });

                    if (badgeProgress) {
                        badgeProgress.textContent = `${entregados} / ${docSelects.length}`;
                    }
                    if (summaryLabel) {
                        summaryLabel.textContent = `${entregados} de ${docSelects.length} entregados`;
                    }
                }

                docSelects.forEach(sel => sel.addEventListener('change', refreshDocsProgress));
                refreshDocsProgress();

                if (btnMarkAllDocs) {
                    btnMarkAllDocs.addEventListener('click', function () {
                        docSelects.forEach(sel => {
                            if (sel.value === 'Pendiente') {
                                sel.value = 'Entregado';
                            }
                        });
                        hasUnsavedChanges = true;
                        document.getElementById('unsaved-indicator')?.classList.remove('d-none');
                        refreshDocsProgress();
                    });
                }

                // 6. FLUJO EN CASCADA DE SWITCHES ECM Y PROBAR ENLACE
                const swEscaneado = document.getElementById('es1');
                const swCargado   = document.getElementById('ec1');
                const swValidado  = document.getElementById('va1');
                const linkInput   = document.getElementById('ubicacion_ecm_link');
                const testLinkBtn = document.getElementById('btn-test-ecm-link');

                if (swValidado && swCargado && swEscaneado) {
                    swValidado.addEventListener('change', function () {
                        if (this.checked) {
                            swCargado.checked = true;
                            swEscaneado.checked = true;
                        }
                    });
                    swCargado.addEventListener('change', function () {
                        if (this.checked) {
                            swEscaneado.checked = true;
                        } else {
                            swValidado.checked = false;
                        }
                    });
                    swEscaneado.addEventListener('change', function () {
                        if (!this.checked) {
                            swCargado.checked = false;
                            swValidado.checked = false;
                        }
                    });
                }

                if (linkInput && testLinkBtn) {
                    linkInput.addEventListener('input', function () {
                        const url = this.value.trim();
                        if (url && this.checkValidity()) {
                            testLinkBtn.href = url;
                            testLinkBtn.classList.remove('disabled');
                        } else {
                            testLinkBtn.href = '#';
                            testLinkBtn.classList.add('disabled');
                        }
                    });
                }

                // 7. VALIDACIÓN PREVIA AL MODAL DE SINCRONIZACIÓN
                const syncModal = new bootstrap.Modal(document.getElementById('syncModal'));

                form.addEventListener('submit', function (e) {
                    if (isSyncHandled) return;
                    e.preventDefault();

                    const invalidDatalist = document.querySelector('.datalist-is-invalid');
                    if (invalidDatalist) {
                        const parentCollapse = invalidDatalist.closest('.sec-collapsible-body');
                        if (parentCollapse && !parentCollapse.classList.contains('show')) {
                            bootstrap.Collapse.getOrCreateInstance(parentCollapse, { toggle: false }).show();
                        }
                        setTimeout(() => {
                            invalidDatalist.focus();
                            invalidDatalist.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        }, 180);
                        return;
                    }

                    if (!this.checkValidity()) {
                        const firstInvalid = this.querySelector(':invalid');
                        if (firstInvalid) {
                            const parentCollapse = firstInvalid.closest('.sec-collapsible-body');
                            if (parentCollapse && !parentCollapse.classList.contains('show')) {
                                bootstrap.Collapse.getOrCreateInstance(parentCollapse, { toggle: false }).show();
                            }
                            setTimeout(() => this.reportValidity(), 180);
                        } else {
                            this.reportValidity();
                        }
                        return;
                    }

                    syncModal.show();
                });

                document.getElementById('btn-confirm-sync').addEventListener('click', function () {
                    isSyncHandled = true;
                    syncModal.hide();

                    if (submitBtn) {
                        btnText?.classList.add('d-none');
                        btnSpinner?.classList.remove('d-none');
                        submitBtn.classList.add('disabled');
                        submitBtn.disabled = true;
                        submitBtn.style.pointerEvents = 'none';
                    }

                    form.submit();
                });
            });
        </script>
    @endpush

    @include('asociados.partials.styles')
</x-base-layout>
