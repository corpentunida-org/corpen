<x-base-layout>
    @php($d = $documento)
    @php($color = $d->estado?->color ?? 'secondary')

    <div class="row mb-3 align-items-end">
        <div class="col-lg-8">
            <nav aria-label="Ubicación">
                <ol class="breadcrumb mb-1 small">
                    <li class="breadcrumb-item"><a href="{{ route('calidad.carpetas.explorar') }}"><i class="bi bi-house"></i> Raíz</a></li>
                    @foreach ($migas as $m)
                        <li class="breadcrumb-item"><a href="{{ route('calidad.carpetas.explorar', $m) }}">{{ $m->nombre }}</a></li>
                    @endforeach
                </ol>
            </nav>
            <h2 class="fw-bold text-dark mb-1">{{ $d->titulo }}</h2>
            <div class="d-flex flex-wrap gap-2 align-items-center">
                <span class="badge bg-dark">{{ $d->radicado }}</span>
                <span class="badge bg-{{ $color }}-subtle text-{{ $color }}">{{ $d->estado?->nombre }}</span>
                <span class="badge bg-light text-dark border" title="{{ $permisosDe }}"><i class="bi bi-shield{{ $d->hereda_permisos ? '' : '-lock' }}"></i> {{ $permisosDe }}</span>
                <span class="badge bg-secondary-subtle text-secondary" title="Tu nivel de acceso">Tu acceso: {{ \App\Services\Calidad\Permisos\Nivel::nombre($nivel) }}</span>
                <span class="small text-muted">Versión {{ $d->version_actual }}</span>
            </div>
        </div>
        <div class="col-lg-4 text-lg-end mt-3 mt-lg-0 d-flex flex-wrap gap-2 justify-content-lg-end">
            @if ($vigente && $puede['descargar'])
                <a href="{{ $urls[$vigente->id] }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-download"></i> Descargar</a>
            @endif
            @if ($puede['permisos'])
                <a href="{{ route('calidad.permisos.index', ['documento', $d->id]) }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-shield-lock"></i> Permisos</a>
            @endif
            @if ($puede['version'])
                <button class="btn btn-outline-secondary btn-sm" data-bs-toggle="modal" data-bs-target="#calModalVersion"><i class="bi bi-upload"></i> Nueva versión</button>
            @endif
            @if ($puede['editar'])
                <a href="{{ route('calidad.documentos.edit', $d) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> Editar</a>
            @endif
            @if (\App\Services\Calidad\CalidadAcceso::puede(auth()->user(), \App\Services\Calidad\CalidadAcceso::AUDITORIA))
                <a href="{{ route('calidad.auditoria.index', ['documento_id' => $d->id]) }}" class="btn btn-outline-secondary btn-sm" title="Auditoría del documento"><i class="bi bi-clock-history"></i></a>
            @endif
            @if ($puede['eliminar'])
                <form method="POST" action="{{ route('calidad.documentos.destroy', $d) }}" onsubmit="return confirm('¿Eliminar el documento {{ $d->radicado }}?')">
                    @csrf @method('DELETE')
                    <button class="btn btn-outline-danger btn-sm"><i class="bi bi-trash"></i></button>
                </form>
            @endif
        </div>
    </div>

    <div class="row g-3">
        {{-- VISTA PREVIA --}}
        <div class="col-xl-7">
            <div class="card">
                @if ($urlVista)
                    <iframe src="{{ $urlVista }}#page={{ $pagina }}" title="Vista previa de {{ $d->radicado }}" style="width:100%; height:78vh; border:0"></iframe>
                @elseif ($vigente && !$puede['descargar'])
                    <div class="card-body text-muted"><i class="bi bi-eye-slash"></i> Tu permiso sobre este documento es «Ver»: puedes consultar sus metadatos, pero no abrir ni descargar el PDF.</div>
                @else
                    <div class="card-body text-muted">Sin archivo.</div>
                @endif
            </div>
            @if ($urlVista)
                <p class="small text-muted mt-1 mb-0">El enlace de vista previa y de descarga es temporal; si expira, recarga la página.</p>
            @endif
        </div>

        {{-- METADATOS --}}
        <div class="col-xl-5">
            <div class="card mb-3">
                <div class="card-body">
                    <dl class="row mb-0 small">
                        <dt class="col-5 text-muted">Tipo documental</dt><dd class="col-7">{{ $d->tipoDocumental?->nombre }}</dd>
                        <dt class="col-5 text-muted">Área propietaria</dt><dd class="col-7">{{ $d->area?->codigo }} · {{ $d->area?->nombre }}</dd>
                        <dt class="col-5 text-muted">Serie</dt><dd class="col-7">{{ $d->serie?->nombre_completo ?? '—' }}</dd>
                        <dt class="col-5 text-muted">Asunto</dt><dd class="col-7">{{ $d->asunto }}</dd>
                        @if ($d->descripcion)<dt class="col-5 text-muted">Descripción</dt><dd class="col-7">{{ $d->descripcion }}</dd>@endif
                        <dt class="col-5 text-muted">Palabras clave</dt>
                        <dd class="col-7">@foreach ($d->etiquetas as $e)<span class="badge bg-primary-subtle text-primary me-1">{{ $e->nombre }}</span>@endforeach</dd>
                        <dt class="col-5 text-muted">Fecha del documento</dt><dd class="col-7">{{ $d->fecha_documento?->format('d/m/Y') }}</dd>
                        <dt class="col-5 text-muted">Emisor / autor</dt><dd class="col-7">{{ $d->emisor ?: '—' }}</dd>
                        <dt class="col-5 text-muted">Destinatario</dt><dd class="col-7">{{ $d->destinatario ?: '—' }}</dd>
                        <dt class="col-5 text-muted">Tercero</dt><dd class="col-7">{{ $d->tercero ?: '—' }}</dd>
                        <dt class="col-5 text-muted">Referencia externa</dt><dd class="col-7">{{ $d->referencia_externa ?: '—' }}</dd>
                        <dt class="col-5 text-muted">Vencimiento</dt>
                        <dd class="col-7">
                            {{ $d->fecha_vencimiento?->format('d/m/Y') ?? '—' }}
                            @if ($d->fecha_vencimiento && $d->fecha_vencimiento->isPast())<span class="badge bg-danger-subtle text-danger">Vencido</span>@endif
                        </dd>
                        <dt class="col-5 text-muted">Retención</dt><dd class="col-7">{{ $d->retencion_anios !== null ? $d->retencion_anios . ' año(s)' : '—' }}</dd>
                        @if ($d->observaciones)<dt class="col-5 text-muted">Observaciones</dt><dd class="col-7">{{ $d->observaciones }}</dd>@endif
                        <dt class="col-5 text-muted">Registrado por</dt><dd class="col-7">{{ $d->autor?->name ?? '—' }} · {{ $d->created_at?->format('d/m/Y H:i') }}</dd>
                        @php($idx = $vigente?->metadatos['indexacion'] ?? null)
                        @php($colorIdx = ['pendiente' => 'secondary', 'procesando' => 'info', 'indexado' => 'success', 'error' => 'danger'][$d->estado_indexacion] ?? 'secondary')
                        <dt class="col-5 text-muted">Indexación</dt>
                        <dd class="col-7">
                            <span class="badge bg-{{ $colorIdx }}-subtle text-{{ $colorIdx }} text-capitalize" id="calEstadoIndexacion">{{ $d->estado_indexacion }}</span>
                            @if ($d->estado_indexacion === 'indexado' && $idx)
                                <div class="small text-muted mt-1">
                                    {{ $idx['paginas'] ?? 0 }} pág. · {{ $idx['fragmentos'] ?? 0 }} fragmentos
                                    @if (!empty($idx['paginas_ocr'])) · {{ $idx['paginas_ocr'] }} por OCR @endif
                                </div>
                            @endif
                            @if ($d->estado_indexacion === 'error' && $d->error_indexacion)
                                <div class="small text-danger mt-1">{{ $d->error_indexacion }}</div>
                            @endif
                            @if ($d->estado_indexacion === 'indexado' && !empty($idx['aviso']))
                                <div class="small text-warning-emphasis mt-1"><i class="bi bi-exclamation-triangle"></i> {{ $idx['aviso'] }}</div>
                            @endif
                            @if ($puede['editar'] && in_array($d->estado_indexacion, ['error', 'indexado', 'pendiente'], true))
                                <form method="POST" action="{{ route('calidad.documentos.reindexar', $d) }}" class="mt-1">
                                    @csrf
                                    <button class="btn btn-link btn-sm p-0"><i class="bi bi-arrow-repeat"></i> Reprocesar</button>
                                </form>
                            @endif
                        </dd>
                    </dl>
                </div>
            </div>

            {{-- VERSIONES --}}
            <div class="card mb-3">
                <div class="card-header py-2"><strong class="small">Versiones</strong></div>
                <ul class="list-group list-group-flush small">
                    @foreach ($d->versiones as $v)
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <span>
                                <strong>v{{ $v->version }}</strong> · {{ $v->nombre_original }}
                                <span class="text-muted">· {{ $v->tamano_legible }}{{ $v->paginas ? ' · ' . $v->paginas . ' pág.' : '' }} · {{ $v->autor?->name }} · {{ $v->created_at?->format('d/m/Y H:i') }}</span>
                            </span>
                            @if ($puede['descargar'])
                                <a href="{{ $urls[$v->id] }}" class="btn btn-sm btn-light" title="Descargar v{{ $v->version }}"><i class="bi bi-download"></i></a>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>

            {{-- HISTORIAL --}}
            @if ($d->historial->isNotEmpty())
                <div class="card">
                    <div class="card-header py-2"><strong class="small">Historial de cambios</strong></div>
                    <ul class="list-group list-group-flush small" style="max-height: 18rem; overflow:auto">
                        @foreach ($d->historial as $h)
                            <li class="list-group-item">
                                <span class="text-muted">{{ $h->created_at?->format('d/m/Y H:i') }} · {{ $h->usuario?->name ?? 'Sistema' }}</span><br>
                                <strong>{{ str_replace('_', ' ', $h->campo) }}</strong>:
                                <span class="text-decoration-line-through text-muted">{{ \Illuminate\Support\Str::limit($h->valor_anterior ?? '—', 80) }}</span>
                                → {{ \Illuminate\Support\Str::limit($h->valor_nuevo ?? '—', 80) }}
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>
    </div>

    @if ($puede['version'])
        <div class="modal fade" id="calModalVersion" tabindex="-1" aria-labelledby="calModalVersionTitulo" aria-hidden="true">
            <div class="modal-dialog"><form class="modal-content" method="POST" action="{{ route('calidad.documentos.nueva-version', $d) }}" enctype="multipart/form-data">
                @csrf
                <div class="modal-header"><h5 class="modal-title" id="calModalVersionTitulo">Subir nueva versión</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button></div>
                <div class="modal-body">
                    <p class="small text-muted">Se conserva el radicado <strong>{{ $d->radicado }}</strong> y quedará como versión {{ $d->version_actual + 1 }}. Las versiones anteriores siguen disponibles.</p>
                    <label class="form-label" for="calArchivoVersion">PDF</label>
                    <input type="file" name="archivo" id="calArchivoVersion" accept="application/pdf,.pdf" class="form-control" required>
                    <label class="form-label mt-3" for="calNotaVersion">Nota del cambio (opcional)</label>
                    <input name="nota" id="calNotaVersion" maxlength="255" class="form-control" placeholder="Ej.: actualización de firmas">
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
                    <button class="btn btn-primary">Subir versión</button></div>
            </form></div>
        </div>
    @endif

    @include('calidad.partials.mensajes')
</x-base-layout>
