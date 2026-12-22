<x-base-layout>
    <div class="row mb-4 align-items-end">
        <div class="col-md-8">
            <h2 class="fw-bold text-dark mb-1">Aprobar permisos</h2>
            <p class="text-muted mb-0">{{ $esTh ? 'Talento Humano: todos los colaboradores.' : ($verTodos ? 'Todos los colaboradores (solo consulta).' : 'Permisos de tu equipo.') }}</p>
        </div>
        <div class="col-md-4 text-md-end">
            @if ($esTh)
                <a href="{{ route('sgrh.permiso.solicitud.create') }}" class="btn btn-outline-primary"><i class="bi bi-plus-circle"></i> Registrar a nombre de un colaborador</a>
            @endif
        </div>
    </div>

    <form method="GET" class="card mb-3">
        <div class="card-body row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small text-uppercase fw-bold">Estado</label>
                <select name="estado" class="form-select" onchange="this.form.submit()">
                    <option value="pendientes" @selected($estado === 'pendientes')>Todos los pendientes</option>
                    @foreach (\App\Models\Sgrh\PermisoSolicitud::ESTADOS as $clave => $texto)
                        <option value="{{ $clave }}" @selected($estado === $clave)>{{ $texto }}</option>
                    @endforeach
                    <option value="todos" @selected($estado === 'todos')>Todos</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small text-uppercase fw-bold">Tipo</label>
                <select name="tipo" class="form-select">
                    <option value="">Todos</option>
                    @foreach ($tipos as $t)
                        <option value="{{ $t->id }}" @selected(request('tipo') == $t->id)>{{ $t->nombre }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small text-uppercase fw-bold">Desde</label>
                <input type="date" name="desde" class="form-control" value="{{ request('desde') }}">
            </div>
            <div class="col-md-2">
                <label class="form-label small text-uppercase fw-bold">Hasta</label>
                <input type="date" name="hasta" class="form-control" value="{{ request('hasta') }}">
            </div>
            <div class="col-md-2"><button class="btn btn-primary w-100"><i class="bi bi-funnel"></i> Filtrar</button></div>
        </div>
    </form>

    <div class="card">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4">#</th>
                        <th>Colaborador</th>
                        <th>Tipo</th>
                        <th>Fechas</th>
                        <th>Duración</th>
                        <th class="text-center">Soporte</th>
                        <th class="text-center">Estado</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($solicitudes as $s)
                        <tr>
                            <td class="ps-4"><a href="{{ route('sgrh.permiso.solicitud.show', $s) }}" class="fw-bold">#{{ $s->id }}</a></td>
                            <td><a href="{{ route('sgrh.permiso.solicitud.show', $s) }}">{{ $s->empleado->nombre_apellidos }}</a></td>
                            <td>{{ $s->tipo->nombre }}</td>
                            <td>{{ $s->fechas_texto }}</td>
                            <td class="small">{{ $s->duracion_texto }}</td>
                            <td class="text-center">
                                @if ($s->soporte_ruta)<a href="{{ route('sgrh.permiso.solicitud.soporte', $s) }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-success py-0 px-2" title="{{ $s->soporte_nombre ?: 'Ver soporte' }}"><i class="bi bi-paperclip"></i> Ver</a>
                                @elseif ($s->tipo->requiere_soporte)<span class="badge bg-warning-subtle text-warning">Falta</span>
                                @else — @endif
                            </td>
                            <td class="text-center">@include('sgrh.permiso._estado', ['s' => $s])</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="py-5 text-center text-muted">No hay permisos con este filtro.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($solicitudes->hasPages())
            <div class="card-footer bg-white border-top py-3 px-4">{{ $solicitudes->links() }}</div>
        @endif
    </div>
    @include('sgrh.permiso._toast')
</x-base-layout>
