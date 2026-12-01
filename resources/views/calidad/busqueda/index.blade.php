<x-base-layout>
    @php($f = $criterios->filtros)
    @push('style')
        <style>
            .cal-resultado mark { padding: 0 .1em; background: #fff3a3; border-radius: .15rem; }
            .cal-resultado .cal-fragmento { font-size: .875rem; color: #555; }
            .cal-resultado:hover { border-color: var(--bs-primary) !important; }
        </style>
    @endpush

    <div class="row mb-3 align-items-end">
        <div class="col-lg-8">
            <h2 class="fw-bold text-dark mb-1">Búsqueda documental</h2>
            <p class="text-muted mb-0">Busca en los datos del formulario y en el contenido de los PDF. Solo verás documentos a los que tienes acceso.</p>
        </div>
        <div class="col-lg-4 text-lg-end mt-3 mt-lg-0">
            <a href="{{ route('calidad.carpetas.explorar') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-folder2-open"></i> Explorador</a>
        </div>
    </div>

    <form method="GET" action="{{ route('calidad.busqueda.index') }}" id="calFormBusqueda" autocomplete="off">
        <div class="card mb-3">
            <div class="card-body">
                {{-- La caja rápida comparte el formulario con los filtros: se renderiza sin <form> propio. --}}
                <div class="cal-busqueda position-relative">
                    <div class="input-group">
                        <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
                        <input type="search" name="q" value="{{ $criterios->texto }}" maxlength="200" class="form-control js-cal-q @error('q') is-invalid @enderror"
                               placeholder='Radicado, título, palabra clave o texto del PDF · "frase exacta" · +obligatoria · -excluir' aria-label="Buscar documentos" autofocus>
                        <button class="btn btn-primary" type="submit">Buscar</button>
                    </div>
                    <div class="list-group position-absolute w-100 shadow-sm d-none js-cal-sugerencias" style="z-index: 1050; max-height: 22rem; overflow-y: auto"></div>
                </div>

                <div class="d-flex flex-wrap gap-3 align-items-center mt-2">
                    <a class="small" data-bs-toggle="collapse" href="#calFiltros" role="button" aria-expanded="{{ $criterios->tieneFiltros() ? 'true' : 'false' }}">
                        <i class="bi bi-sliders"></i> Búsqueda avanzada
                        @if ($criterios->tieneFiltros())<span class="badge bg-primary ms-1">{{ count($f) }}</span>@endif
                    </a>
                    @if ($criterios->tieneAlgo())
                        <a class="small text-muted" href="{{ route('calidad.busqueda.index') }}"><i class="bi bi-x-circle"></i> Limpiar</a>
                    @endif
                </div>

                <div class="collapse {{ $criterios->tieneFiltros() || $errors->any() ? 'show' : '' }}" id="calFiltros">
                    <hr>
                    <div class="row g-2">
                        <div class="col-md-4">
                            <label class="form-label small mb-1">Área</label>
                            <select name="area_id" class="form-select form-select-sm">
                                <option value="">Todas</option>
                                @foreach ($areas as $a)
                                    <option value="{{ $a->id }}" @selected(($f['area_id'] ?? null) == $a->id)>{{ $a->codigo ? $a->codigo . ' · ' : '' }}{{ $a->nombre }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small mb-1">Tipo documental</label>
                            <select name="tipo_documental_id" class="form-select form-select-sm">
                                <option value="">Todos</option>
                                @foreach ($tipos as $t)
                                    <option value="{{ $t->id }}" @selected(($f['tipo_documental_id'] ?? null) == $t->id)>{{ $t->nombre }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small mb-1">Serie / subserie</label>
                            <select name="serie_id" class="form-select form-select-sm">
                                <option value="">Todas</option>
                                @foreach ($series as $s)
                                    <option value="{{ $s->id }}" @selected(($f['serie_id'] ?? null) == $s->id)>{{ $s->nombre_completo }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small mb-1">Estado</label>
                            <select name="estado_id" class="form-select form-select-sm">
                                <option value="">Todos</option>
                                @foreach ($estados as $e)
                                    <option value="{{ $e->id }}" @selected(($f['estado_id'] ?? null) == $e->id)>{{ $e->nombre }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small mb-1">Fecha del documento</label>
                            <div class="input-group input-group-sm">
                                <input type="date" name="fecha_desde" value="{{ $f['fecha_desde'] ?? '' }}" class="form-control @error('fecha_desde') is-invalid @enderror" aria-label="Desde">
                                <input type="date" name="fecha_hasta" value="{{ $f['fecha_hasta'] ?? '' }}" class="form-control @error('fecha_hasta') is-invalid @enderror" aria-label="Hasta">
                            </div>
                            @error('fecha_hasta')<div class="text-danger small">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small mb-1">Fecha de carga</label>
                            <div class="input-group input-group-sm">
                                <input type="date" name="carga_desde" value="{{ $f['carga_desde'] ?? '' }}" class="form-control @error('carga_desde') is-invalid @enderror" aria-label="Desde">
                                <input type="date" name="carga_hasta" value="{{ $f['carga_hasta'] ?? '' }}" class="form-control @error('carga_hasta') is-invalid @enderror" aria-label="Hasta">
                            </div>
                            @error('carga_hasta')<div class="text-danger small">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small mb-1">Emisor / autor</label>
                            <input type="text" name="emisor" value="{{ $f['emisor'] ?? '' }}" class="form-control form-control-sm" maxlength="150">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small mb-1">Destinatario</label>
                            <input type="text" name="destinatario" value="{{ $f['destinatario'] ?? '' }}" class="form-control form-control-sm" maxlength="150">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small mb-1">Tercero relacionado</label>
                            <input type="text" name="tercero" value="{{ $f['tercero'] ?? '' }}" class="form-control form-control-sm" maxlength="150">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small mb-1">Palabras clave <span class="text-muted">(separadas por coma)</span></label>
                            <input type="text" name="etiquetas_txt" value="{{ implode(', ', $f['etiquetas'] ?? []) }}" class="form-control form-control-sm" maxlength="300">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small mb-1">Subido por</label>
                            <select name="subido_por" class="form-select form-select-sm">
                                <option value="">Cualquiera</option>
                                @foreach ($autores as $u)
                                    <option value="{{ $u->id }}" @selected(($f['subido_por'] ?? null) == $u->id)>{{ $u->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small mb-1">Carpeta</label>
                            <div class="input-group input-group-sm">
                                <select name="carpeta_id" class="form-select form-select-sm">
                                    <option value="">Todas</option>
                                    @foreach ($carpetas as $c)
                                        <option value="{{ $c->id }}" @selected(($f['carpeta_id'] ?? null) == $c->id)>{!! str_repeat('&nbsp;&nbsp;&nbsp;', $c->nivel) !!}{{ $c->nombre }}</option>
                                    @endforeach
                                </select>
                                <span class="input-group-text">
                                    <input class="form-check-input mt-0 me-1" type="checkbox" name="subcarpetas" value="1" id="calSub" @checked(empty($f['carpeta_id']) || !empty($f['subcarpetas']))>
                                    <label for="calSub" class="small mb-0">con subcarpetas</label>
                                </span>
                            </div>
                        </div>
                        <div class="col-md-3 d-flex align-items-end">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="por_vencer" value="1" id="calVencer" @checked($f['por_vencer'] ?? false)>
                                <label class="form-check-label small" for="calVencer">Próximos a vencer ({{ $diasAlerta }} días)</label>
                            </div>
                        </div>
                        <div class="col-md-3 d-flex align-items-end justify-content-md-end">
                            <button class="btn btn-primary btn-sm" type="submit"><i class="bi bi-funnel"></i> Aplicar filtros</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        @if ($resultados)
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                <span class="text-muted small">
                    {{ number_format($resultados->total(), 0, ',', '.') }} {{ $resultados->total() === 1 ? 'documento' : 'documentos' }}
                    @if ($criterios->texto !== '') para «{{ $criterios->texto }}»@endif
                </span>
                <div class="d-flex gap-2 align-items-center">
                    <label class="small text-muted" for="calOrden">Ordenar por</label>
                    <select name="orden" id="calOrden" class="form-select form-select-sm w-auto" onchange="this.form.submit()">
                        @foreach ($ordenes as $k => $n)
                            <option value="{{ $k }}" @selected($criterios->orden === $k)>{{ $n }}</option>
                        @endforeach
                    </select>
                    @if ($resultados->total() > 0)
                        <a class="btn btn-outline-success btn-sm" href="{{ route('calidad.busqueda.exportar', request()->except('page')) }}">
                            <i class="bi bi-file-earmark-excel"></i> Excel
                        </a>
                    @endif
                </div>
            </div>
        @endif
    </form>

    @if ($resultados)
        @forelse ($resultados as $d)
            @php($color = $d->estado?->color ?? 'secondary')
            @php($url = route('calidad.documentos.show', $d) . ($d->fragmento_pagina ? '?pagina=' . $d->fragmento_pagina : ''))
            <a href="{{ $url }}" class="card cal-resultado mb-2 text-decoration-none text-reset border">
                <div class="card-body py-2">
                    <div class="d-flex flex-wrap gap-2 align-items-center mb-1">
                        <span class="badge bg-dark">{{ $d->radicado }}</span>
                        <span class="badge bg-{{ $color }}-subtle text-{{ $color }}">{{ $d->estado?->nombre }}</span>
                        <span class="small text-muted">{{ $d->tipoDocumental?->nombre }} · {{ $d->area?->codigo ?: $d->area?->nombre }} · {{ $d->fecha_documento?->format('d/m/Y') }}</span>
                        <span class="small text-muted ms-auto"><i class="bi bi-folder"></i> {{ $d->carpeta?->nombre ?? '—' }}</span>
                    </div>
                    <h6 class="mb-1 fw-semibold">{!! $d->titulo_resaltado !!}</h6>
                    @if ($d->fragmento_html)
                        <div class="cal-fragmento">
                            @if ($d->fragmento_pagina)<span class="badge bg-light text-dark border me-1">Pág. {{ $d->fragmento_pagina }}</span>@endif
                            {!! $d->fragmento_html !!}
                        </div>
                    @elseif ($d->asunto)
                        <div class="cal-fragmento">{{ \Illuminate\Support\Str::limit($d->asunto, 200) }}</div>
                    @endif
                </div>
            </a>
        @empty
            <div class="alert alert-light border">
                <i class="bi bi-info-circle"></i> No hay documentos que coincidan con tu búsqueda entre los que puedes ver.
                Prueba con menos palabras, sin filtros o con el comodín de prefijo (por ejemplo <code>gesti</code> encuentra «gestión»).
            </div>
        @endforelse

        <div class="mt-3">{{ $resultados->links() }}</div>
    @else
        <div class="alert alert-light border">
            <i class="bi bi-lightbulb"></i>
            Escribe un radicado (por ejemplo <code>SIS-MAN-2026-0001</code>) para ir directo al documento, o palabras del título,
            las palabras clave o el contenido. Usa <code>"frase exacta"</code>, <code>+obligatoria</code> y <code>-excluir</code>.
        </div>
    @endif

    {{-- Reutiliza el script de autocompletado de la caja rápida --}}
    @include('calidad.busqueda._caja-script')
    @include('calidad.partials.mensajes')
</x-base-layout>
