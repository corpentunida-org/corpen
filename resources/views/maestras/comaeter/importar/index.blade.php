<x-base-layout>
    @section('titlepage', 'Actualizar Terceros (CoMae_ter)')
    <x-success />

    @php
        $totalImportaciones = method_exists($importaciones, 'total') ? $importaciones->total() : $importaciones->count();
        $totalNuevos = $importaciones->sum(function ($item) {
            return $item->resumen['insertados'] ?? 0;
        });
        $totalEnriquecidos = $importaciones->sum(function ($item) {
            return $item->resumen['enriquecidos'] ?? 0;
        });
        $totalExistian = $importaciones->sum(function ($item) {
            return $item->resumen['ya_existian'] ?? 0;
        });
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
                    <a href="{{ route('maestras.comaeter.importar.plantilla') }}" data-no-loading class="g-pill g-pill-neutral">
                        <i class="feather-download me-1"></i><span>Descargar copia completa</span>
                    </a>
                </div>
            </div>

            {{-- Encabezado + Métricas compactas --}}
            <div class="row g-2 align-items-center pb-2 mb-2 border-bottom border-light">
                <div class="col-12 col-xl-4">
                    <h5 class="fw-bold mb-0">Subir export CoMae_ter (Excel)</h5>
                    <small class="text-muted">Actualización y enriquecimiento de terceros desde volcado externo</small>
                </div>

                <div class="col-12 col-xl-8">
                    <div class="row g-2">
                        <div class="col-6 col-sm-3">
                            <div class="mini-stat stat-total">
                                <div class="min-w-0">
                                    <div class="mini-stat-label text-truncate">Importaciones</div>
                                    <div class="mini-stat-val">{{ $totalImportaciones }}</div>
                                </div>
                                <span class="mini-stat-ico ico-total"><i class="feather-layers"></i></span>
                            </div>
                        </div>
                        <div class="col-6 col-sm-3">
                            <div class="mini-stat stat-active">
                                <div class="min-w-0">
                                    <div class="mini-stat-label text-truncate">Nuevos</div>
                                    <div class="mini-stat-val">{{ $totalNuevos }}</div>
                                </div>
                                <span class="mini-stat-ico ico-active"><i class="feather-user-plus"></i></span>
                            </div>
                        </div>
                        <div class="col-6 col-sm-3">
                            <div class="mini-stat stat-inactive">
                                <div class="min-w-0">
                                    <div class="mini-stat-label text-truncate">Enriquecidos</div>
                                    <div class="mini-stat-val">{{ $totalEnriquecidos }}</div>
                                </div>
                                <span class="mini-stat-ico ico-inactive"><i class="feather-edit-3"></i></span>
                            </div>
                        </div>
                        <div class="col-6 col-sm-3">
                            <div class="mini-stat stat-new">
                                <div class="min-w-0">
                                    <div class="mini-stat-label text-truncate">Ya existían</div>
                                    <div class="mini-stat-val">{{ $totalExistian }}</div>
                                </div>
                                <span class="mini-stat-ico ico-new"><i class="feather-check-circle"></i></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Instrucciones y formulario de carga --}}
            <div class="filter-strip p-2 p-md-3 rounded-3 mb-2">
                <h5 class="fw-bold mb-1">ACTUALIZAR TERCEROS (CoMae_ter)</h5>
                <p class="text-muted small mb-2">
                    Carga el export general de CoMae_ter. Se buscará cada tercero por la columna
                    <code>cod_ter</code>: los que no existan se crearán; para los que ya existen, solo se
                    completarán los campos vacíos con los datos del Excel. No se sobrescriben datos existentes
                    ni se modifican <code>congrega</code> o <code>cod_dist</code>. Antes de aplicar los cambios,
                    podrás revisar el análisis completo.
                </p>

                <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                    <span class="text-muted small">Esta es la plantilla de encabezados para esta carga:</span>
                    <a href="{{ route('maestras.comaeter.importar.plantilla-importacion') }}"
                       data-no-loading
                       class="g-pill g-pill-neutral">
                        <i class="feather-download me-1"></i><span>Descargar plantilla CoMae_ter</span>
                    </a>
                </div>

                <form action="{{ route('maestras.comaeter.importar.analizar') }}" method="POST" enctype="multipart/form-data" class="row g-2 align-items-end">
                    @csrf
                    <div class="col-12 col-md-8">
                        <label for="archivoCoMae" class="form-label mini-label mb-1">Archivo Excel (.xlsx/.xls)</label>
                        <div class="input-group input-group-sm">
                            <span class="input-group-text pastel-addon"><i class="feather-file-text"></i></span>
                            <input type="file"
                                   id="archivoCoMae"
                                   name="archivo"
                                   class="form-control pastel-input @error('archivo') is-invalid @enderror"
                                   accept=".xlsx,.xls"
                                   required>
                        </div>
                        @error('archivo')
                            <div class="invalid-feedback d-block small">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12 col-md-4">
                        <button type="submit" class="g-pill g-pill-blue w-100 justify-content-center py-2">
                            <i class="feather-upload me-2"></i><span>Analizar</span>
                        </button>
                    </div>
                </form>
            </div>

            <div class="filter-strip p-2 p-md-3 rounded-3 mb-3">
                <h5 class="fw-bold mb-1">ACTUALIZAR ESTADOS</h5>
                <p class="text-muted small mb-2">
                    Carga un Excel con las columnas <strong>Cédula</strong> y <strong>Estado</strong>.
                    Se buscará cada cédula en <code>MaeTerceros.cod_ter</code> y solo se actualizará
                    <code>cod_est</code>: Activo = <strong>5</strong>, Inactivo = <strong>1</strong>.
                    Las cédulas sin coincidencia no modifican ningún registro.
                </p>

                <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                    <span class="text-muted small">Esta es la plantilla que debes completar antes de cargar:</span>
                    <a href="{{ route('maestras.comaeter.importar.plantilla-estados') }}"
                       data-no-loading
                       class="g-pill g-pill-neutral">
                        <i class="feather-download me-1"></i><span>Descargar plantilla de estados</span>
                    </a>
                </div>

                @if ($errors->has('archivo_estados'))
                    <div class="alert alert-danger py-2 small" role="alert">
                        {{ $errors->first('archivo_estados') }}
                    </div>
                @endif

                <form action="{{ route('maestras.comaeter.importar.analizar-estados') }}"
                      method="POST"
                      enctype="multipart/form-data"
                      class="row g-2 align-items-end">
                    @csrf
                    <div class="col-12 col-md-8">
                        <label for="archivoEstados" class="form-label mini-label mb-1">Archivo Excel (.xlsx/.xls)</label>
                        <div class="input-group input-group-sm">
                            <span class="input-group-text pastel-addon"><i class="feather-file-text"></i></span>
                            <input type="file"
                                   id="archivoEstados"
                                   name="archivo_estados"
                                   class="form-control pastel-input @error('archivo_estados') is-invalid @enderror"
                                   accept=".xlsx,.xls"
                                   required>
                        </div>
                    </div>
                    <div class="col-12 col-md-4">
                        <button type="submit" class="g-pill g-pill-blue w-100 justify-content-center py-2">
                            <i class="feather-search me-2"></i><span>Analizar cambios</span>
                        </button>
                    </div>
                </form>
            </div>

            {{-- Historial de importaciones --}}
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pt-2 pb-2">
                <div class="d-flex align-items-center gap-2">
                    <span class="fw-semibold small">Historial de importaciones</span>
                    <span class="pastel-pill pastel-pill-tipo">{{ $totalImportaciones }} registros</span>
                </div>
                <div class="d-flex align-items-center gap-1" style="max-width: 240px; width: 100%;">
                    <input type="text"
                           id="filterHistorial"
                           class="form-control form-control-sm pastel-input"
                           placeholder="Filtrar historial..."
                           autocomplete="off">
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle pastel-table excel-table w-100 mb-0" id="tablaHistorialCoMae">
                    <thead class="pastel-thead">
                        <tr>
                            <th>Fecha</th>
                            <th>Usuario</th>
                            <th>Archivo</th>
                            <th>Nuevos</th>
                            <th>Enriquecidos</th>
                            <th>Ya existían</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($importaciones as $imp)
                            <tr class="excel-row">
                                <td><span class="small text-nowrap">{{ optional($imp->created_at)->format('d/m/Y H:i') }}</span></td>
                                <td><span class="small">{{ $imp->user->name ?? '—' }}</span></td>
                                <td><span class="small fw-medium text-break">{{ $imp->archivo_nombre }}</span></td>
                                <td><span class="pastel-pill pastel-pill-congregacion">{{ $imp->resumen['insertados'] ?? 0 }}</span></td>
                                <td><span class="pastel-pill pastel-pill-distrito">{{ $imp->resumen['enriquecidos'] ?? 0 }}</span></td>
                                <td><span class="pastel-pill pastel-pill-tipo">{{ $imp->resumen['ya_existian'] ?? 0 }}</span></td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-3">
                                    <div class="empty-state">
                                        <i class="feather-inbox empty-icon"></i>
                                        <p class="text-muted small mt-2 mb-0">Todavía no se ha corrido ninguna importación.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($importaciones->hasPages())
                <div class="d-flex flex-column flex-sm-row justify-content-between align-items-center gap-2 mt-2 pt-2 border-top border-light">
                    <div class="text-muted small">
                        Mostrando {{ $importaciones->firstItem() }} a {{ $importaciones->lastItem() }} de {{ $importaciones->total() }}
                    </div>
                    <div class="overflow-auto max-w-100">
                        {{ $importaciones->links() }}
                    </div>
                </div>
            @endif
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
                const filterInput = document.getElementById('filterHistorial');
                const tableBody = document.querySelector('#tablaHistorialCoMae tbody');

                if (filterInput && tableBody) {
                    filterInput.addEventListener('input', function () {
                        const term = this.value.trim().toLowerCase();
                        tableBody.querySelectorAll('tr').forEach(row => {
                            if (row.querySelector('td[colspan]')) return;
                            const match = !term || row.textContent.toLowerCase().includes(term);
                            row.style.display = match ? '' : 'none';
                        });
                    });
                }
            });
        </script>
    @endpush
</x-base-layout>
