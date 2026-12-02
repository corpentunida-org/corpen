<x-base-layout>
    <div class="task-index-wrapper exec-index-board pb-5" style="background-color: #f8fafc; min-height: 100vh;">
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

            <a href="{{ route('asociados.maestro.create') }}" class="btn btn-sm btn-dark fw-semibold px-3 py-1" style="font-size: 0.76rem;">
                <i class="bi bi-plus-lg me-1"></i>Nuevo Expediente
            </a>
        </nav>

        <!-- ==========================================
             CABECERA INEQUÍVOCA DEL DIRECTORIO (INDEX)
             ========================================== -->
        <header class="bg-white border rounded-3 p-3 px-md-4 mb-3 shadow-none" style="border-color: #e2e8f0 !important; border-top: 3px solid #0f172a !important;">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-2">
                <div>
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                        <span class="badge bg-light text-dark border text-uppercase fw-bold" style="font-size: 0.66rem; letter-spacing: 0.6px;">
                            <i class="fas fa-list me-1 text-secondary"></i> Directorio Maestro
                        </span>
                        <span class="text-muted small" style="font-size: 0.75rem;">
                            ECM <span class="mx-1">/</span> <strong class="text-dark">Directorio de Pastores</strong>
                        </span>
                    </div>

                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <h1 class="h4 fw-bold m-0" style="color: #0f172a; letter-spacing: -0.4px;">
                            Directorio de Asociados
                        </h1>
                        <span class="badge bg-light text-dark border font-monospace" style="font-size: 0.7rem;">
                            {{ number_format($totalExpedientes) }} registros
                        </span>
                    </div>
                </div>

                <div class="d-flex align-items-center gap-2">
                    <a href="{{ route('asociados.dashboard') }}" class="btn btn-sm btn-light border text-dark fw-semibold" style="font-size: 0.75rem;">
                        <i class="bi bi-speedometer2 me-1 text-secondary"></i>Ver Tablero BI
                    </a>
                    <a href="{{ route('asociados.maestro.create') }}" class="btn btn-sm btn-dark fw-semibold px-3" style="font-size: 0.75rem;">
                        <i class="fas fa-plus me-1 text-info"></i>Nuevo Asociado
                    </a>
                </div>
            </div>
        </header>

        {{-- Alertas de sesión --}}
        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show border-0 border-start border-success border-3 py-2 px-3 small" role="alert">
                <i class="fas fa-check-circle me-1"></i> {{ session('success') }}
                <button type="button" class="btn-close btn-sm" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        @if (session('error'))
            <div class="alert alert-danger alert-dismissible fade show border-0 border-start border-danger border-3 py-2 px-3 small" role="alert">
                <strong>Error:</strong> {{ session('error') }}
                <button type="button" class="btn-close btn-sm" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        <!-- ==========================================
             FILTROS RÁPIDOS POR TARJETAS (ENCOGIBLES)
             ========================================== -->
        @php
            $activeFilter = request('filter');
            $pctIndex = fn($val) => $totalExpedientes > 0 ? round(($val / $totalExpedientes) * 100) : 0;
        @endphp

        <div class="card shadow-none border mb-3 rounded-3 overflow-hidden" style="border-color: #e2e8f0 !important;">
            <div class="card-header bg-white border-0 p-0">
                <button type="button" class="sec-collapse-trigger w-100 text-start bg-white border-0 py-2 px-3 px-md-4 d-flex align-items-center justify-content-between" data-bs-toggle="collapse" data-bs-target="#collapseIndexResumen" aria-expanded="true" aria-controls="collapseIndexResumen">
                    <div class="d-flex align-items-center gap-2">
                        <span class="exec-sec-num">01</span>
                        <span class="text-dark fw-bold" style="font-size: 0.85rem;">Resumen y Filtros Rápidos</span>
                    </div>
                    <span class="sec-chevron-box text-secondary"><i class="fas fa-chevron-down"></i></span>
                </button>
            </div>

            <div id="collapseIndexResumen" class="collapse show sec-collapsible-body">
                <div class="card-body border-top p-3">
                    <div class="row g-2">
                        <div class="col-6 col-md-2">
                            <a href="{{ route('asociados.maestro.index', request()->except('filter', 'page')) }}" class="summary-filter-card {{ empty($activeFilter) ? 'is-selected' : '' }}">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="sf-label">Radicados</span>
                                    <span class="sf-tag">100%</span>
                                </div>
                                <div class="sf-val">{{ number_format($totalExpedientes) }}</div>
                            </a>
                        </div>

                        <div class="col-6 col-md-2">
                            <a href="{{ route('asociados.maestro.index', array_merge(request()->except('page'), ['filter' => 'activos'])) }}" class="summary-filter-card accent-emerald {{ $activeFilter === 'activos' ? 'is-selected' : '' }}">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="sf-label">Asociados Activos</span>
                                    <span class="sf-tag tag-emerald">{{ $pctIndex($expedientesActivos) }}%</span>
                                </div>
                                <div class="sf-val">{{ number_format($expedientesActivos) }}</div>
                            </a>
                        </div>

                        <div class="col-6 col-md-2">
                            <a href="{{ route('asociados.maestro.index', array_merge(request()->except('page'), ['filter' => 'inactivos'])) }}" class="summary-filter-card accent-rose {{ $activeFilter === 'inactivos' ? 'is-selected' : '' }}">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="sf-label">Asociados Inactivos</span>
                                    <span class="sf-tag tag-rose">{{ $pctIndex($expedientesInactivos) }}%</span>
                                </div>
                                <div class="sf-val">{{ number_format($expedientesInactivos) }}</div>
                            </a>
                        </div>

                        <div class="col-6 col-md-3">
                            <a href="{{ route('asociados.maestro.index', array_merge(request()->except('page'), ['filter' => 'ecm'])) }}" class="summary-filter-card {{ $activeFilter === 'ecm' ? 'is-selected' : '' }}">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="sf-label">Carpetas Digitalizadas ECM</span>
                                    <span class="sf-tag">{{ $pctIndex($digitalizadosEcm) }}%</span>
                                </div>
                                <div class="sf-val">{{ number_format($digitalizadosEcm) }}</div>
                            </a>
                        </div>

                        <div class="col-12 col-md-3">
                            <a href="{{ route('asociados.maestro.index', array_merge(request()->except('page'), ['filter' => 'pendientes'])) }}" class="summary-filter-card accent-amber {{ $activeFilter === 'pendientes' ? 'is-selected' : '' }}">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="sf-label">Sin Radicado</span>
                                    <span class="sf-tag tag-amber">{{ $pctIndex($pendientesArchivo) }}%</span>
                                </div>
                                <div class="sf-val">{{ number_format($pendientesArchivo) }}</div>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ==========================================
             BUSCADOR Y TABLA DE EXPEDIENTES (ENCOGIBLE)
             ========================================== -->
        <div class="card shadow-none border rounded-3 overflow-hidden" style="border-color: #e2e8f0 !important;">
            <div class="card-header bg-white border-0 p-0">
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-stretch align-items-md-center px-3 px-md-4 py-2 gap-2">
                    <button type="button" class="sec-collapse-trigger text-start bg-white border-0 p-1 d-flex align-items-center gap-2" data-bs-toggle="collapse" data-bs-target="#collapseIndexTabla" aria-expanded="true" aria-controls="collapseIndexTabla">
                        <span class="exec-sec-num">02</span>
                        <span class="text-dark fw-bold" style="font-size: 0.85rem;">Listado de Expedientes</span>
                        @if($activeFilter || request('search'))
                            <span class="badge bg-dark text-white ms-1" style="font-size: 0.68rem;">Filtrado</span>
                        @endif
                        <span class="sec-chevron-box text-secondary ms-1"><i class="fas fa-chevron-down"></i></span>
                    </button>

                    <form action="{{ route('asociados.maestro.index') }}" method="GET" class="d-flex align-items-center gap-2">
                        @if($activeFilter)
                            <input type="hidden" name="filter" value="{{ $activeFilter }}">
                        @endif
                        <div class="input-group input-group-sm" style="min-width: 240px;">
                            <span class="input-group-text bg-light text-muted border-end-0"><i class="fas fa-search"></i></span>
                            <input type="text" name="search" class="form-control border-start-0" value="{{ request('search') }}" placeholder="Cédula, nombre, distrito...">
                            @if(request('search') || $activeFilter)
                                <a href="{{ route('asociados.maestro.index') }}" class="btn btn-outline-secondary" title="Limpiar filtros">
                                    <i class="fas fa-times"></i>
                                </a>
                            @endif
                            <button type="submit" class="btn btn-dark fw-semibold">Buscar</button>
                        </div>
                    </form>
                </div>
            </div>

            <div id="collapseIndexTabla" class="collapse show sec-collapsible-body">
                <div class="card-body border-top p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle m-0">
                            <thead class="table-light" style="font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.4px;">
                                <tr>
                                    <th class="ps-4">Cédula</th>
                                    <th>Nombre Completo</th>
                                    <th>Distrito / Ciudad</th>
                                    <th>Radicado / ECM</th>
                                    <th>Estado</th>
                                    <th class="text-end pe-4">Acciones</th>
                                </tr>
                            </thead>
                            <tbody style="font-size: 0.84rem;">
                                @forelse($asociados as $asociado)
                                    <tr>
                                        <td class="ps-4 fw-bold font-monospace text-dark text-nowrap">{{ $asociado->cedula }}</td>
                                        <td class="fw-semibold text-dark">
                                            <a href="{{ route('asociados.maestro.show', $asociado->id) }}" class="text-dark text-decoration-none">
                                                {{ $asociado->nombre_completo }}
                                            </a>
                                        </td>
                                        <td>
                                            <div class="d-flex flex-column">
                                                <span class="text-dark fw-semibold">{{ $asociado->distrito?->NOM_DIST ?? $asociado->distrito_actual ?? 'N/A' }}</span>
                                                <small class="text-muted">{{ $asociado->ciudad?->nombre ?? $asociado->ciudad_distrito ?? 'Sin ciudad' }}</small>
                                            </div>
                                        </td>
                                        <td class="text-nowrap">
                                            <span class="badge bg-light text-dark border font-monospace">{{ $asociado->radicado ?: 'Sin radicado' }}</span>
                                            @if($asociado->cargado_ecm)
                                                <span class="badge bg-success-subtle text-success ms-1">ECM</span>
                                            @endif
                                        </td>
                                        <td class="text-nowrap">
                                            <span class="badge {{ $asociado->estado == 'Activo' ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' }}">
                                                {{ $asociado->estado ?? 'Activo' }}
                                            </span>
                                        </td>
                                        <td class="text-end pe-4 text-nowrap">
                                            <div class="btn-group btn-group-sm" role="group">
                                                <a href="{{ route('asociados.maestro.show', $asociado->id) }}" class="btn btn-light border" title="Ver ficha">
                                                    <i class="fas fa-eye text-dark"></i>
                                                </a>
                                                <a href="{{ route('asociados.maestro.edit', $asociado->id) }}" class="btn btn-light border" title="Editar">
                                                    <i class="fas fa-pen text-secondary"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="text-center py-5 text-muted">
                                            No se encontraron expedientes con los criterios actuales.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                @if($asociados->hasPages())
                    <div class="card-footer bg-white border-top py-2 px-4 d-flex flex-column flex-sm-row justify-content-between align-items-center gap-2">
                        <small class="text-muted" style="font-size: 0.75rem;">
                            Mostrando {{ $asociados->firstItem() }} a {{ $asociados->lastItem() }} de {{ $asociados->total() }} expedientes
                        </small>
                        <div>
                            {{ $asociados->links() }}
                        </div>
                    </div>
                @endif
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

        .summary-filter-card {
            display: block;
            text-decoration: none;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 7px;
            padding: 0.55rem 0.75rem;
            color: #0f172a;
            transition: border-color 0.15s ease, background-color 0.15s ease;
        }
        .summary-filter-card:hover {
            border-color: #94a3b8;
            background: #f8fafc;
        }
        .summary-filter-card.is-selected {
            border-color: #0f172a;
            background: #f1f5f9;
        }
        .summary-filter-card.accent-emerald { border-top: 2px solid #059669; }
        .summary-filter-card.accent-rose    { border-top: 2px solid #e11d48; }
        .summary-filter-card.accent-amber   { border-top: 2px solid #d97706; }

        .sf-label {
            font-size: 0.68rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            color: #64748b;
        }
        .sf-tag {
            font-size: 0.64rem;
            font-weight: 600;
            padding: 1px 6px;
            border-radius: 4px;
            background: #f1f5f9;
            color: #475569;
            font-variant-numeric: tabular-nums;
        }
        .sf-tag.tag-emerald { background: #ecfdf5; color: #047857; }
        .sf-tag.tag-rose    { background: #fff1f2; color: #be123c; }
        .sf-tag.tag-amber   { background: #fffbeb; color: #b45309; }
        .sf-val {
            font-size: 1.2rem;
            font-weight: 700;
            color: #0f172a;
            line-height: 1.15;
            font-variant-numeric: tabular-nums;
        }
    </style>

    @include('asociados.partials.styles')
</x-base-layout>
