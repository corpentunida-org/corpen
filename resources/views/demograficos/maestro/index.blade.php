<x-base-layout>
    @section('titlepage', 'Directorio Maestro Geográfico')

    @php
        $paisesCollection = $paises ?? collect();
        $totalPaisesCount = method_exists($paisesCollection, 'total') ? $paisesCollection->total() : $paisesCollection->count();
        $totalRegionesCount = $paisesCollection->sum(function ($item) {
            return (int) ($item->regiones_count ?? 0);
        });
        $conRegionesCount = $paisesCollection->filter(function ($item) {
            return (int) ($item->regiones_count ?? 0) > 0;
        })->count();
        $sinRegionesCount = $paisesCollection->filter(function ($item) {
            return (int) ($item->regiones_count ?? 0) === 0;
        })->count();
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
                    <button type="button" class="g-pill g-pill-neutral" onclick="window.print()">
                        <i class="feather-printer me-1"></i><span>Imprimir</span>
                    </button>
                    <a href="{{ route('demograficos.maestro.create') }}" class="g-pill g-pill-green">
                        <i class="feather-plus me-1"></i><span>Nuevo Registro</span>
                    </a>
                </div>
            </div>

            {{-- Encabezado + Métricas compactas --}}
            <div class="row g-2 align-items-center pb-2 mb-2 border-bottom border-light">
                <div class="col-12 col-xl-4">
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                        <span class="pastel-pill pastel-pill-tipo">Módulo de Demografía</span>
                    </div>
                    <h5 class="fw-bold mb-0">Directorio Maestro Geográfico</h5>
                    <small class="text-muted">Gestión manual de registros demográficos (Países, Regiones, Ciudades)</small>
                </div>

                <div class="col-12 col-xl-8">
                    <div class="row g-2">
                        <div class="col-6 col-sm-3">
                            <div class="mini-stat stat-total">
                                <div class="min-w-0">
                                    <div class="mini-stat-label text-truncate">Países</div>
                                    <div class="mini-stat-val">{{ $totalPaisesCount }}</div>
                                </div>
                                <span class="mini-stat-ico ico-total"><i class="feather-globe"></i></span>
                            </div>
                        </div>
                        <div class="col-6 col-sm-3">
                            <div class="mini-stat stat-active">
                                <div class="min-w-0">
                                    <div class="mini-stat-label text-truncate">Regiones</div>
                                    <div class="mini-stat-val">{{ $totalRegionesCount }}</div>
                                </div>
                                <span class="mini-stat-ico ico-active"><i class="feather-map"></i></span>
                            </div>
                        </div>
                        <div class="col-6 col-sm-3">
                            <div class="mini-stat stat-inactive">
                                <div class="min-w-0">
                                    <div class="mini-stat-label text-truncate">Con regiones</div>
                                    <div class="mini-stat-val">{{ $conRegionesCount }}</div>
                                </div>
                                <span class="mini-stat-ico ico-inactive"><i class="feather-check-circle"></i></span>
                            </div>
                        </div>
                        <div class="col-6 col-sm-3">
                            <div class="mini-stat stat-new">
                                <div class="min-w-0">
                                    <div class="mini-stat-label text-truncate">Sin regiones</div>
                                    <div class="mini-stat-val">{{ $sinRegionesCount }}</div>
                                </div>
                                <span class="mini-stat-ico ico-new"><i class="feather-minus-circle"></i></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Barra de búsqueda en tiempo real --}}
            <div class="filter-strip p-2 rounded-3 mb-2">
                <div class="d-flex flex-column flex-sm-row justify-content-between align-items-stretch align-items-sm-center gap-2">
                    <div class="flex-grow-1" style="max-width: 460px;">
                        <label for="searchMaestroGeo" class="form-label mini-label mb-1">
                            Buscar <span class="pastel-pill pastel-pill-congregacion ms-1">Tiempo real</span>
                        </label>
                        <div class="input-group input-group-sm">
                            <span class="input-group-text pastel-addon"><i class="feather-search"></i></span>
                            <input type="text"
                                   id="searchMaestroGeo"
                                   class="form-control pastel-input"
                                   placeholder="Buscar por Código ISO o Nombre del país..."
                                   autocomplete="off">
                        </div>
                    </div>

                    <small class="text-muted text-sm-end" id="maestroGeoCount">
                        Mostrando {{ $paisesCollection->count() }} de {{ $totalPaisesCount }}
                    </small>
                </div>
            </div>

            {{-- Tabla compacta --}}
            <div class="table-responsive">
                <table class="table table-hover align-middle pastel-table excel-table w-100 mb-0" id="tablaMaestroGeo">
                    <thead class="pastel-thead">
                        <tr>
                            <th style="width: 16%;">Código ISO</th>
                            <th style="width: 44%;">Nombre del País</th>
                            <th style="width: 28%;">Estadísticas</th>
                            <th class="text-end" style="width: 12%;">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($paisesCollection as $pais)
                            <tr class="excel-row">
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="avatar-xs-excel pastel-avatar-primary rounded-circle d-flex align-items-center justify-content-center flex-shrink-0">
                                            <i class="feather-globe"></i>
                                        </div>
                                        <span class="small fw-bold text-nowrap">{{ $pais->codigo_iso }}</span>
                                    </div>
                                </td>
                                <td>
                                    <span class="small fw-semibold">{{ $pais->nombre }}</span>
                                </td>
                                <td>
                                    <a href="{{ route('demograficos.maestro.show', $pais->codigo_iso) }}"
                                       class="pastel-pill pastel-pill-tipo text-decoration-none"
                                       title="Ver listado de regiones">
                                        {{ $pais->regiones_count ?? 0 }} Regiones
                                        <i class="feather-arrow-up-right ms-1"></i>
                                    </a>
                                </td>
                                <td class="text-end">
                                    <div class="dropdown">
                                        <button type="button"
                                                class="g-pill g-pill-neutral dropdown-toggle"
                                                data-bs-toggle="dropdown"
                                                aria-expanded="false">
                                            <i class="feather-more-horizontal"></i>
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 quick-dropdown">
                                            <li>
                                                <a class="dropdown-item small d-flex align-items-center"
                                                   href="{{ route('demograficos.maestro.show', $pais->codigo_iso) }}">
                                                    <i class="feather-eye me-2 text-primary"></i><span>Ver Detalles</span>
                                                </a>
                                            </li>
                                            <li>
                                                <a class="dropdown-item small d-flex align-items-center"
                                                   href="{{ route('demograficos.maestro.edit', $pais->codigo_iso) }}">
                                                    <i class="feather-edit-3 me-2 text-warning"></i><span>Editar</span>
                                                </a>
                                            </li>
                                            <li><hr class="dropdown-divider"></li>
                                            <li>
                                                <form action="{{ route('demograficos.maestro.destroy', $pais->codigo_iso) }}"
                                                      method="POST"
                                                      onsubmit="return confirm('¿Estás seguro de eliminar este registro?');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="dropdown-item small d-flex align-items-center text-danger">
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
                                <td colspan="4" class="text-center py-4">
                                    <div class="empty-state">
                                        <i class="feather-globe empty-icon"></i>
                                        <p class="text-muted small mt-2 mb-0">No hay países registrados en el sistema.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Paginación --}}
            @if (method_exists($paisesCollection, 'hasPages') && $paisesCollection->hasPages())
                <div class="d-flex justify-content-end mt-3 pt-2 border-top border-light">
                    {{ $paisesCollection->links() }}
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

            .avatar-xs-excel {
                width: 22px;
                height: 22px;
                font-size: 0.72rem;
                font-weight: 700;
            }

            .pastel-avatar-primary {
                background-color: var(--g-blue-bg);
                color: var(--g-blue-txt) !important;
            }

            .pastel-pill {
                border-radius: 6px;
                padding: 2px 7px;
                font-size: 0.68rem;
                font-weight: 600;
                display: inline-flex;
                align-items: center;
                white-space: nowrap;
            }

            .pastel-pill-tipo { background-color: var(--g-blue-bg); color: var(--g-blue-txt); border: 1px solid var(--g-blue-border); }
            .pastel-pill-congregacion { background-color: var(--g-green-bg); color: var(--g-green-txt); border: 1px solid var(--g-green-border); }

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
                const searchInput = document.getElementById('searchMaestroGeo');
                const rows = document.querySelectorAll('#tablaMaestroGeo tbody tr');
                const countLabel = document.getElementById('maestroGeoCount');

                if (searchInput && rows.length) {
                    searchInput.addEventListener('input', function () {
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
                                : `Mostrando {{ $paisesCollection->count() }} de {{ $totalPaisesCount }}`;
                        }
                    });
                }
            });
        </script>
    @endpush
</x-base-layout>
