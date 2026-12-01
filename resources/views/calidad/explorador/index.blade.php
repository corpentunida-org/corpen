<x-base-layout>
    @push('style')
        <style>
            .cal-arbol-item { padding: .15rem .35rem; border-radius: .35rem; cursor: pointer; font-size: .9rem; }
            .cal-arbol-item:hover { background: var(--bs-light, #f1f3f5); }
            .cal-arbol-item.activa { background: rgba(var(--bs-primary-rgb, 52, 84, 209), .1); font-weight: 600; }
            .cal-arbol summary { list-style: none; }
            .cal-arbol summary::-webkit-details-marker { display: none; }
            .cal-arbol summary::before { content: '▸'; display: inline-block; width: .9rem; color: #94a3b8; transition: transform .15s; }
            .cal-arbol details[open] > summary::before { transform: rotate(90deg); }
            .cal-tarjeta { transition: box-shadow .15s; }
            .cal-tarjeta:hover { box-shadow: 0 .25rem .75rem rgba(0, 0, 0, .08); }
        </style>
    @endpush

    {{-- BÚSQUEDA (dentro de una carpeta, busca en ella y sus subcarpetas) --}}
    <div class="mb-3">
        @include('calidad.busqueda._caja', ['conservar' => $carpeta ? ['carpeta_id' => $carpeta->id, 'subcarpetas' => 1] : []])
    </div>

    {{-- ENCABEZADO --}}
    <div class="row mb-3 align-items-end">
        <div class="col-md-7">
            <h2 class="fw-bold text-dark mb-1">Explorador documental</h2>
            <nav aria-label="Ubicación">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('calidad.carpetas.explorar') }}"><i class="bi bi-house"></i> Raíz</a></li>
                    @foreach ($migas as $m)
                        @if ($loop->last)
                            <li class="breadcrumb-item active" aria-current="page">{{ $m->nombre }}</li>
                        @else
                            <li class="breadcrumb-item"><a href="{{ route('calidad.carpetas.explorar', $m) }}">{{ $m->nombre }}</a></li>
                        @endif
                    @endforeach
                </ol>
            </nav>
        </div>
        <div class="col-md-5 text-md-end mt-3 mt-md-0 d-flex gap-2 justify-content-md-end">
            <div class="btn-group" role="group" aria-label="Vista">
                <a href="{{ request()->fullUrlWithQuery(['vista' => 'lista']) }}" class="btn btn-sm {{ $vista === 'lista' ? 'btn-secondary' : 'btn-outline-secondary' }}" title="Lista"><i class="bi bi-list-ul"></i></a>
                <a href="{{ request()->fullUrlWithQuery(['vista' => 'cuadricula']) }}" class="btn btn-sm {{ $vista === 'cuadricula' ? 'btn-secondary' : 'btn-outline-secondary' }}" title="Cuadrícula"><i class="bi bi-grid-3x3-gap"></i></a>
            </div>
            @if ($puedeSubir)
                <a href="{{ route('calidad.documentos.create', ['carpeta' => $carpeta?->id]) }}" class="btn btn-sm btn-success">
                    <i class="bi bi-cloud-arrow-up"></i> Subir documento
                </a>
            @endif
            @if ($puedePermisos)
                <a href="{{ route('calidad.permisos.index', ['carpeta', $carpeta->id]) }}" class="btn btn-sm btn-outline-secondary">
                    <i class="bi bi-shield-lock"></i> Permisos
                </a>
            @endif
            @if ($puedeCrear)
                <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#calModalCrear">
                    <i class="bi bi-folder-plus"></i> Nueva carpeta
                </button>
            @endif
        </div>
    </div>

    <div class="row g-3">
        {{-- ÁRBOL --}}
        <div class="col-lg-3">
            <div class="card cal-arbol">
                <div class="card-body p-2" style="max-height: 70vh; overflow:auto">
                    <a href="{{ route('calidad.carpetas.explorar') }}" class="cal-arbol-item d-block text-reset text-decoration-none {{ $carpeta ? '' : 'activa' }}">
                        <i class="bi bi-house text-primary"></i> Raíz
                    </a>
                    @if ($arbol->isEmpty())
                        <p class="small text-muted px-2 mt-2 mb-0">Aún no hay carpetas.</p>
                    @else
                        @include('calidad.explorador._arbol', ['nodos' => $arbol, 'actualId' => $carpeta?->id, 'abiertas' => $abiertas, 'nivel' => 0])
                    @endif
                </div>
            </div>
        </div>

        {{-- CONTENIDO --}}
        <div class="col-lg-9">
            @if ($subcarpetas->isEmpty() && $documentos->isEmpty())
                <div class="card"><div class="card-body text-center text-muted py-5">
                    <i class="bi bi-folder2 fs-1 d-block mb-2"></i>
                    Esta carpeta está vacía{{ $puedeGestionar ? '' : ' o no tiene documentos que puedas ver' }}.
                </div></div>
            @elseif ($vista === 'cuadricula')
                <div class="row g-3">
                    @foreach ($subcarpetas as $s)
                        <div class="col-6 col-md-4 col-xl-3">
                            <div class="card cal-tarjeta h-100">
                                <div class="card-body text-center position-relative">
                                    @if (in_array($s->id, $administrables, true))
                                        <div class="position-absolute top-0 end-0 p-1">@include('calidad.explorador._acciones', ['c' => $s])</div>
                                    @endif
                                    <a href="{{ route('calidad.carpetas.explorar', $s) }}" class="stretched-link text-reset text-decoration-none">
                                        <i class="bi bi-folder-fill text-warning" style="font-size: 2.5rem"></i>
                                        <div class="fw-semibold text-truncate mt-1" title="{{ $s->nombre }}">{{ $s->nombre }}</div>
                                    </a>
                                    <div class="small text-muted">{{ $conteos[$s->id] ?? 0 }} documento(s)</div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                    @foreach ($documentos as $d)
                        <div class="col-6 col-md-4 col-xl-3">
                            <div class="card cal-tarjeta h-100">
                                <div class="card-body text-center">
                                    <a href="{{ route('calidad.documentos.show', $d) }}" class="stretched-link text-reset text-decoration-none">
                                        <i class="bi bi-file-earmark-pdf-fill text-danger" style="font-size: 2.5rem"></i>
                                        <div class="fw-semibold text-truncate mt-1" title="{{ $d->titulo }}">{{ $d->titulo }}</div>
                                    </a>
                                    <div class="small text-muted">{{ $d->radicado }}</div>
                                    <span class="badge bg-{{ $d->estado?->color ?? 'secondary' }}-subtle text-{{ $d->estado?->color ?? 'secondary' }} mt-1">{{ $d->estado?->nombre }}</span>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="card">
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-3">Nombre</th>
                                    <th>Tipo / área</th>
                                    <th>Estado</th>
                                    <th>Fecha</th>
                                    @if ($puedeGestionar)<th class="text-end pe-3"></th>@endif
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($subcarpetas as $s)
                                    <tr>
                                        <td class="ps-3">
                                            <a href="{{ route('calidad.carpetas.explorar', $s) }}" class="text-reset fw-semibold text-decoration-none">
                                                <i class="bi bi-folder-fill text-warning me-1"></i> {{ $s->nombre }}
                                            </a>
                                        </td>
                                        <td class="small text-muted">Carpeta · {{ $conteos[$s->id] ?? 0 }} documento(s)</td>
                                        <td></td>
                                        <td class="small text-muted">{{ $s->updated_at?->format('d/m/Y') }}</td>
                                        @if ($puedeGestionar)<td class="text-end pe-3">@if (in_array($s->id, $administrables, true))@include('calidad.explorador._acciones', ['c' => $s])@endif</td>@endif
                                    </tr>
                                @endforeach
                                @foreach ($documentos as $d)
                                    <tr>
                                        <td class="ps-3">
                                            <a href="{{ route('calidad.documentos.show', $d) }}" class="text-reset text-decoration-none">
                                                <i class="bi bi-file-earmark-pdf-fill text-danger me-1"></i>
                                                <span class="fw-semibold">{{ $d->titulo }}</span>
                                            </a>
                                            <div class="small text-muted ms-4">{{ $d->radicado }}</div>
                                        </td>
                                        <td class="small text-muted">{{ $d->tipoDocumental?->nombre }} · {{ $d->area?->codigo }}</td>
                                        <td><span class="badge bg-{{ $d->estado?->color ?? 'secondary' }}-subtle text-{{ $d->estado?->color ?? 'secondary' }}">{{ $d->estado?->nombre }}</span></td>
                                        <td class="small text-muted">{{ $d->fecha_documento?->format('d/m/Y') }}</td>
                                        @if ($puedeGestionar)<td></td>@endif
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif

            @if ($documentos->hasPages())
                <div class="mt-3">{{ $documentos->links() }}</div>
            @endif
        </div>
    </div>

    @if ($puedeGestionar)
        @include('calidad.explorador._modales')
    @endif

    @include('calidad.partials.mensajes')
</x-base-layout>
