<x-base-layout>
    @section('titlepage', 'Sincronización Masiva Geográfica')

    @php
        $tieneArchivoEnCola = session()->has('excel_demografia_path');
    @endphp

    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show d-flex align-items-center glassmorphism-alert py-2 px-3 mb-2" role="alert">
            <i class="feather-check-circle me-2 flex-shrink-0"></i>
            <div class="flex-grow-1 small text-break">{{ session('success') }}</div>
            <button type="button" class="btn-close btn-sm" data-bs-dismiss="alert" aria-label="Cerrar"></button>
        </div>
    @endif

    @if (session('warning'))
        <div class="alert alert-warning alert-dismissible fade show d-flex align-items-center glassmorphism-alert py-2 px-3 mb-2" role="alert">
            <i class="feather-alert-triangle me-2 flex-shrink-0"></i>
            <div class="flex-grow-1 small text-break">{{ session('warning') }}</div>
            <button type="button" class="btn-close btn-sm" data-bs-dismiss="alert" aria-label="Cerrar"></button>
        </div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show glassmorphism-alert py-2 px-3 mb-2" role="alert">
            <div class="d-flex align-items-center mb-1 small fw-semibold">
                <i class="feather-x-circle me-2 flex-shrink-0"></i>
                <span>Se encontraron errores:</span>
            </div>
            <ul class="mb-0 ps-4 small">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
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
                    <a href="{{ route('demograficos.dashboard') }}" class="g-pill g-pill-neutral">
                        <i class="feather-bar-chart-2 me-1"></i><span>Ver Tablero</span>
                    </a>
                    <a href="{{ route('demograficos.maestro.index') }}" class="g-pill g-pill-blue">
                        <i class="feather-list me-1"></i><span>Ver Maestro Manual</span>
                    </a>
                </div>
            </div>

            {{-- Encabezado + Pasos compactos --}}
            <div class="row g-2 align-items-center pb-2 mb-2 border-bottom border-light">
                <div class="col-12 col-xl-5">
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                        <span class="pastel-pill pastel-pill-tipo">Módulo de Demografía</span>
                        <span class="pastel-pill pastel-pill-congregacion">5 Hojas .xlsx</span>
                    </div>
                    <h5 class="fw-bold mb-0">Sincronización Masiva Geográfica</h5>
                    <small class="text-muted">Exportación e importación transaccional de Países, Regiones, Subregiones, Ciudades y Direcciones</small>
                </div>

                <div class="col-12 col-xl-7">
                    <div class="row g-2">
                        <div class="col-12 col-sm-6">
                            <div class="mini-stat stat-total h-100">
                                <div class="min-w-0">
                                    <div class="mini-stat-label text-truncate">Paso 1: Obtener Plantilla</div>
                                    <div class="small text-muted text-truncate">Descarga la estructura actual (.xlsx)</div>
                                </div>
                                <span class="mini-stat-ico ico-total"><i class="feather-download"></i></span>
                            </div>
                        </div>
                        <div class="col-12 col-sm-6">
                            <div class="mini-stat stat-active h-100">
                                <div class="min-w-0">
                                    <div class="mini-stat-label text-truncate">Paso 2: Actualizar Base</div>
                                    <div class="small text-muted text-truncate">
                                        {{ $tieneArchivoEnCola ? 'Archivo listo para confirmar' : 'Sube el Excel modificado para validar' }}
                                    </div>
                                </div>
                                <span class="mini-stat-ico ico-active"><i class="feather-upload"></i></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Paneles de Descarga y Carga/Confirmación --}}
            <div class="row g-2">
                {{-- Descargar Base Actual --}}
                <div class="col-12 col-lg-5">
                    <div class="pastel-card h-100 p-3 d-flex flex-column justify-content-between">
                        <div>
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="pastel-pill pastel-pill-congregacion">Paso 1 · Exportar</span>
                                <i class="feather-file-text text-success fs-5"></i>
                            </div>
                            <h6 class="fw-bold mb-1">Descargar Base Actual</h6>
                            <p class="text-muted small mb-3">
                                Obtén un archivo con 5 pestañas: Países, Regiones, Subregiones, Ciudades y Direcciones.
                                Modifica este documento respetando los nombres de las columnas para evitar errores de sincronización.
                            </p>
                        </div>

                        <div class="pt-2 border-top border-light">
                            <a href="{{ route('demograficos.sincronizar.descargar') }}"
                               class="g-pill g-pill-green w-100 justify-content-center py-2">
                                <i class="feather-download me-2"></i><span>Generar y Descargar (.xlsx)</span>
                            </a>
                        </div>
                    </div>
                </div>

                {{-- Cargar o Confirmar Sincronización --}}
                <div class="col-12 col-lg-7">
                    <div class="pastel-card h-100 p-3 d-flex flex-column justify-content-between">
                        @if ($tieneArchivoEnCola)
                            {{-- ESTADO B: ARCHIVO EN SESIÓN (PENDIENTE DE CONFIRMACIÓN) --}}
                            <div class="my-auto text-center py-2">
                                <span class="pastel-pill pastel-pill-distrito mb-2">Paso 2 · Pendiente de confirmar</span>
                                <h6 class="fw-bold mb-1">Plantilla en cola de procesamiento</h6>
                                <p class="text-muted small mb-3">
                                    El archivo fue almacenado de manera segura. Al confirmar, el sistema recorrerá todas las hojas
                                    y actualizará la base de datos geográfica.
                                </p>

                                <form action="{{ route('demograficos.sincronizar.confirmar') }}" method="POST" id="formConfirmarGeo">
                                    @csrf
                                    <button type="submit" class="g-pill g-pill-yellow w-100 justify-content-center py-2 mb-2">
                                        <i class="feather-zap me-2"></i><span>Ejecutar Sincronización Masiva</span>
                                    </button>
                                    <div>
                                        <a href="{{ route('demograficos.sincronizar.index') }}" class="small text-danger text-decoration-none fw-semibold">
                                            <i class="feather-x me-1"></i>Descartar archivo y volver a subir
                                        </a>
                                    </div>
                                </form>
                            </div>
                        @else
                            {{-- ESTADO A: FORMULARIO DE SUBIDA --}}
                            <div>
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="pastel-pill pastel-pill-tipo">Paso 2 · Cargar y Validar</span>
                                    <span class="mini-label">.xlsx / .xls / .csv · máx 10MB</span>
                                </div>
                                <h6 class="fw-bold mb-1">Cargar Plantilla Modificada</h6>
                                <p class="text-muted small mb-2">
                                    Selecciona el archivo o haz clic para explorarlo. Asegúrate de mantener la estructura original de cabeceras.
                                </p>
                            </div>

                            <form action="{{ route('demograficos.sincronizar.subir') }}" method="POST" enctype="multipart/form-data">
                                @csrf
                                <div class="upload-dropzone p-3 text-center rounded-3 mb-2">
                                    <i class="feather-upload-cloud text-primary fs-4 d-block mb-1"></i>
                                    <label for="archivo_excel" class="pastel-link small fw-semibold" style="cursor: pointer;">
                                        Explorar archivos
                                    </label>
                                    <input type="file"
                                           name="archivo_excel"
                                           id="archivo_excel"
                                           class="form-control d-none"
                                           accept=".xlsx,.xls,.csv"
                                           required>
                                    <div id="file-name" class="text-muted mini-label mt-1">
                                        Ningún archivo seleccionado (.xlsx máx 10MB)
                                    </div>
                                </div>

                                <div class="d-flex justify-content-end">
                                    <button type="submit" class="g-pill g-pill-blue py-2 px-3">
                                        <span>Validar Archivo</span><i class="feather-arrow-right ms-2"></i>
                                    </button>
                                </div>
                            </form>
                        @endif
                    </div>
                </div>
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
                padding: 7px 11px;
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 8px;
            }

            .mini-stat-label { font-size: 0.7rem; font-weight: 700; color: var(--g-ink); line-height: 1.15; }

            .mini-stat-ico {
                width: 28px;
                height: 28px;
                border-radius: 8px;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                font-size: 0.85rem;
                flex-shrink: 0;
            }

            .stat-total { border-left: 3px solid #8ab4f8; }
            .stat-active { border-left: 3px solid #81c995; }

            .ico-total { background: var(--g-blue-bg); color: var(--g-blue-txt); }
            .ico-active { background: var(--g-green-bg); color: var(--g-green-txt); }

            .pastel-card {
                background-color: rgba(255, 255, 255, 0.88);
                border: 1px solid var(--g-border);
                border-radius: 10px;
            }

            .upload-dropzone {
                background-color: rgba(248, 250, 254, 0.9);
                border: 1.5px dashed #aecbfa;
                transition: background-color 0.15s ease, border-color 0.15s ease;
            }

            .upload-dropzone:hover {
                background-color: var(--g-blue-bg);
                border-color: #8ab4f8;
            }

            .pastel-pill {
                border-radius: 6px;
                padding: 2px 7px;
                font-size: 0.68rem;
                font-weight: 600;
                display: inline-block;
                white-space: nowrap;
            }

            .pastel-pill-tipo { background-color: var(--g-blue-bg); color: var(--g-blue-txt); border: 1px solid var(--g-blue-border); }
            .pastel-pill-congregacion { background-color: var(--g-green-bg); color: var(--g-green-txt); border: 1px solid var(--g-green-border); }
            .pastel-pill-distrito { background-color: var(--g-yellow-bg); color: var(--g-yellow-txt); border: 1px solid var(--g-yellow-border); }

            .pastel-link { color: var(--g-blue-txt); font-weight: 600; }
            .pastel-link:hover { color: #174ea6; }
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
                const fileInput = document.getElementById('archivo_excel');
                const fileNameLabel = document.getElementById('file-name');

                if (fileInput && fileNameLabel) {
                    fileInput.addEventListener('change', function () {
                        fileNameLabel.textContent = (this.files && this.files[0])
                            ? this.files[0].name
                            : 'Ningún archivo seleccionado (.xlsx máx 10MB)';
                    });
                }
            });
        </script>
    @endpush
</x-base-layout>
