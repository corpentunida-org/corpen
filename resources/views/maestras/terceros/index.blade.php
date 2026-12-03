<x-base-layout>
    @php
        $activosCollection = $terceros->filter(function ($item) {
            return $item->estado == 1 || $item->estado === 'A';
        });

        $inactivosCollection = $terceros->filter(function ($item) {
            return $item->estado != 1 && $item->estado !== 'A';
        });

        $nuevosEsteMes = $terceros->filter(function ($item) {
            return $item->created_at && $item->created_at->gte(now()->startOfMonth());
        })->count();

        $tipos = \App\Models\Maestras\MaeTipo::all();
        $congregaciones = \App\Models\Maestras\MaeCongregacion::all();
        $distritos = \App\Models\Maestras\MaeDistritos::all();
    @endphp

    {{-- Alertas --}}
    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show d-flex align-items-center glassmorphism-alert py-2 px-3 mb-2" role="alert">
            <i class="feather-check-circle me-2 flex-shrink-0"></i>
            <div class="flex-grow-1 small text-break">{{ session('success') }}</div>
            <button type="button" class="btn-close btn-sm" data-bs-dismiss="alert" aria-label="Cerrar"></button>
        </div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center glassmorphism-alert py-2 px-3 mb-2" role="alert">
            <i class="feather-alert-circle me-2 flex-shrink-0"></i>
            <div class="flex-grow-1 small text-break">{{ session('error') }}</div>
            <button type="button" class="btn-close btn-sm" data-bs-dismiss="alert" aria-label="Cerrar"></button>
        </div>
    @endif

    {{-- Contenedor principal unificado (Menú rápido + Métricas + Filtros + Tabla) --}}
    <div class="card glassmorphism-card mb-2">
        <div class="card-body py-2 px-3">

            {{-- Barra superior: Menú horizontal de acceso rápido con permisos --}}
            <div class="quick-nav-bar d-flex flex-wrap align-items-center justify-content-between gap-2 pb-2 mb-2 border-bottom border-light">
                <div class="d-flex flex-wrap align-items-center gap-1">
                    <span class="mini-label me-1 d-none d-md-inline"><i class="feather-compass me-1"></i>Maestras:</span>

                    {{-- Terceros --}}
                    <div class="dropdown">
                        <button type="button"
                                class="g-pill g-pill-blue dropdown-toggle {{ request()->routeIs('maestras.terceros.*', 'maestras.comaeter.*') ? 'is-active' : '' }}"
                                data-bs-toggle="dropdown"
                                aria-expanded="false">
                            <i class="feather-users me-1"></i><span>Terceros</span>
                        </button>
                        <ul class="dropdown-menu shadow-sm border-0 quick-dropdown">
                            <li>
                                <a class="dropdown-item small {{ request()->routeIs('maestras.terceros.index', 'maestras.terceros.create', 'maestras.terceros.edit', 'maestras.terceros.show') ? 'active fw-semibold' : '' }}"
                                   href="{{ route('maestras.terceros.index') }}">
                                    Listado
                                </a>
                            </li>
                            @candirect('maestras.terceros.importar')
                                <li>
                                    <a class="dropdown-item small {{ request()->routeIs('maestras.terceros.importar.*') ? 'active fw-semibold' : '' }}"
                                       href="{{ route('maestras.terceros.importar.index') }}">
                                        Importar Pastores IPUC
                                    </a>
                                </li>
                            @endcandirect
                            @candirect('maestras.comaeter.importar')
                                <li>
                                    <a class="dropdown-item small {{ request()->routeIs('maestras.comaeter.importar.*') ? 'active fw-semibold' : '' }}"
                                       href="{{ route('maestras.comaeter.importar.index') }}">
                                        Actualizar Terceros (CoMae_ter)
                                    </a>
                                </li>
                            @endcandirect
                        </ul>
                    </div>

                    {{-- Congregaciones --}}
                    <div class="dropdown">
                        <button type="button"
                                class="g-pill g-pill-green dropdown-toggle {{ request()->routeIs('maestras.congregacion.*') ? 'is-active' : '' }}"
                                data-bs-toggle="dropdown"
                                aria-expanded="false">
                            <i class="feather-home me-1"></i><span>Congregaciones</span>
                        </button>
                        <ul class="dropdown-menu shadow-sm border-0 quick-dropdown">
                            <li>
                                <a class="dropdown-item small {{ request()->routeIs('maestras.congregacion.index', 'maestras.congregacion.create', 'maestras.congregacion.edit', 'maestras.congregacion.show') ? 'active fw-semibold' : '' }}"
                                   href="{{ route('maestras.congregacion.index') }}">
                                    Listado
                                </a>
                            </li>
                            @candirect('maestras.congregaciones.importar')
                                <li>
                                    <a class="dropdown-item small {{ request()->routeIs('maestras.congregacion.importar.*') ? 'active fw-semibold' : '' }}"
                                       href="{{ route('maestras.congregacion.importar.index') }}">
                                        Actualizar (Excel)
                                    </a>
                                </li>
                            @endcandirect
                        </ul>
                    </div>

                    {{-- Tipos --}}
                    <a href="{{ route('maestras.tipos.index') }}"
                       class="g-pill g-pill-yellow {{ request()->routeIs('maestras.tipos.*') ? 'is-active' : '' }}">
                        <i class="feather-tag me-1"></i><span>Tipos</span>
                    </a>

                    {{-- Distritos --}}
                    <a href="{{ route('maestras.distrito.index') }}"
                       class="g-pill g-pill-red {{ request()->routeIs('maestras.distrito.*') ? 'is-active' : '' }}">
                        <i class="feather-map-pin me-1"></i><span>Distritos</span>
                    </a>

                    {{-- Demografía --}}
                    <div class="dropdown">
                        <button type="button"
                                class="g-pill g-pill-blue dropdown-toggle {{ request()->routeIs('demograficos.*') ? 'is-active' : '' }}"
                                data-bs-toggle="dropdown"
                                aria-expanded="false">
                            <i class="feather-map me-1"></i><span>Demografía</span>
                        </button>
                        <ul class="dropdown-menu shadow-sm border-0 quick-dropdown">
                            <li>
                                <a class="dropdown-item small {{ request()->routeIs('demograficos.dashboard') ? 'active fw-semibold' : '' }}"
                                   href="{{ route('demograficos.dashboard') }}">
                                    Tablero Geográfico
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item small {{ request()->routeIs('demograficos.sincronizar.*') ? 'active fw-semibold' : '' }}"
                                   href="{{ route('demograficos.sincronizar.index') }}">
                                    Sincronización Masiva
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item small {{ request()->routeIs('demograficos.maestro.*') ? 'active fw-semibold' : '' }}"
                                   href="{{ route('demograficos.maestro.index') }}">
                                    Directorio Maestro
                                </a>
                            </li>
                        </ul>
                    </div>
                </div>

                <div class="d-flex flex-wrap gap-1">
                    <button type="button" class="g-pill g-pill-neutral" id="exportBtn">
                        <i class="feather-download me-1"></i><span>Exportar</span>
                    </button>
                    <a href="{{ route('maestras.terceros.create') }}" class="g-pill g-pill-green btnCrear">
                        <i class="feather-plus me-1"></i><span>Nuevo Tercero</span>
                    </a>
                </div>
            </div>

            {{-- Encabezado de módulo + Métricas integradas --}}
            <div class="row g-2 align-items-center pb-2 mb-2 border-bottom border-light">
                <div class="col-12 col-xl-3">
                    <h5 class="fw-bold mb-0">Gestión de Terceros</h5>
                    <small class="text-muted">Directorio, filtros y control de registros</small>
                </div>

                <div class="col-12 col-xl-9">
                    <div class="row g-2">
                        <div class="col-6 col-sm-3">
                            <div class="mini-stat stat-total">
                                <div class="min-w-0">
                                    <div class="mini-stat-label text-truncate">Total</div>
                                    <div class="mini-stat-val">{{ $terceros->total() }}</div>
                                </div>
                                <span class="mini-stat-ico ico-total"><i class="feather-users"></i></span>
                            </div>
                        </div>
                        <div class="col-6 col-sm-3">
                            <div class="mini-stat stat-active">
                                <div class="min-w-0">
                                    <div class="mini-stat-label text-truncate">Activos</div>
                                    <div class="mini-stat-val">{{ $activosCollection->count() }}</div>
                                </div>
                                <span class="mini-stat-ico ico-active"><i class="feather-check-circle"></i></span>
                            </div>
                        </div>
                        <div class="col-6 col-sm-3">
                            <div class="mini-stat stat-inactive">
                                <div class="min-w-0">
                                    <div class="mini-stat-label text-truncate">Inactivos</div>
                                    <div class="mini-stat-val">{{ $inactivosCollection->count() }}</div>
                                </div>
                                <span class="mini-stat-ico ico-inactive"><i class="feather-x-circle"></i></span>
                            </div>
                        </div>
                        <div class="col-6 col-sm-3">
                            <div class="mini-stat stat-new">
                                <div class="min-w-0">
                                    <div class="mini-stat-label text-truncate">Nuevos mes</div>
                                    <div class="mini-stat-val">{{ $nuevosEsteMes }}</div>
                                </div>
                                <span class="mini-stat-ico ico-new"><i class="feather-trending-up"></i></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Sección de filtros integrada --}}
            <div class="filter-strip p-2 rounded-3 mb-2">
                <div class="row g-2">
                    <div class="col-12 col-sm-6 col-lg-4">
                        <label for="filterSearch" class="form-label mini-label mb-1">
                            Búsqueda <span class="pastel-pill pastel-pill-congregacion ms-1">Tiempo real</span>
                        </label>
                        <div class="input-group input-group-sm">
                            <span class="input-group-text pastel-addon"><i class="feather-search"></i></span>
                            <input type="text"
                                   id="filterSearch"
                                   class="form-control pastel-input"
                                   placeholder="Código, nombre, correo..."
                                   value="{{ request('search') }}"
                                   autocomplete="off">
                        </div>
                    </div>

                    <div class="col-12 col-sm-6 col-lg-3">
                        <label for="filterType" class="form-label mini-label mb-1">Tipo</label>
                        <div class="input-group input-group-sm">
                            <span class="input-group-text pastel-addon"><i class="feather-tag"></i></span>
                            <select id="filterType" class="form-select pastel-select">
                                <option value="">Todos</option>
                                @foreach($tipos as $tipo)
                                    <option value="{{ $tipo->id }}" {{ request('type_filter') == $tipo->id ? 'selected' : '' }}>
                                        {{ $tipo->nombre }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="col-12 col-sm-6 col-lg-3">
                        <label for="filterCongregation" class="form-label mini-label mb-1">Congregación</label>
                        <div class="input-group input-group-sm">
                            <span class="input-group-text pastel-addon"><i class="feather-users"></i></span>
                            <select id="filterCongregation" class="form-select pastel-select">
                                <option value="">Todas</option>
                                @foreach($congregaciones as $congregacion)
                                    <option value="{{ $congregacion->codigo }}" {{ request('congregation_filter') == $congregacion->codigo ? 'selected' : '' }}>
                                        {{ $congregacion->nombre }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="col-12 col-sm-6 col-lg-2">
                        <label for="filterDistrict" class="form-label mini-label mb-1">Distrito</label>
                        <div class="input-group input-group-sm">
                            <span class="input-group-text pastel-addon"><i class="feather-map-pin"></i></span>
                            <select id="filterDistrict" class="form-select pastel-select">
                                <option value="">Todos</option>
                                @foreach($distritos as $distrito)
                                    <option value="{{ $distrito->COD_DIST }}" {{ request('district_filter') == $distrito->COD_DIST ? 'selected' : '' }}>
                                        {{ $distrito->NOM_DIST }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="col-12 col-sm-6 col-lg-4">
                        <label for="filterStatus" class="form-label mini-label mb-1">Estado</label>
                        <div class="input-group input-group-sm">
                            <span class="input-group-text pastel-addon"><i class="feather-check-square"></i></span>
                            <select id="filterStatus" class="form-select pastel-select">
                                <option value="">Todos</option>
                                <option value="activo" {{ request('status_filter') == 'activo' ? 'selected' : '' }}>Activo</option>
                                <option value="inactivo" {{ request('status_filter') == 'inactivo' ? 'selected' : '' }}>Inactivo</option>
                            </select>
                        </div>
                    </div>

                    <div class="col-12 col-sm-6 col-lg-4">
                        <label for="filterCity" class="form-label mini-label mb-1">Ciudad</label>
                        <div class="input-group input-group-sm">
                            <span class="input-group-text pastel-addon"><i class="feather-map"></i></span>
                            <input type="text"
                                   id="filterCity"
                                   class="form-control pastel-input"
                                   placeholder="Ciudad..."
                                   value="{{ request('city_filter') }}">
                        </div>
                    </div>

                    <div class="col-12 col-sm-6 col-lg-4">
                        <label for="filterPersonType" class="form-label mini-label mb-1">Tipo de Persona</label>
                        <div class="input-group input-group-sm">
                            <span class="input-group-text pastel-addon"><i class="feather-user"></i></span>
                            <select id="filterPersonType" class="form-select pastel-select">
                                <option value="">Todos</option>
                                <option value="N" {{ request('person_type_filter') == 'N' ? 'selected' : '' }}>Natural</option>
                                <option value="J" {{ request('person_type_filter') == 'J' ? 'selected' : '' }}>Jurídica</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="d-flex flex-column flex-sm-row justify-content-between align-items-stretch align-items-sm-center gap-2 mt-2 pt-2 border-top border-light">
                    <small class="text-muted" id="resultCount">Mostrando todos los resultados</small>
                    <div class="d-flex flex-wrap justify-content-end align-items-center gap-1">
                        <button type="button" class="g-pill g-pill-neutral" id="clearFilters">
                            <i class="feather-refresh-cw me-1"></i><span>Restablecer</span>
                        </button>
                        <button type="button" class="g-pill g-pill-blue" id="applyFilters">
                            <i class="feather-filter me-1"></i><span>Aplicar Filtros</span>
                        </button>
                        <div class="d-inline-flex gap-1 ms-1" role="group" aria-label="Cambiar vista">
                            <button type="button" class="g-pill g-pill-neutral is-active" data-view="table" title="Vista tabla">
                                <i class="feather-list"></i>
                            </button>
                            <button type="button" class="g-pill g-pill-neutral" data-view="cards" title="Vista tarjetas">
                                <i class="feather-grid"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Pestañas de estado --}}
            <ul class="nav nav-tabs mb-2 pastel-tabs flex-nowrap overflow-auto" id="tercerosTabs" role="tablist">
                <li class="nav-item flex-shrink-0" role="presentation">
                    <button class="nav-link pastel-tab active"
                            id="tab-all-tab"
                            data-bs-toggle="tab"
                            data-bs-target="#tab-all"
                            type="button"
                            role="tab"
                            aria-controls="tab-all"
                            aria-selected="true">
                        <i class="feather-inbox me-1"></i><span>TODOS</span>
                        <span class="badge pastel-badge-globito ms-1" style="background-color: #e8f0fe !important; color: #1967d2 !important;">
                            {{ $terceros->count() }}
                        </span>
                    </button>
                </li>

                <li class="nav-item flex-shrink-0" role="presentation">
                    <button class="nav-link pastel-tab"
                            id="tab-active-tab"
                            data-bs-toggle="tab"
                            data-bs-target="#tab-active"
                            type="button"
                            role="tab"
                            aria-controls="tab-active"
                            aria-selected="false">
                        <i class="feather-check-circle me-1"></i><span>ACTIVOS</span>
                        <span class="badge pastel-badge-globito ms-1" style="background-color: #e6f4ea !important; color: #137333 !important;">
                            {{ $activosCollection->count() }}
                        </span>
                    </button>
                </li>

                <li class="nav-item flex-shrink-0" role="presentation">
                    <button class="nav-link pastel-tab"
                            id="tab-inactive-tab"
                            data-bs-toggle="tab"
                            data-bs-target="#tab-inactive"
                            type="button"
                            role="tab"
                            aria-controls="tab-inactive"
                            aria-selected="false">
                        <i class="feather-x-circle me-1"></i><span>INACTIVOS</span>
                        <span class="badge pastel-badge-globito ms-1" style="background-color: #fef7e0 !important; color: #b06000 !important;">
                            {{ $inactivosCollection->count() }}
                        </span>
                    </button>
                </li>
            </ul>

            {{-- Contenido de pestañas --}}
            <div class="tab-content" id="tercerosTabsContent">
                @foreach([
                    ['id' => 'tab-all', 'labelled' => 'tab-all-tab', 'tableId' => 'tablaPrincipal', 'items' => $terceros, 'activePane' => true, 'emptyTitle' => 'No hay terceros registrados', 'emptyDesc' => 'Comienza creando un nuevo tercero', 'showCreate' => true],
                    ['id' => 'tab-active', 'labelled' => 'tab-active-tab', 'tableId' => 'tablaActivos', 'items' => $activosCollection, 'activePane' => false, 'emptyTitle' => 'No hay terceros activos', 'emptyDesc' => 'No se encontraron terceros activos', 'showCreate' => false],
                    ['id' => 'tab-inactive', 'labelled' => 'tab-inactive-tab', 'tableId' => 'tablaInactivos', 'items' => $inactivosCollection, 'activePane' => false, 'emptyTitle' => 'No hay terceros inactivos', 'emptyDesc' => 'No se encontraron terceros inactivos', 'showCreate' => false],
                ] as $tab)
                    <div class="tab-pane fade {{ $tab['activePane'] ? 'show active' : '' }}"
                         id="{{ $tab['id'] }}"
                         role="tabpanel"
                         aria-labelledby="{{ $tab['labelled'] }}">

                        {{-- Vista Tabla --}}
                        <div class="terceros-view-table">
                            <div class="table-responsive">
                                <table class="table table-hover align-middle interactionTable pastel-table excel-table w-100" id="{{ $tab['tableId'] }}">
                                    <thead class="pastel-thead">
                                        <tr>
                                            <th>ID</th>
                                            <th>Código</th>
                                            <th>Nombre / Razón Social</th>
                                            <th>Contacto</th>
                                            <th>Tipo</th>
                                            <th>Congregación</th>
                                            <th>Distrito</th>
                                            <th>Estado</th>
                                            <th class="text-end">Acciones</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse ($tab['items'] as $tercero)
                                            @php
                                                $isActive = $tercero->estado == 1 || $tercero->estado === 'A';
                                                $statusLabel = $isActive ? 'Activo' : 'Inactivo';
                                                $clientName = $tercero->nom_ter ?? ($tercero->razon_soc ?? 'N/A');
                                                $clientPhone = $tercero->tel ?? ($tercero->cel ?? 'N/A');
                                                $clientEmail = $tercero->email ?? 'N/A';
                                                $type = $tercero->maeTipos->nombre ?? 'Sin definir';
                                                $congregacion = $tercero->congregacion->nombre ?? 'Sin definir';
                                                $distrito = $tercero->distrito->NOM_DIST ?? 'Sin definir';
                                            @endphp

                                            <tr class="table-row-hover pastel-row excel-row" data-status="{{ $isActive ? 'activo' : 'inactivo' }}">
                                                <td>
                                                    <a href="javascript:void(0)"
                                                       class="tercero-id fw-bold text-decoration-none pastel-link"
                                                       data-id="{{ $tercero->id }}"
                                                       data-codigo="{{ $tercero->cod_ter }}"
                                                       data-nombre="{{ $clientName }}"
                                                       data-telefono="{{ $clientPhone }}"
                                                       data-email="{{ $clientEmail }}"
                                                       data-tipo="{{ $type }}"
                                                       data-congregacion="{{ $congregacion }}"
                                                       data-distrito="{{ $distrito }}"
                                                       data-estado="{{ $statusLabel }}"
                                                       data-direccion="{{ $tercero->dir ?? 'Sin dirección' }}"
                                                       data-ciudad="{{ $tercero->ciudad ?? 'Sin ciudad' }}"
                                                       data-fecha-creacion="{{ optional($tercero->created_at)->format('d/m/Y H:i') }}"
                                                       data-fecha-actualizacion="{{ optional($tercero->updated_at)->format('d/m/Y H:i') }}"
                                                       data-show-url="{{ route('maestras.terceros.show', $tercero->cod_ter) }}"
                                                       data-edit-url="{{ route('maestras.terceros.edit', $tercero->cod_ter) }}"
                                                       data-delete-url="{{ route('maestras.terceros.destroy', $tercero->cod_ter) }}">
                                                        #{{ $tercero->id }}
                                                    </a>
                                                </td>

                                                <td>
                                                    <span class="small text-nowrap">{{ $tercero->cod_ter }}</span>
                                                </td>

                                                <td>
                                                    <div class="d-flex align-items-center gap-2">
                                                        <div class="avatar-xs-excel pastel-avatar-primary rounded-circle d-flex align-items-center justify-content-center flex-shrink-0">
                                                            {{ strtoupper(mb_substr($clientName, 0, 1)) }}
                                                        </div>
                                                        <div class="min-w-0">
                                                            <div class="small fw-medium text-truncate" style="max-width: 195px;">{{ $clientName }}</div>
                                                            <small class="text-muted d-block lh-1">{{ $tercero->cod_ter }}</small>
                                                        </div>
                                                    </div>
                                                </td>

                                                <td>
                                                    <div class="d-flex flex-column gap-0">
                                                        @if ($clientPhone !== 'N/A')
                                                            <div class="d-flex align-items-center text-nowrap">
                                                                <i class="feather-phone text-muted me-1 mini-icon"></i>
                                                                <span class="small">{{ $clientPhone }}</span>
                                                            </div>
                                                        @endif
                                                        @if ($clientEmail !== 'N/A')
                                                            <div class="d-flex align-items-center">
                                                                <i class="feather-mail text-muted me-1 mini-icon flex-shrink-0"></i>
                                                                <span class="small text-truncate" style="max-width: 150px;">{{ $clientEmail }}</span>
                                                            </div>
                                                        @endif
                                                    </div>
                                                </td>

                                                <td>
                                                    <span class="pastel-pill pastel-pill-tipo">{{ $type }}</span>
                                                </td>

                                                <td>
                                                    <span class="pastel-pill pastel-pill-congregacion">{{ $congregacion }}</span>
                                                </td>

                                                <td>
                                                    <span class="pastel-pill pastel-pill-distrito">{{ $distrito }}</span>
                                                </td>

                                                <td>
                                                    <span class="status-pill {{ $isActive ? 'status-active' : 'status-inactive' }}">
                                                        {{ $statusLabel }}
                                                    </span>
                                                </td>

                                                <td class="text-end">
                                                    <div class="dropdown">
                                                        <button type="button"
                                                                class="g-pill g-pill-neutral dropdown-toggle"
                                                                data-bs-toggle="dropdown"
                                                                aria-expanded="false">
                                                            <i class="feather-more-vertical"></i>
                                                        </button>
                                                        <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 quick-dropdown">
                                                            <li>
                                                                <a class="dropdown-item d-flex align-items-center btnVer"
                                                                   href="{{ route('maestras.terceros.show', $tercero->cod_ter) }}">
                                                                    <i class="feather-eye me-2 text-primary"></i>Ver detalles
                                                                </a>
                                                            </li>
                                                            <li>
                                                                <a class="dropdown-item d-flex align-items-center btnEditar"
                                                                   href="{{ route('maestras.terceros.edit', $tercero->cod_ter) }}">
                                                                    <i class="feather-edit-3 me-2 text-warning"></i>Editar
                                                                </a>
                                                            </li>
                                                            <li>
                                                                <a class="dropdown-item d-flex align-items-center"
                                                                   href="{{ route('maestras.terceros.generarPdf', $tercero->cod_ter) }}">
                                                                    <i class="feather-file-text me-2 text-info"></i>Generar PDF
                                                                </a>
                                                            </li>
                                                            <li>
                                                                <button type="button"
                                                                        class="dropdown-item d-flex align-items-center btnCambiarEstado"
                                                                        data-id="{{ $tercero->cod_ter }}"
                                                                        data-estado="{{ $isActive ? 'inactivo' : 'activo' }}">
                                                                    <i class="feather-refresh-cw me-2 text-info"></i>Cambiar estado
                                                                </button>
                                                            </li>
                                                            <li><hr class="dropdown-divider"></li>
                                                            <li>
                                                                <button type="button"
                                                                        class="dropdown-item d-flex align-items-center text-danger btnEliminar"
                                                                        data-id="{{ $tercero->cod_ter }}"
                                                                        data-nombre="{{ $clientName }}">
                                                                    <i class="feather-trash-2 me-2"></i>Eliminar
                                                                </button>
                                                            </li>
                                                        </ul>
                                                    </div>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="9" class="text-center py-3">
                                                    <div class="empty-state">
                                                        <i class="feather-users empty-icon"></i>
                                                        <h6 class="mt-2 mb-1 small fw-semibold">{{ $tab['emptyTitle'] }}</h6>
                                                        <p class="text-muted small mb-2">{{ $tab['emptyDesc'] }}</p>
                                                        @if($tab['showCreate'])
                                                            <a href="{{ route('maestras.terceros.create') }}" class="g-pill g-pill-green">
                                                                <i class="feather-plus me-1"></i><span>Crear Tercero</span>
                                                            </a>
                                                        @endif
                                                    </div>
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        {{-- Vista Tarjetas compacta --}}
                        <div class="terceros-view-cards d-none">
                            <div class="row g-2">
                                @forelse ($tab['items'] as $tercero)
                                    @php
                                        $isActive = $tercero->estado == 1 || $tercero->estado === 'A';
                                        $statusLabel = $isActive ? 'Activo' : 'Inactivo';
                                        $clientName = $tercero->nom_ter ?? ($tercero->razon_soc ?? 'N/A');
                                        $clientPhone = $tercero->tel ?? ($tercero->cel ?? 'N/A');
                                        $clientEmail = $tercero->email ?? 'N/A';
                                        $type = $tercero->maeTipos->nombre ?? 'Sin definir';
                                        $congregacion = $tercero->congregacion->nombre ?? 'Sin definir';
                                        $distrito = $tercero->distrito->NOM_DIST ?? 'Sin definir';
                                    @endphp
                                    <div class="col-12 col-sm-6 col-xl-4 terceros-card-item">
                                        <div class="card pastel-card h-100">
                                            <div class="card-body py-2 px-3 d-flex flex-column justify-content-between">
                                                <div>
                                                    <div class="d-flex justify-content-between align-items-center gap-2 mb-1">
                                                        <a href="javascript:void(0)"
                                                           class="tercero-id fw-bold text-decoration-none pastel-link small"
                                                           data-id="{{ $tercero->id }}"
                                                           data-codigo="{{ $tercero->cod_ter }}"
                                                           data-nombre="{{ $clientName }}"
                                                           data-telefono="{{ $clientPhone }}"
                                                           data-email="{{ $clientEmail }}"
                                                           data-tipo="{{ $type }}"
                                                           data-congregacion="{{ $congregacion }}"
                                                           data-distrito="{{ $distrito }}"
                                                           data-estado="{{ $statusLabel }}"
                                                           data-direccion="{{ $tercero->dir ?? 'Sin dirección' }}"
                                                           data-ciudad="{{ $tercero->ciudad ?? 'Sin ciudad' }}"
                                                           data-fecha-creacion="{{ optional($tercero->created_at)->format('d/m/Y H:i') }}"
                                                           data-fecha-actualizacion="{{ optional($tercero->updated_at)->format('d/m/Y H:i') }}"
                                                           data-show-url="{{ route('maestras.terceros.show', $tercero->cod_ter) }}"
                                                           data-edit-url="{{ route('maestras.terceros.edit', $tercero->cod_ter) }}"
                                                           data-delete-url="{{ route('maestras.terceros.destroy', $tercero->cod_ter) }}">
                                                            #{{ $tercero->id }} · {{ $tercero->cod_ter }}
                                                        </a>
                                                        <span class="status-pill {{ $isActive ? 'status-active' : 'status-inactive' }}">
                                                            {{ $statusLabel }}
                                                        </span>
                                                    </div>

                                                    <div class="fw-semibold small mb-1 text-truncate">{{ $clientName }}</div>

                                                    <div class="d-flex flex-wrap gap-1 mb-1">
                                                        <span class="pastel-pill pastel-pill-tipo">{{ $type }}</span>
                                                        <span class="pastel-pill pastel-pill-congregacion">{{ $congregacion }}</span>
                                                        <span class="pastel-pill pastel-pill-distrito">{{ $distrito }}</span>
                                                    </div>

                                                    <div class="small text-muted">
                                                        @if($clientPhone !== 'N/A')
                                                            <span><i class="feather-phone me-1 mini-icon"></i>{{ $clientPhone }}</span>
                                                        @endif
                                                        @if($clientEmail !== 'N/A')
                                                            <div class="text-truncate"><i class="feather-mail me-1 mini-icon"></i>{{ $clientEmail }}</div>
                                                        @endif
                                                    </div>
                                                </div>

                                                <div class="d-flex justify-content-end gap-1 mt-2 pt-1 border-top border-light">
                                                    <a href="{{ route('maestras.terceros.show', $tercero->cod_ter) }}" class="g-pill g-pill-neutral" title="Ver">
                                                        <i class="feather-eye"></i>
                                                    </a>
                                                    <a href="{{ route('maestras.terceros.edit', $tercero->cod_ter) }}" class="g-pill g-pill-neutral" title="Editar">
                                                        <i class="feather-edit-3"></i>
                                                    </a>
                                                    <button type="button"
                                                            class="g-pill g-pill-red btnEliminar"
                                                            data-id="{{ $tercero->cod_ter }}"
                                                            data-nombre="{{ $clientName }}"
                                                            title="Eliminar">
                                                        <i class="feather-trash-2"></i>
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @empty
                                    <div class="col-12 text-center py-3">
                                        <p class="text-muted small mb-0">{{ $tab['emptyTitle'] }}</p>
                                    </div>
                                @endforelse
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- Paginación + Leyenda integrada en el pie --}}
            <div class="d-flex flex-column flex-lg-row justify-content-between align-items-center gap-2 mt-2 pt-2 border-top border-light">
                <div class="d-flex flex-wrap align-items-center gap-3 small text-muted">
                    @if($terceros->hasPages())
                        <span>Mostrando {{ $terceros->firstItem() }} a {{ $terceros->lastItem() }} de {{ $terceros->total() }}</span>
                    @endif
                    <span class="d-inline-flex align-items-center gap-1">
                        <span class="status-pill status-active">Activo</span> Disponible
                    </span>
                    <span class="d-inline-flex align-items-center gap-1">
                        <span class="status-pill status-inactive">Inactivo</span> No disponible
                    </span>
                </div>

                @if($terceros->hasPages())
                    <div class="overflow-auto max-w-100">
                        {{ $terceros->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- Modal de detalles --}}
    <div class="modal fade" id="detalleTerceroModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content glassmorphism-modal">
                <div class="modal-header pastel-modal-header py-2 px-3">
                    <h6 class="modal-title d-flex align-items-center fw-semibold mb-0">
                        <i class="feather-users me-2"></i>Detalles del Tercero
                    </h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>

                <div class="modal-body py-2 px-3">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                        <div>
                            <h6 class="fw-bold text-primary mb-0" id="modal-id"></h6>
                            <small class="text-muted" id="modal-codigo"></small>
                        </div>
                        <div id="modal-estado"></div>
                    </div>

                    <div class="card mb-2 pastel-card">
                        <div class="card-header pastel-card-header py-1 px-2">
                            <span class="mini-label">Información General</span>
                        </div>
                        <div class="card-body py-2 px-2">
                            <div class="row g-2 small">
                                <div class="col-12 col-sm-6">
                                    <span class="text-muted d-block">Nombre / Razón Social</span>
                                    <span class="fw-medium" id="modal-nombre"></span>
                                </div>
                                <div class="col-12 col-sm-6">
                                    <span class="text-muted d-block">Tipo</span>
                                    <span class="fw-medium" id="modal-tipo"></span>
                                </div>
                                <div class="col-12 col-sm-6">
                                    <span class="text-muted d-block">Congregación</span>
                                    <span class="fw-medium" id="modal-congregacion"></span>
                                </div>
                                <div class="col-12 col-sm-6">
                                    <span class="text-muted d-block">Distrito</span>
                                    <span class="fw-medium" id="modal-distrito"></span>
                                </div>
                                <div class="col-12 col-sm-6">
                                    <span class="text-muted d-block">Teléfono</span>
                                    <span class="fw-medium" id="modal-telefono"></span>
                                </div>
                                <div class="col-12 col-sm-6">
                                    <span class="text-muted d-block">Correo Electrónico</span>
                                    <span class="fw-medium text-break" id="modal-email"></span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card mb-2 pastel-card">
                        <div class="card-header pastel-card-header py-1 px-2">
                            <span class="mini-label">Ubicación y Sistema</span>
                        </div>
                        <div class="card-body py-2 px-2">
                            <div class="row g-2 small">
                                <div class="col-12 col-sm-6">
                                    <span class="text-muted d-block">Dirección</span>
                                    <span class="fw-medium" id="modal-direccion"></span>
                                </div>
                                <div class="col-12 col-sm-6">
                                    <span class="text-muted d-block">Ciudad</span>
                                    <span class="fw-medium" id="modal-ciudad"></span>
                                </div>
                                <div class="col-12 col-sm-6">
                                    <span class="text-muted d-block">Fecha de Creación</span>
                                    <span class="fw-medium" id="modal-fecha-creacion"></span>
                                </div>
                                <div class="col-12 col-sm-6">
                                    <span class="text-muted d-block">Última Actualización</span>
                                    <span class="fw-medium" id="modal-fecha-actualizacion"></span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer pastel-modal-footer py-2 px-3 gap-2">
                    <button type="button" class="g-pill g-pill-neutral" data-bs-dismiss="modal"><span>Cerrar</span></button>
                    <button type="button" class="g-pill g-pill-blue" id="editFromModal">
                        <i class="feather-edit-3 me-1"></i><span>Editar</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    @push('styles')
        <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css"/>
        <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.2/css/buttons.bootstrap5.min.css"/>
        <style>
            :root {
                --g-ink: #202124;
                --g-soft: #5f6368;
                --g-blue-bg: #e8f0fe;
                --g-blue-txt: #1967d2;
                --g-blue-border: #aecbfa;
                --g-green-bg: #e6f4ea;
                --g-green-txt: #137333;
                --g-green-border: #a8dab5;
                --g-yellow-bg: #fef7e0;
                --g-yellow-txt: #b06000;
                --g-yellow-border: #fde293;
                --g-red-bg: #fce8e6;
                --g-red-txt: #c5221f;
                --g-red-border: #f6aea9;
                --g-glass: rgba(255, 255, 255, 0.82);
                --g-glass-strong: rgba(255, 255, 255, 0.96);
                --g-border: rgba(218, 220, 224, 0.85);
            }

            body {
                background: linear-gradient(135deg, #f8fafe 0%, #f1f5f9 100%);
                min-height: 100vh;
                font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
                color: var(--g-ink);
            }

            .min-w-0 { min-width: 0; }
            .mini-label { font-size: 0.69rem; font-weight: 600; color: var(--g-soft); letter-spacing: 0.02em; }
            .mini-icon { font-size: 0.72rem; }

            .glassmorphism-card {
                background: var(--g-glass);
                backdrop-filter: blur(10px);
                -webkit-backdrop-filter: blur(10px);
                border-radius: 12px;
                border: 1px solid var(--g-border);
                box-shadow: 0 2px 10px rgba(60, 64, 67, 0.05);
            }

            .glassmorphism-alert {
                background: var(--g-glass-strong);
                backdrop-filter: blur(8px);
                border-radius: 10px;
                border: 1px solid var(--g-border);
                color: var(--g-ink);
            }

            .glassmorphism-modal {
                background: #ffffff;
                border-radius: 14px;
                border: 1px solid var(--g-border);
                box-shadow: 0 12px 28px rgba(60, 64, 67, 0.14);
            }

            .quick-dropdown {
                background: #ffffff;
                border: 1px solid var(--g-border) !important;
                border-radius: 10px;
                padding: 4px;
            }

            .quick-dropdown .dropdown-item {
                border-radius: 7px;
                color: var(--g-ink);
                padding: 5px 10px;
            }

            .quick-dropdown .dropdown-item:hover,
            .quick-dropdown .dropdown-item:focus,
            .quick-dropdown .dropdown-item.active {
                background-color: var(--g-blue-bg);
                color: var(--g-blue-txt);
            }

            .mini-stat {
                background: rgba(255, 255, 255, 0.9);
                border: 1px solid var(--g-border);
                border-radius: 10px;
                padding: 6px 10px;
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 8px;
            }

            .mini-stat-label { font-size: 0.68rem; font-weight: 600; color: var(--g-soft); line-height: 1.1; }
            .mini-stat-val { font-size: 1rem; font-weight: 700; color: var(--g-ink); line-height: 1.2; }

            .mini-stat-ico {
                width: 26px;
                height: 26px;
                border-radius: 8px;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                font-size: 0.82rem;
                flex-shrink: 0;
            }

            .stat-total { border-left: 3px solid #8ab4f8; }
            .stat-active { border-left: 3px solid #81c995; }
            .stat-inactive { border-left: 3px solid #fdd663; }
            .stat-new { border-left: 3px solid #f28b82; }

            .ico-total { background: var(--g-blue-bg); color: var(--g-blue-txt); }
            .ico-active { background: var(--g-green-bg); color: var(--g-green-txt); }
            .ico-inactive { background: var(--g-yellow-bg); color: var(--g-yellow-txt); }
            .ico-new { background: var(--g-red-bg); color: var(--g-red-txt); }

            .filter-strip {
                background: rgba(248, 250, 254, 0.88);
                border: 1px solid var(--g-border);
            }

            .avatar-xs-excel {
                width: 22px;
                height: 22px;
                font-size: 0.68rem;
                font-weight: 700;
            }

            .pastel-avatar-primary {
                background-color: var(--g-blue-bg);
                color: var(--g-blue-txt) !important;
            }

            .pastel-pill {
                border-radius: 6px;
                padding: 1px 6px;
                font-size: 0.67rem;
                font-weight: 600;
                display: inline-block;
                white-space: nowrap;
            }

            .pastel-pill-tipo { background-color: var(--g-blue-bg); color: var(--g-blue-txt); border: 1px solid var(--g-blue-border); }
            .pastel-pill-congregacion { background-color: var(--g-green-bg); color: var(--g-green-txt); border: 1px solid var(--g-green-border); }
            .pastel-pill-distrito { background-color: var(--g-yellow-bg); color: var(--g-yellow-txt); border: 1px solid var(--g-yellow-border); }

            .status-pill {
                min-width: 60px;
                border-radius: 7px;
                font-weight: 600;
                font-size: 0.67rem;
                padding: 2px 7px;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                white-space: nowrap;
            }

            .status-active { background-color: var(--g-green-bg); color: var(--g-green-txt); border: 1px solid var(--g-green-border); }
            .status-inactive { background-color: var(--g-red-bg); color: var(--g-red-txt); border: 1px solid var(--g-red-border); }

            .pastel-badge-globito {
                border-radius: 10px;
                padding: 1px 7px;
                font-size: 0.68rem;
                font-weight: 700;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                min-width: 20px;
                height: 18px;
            }

            .pastel-addon,
            .pastel-select,
            .pastel-input {
                background-color: #ffffff !important;
                border-color: var(--g-border) !important;
                color: var(--g-ink) !important;
                font-size: 0.82rem;
            }

            .pastel-select:focus,
            .pastel-input:focus {
                border-color: #8ab4f8 !important;
                box-shadow: 0 0 0 0.14rem rgba(25, 103, 210, 0.14);
            }

            .pastel-tabs { border-bottom: 1px solid var(--g-border); }

            .pastel-tabs .nav-link {
                color: var(--g-soft);
                background: transparent;
                border: none;
                border-bottom: 2px solid transparent;
                border-radius: 0;
                margin-right: 12px;
                font-weight: 600;
                padding: 5px 4px;
                font-size: 0.78rem;
            }

            .pastel-tabs .nav-link.active,
            .pastel-tabs .nav-link:hover {
                color: var(--g-blue-txt);
                background: transparent;
                border-bottom-color: var(--g-blue-txt);
            }

            .excel-table { background: rgba(255, 255, 255, 0.75); font-size: 0.78rem; }

            .excel-table thead th {
                background-color: #f1f3f4;
                color: var(--g-soft);
                font-weight: 700;
                font-size: 0.71rem;
                text-transform: uppercase;
                letter-spacing: 0.03em;
                padding: 6px 8px;
                border-bottom: 1px solid var(--g-border);
                white-space: nowrap;
            }

            .excel-table tbody td {
                padding: 5px 8px;
                vertical-align: middle;
                border-bottom: 1px solid rgba(218, 220, 224, 0.55);
            }

            .excel-row[data-status="activo"] { border-left: 3px solid #81c995; }
            .excel-row[data-status="inactivo"] { border-left: 3px solid #f28b82; }
            .excel-row:hover { background-color: #f8fafe; }

            .pastel-modal-header {
                background-color: var(--g-blue-bg);
                color: var(--g-blue-txt);
                border-radius: 14px 14px 0 0;
                border-bottom: 1px solid var(--g-blue-border);
            }

            .pastel-modal-footer {
                background-color: #f8f9fa;
                border-radius: 0 0 14px 14px;
                border-top: 1px solid var(--g-border);
            }

            .pastel-card { background-color: #ffffff; border: 1px solid var(--g-border); border-radius: 10px; }
            .pastel-card-header { background-color: #f8f9fa; border-bottom: 1px solid var(--g-border); border-radius: 10px 10px 0 0; }

            .pastel-link { color: var(--g-blue-txt); font-weight: 600; }
            .pastel-link:hover { color: #174ea6; }

            .empty-state { padding: 1rem 0.5rem; }
            .empty-icon { font-size: 1.85rem; color: #9aa0a6; }

            .dt-toolbar-row {
                display: flex;
                flex-wrap: wrap;
                justify-content: space-between;
                align-items: center;
                gap: 0.4rem;
                margin-bottom: 0.5rem;
            }

            .dt-buttons { display: inline-flex; flex-wrap: wrap; gap: 0.3rem; }
        </style>
    @endpush

    @push('scripts')
        <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
        <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
        <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
        <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
        <script src="https://cdn.datatables.net/buttons/2.4.2/js/dataTables.buttons.min.js"></script>
        <script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.bootstrap5.min.js"></script>
        <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
        <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/pdfmake.min.js"></script>
        <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/vfs_fonts.js"></script>
        <script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.html5.min.js"></script>
        <script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.print.min.js"></script>

        <script>
            // Inyecta estilo al final del DOM para ganar frente a cualquier CSS global de la plantilla al oprimir
            (function () {
                const styleEl = document.createElement('style');
                styleEl.id = 'force-pastel-contrast';
                styleEl.textContent = `
                    .g-pill,
                    .g-pill:hover,
                    .g-pill:focus,
                    .g-pill:focus-visible,
                    .g-pill:active,
                    .g-pill.show,
                    .g-pill[aria-expanded="true"],
                    .g-pill.is-active,
                    .dt-buttons .dt-button,
                    .dt-buttons .dt-button:hover,
                    .dt-buttons .dt-button:focus,
                    .dt-buttons .dt-button:active {
                        display: inline-flex !important;
                        align-items: center !important;
                        padding: 4px 10px !important;
                        font-size: 0.74rem !important;
                        font-weight: 600 !important;
                        line-height: 1.25 !important;
                        border-radius: 10px !important;
                        text-decoration: none !important;
                        cursor: pointer !important;
                        opacity: 1 !important;
                        visibility: visible !important;
                        box-shadow: none !important;
                        outline: none !important;
                        -webkit-text-fill-color: currentColor !important;
                    }

                    .g-pill *,
                    .g-pill:hover *,
                    .g-pill:focus *,
                    .g-pill:active *,
                    .g-pill.show * {
                        opacity: 1 !important;
                        visibility: visible !important;
                        color: inherit !important;
                        -webkit-text-fill-color: currentColor !important;
                    }

                    .g-pill-blue,
                    .g-pill-blue:hover,
                    .g-pill-blue:focus,
                    .g-pill-blue:active,
                    .g-pill-blue.show,
                    .g-pill-blue.is-active {
                        background-color: #e8f0fe !important;
                        color: #1967d2 !important;
                        border: 1px solid #aecbfa !important;
                    }

                    .g-pill-green,
                    .g-pill-green:hover,
                    .g-pill-green:focus,
                    .g-pill-green:active,
                    .g-pill-green.show,
                    .g-pill-green.is-active {
                        background-color: #e6f4ea !important;
                        color: #137333 !important;
                        border: 1px solid #a8dab5 !important;
                    }

                    .g-pill-yellow,
                    .g-pill-yellow:hover,
                    .g-pill-yellow:focus,
                    .g-pill-yellow:active,
                    .g-pill-yellow.show,
                    .g-pill-yellow.is-active {
                        background-color: #fef7e0 !important;
                        color: #b06000 !important;
                        border: 1px solid #fde293 !important;
                    }

                    .g-pill-red,
                    .g-pill-red:hover,
                    .g-pill-red:focus,
                    .g-pill-red:active,
                    .g-pill-red.show,
                    .g-pill-red.is-active {
                        background-color: #fce8e6 !important;
                        color: #c5221f !important;
                        border: 1px solid #f6aea9 !important;
                    }

                    .g-pill-neutral,
                    .g-pill-neutral:hover,
                    .g-pill-neutral:focus,
                    .g-pill-neutral:active,
                    .g-pill-neutral.show,
                    .g-pill-neutral.is-active,
                    .dt-buttons .dt-button,
                    .dt-buttons .dt-button:hover,
                    .dt-buttons .dt-button:focus,
                    .dt-buttons .dt-button:active {
                        background-color: #f1f3f4 !important;
                        color: #202124 !important;
                        border: 1px solid #dadce0 !important;
                    }
                `;
                document.body.appendChild(styleEl);
            })();

            document.addEventListener('DOMContentLoaded', function () {
                let currentTable = null;
                let searchDebounceTimer = null;
                const modalElement = document.getElementById('detalleTerceroModal');
                const detalleModal = modalElement ? bootstrap.Modal.getOrCreateInstance(modalElement) : null;

                function filterCardsInActiveTab(term) {
                    const normalized = (term || '').trim().toLowerCase();
                    const activePane = document.querySelector('#tercerosTabsContent .tab-pane.active');
                    if (!activePane) return;

                    const cards = activePane.querySelectorAll('.terceros-view-cards .terceros-card-item');
                    let visibleCount = 0;

                    cards.forEach(card => {
                        const text = card.textContent.toLowerCase();
                        const match = !normalized || text.includes(normalized);
                        card.classList.toggle('d-none', !match);
                        if (match) visibleCount++;
                    });

                    if (!currentTable) {
                        const countEl = document.getElementById('resultCount');
                        if (countEl) {
                            countEl.textContent = `Mostrando ${visibleCount} de ${cards.length} resultados`;
                        }
                    }
                }

                function updateResultCount() {
                    const countEl = document.getElementById('resultCount');
                    if (!countEl) return;

                    if (currentTable) {
                        const info = currentTable.page.info();
                        countEl.textContent = `Mostrando ${info.recordsDisplay} de ${info.recordsTotal} resultados`;
                    } else {
                        const activePane = document.querySelector('#tercerosTabsContent .tab-pane.active');
                        const totalRows = activePane
                            ? activePane.querySelectorAll('tbody tr').filter(tr => !tr.querySelector('td[colspan]')).length
                            : 0;
                        countEl.textContent = `Mostrando ${totalRows} de ${totalRows} resultados`;
                    }
                }

                function applyRealtimeSearch(term) {
                    const cleanTerm = term || '';
                    if (currentTable) {
                        currentTable.search(cleanTerm).draw();
                    }
                    filterCardsInActiveTab(cleanTerm);
                }

                function initializeDataTable(tableId) {
                    const $table = $(tableId);
                    if (!$table.length) return;

                    if (currentTable) {
                        currentTable.destroy();
                        currentTable = null;
                    }

                    const hasDataRows = $table.find('tbody tr').filter(function () {
                        return $(this).find('td:first').attr('colspan') === undefined;
                    }).length > 0;

                    if (hasDataRows) {
                        currentTable = $table.DataTable({
                            dom: '<"dt-toolbar-row"Bl>rt<"d-flex flex-column flex-sm-row justify-content-between align-items-center gap-2 mt-2"ip>',
                            buttons: [
                                { extend: 'excelHtml5', text: '<i class="feather-file-text me-1"></i>Excel' },
                                { extend: 'pdfHtml5', text: '<i class="feather-file me-1"></i>PDF' },
                                { extend: 'print', text: '<i class="feather-printer me-1"></i>Imprimir' }
                            ],
                            pageLength: 20,
                            order: [[0, 'desc']],
                            responsive: false,
                            autoWidth: false,
                            language: {
                                url: "https://cdn.datatables.net/plug-ins/1.13.6/i18n/es-ES.json",
                                emptyTable: "No hay datos disponibles en la tabla",
                                info: "Mostrando _START_ a _END_ de _TOTAL_ registros",
                                infoEmpty: "Mostrando 0 a 0 de 0 registros",
                                lengthMenu: "Mostrar _MENU_ registros",
                                loadingRecords: "Cargando...",
                                processing: "Procesando...",
                                zeroRecords: "No se encontraron resultados coincidentes",
                                paginate: { first: "Primero", last: "Último", next: "Siguiente", previous: "Anterior" }
                            },
                            initComplete: function () {
                                const initialSearch = $('#filterSearch').val() || '';
                                if (initialSearch) {
                                    this.api().search(initialSearch).draw();
                                }
                                updateResultCount();
                            },
                            drawCallback: function () {
                                updateResultCount();
                            },
                            columnDefs: [
                                { width: "6%", targets: 0 },
                                { width: "10%", targets: 1 },
                                { width: "20%", targets: 2 },
                                { width: "16%", targets: 3 },
                                { width: "10%", targets: 4 },
                                { width: "12%", targets: 5 },
                                { width: "12%", targets: 6 },
                                { width: "8%", targets: 7 },
                                { width: "6%", targets: 8, orderable: false }
                            ]
                        });
                    } else {
                        updateResultCount();
                    }
                }

                initializeDataTable('#tablaPrincipal');

                $('#filterSearch').on('input keyup', function () {
                    const value = $(this).val();
                    clearTimeout(searchDebounceTimer);
                    searchDebounceTimer = setTimeout(function () {
                        applyRealtimeSearch(value);
                    }, 120);
                });

                document.querySelectorAll('button[data-bs-toggle="tab"]').forEach(function (tabElement) {
                    tabElement.addEventListener('shown.bs.tab', function (event) {
                        const targetPaneId = event.target.getAttribute('data-bs-target');
                        const mapPaneToTable = {
                            '#tab-all': '#tablaPrincipal',
                            '#tab-active': '#tablaActivos',
                            '#tab-inactive': '#tablaInactivos'
                        };

                        if (mapPaneToTable[targetPaneId]) {
                            initializeDataTable(mapPaneToTable[targetPaneId]);
                        }
                    });
                });

                document.querySelectorAll('button[data-view]').forEach(function (btn) {
                    btn.addEventListener('click', function () {
                        const view = this.getAttribute('data-view');

                        document.querySelectorAll('button[data-view]').forEach(b => b.classList.remove('is-active'));
                        this.classList.add('is-active');

                        document.querySelectorAll('.terceros-view-table').forEach(el => {
                            el.classList.toggle('d-none', view === 'cards');
                        });
                        document.querySelectorAll('.terceros-view-cards').forEach(el => {
                            el.classList.toggle('d-none', view !== 'cards');
                        });

                        filterCardsInActiveTab($('#filterSearch').val() || '');
                    });
                });

                const tabContent = document.getElementById('tercerosTabsContent');
                if (tabContent) {
                    tabContent.addEventListener('click', function (event) {
                        const trigger = event.target.closest('.tercero-id');
                        if (!trigger || !detalleModal) return;

                        event.preventDefault();
                        const data = trigger.dataset;

                        document.getElementById('modal-id').textContent = `TERCERO #${data.id}`;
                        document.getElementById('modal-codigo').textContent = `Código: ${data.codigo}`;
                        document.getElementById('modal-nombre').textContent = data.nombre;
                        document.getElementById('modal-telefono').textContent = data.telefono;
                        document.getElementById('modal-email').textContent = data.email;
                        document.getElementById('modal-tipo').textContent = data.tipo;
                        document.getElementById('modal-congregacion').textContent = data.congregacion;
                        document.getElementById('modal-distrito').textContent = data.distrito;
                        document.getElementById('modal-direccion').textContent = data.direccion;
                        document.getElementById('modal-ciudad').textContent = data.ciudad;
                        document.getElementById('modal-fecha-creacion').textContent = data.fechaCreacion;
                        document.getElementById('modal-fecha-actualizacion').textContent = data.fechaActualizacion;

                        const isActiveEstado = data.estado === 'Activo';
                        const pillClass = isActiveEstado ? 'status-active' : 'status-inactive';
                        document.getElementById('modal-estado').innerHTML =
                            `<span class="status-pill ${pillClass}">${data.estado}</span>`;

                        const editButton = document.getElementById('editFromModal');
                        if (editButton) {
                            editButton.onclick = function () {
                                if (data.editUrl) window.location.href = data.editUrl;
                            };
                        }

                        detalleModal.show();
                    });
                }

                function applyFilters() {
                    const searchParams = new URLSearchParams();
                    const fields = [
                        ['#filterSearch', 'search'],
                        ['#filterType', 'type_filter'],
                        ['#filterCongregation', 'congregation_filter'],
                        ['#filterDistrict', 'district_filter'],
                        ['#filterStatus', 'status_filter'],
                        ['#filterCity', 'city_filter'],
                        ['#filterPersonType', 'person_type_filter']
                    ];

                    fields.forEach(([selector, param]) => {
                        const val = $(selector).val();
                        if (val) searchParams.set(param, val);
                    });

                    const query = searchParams.toString();
                    window.location.href = query ? `${window.location.pathname}?${query}` : window.location.pathname;
                }

                $('#applyFilters').on('click', applyFilters);
                $('#clearFilters').on('click', () => {
                    window.location.href = window.location.pathname;
                });
                $('#exportBtn').on('click', () => {
                    if (currentTable) currentTable.button(0).trigger();
                });

                function confirmarAccion(titulo, texto, icono, callback, confirmColor = '#1967d2') {
                    Swal.fire({
                        title: titulo,
                        text: texto,
                        icon: icono,
                        showCancelButton: true,
                        confirmButtonColor: confirmColor,
                        cancelButtonColor: '#5f6368',
                        confirmButtonText: 'Sí, continuar',
                        cancelButtonText: 'Cancelar',
                        background: '#ffffff'
                    }).then((result) => {
                        if (result.isConfirmed) callback();
                    });
                }

                document.querySelectorAll('.btnCrear').forEach(btn => {
                    btn.addEventListener('click', function (e) {
                        e.preventDefault();
                        const href = this.getAttribute('href');
                        confirmarAccion(
                            '¿Crear un nuevo tercero?',
                            'Serás redirigido al formulario de creación.',
                            'info',
                            () => { window.location.href = href; },
                            '#137333'
                        );
                    });
                });

                document.querySelectorAll('.btnCambiarEstado').forEach(btn => {
                    btn.addEventListener('click', function (e) {
                        e.preventDefault();
                        const nuevoEstado = this.getAttribute('data-estado');

                        confirmarAccion(
                            `¿Cambiar estado a ${nuevoEstado}?`,
                            `El tercero pasará a estado ${nuevoEstado}.`,
                            'question',
                            () => {
                                Swal.fire({
                                    title: 'Estado actualizado',
                                    text: `El tercero ahora está ${nuevoEstado}`,
                                    icon: 'success',
                                    timer: 1600,
                                    showConfirmButton: false
                                }).then(() => {
                                    window.location.reload();
                                });
                            },
                            '#1967d2'
                        );
                    });
                });

                document.querySelectorAll('.btnEliminar').forEach(btn => {
                    btn.addEventListener('click', function (e) {
                        e.preventDefault();
                        const id = this.getAttribute('data-id');
                        const nombre = this.getAttribute('data-nombre');

                        Swal.fire({
                            title: '¿Estás seguro?',
                            html: `
                                <div class="text-start">
                                    <p>Vas a eliminar al tercero:</p>
                                    <div class="alert alert-danger py-2 mb-2">
                                        <strong>${nombre}</strong>
                                    </div>
                                    <p class="text-muted small mb-0">Esta acción no se puede deshacer.</p>
                                </div>
                            `,
                            icon: 'warning',
                            showCancelButton: true,
                            confirmButtonColor: '#c5221f',
                            cancelButtonColor: '#5f6368',
                            confirmButtonText: 'Sí, eliminar',
                            cancelButtonText: 'Cancelar'
                        }).then((result) => {
                            if (result.isConfirmed) {
                                const form = document.createElement('form');
                                form.method = 'POST';
                                form.action = `/maestras/terceros/${id}`;

                                const csrfToken = document.querySelector('meta[name="csrf-token"]');
                                if (csrfToken) {
                                    const csrfInput = document.createElement('input');
                                    csrfInput.type = 'hidden';
                                    csrfInput.name = '_token';
                                    csrfInput.value = csrfToken.getAttribute('content');
                                    form.appendChild(csrfInput);
                                }

                                const methodInput = document.createElement('input');
                                methodInput.type = 'hidden';
                                methodInput.name = '_method';
                                methodInput.value = 'DELETE';
                                form.appendChild(methodInput);

                                document.body.appendChild(form);
                                form.submit();
                            }
                        });
                    });
                });

                document.addEventListener('keydown', function (e) {
                    if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
                        e.preventDefault();
                        $('#filterSearch').trigger('focus');
                    }
                    if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'n') {
                        e.preventDefault();
                        window.location.href = "{{ route('maestras.terceros.create') }}";
                    }
                    if (e.key === 'Enter' && (e.target.id === 'filterCity' || e.target.classList.contains('pastel-select'))) {
                        e.preventDefault();
                        applyFilters();
                    }
                });
            });
        </script>
    @endpush
</x-base-layout>
