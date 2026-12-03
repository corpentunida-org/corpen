<x-base-layout>
    @section('titlepage', 'Revisar Importación')

    @php
        $nuevosList = $analisis['nuevos'] ?? [];
        $actualizacionesList = $analisis['actualizaciones'] ?? [];
        $excepcionesList = $analisis['excepciones'] ?? [];
        $duplicadosList = $analisis['duplicados'] ?? [];
        $pastorCambiaCount = $analisis['pastor_cambia_count'] ?? 0;
        $distritoCambiaCount = $analisis['distrito_cambia_count'] ?? 0;
        $totalFilas = $analisis['total_filas'] ?? 0;

        $defaultTab = count($excepcionesList) > 0
            ? 'excepciones'
            : ($pastorCambiaCount > 0 ? 'pastores' : 'nuevas');
    @endphp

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
                    <a href="{{ route('maestras.congregacion.importar.index') }}" class="g-pill g-pill-neutral">
                        <i class="feather-arrow-left me-1"></i><span>Volver</span>
                    </a>
                </div>
            </div>

            {{-- Encabezado + Métricas compactas --}}
            <div class="row g-2 align-items-center pb-2 mb-2 border-bottom border-light">
                <div class="col-12 col-xl-4">
                    <h5 class="fw-bold mb-0">Revisar Importación</h5>
                    <small class="text-muted text-break">{{ $archivoNombre }} · {{ $totalFilas }} filas leídas</small>
                </div>

                <div class="col-12 col-xl-8">
                    <div class="row g-2">
                        <div class="col-6 col-sm-3">
                            <div class="mini-stat stat-active">
                                <div class="min-w-0">
                                    <div class="mini-stat-label text-truncate">Nuevas</div>
                                    <div class="mini-stat-val">{{ count($nuevosList) }}</div>
                                </div>
                                <span class="mini-stat-ico ico-active"><i class="feather-plus-circle"></i></span>
                            </div>
                        </div>
                        <div class="col-6 col-sm-3">
                            <div class="mini-stat stat-total">
                                <div class="min-w-0">
                                    <div class="mini-stat-label text-truncate">Cambio pastor</div>
                                    <div class="mini-stat-val">{{ $pastorCambiaCount }}</div>
                                </div>
                                <span class="mini-stat-ico ico-total"><i class="feather-user-check"></i></span>
                            </div>
                        </div>
                        <div class="col-6 col-sm-3">
                            <div class="mini-stat stat-inactive">
                                <div class="min-w-0">
                                    <div class="mini-stat-label text-truncate">Cambio distrito</div>
                                    <div class="mini-stat-val">{{ $distritoCambiaCount }}</div>
                                </div>
                                <span class="mini-stat-ico ico-inactive"><i class="feather-map-pin"></i></span>
                            </div>
                        </div>
                        <div class="col-6 col-sm-3">
                            <div class="mini-stat stat-new {{ count($excepcionesList) > 0 ? 'border border-danger' : '' }}">
                                <div class="min-w-0">
                                    <div class="mini-stat-label text-truncate">Excepciones</div>
                                    <div class="mini-stat-val">{{ count($excepcionesList) }}</div>
                                </div>
                                <span class="mini-stat-ico ico-new"><i class="feather-alert-triangle"></i></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Aviso previo y duplicados --}}
            <div class="filter-strip p-2 rounded-3 mb-2">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 small">
                    <div>
                        <span class="pastel-pill pastel-pill-tipo me-1">Vista previa</span>
                        Todavía no se ha guardado nada. Revisa el reporte y confirma abajo.
                    </div>
                    <span class="text-muted">{{ $totalFilas }} filas analizadas</span>
                </div>

                @if (count($duplicadosList) > 0)
                    <div class="mt-2 pt-2 border-top border-light small">
                        <span class="pastel-pill pastel-pill-distrito me-1">
                            {{ count($duplicadosList) }} duplicado(s)
                        </span>
                        <span class="text-muted">
                            Solo se toma la primera aparición de cada código en el Excel:
                            <strong class="text-dark">{{ implode(', ', array_slice($duplicadosList, 0, 20)) }}</strong>
                        </span>
                    </div>
                @endif
            </div>

            {{-- Pestañas de detalle --}}
            <ul class="nav nav-tabs mb-2 pastel-tabs flex-nowrap overflow-auto" id="revisionCongregacionesTabs" role="tablist">
                @if (count($excepcionesList) > 0)
                    <li class="nav-item flex-shrink-0" role="presentation">
                        <button class="nav-link {{ $defaultTab === 'excepciones' ? 'active' : '' }}"
                                id="tab-excepciones-tab"
                                data-bs-toggle="tab"
                                data-bs-target="#tab-excepciones"
                                type="button"
                                role="tab"
                                aria-controls="tab-excepciones"
                                aria-selected="{{ $defaultTab === 'excepciones' ? 'true' : 'false' }}">
                            <i class="feather-alert-triangle me-1"></i><span>EXCEPCIONES</span>
                            <span class="badge pastel-badge-globito ms-1" style="background-color: #fce8e6 !important; color: #c5221f !important;">
                                {{ count($excepcionesList) }}
                            </span>
                        </button>
                    </li>
                @endif

                @if ($pastorCambiaCount > 0)
                    <li class="nav-item flex-shrink-0" role="presentation">
                        <button class="nav-link {{ $defaultTab === 'pastores' ? 'active' : '' }}"
                                id="tab-pastores-tab"
                                data-bs-toggle="tab"
                                data-bs-target="#tab-pastores"
                                type="button"
                                role="tab"
                                aria-controls="tab-pastores"
                                aria-selected="{{ $defaultTab === 'pastores' ? 'true' : 'false' }}">
                            <i class="feather-user-check me-1"></i><span>CAMBIOS DE PASTOR</span>
                            <span class="badge pastel-badge-globito ms-1" style="background-color: #e8f0fe !important; color: #1967d2 !important;">
                                {{ $pastorCambiaCount }}
                            </span>
                        </button>
                    </li>
                @endif

                <li class="nav-item flex-shrink-0" role="presentation">
                    <button class="nav-link {{ $defaultTab === 'nuevas' ? 'active' : '' }}"
                            id="tab-nuevas-tab"
                            data-bs-toggle="tab"
                            data-bs-target="#tab-nuevas"
                            type="button"
                            role="tab"
                            aria-controls="tab-nuevas"
                            aria-selected="{{ $defaultTab === 'nuevas' ? 'true' : 'false' }}">
                        <i class="feather-plus-circle me-1"></i><span>CONGREGACIONES NUEVAS</span>
                        <span class="badge pastel-badge-globito ms-1" style="background-color: #e6f4ea !important; color: #137333 !important;">
                            {{ count($nuevosList) }}
                        </span>
                    </button>
                </li>
            </ul>

            <div class="tab-content" id="revisionCongregacionesTabsContent">
                {{-- Excepciones --}}
                @if (count($excepcionesList) > 0)
                    <div class="tab-pane fade {{ $defaultTab === 'excepciones' ? 'show active' : '' }}"
                         id="tab-excepciones"
                         role="tabpanel"
                         aria-labelledby="tab-excepciones-tab">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <small class="text-danger fw-medium">Estas filas NO se van a aplicar</small>
                            <span class="status-pill status-inactive">{{ count($excepcionesList) }} registros</span>
                        </div>

                        <div class="table-responsive" style="max-height: 320px; overflow-y: auto;">
                            <table class="table table-hover align-middle pastel-table excel-table w-100 mb-0">
                                <thead class="pastel-thead">
                                    <tr>
                                        <th>Código</th>
                                        <th>Nombre</th>
                                        <th>Motivo</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($excepcionesList as $exc)
                                        <tr class="excel-row">
                                            <td><span class="small fw-semibold text-nowrap">{{ $exc['codigo'] }}</span></td>
                                            <td><span class="small">{{ $exc['nombre'] }}</span></td>
                                            <td><span class="small text-danger">{{ implode('; ', $exc['motivos'] ?? []) }}</span></td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endif

                {{-- Cambios de pastor --}}
                @if ($pastorCambiaCount > 0)
                    <div class="tab-pane fade {{ $defaultTab === 'pastores' ? 'show active' : '' }}"
                         id="tab-pastores"
                         role="tabpanel"
                         aria-labelledby="tab-pastores-tab">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <small class="text-muted">Congregaciones donde cambia el pastor asignado</small>
                            <span class="pastel-pill pastel-pill-tipo">{{ $pastorCambiaCount }} cambios</span>
                        </div>

                        <div class="table-responsive" style="max-height: 320px; overflow-y: auto;">
                            <table class="table table-hover align-middle pastel-table excel-table w-100 mb-0">
                                <thead class="pastel-thead">
                                    <tr>
                                        <th>Código</th>
                                        <th>Congregación</th>
                                        <th>Pastor anterior</th>
                                        <th>Pastor nuevo</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($actualizacionesList as $a)
                                        @continue(!($a['pastor_cambia'] ?? false))
                                        <tr class="excel-row">
                                            <td><span class="small fw-semibold text-nowrap">{{ $a['codigo'] }}</span></td>
                                            <td><span class="small">{{ $a['nombre'] }}</span></td>
                                            <td><span class="small text-muted">{{ !empty($a['pastor_anterior_texto']) ? $a['pastor_anterior_texto'] : '—' }}</span></td>
                                            <td><span class="small fw-semibold">{{ !empty($a['pastor_nuevo_texto']) ? $a['pastor_nuevo_texto'] : '(queda vacío)' }}</span></td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endif

                {{-- Congregaciones nuevas --}}
                <div class="tab-pane fade {{ $defaultTab === 'nuevas' ? 'show active' : '' }}"
                     id="tab-nuevas"
                     role="tabpanel"
                     aria-labelledby="tab-nuevas-tab">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <small class="text-muted">Primeras 30 congregaciones nuevas a insertar</small>
                        <span class="pastel-pill pastel-pill-congregacion">Mostrando {{ min(count($nuevosList), 30) }} de {{ count($nuevosList) }}</span>
                    </div>

                    <div class="table-responsive" style="max-height: 320px; overflow-y: auto;">
                        <table class="table table-hover align-middle pastel-table excel-table w-100 mb-0">
                            <thead class="pastel-thead">
                                <tr>
                                    <th>Código</th>
                                    <th>Nombre</th>
                                    <th>Distrito</th>
                                    <th>Pastor</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse (array_slice($nuevosList, 0, 30) as $n)
                                    <tr class="excel-row">
                                        <td><span class="small fw-semibold text-nowrap">{{ $n['codigo'] }}</span></td>
                                        <td><span class="small">{{ $n['nombre'] }}</span></td>
                                        <td><span class="pastel-pill pastel-pill-distrito">{{ $n['datos']['distrito'] ?? '—' }}</span></td>
                                        <td><span class="small">{{ !empty($n['pastor_nuevo_texto']) ? $n['pastor_nuevo_texto'] : '—' }}</span></td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="text-center py-3">
                                            <div class="empty-state">
                                                <i class="feather-home empty-icon"></i>
                                                <p class="text-muted small mt-2 mb-0">No hay congregaciones nuevas en este archivo.</p>
                                            </div>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            {{-- Acciones de confirmación --}}
            <div class="d-flex flex-wrap justify-content-end align-items-center gap-2 mt-3 pt-2 border-top border-light">
                <a href="{{ route('maestras.congregacion.importar.index') }}" class="g-pill g-pill-neutral">
                    <i class="feather-x me-1"></i><span>Cancelar</span>
                </a>

                <form action="{{ route('maestras.congregacion.importar.confirmar') }}"
                      method="POST"
                      id="formConfirmarCongregaciones"
                      class="d-inline"
                      data-nuevos="{{ count($nuevosList) }}"
                      data-actualizaciones="{{ count($actualizacionesList) }}">
                    @csrf
                    <input type="hidden" name="token" value="{{ $token }}">
                    <input type="hidden" name="archivo_nombre" value="{{ $archivoNombre }}">
                    <button type="submit" class="g-pill g-pill-green">
                        <i class="feather-check me-1"></i><span>Confirmar e importar</span>
                    </button>
                </form>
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
                padding: 6px 8px;
                vertical-align: middle;
                border-bottom: 1px solid rgba(218, 220, 224, 0.55);
            }

            .excel-row:hover { background-color: #f8fafe; }

            .empty-state { padding: 1rem 0.5rem; }
            .empty-icon { font-size: 1.85rem; color: #9aa0a6; }
        </style>
    @endpush

    @push('scripts')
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
                const formConfirmar = document.getElementById('formConfirmarCongregaciones');
                if (formConfirmar) {
                    formConfirmar.addEventListener('submit', function (e) {
                        e.preventDefault();
                        const nuevas = this.getAttribute('data-nuevos') || 0;
                        const actualizaciones = this.getAttribute('data-actualizaciones') || 0;

                        if (typeof Swal !== 'undefined') {
                            Swal.fire({
                                title: '¿Confirmar importación?',
                                text: `Esto va a insertar ${nuevas} congregaciones nuevas y actualizar hasta ${actualizaciones} existentes.`,
                                icon: 'question',
                                showCancelButton: true,
                                confirmButtonColor: '#137333',
                                cancelButtonColor: '#5f6368',
                                confirmButtonText: 'Sí, importar',
                                cancelButtonText: 'Cancelar',
                                background: '#ffffff'
                            }).then((result) => {
                                if (result.isConfirmed) {
                                    formConfirmar.submit();
                                }
                            });
                        } else if (confirm(`Esto va a insertar ${nuevas} congregaciones nuevas y actualizar hasta ${actualizaciones} existentes. ¿Confirmas?`)) {
                            formConfirmar.submit();
                        }
                    });
                }
            });
        </script>
    @endpush
</x-base-layout>
