<x-base-layout>
    <div class="row mb-4 align-items-end">
        <div class="col-md-8">
            <h2 class="fw-bold text-dark mb-1">Mis permisos</h2>
            <p class="text-muted mb-0">{{ $empleado?->nombre_completo ?? 'Tu usuario no está vinculado a un colaborador.' }}</p>
        </div>
        <div class="col-md-4 text-md-end">
            @can('sgrh.permiso.solicitud.store')
                <a href="{{ route('sgrh.permiso.solicitud.create') }}" class="btn btn-primary px-4"><i class="bi bi-plus-circle"></i> Solicitar permiso</a>
            @endcan
        </div>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4">#</th>
                        <th>Tipo</th>
                        <th>Fechas</th>
                        <th>Duración</th>
                        <th class="text-center">Soporte</th>
                        <th class="text-center">Estado</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($solicitudes ?? [] as $s)
                        <tr>
                            <td class="ps-4"><a href="{{ route('sgrh.permiso.solicitud.show', $s) }}" class="fw-bold">#{{ $s->id }}</a></td>
                            <td>{{ $s->tipo->nombre }}</td>
                            <td><a href="{{ route('sgrh.permiso.solicitud.show', $s) }}">{{ $s->fechas_texto }}</a></td>
                            <td class="small">{{ $s->duracion_texto }}</td>
                            <td class="text-center">
                                @if ($s->soporte_ruta)<a href="{{ route('sgrh.permiso.solicitud.soporte', $s) }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-success py-0 px-2" title="{{ $s->soporte_nombre ?: 'Ver soporte' }}"><i class="bi bi-paperclip"></i> Ver</a>
                                @elseif ($s->tipo->requiere_soporte && $s->estaPendiente())<span class="badge bg-warning-subtle text-warning">Falta</span>
                                @else — @endif
                            </td>
                            <td class="text-center">@include('sgrh.permiso._estado', ['s' => $s])</td>
                            <td class="text-end pe-4">
                                @if ($s->esEditable())
                                    <a href="{{ route('sgrh.permiso.solicitud.edit', $s) }}" class="btn btn-sm btn-outline-primary py-0 px-2" title="Editar (nadie lo ha firmado todavía)"><i class="bi bi-pencil"></i> Editar</a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="py-5 text-center text-muted">No tienes permisos registrados.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($solicitudes && $solicitudes->hasPages())
            <div class="card-footer bg-white border-top py-3 px-4">{{ $solicitudes->links() }}</div>
        @endif
    </div>
    @include('sgrh.permiso._toast')
</x-base-layout>
