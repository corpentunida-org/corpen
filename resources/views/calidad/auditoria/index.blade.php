<x-base-layout>
    @php($f = $filtros)

    <div class="row mb-3 align-items-end">
        <div class="col-md-8">
            <h2 class="fw-bold text-dark mb-1">Auditoría del módulo</h2>
            <p class="text-muted mb-0">
                Accesos, descargas, búsquedas y cambios de documentos, carpetas, áreas y catálogos. Solo consulta.
                @if ($documento)
                    <br>Mostrando el documento <strong>{{ $documento->radicado }}</strong> · {{ $documento->titulo }}.
                @endif
            </p>
        </div>
    </div>

    <form method="GET" action="{{ route('calidad.auditoria.index') }}" class="card mb-3">
        <div class="card-body row g-2 align-items-end">
            @if (!empty($f['documento_id']))<input type="hidden" name="documento_id" value="{{ $f['documento_id'] }}">@endif
            <div class="col-md-3">
                <label class="form-label small mb-1" for="audAccion">Acción</label>
                <select name="accion" id="audAccion" class="form-select form-select-sm">
                    <option value="">Todas</option>
                    <optgroup label="Grupos">
                        @foreach ($grupos as $k => $n)
                            <option value="{{ $k }}" @selected(($f['accion'] ?? '') === $k)>{{ $n }}</option>
                        @endforeach
                    </optgroup>
                    <optgroup label="Acciones">
                        @foreach ($acciones as $k => $n)
                            <option value="{{ $k }}" @selected(($f['accion'] ?? '') === $k)>{{ $n }}</option>
                        @endforeach
                    </optgroup>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small mb-1" for="audUsuario">Usuario</label>
                <input type="text" name="usuario" id="audUsuario" value="{{ $f['usuario'] ?? '' }}" class="form-control form-control-sm" placeholder="Nombre o correo">
            </div>
            <div class="col-md-2">
                <label class="form-label small mb-1" for="audRadicado">Radicado</label>
                <input type="text" name="radicado" id="audRadicado" value="{{ $f['radicado'] ?? '' }}" class="form-control form-control-sm">
            </div>
            <div class="col-md-3">
                <label class="form-label small mb-1">Fecha</label>
                <div class="input-group input-group-sm">
                    <input type="date" name="desde" value="{{ $f['desde'] ?? '' }}" class="form-control @error('desde') is-invalid @enderror" aria-label="Desde">
                    <input type="date" name="hasta" value="{{ $f['hasta'] ?? '' }}" class="form-control @error('hasta') is-invalid @enderror" aria-label="Hasta">
                </div>
                @error('hasta')<div class="text-danger small">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-1">
                <label class="form-label small mb-1" for="audIp">IP</label>
                <input type="text" name="ip" id="audIp" value="{{ $f['ip'] ?? '' }}" class="form-control form-control-sm">
            </div>
            <div class="col-md-1 d-flex gap-1">
                <button class="btn btn-primary btn-sm w-100" type="submit" aria-label="Filtrar"><i class="bi bi-funnel"></i></button>
                <a class="btn btn-light btn-sm" href="{{ route('calidad.auditoria.index') }}" aria-label="Limpiar"><i class="bi bi-x"></i></a>
            </div>
        </div>
    </form>

    <div class="card">
        <div class="card-header py-2 small text-muted">{{ number_format($registros->total(), 0, ',', '.') }} {{ $registros->total() === 1 ? 'registro' : 'registros' }}</div>
        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle mb-0 small">
                <thead class="table-light">
                    <tr><th>Fecha</th><th>Usuario</th><th>Acción</th><th>Documento / carpeta</th><th>Detalle</th><th>IP</th></tr>
                </thead>
                <tbody>
                    @forelse ($registros as $r)
                        <tr>
                            <td class="text-nowrap">{{ $r->created_at?->format('d/m/Y H:i:s') }}</td>
                            <td>{{ $r->usuario?->name ?? ($r->user_id ? '#' . $r->user_id : 'Sistema') }}</td>
                            <td><span class="badge bg-light text-dark border">{{ $acciones[$r->accion] ?? $r->accion }}</span></td>
                            <td>
                                @if ($r->documento)
                                    @if ($r->documento->trashed())
                                        <span title="Documento eliminado">{{ $r->documento->radicado }} <span class="badge bg-secondary-subtle text-secondary">eliminado</span></span>
                                    @else
                                        <a href="{{ route('calidad.documentos.show', $r->documento) }}">{{ $r->documento->radicado }}</a>
                                    @endif
                                @elseif ($r->documento_id)
                                    <span class="text-muted">#{{ $r->documento_id }}</span>
                                @endif
                                @if ($r->carpeta)
                                    <div class="text-muted"><i class="bi bi-folder"></i> {{ $r->carpeta->nombre }}</div>
                                @endif
                            </td>
                            <td style="max-width: 28rem">
                                @if ($r->detalle)
                                    <details>
                                        <summary class="text-truncate">{{ \Illuminate\Support\Str::limit(json_encode($r->detalle, JSON_UNESCAPED_UNICODE), 80) }}</summary>
                                        <pre class="mb-0 mt-1 small bg-light p-2 rounded" style="white-space: pre-wrap">{{ json_encode($r->detalle, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>
                                    </details>
                                @endif
                            </td>
                            <td class="text-nowrap">{{ $r->ip }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">No hay registros con esos filtros.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-3">{{ $registros->links() }}</div>

    @include('calidad.partials.mensajes')
</x-base-layout>
