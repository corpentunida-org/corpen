{{-- resources/views/creditos/congregaciones/index.blade.php --}}

<x-base-layout>
    @section('titlepage', 'Congregaciones')

    @php
        $totalCongregaciones = method_exists($congregaciones, 'total') ? $congregaciones->total() : $congregaciones->count();
        $activasCount = $congregaciones->filter(function ($item) {
            return (bool) $item->estado;
        })->count();
        $inactivasCount = $congregaciones->filter(function ($item) {
            return ! (bool) $item->estado;
        })->count();
        $conPastorCount = $congregaciones->filter(function ($item) {
            return ! empty($item->pastor);
        })->count();
    @endphp

    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show d-flex align-items-center glassmorphism-alert py-2 px-3 mb-2" role="alert">
            <i class="feather-check-circle me-2 flex-shrink-0"></i>
            <div class="flex-grow-1 small text-break">{{ session('success') }}</div>
            <button type="button" class="btn-close btn-sm" data-bs-dismiss="alert" aria-label="Cerrar"></button>
        </div>
    @endif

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
                    <a href="{{ route('maestras.congregacion.exportar') }}" class="g-pill g-pill-neutral" data-no-loading>
                        <i class="feather-download me-1"></i><span>Descargar Todas (Excel)</span>
                    </a>
                    <a href="{{ route('maestras.congregacion.create') }}" class="g-pill g-pill-green btnCrear">
                        <i class="feather-plus me-1"></i><span>Crear Nueva</span>
                    </a>
                </div>
            </div>

            {{-- Encabezado + Métricas compactas --}}
            <div class="row g-2 align-items-center pb-2 mb-2 border-bottom border-light">
                <div class="col-12 col-xl-3">
                    <h5 class="fw-bold mb-0">Congregaciones</h5>
                    <small class="text-muted">Templos, distritos y pastores titulares</small>
                </div>

                <div class="col-12 col-xl-9">
                    <div class="row g-2">
                        <div class="col-6 col-sm-3">
                            <div class="mini-stat stat-total">
                                <div class="min-w-0">
                                    <div class="mini-stat-label text-truncate">Total</div>
                                    <div class="mini-stat-val">{{ $totalCongregaciones }}</div>
                                </div>
                                <span class="mini-stat-ico ico-total"><i class="feather-home"></i></span>
                            </div>
                        </div>
                        <div class="col-6 col-sm-3">
                            <div class="mini-stat stat-active">
                                <div class="min-w-0">
                                    <div class="mini-stat-label text-truncate">Activas</div>
                                    <div class="mini-stat-val">{{ $activasCount }}</div>
                                </div>
                                <span class="mini-stat-ico ico-active"><i class="feather-check-circle"></i></span>
                            </div>
                        </div>
                        <div class="col-6 col-sm-3">
                            <div class="mini-stat stat-inactive">
                                <div class="min-w-0">
                                    <div class="mini-stat-label text-truncate">Inactivas</div>
                                    <div class="mini-stat-val">{{ $inactivasCount }}</div>
                                </div>
                                <span class="mini-stat-ico ico-inactive"><i class="feather-x-circle"></i></span>
                            </div>
                        </div>
                        <div class="col-6 col-sm-3">
                            <div class="mini-stat stat-new">
                                <div class="min-w-0">
                                    <div class="mini-stat-label text-truncate">Con pastor</div>
                                    <div class="mini-stat-val">{{ $conPastorCount }}</div>
                                </div>
                                <span class="mini-stat-ico ico-new"><i class="feather-user-check"></i></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Formulario de búsqueda + filtro rápido en página --}}
            <div class="filter-strip p-2 rounded-3 mb-2">
                <form action="{{ route('maestras.congregacion.index') }}" method="GET" class="row g-2 align-items-end">
                    <div class="col-12 col-sm-6 col-lg-4">
                        <label for="nombreCongregacion" class="form-label mini-label mb-1">Nombre de la congregación</label>
                        <div class="input-group input-group-sm">
                            <span class="input-group-text pastel-addon"><i class="feather-home"></i></span>
                            <input type="text"
                                   id="nombreCongregacion"
                                   name="nombre"
                                   class="form-control pastel-input"
                                   placeholder="Ej. MEDELLIN 4 ESQUINAS"
                                   value="{{ request('nombre') }}">
                        </div>
                    </div>

                    <div class="col-12 col-sm-6 col-lg-4">
                        <label for="pastorCongregacion" class="form-label mini-label mb-1">Pastor titular (nombre o cédula)</label>
                        <div class="input-group input-group-sm">
                            <span class="input-group-text pastel-addon"><i class="feather-user"></i></span>
                            <input type="text"
                                   id="pastorCongregacion"
                                   name="pastor"
                                   class="form-control pastel-input"
                                   placeholder="Ej. Carlos Pérez o 12345678"
                                   value="{{ request('pastor') }}">
                        </div>
                    </div>

                    <div class="col-12 col-sm-6 col-lg-3">
                        <label for="codigoCongregacion" class="form-label mini-label mb-1">Código congregación</label>
                        <div class="input-group input-group-sm">
                            <span class="input-group-text pastel-addon"><i class="feather-hash"></i></span>
                            <input type="text"
                                   id="codigoCongregacion"
                                   name="codigo"
                                   class="form-control pastel-input"
                                   placeholder="Ej. 4104"
                                   value="{{ request('codigo') }}">
                        </div>
                    </div>

                    <div class="col-12 col-sm-6 col-lg-1 d-grid">
                        <button class="g-pill g-pill-blue justify-content-center py-2" type="submit" title="Buscar">
                            <i class="feather-search"></i>
                        </button>
                    </div>
                </form>

                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-2 pt-2 border-top border-light">
                    <div class="d-flex flex-wrap align-items-center gap-2 small text-muted">
                        <span id="congregacionesCount">Mostrando {{ $congregaciones->count() }} de {{ $totalCongregaciones }}</span>
                        @if (request('nombre') || request('pastor') || request('codigo'))
                            <a href="{{ route('maestras.congregacion.index') }}" class="text-decoration-none pastel-link">
                                <i class="feather-x me-1"></i>Limpiar filtros
                            </a>
                        @endif
                    </div>

                    <div style="max-width: 220px; width: 100%;">
                        <input type="text"
                               id="quickFilterCongregaciones"
                               class="form-control form-control-sm pastel-input"
                               placeholder="Filtrar en esta página..."
                               autocomplete="off">
                    </div>
                </div>
            </div>

            {{-- Tabla compacta --}}
            <div class="table-responsive">
                <table class="table table-hover align-middle pastel-table excel-table w-100 mb-0" id="tablaCongregaciones">
                    <thead class="pastel-thead">
                        <tr>
                            <th>Código</th>
                            <th>Nombre del Templo</th>
                            <th>Estado</th>
                            <th>Clase</th>
                            <th>Distrito</th>
                            <th>Municipio</th>
                            <th>CC Pastor</th>
                            <th class="text-end">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($congregaciones as $congregacion)
                            @php
                                $isActive = (bool) $congregacion->estado;
                            @endphp
                            <tr class="excel-row" data-status="{{ $isActive ? 'activo' : 'inactivo' }}">
                                <td>
                                    <a href="{{ route('maestras.congregacion.show', $congregacion->codigo) }}"
                                       class="fw-bold text-decoration-none pastel-link small text-nowrap">
                                        {{ $congregacion->codigo }}
                                    </a>
                                </td>
                                <td>
                                    <span class="small fw-medium">{{ $congregacion->nombre }}</span>
                                </td>
                                <td>
                                    <span class="status-pill {{ $isActive ? 'status-active' : 'status-inactive' }}">
                                        {{ $isActive ? 'Activo' : 'Inactivo' }}
                                    </span>
                                </td>
                                <td>
                                    @if (! empty($congregacion->maeClaseCongregacion->nombre))
                                        <span class="pastel-pill pastel-pill-tipo">{{ $congregacion->maeClaseCongregacion->nombre }}</span>
                                    @else
                                        <span class="small text-muted">—</span>
                                    @endif
                                </td>
                                <td>
                                    @if (! empty($congregacion->maeDistritos->NOM_DIST))
                                        <span class="pastel-pill pastel-pill-distrito">{{ $congregacion->maeDistritos->NOM_DIST }}</span>
                                    @else
                                        <span class="small text-muted">—</span>
                                    @endif
                                </td>
                                <td>
                                    <span class="small">{{ $congregacion->municipio_nombre ?? '—' }}</span>
                                </td>
                                <td title="{{ $congregacion->MaeTerceros->nom_ter ?? 'Nombre no disponible' }}">
                                    <span class="small text-nowrap">{{ $congregacion->pastor ?? '—' }}</span>
                                </td>
                                <td class="text-end">
                                    <div class="dropdown">
                                        <button type="button"
                                                class="g-pill g-pill-neutral dropdown-toggle"
                                                data-bs-toggle="dropdown"
                                                data-bs-offset="0,8"
                                                aria-expanded="false">
                                            <i class="feather-more-horizontal"></i>
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 quick-dropdown">
                                            <li>
                                                <a class="dropdown-item small d-flex align-items-center btnVer"
                                                   href="{{ route('maestras.congregacion.show', $congregacion->codigo) }}">
                                                    <i class="feather-eye me-2 text-primary"></i><span>Ver</span>
                                                </a>
                                            </li>
                                            <li>
                                                <a class="dropdown-item small d-flex align-items-center btnEditar"
                                                   href="{{ route('maestras.congregacion.edit', $congregacion->codigo) }}">
                                                    <i class="feather-edit-3 me-2 text-warning"></i><span>Editar</span>
                                                </a>
                                            </li>
                                            <li><hr class="dropdown-divider"></li>
                                            <li>
                                                <form action="{{ route('maestras.congregacion.destroy', $congregacion->codigo) }}"
                                                      method="POST"
                                                      class="formEliminar">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="dropdown-item small d-flex align-items-center text-danger btnEliminar">
                                                        <i class="feather-trash-2 me-2"></i><span>Eliminar</span>
                                                    </button>
                                                </form>
                                            </li>
                                        </ul>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center py-3">
                                    <div class="empty-state">
                                        <i class="feather-home empty-icon"></i>
                                        <p class="text-muted small mt-2 mb-0">No se encontraron congregaciones con los criterios actuales.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Paginación --}}
            <div class="d-flex justify-content-center mt-3 pt-2 border-top border-light">
                {{ $congregaciones->appends(request()->except('page'))->links('components.maestras.congregaciones.pagination') }}
            </div>
        </div>
    </div>

    @push('styles')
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

            .pastel-pill {
                border-radius: 6px;
                padding: 1px 6px;
                font-size: 0.67rem;
                font-weight: 600;
                display: inline-block;
                white-space: nowrap;
            }

            .pastel-pill-tipo { background-color: var(--g-blue-bg); color: var(--g-blue-txt); border: 1px solid var(--g-blue-border); }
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

            .pastel-addon,
            .pastel-input {
                background-color: #ffffff !important;
                border-color: var(--g-border) !important;
                color: var(--g-ink) !important;
                font-size: 0.82rem;
            }

            .pastel-input:focus {
                border-color: #8ab4f8 !important;
                box-shadow: 0 0 0 0.14rem rgba(25, 103, 210, 0.14);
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

            .pastel-link { color: var(--g-blue-txt); font-weight: 600; }
            .pastel-link:hover { color: #174ea6; }

            .empty-state { padding: 1rem 0.5rem; }
            .empty-icon { font-size: 1.85rem; color: #9aa0a6; }
        </style>
    @endpush

    @push('scripts')
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css" />
        <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

        <script>
            (function () {
                if (!document.getElementById('force-pastel-contrast')) {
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
                        .g-pill.is-active {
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
                        .g-pill-neutral.is-active {
                            background-color: #f1f3f4 !important;
                            color: #202124 !important;
                            border: 1px solid #dadce0 !important;
                        }
                    `;
                    document.body.appendChild(styleEl);
                }
            })();

            document.addEventListener('DOMContentLoaded', function () {
                const quickInput = document.getElementById('quickFilterCongregaciones');
                const rows = document.querySelectorAll('#tablaCongregaciones tbody tr');
                const countLabel = document.getElementById('congregacionesCount');

                if (quickInput && rows.length) {
                    quickInput.addEventListener('input', function () {
                        const term = this.value.trim().toLowerCase();
                        let visible = 0;

                        rows.forEach(row => {
                            if (row.querySelector('td[colspan]')) return;
                            const match = !term || row.textContent.toLowerCase().includes(term);
                            row.style.display = match ? '' : 'none';
                            if (match) visible++;
                        });

                        if (countLabel) {
                            countLabel.textContent = term
                                ? `Coincidencias en página: ${visible}`
                                : `Mostrando {{ $congregaciones->count() }} de {{ $totalCongregaciones }}`;
                        }
                    });
                }

                document.querySelectorAll('.btnCrear').forEach(function (btn) {
                    btn.addEventListener('click', function (e) {
                        e.preventDefault();
                        const url = btn.getAttribute('href');

                        Swal.fire({
                            title: '¿Crear una nueva congregación?',
                            text: 'Serás redirigido al formulario para registrar una nueva congregación.',
                            icon: 'info',
                            showCancelButton: true,
                            confirmButtonColor: '#137333',
                            cancelButtonColor: '#5f6368',
                            confirmButtonText: 'Sí, crear',
                            cancelButtonText: 'Cancelar',
                            showClass: { popup: 'animate__animated animate__zoomIn' },
                            hideClass: { popup: 'animate__animated animate__zoomOut' }
                        }).then((result) => {
                            if (result.isConfirmed) {
                                window.location.href = url;
                            }
                        });
                    });
                });

                document.querySelectorAll('.btnVer').forEach(function (btn) {
                    btn.addEventListener('click', function (e) {
                        e.preventDefault();
                        const url = btn.getAttribute('href');

                        Swal.fire({
                            title: '¿Deseas ver esta congregación?',
                            text: 'Serás dirigido al detalle completo.',
                            icon: 'info',
                            showCancelButton: true,
                            confirmButtonColor: '#1967d2',
                            cancelButtonColor: '#5f6368',
                            confirmButtonText: 'Sí, ver',
                            cancelButtonText: 'Cancelar',
                            showClass: { popup: 'animate__animated animate__fadeInDown' },
                            hideClass: { popup: 'animate__animated animate__fadeOutUp' }
                        }).then((result) => {
                            if (result.isConfirmed) {
                                window.location.href = url;
                            }
                        });
                    });
                });

                document.querySelectorAll('.btnEditar').forEach(function (btn) {
                    btn.addEventListener('click', function (e) {
                        e.preventDefault();
                        const url = btn.getAttribute('href');

                        Swal.fire({
                            title: '¿Deseas editar esta congregación?',
                            text: 'Serás dirigido al formulario de edición.',
                            icon: 'question',
                            showCancelButton: true,
                            confirmButtonColor: '#1967d2',
                            cancelButtonColor: '#c5221f',
                            confirmButtonText: 'Sí, editar',
                            cancelButtonText: 'Cancelar',
                            showClass: { popup: 'animate__animated animate__fadeInUp' },
                            hideClass: { popup: 'animate__animated animate__fadeOutDown' }
                        }).then((result) => {
                            if (result.isConfirmed) {
                                window.location.href = url;
                            }
                        });
                    });
                });

                document.querySelectorAll('.formEliminar').forEach(function (form) {
                    form.addEventListener('submit', function (e) {
                        e.preventDefault();

                        Swal.fire({
                            title: '¿Estás seguro?',
                            text: 'Esta acción no se puede deshacer.',
                            icon: 'warning',
                            showCancelButton: true,
                            confirmButtonColor: '#c5221f',
                            cancelButtonColor: '#5f6368',
                            confirmButtonText: 'Sí, eliminar',
                            cancelButtonText: 'Cancelar',
                            showClass: { popup: 'animate__animated animate__shakeX' },
                            hideClass: { popup: 'animate__animated animate__fadeOut' }
                        }).then((result) => {
                            if (result.isConfirmed) {
                                form.submit();
                            }
                        });
                    });
                });
            });
        </script>
    @endpush
</x-base-layout>
