<x-base-layout>
    <div class="row mb-4 align-items-end">
        <div class="col-md-8">
            <h2 class="fw-bold text-dark mb-1">Tipos de permiso laboral</h2>
            <p class="text-muted mb-0">Catálogo que ve el colaborador al solicitar. Un tipo con solicitudes no se elimina: se desactiva.</p>
        </div>
        <div class="col-md-4 text-md-end">
            <button type="button" class="btn btn-primary px-4" onclick="abrirTipo(null)">
                <i class="bi bi-plus-circle"></i> Nuevo tipo
            </button>
        </div>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4">Orden</th>
                        <th>Nombre</th>
                        <th class="text-center">Exige soporte</th>
                        <th class="text-center">Remunerado sugerido</th>
                        <th class="text-center">Solicitudes</th>
                        <th class="text-center">Estado</th>
                        <th class="text-end pe-4">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($tipos as $tipo)
                        <tr class="{{ $tipo->activo ? '' : 'text-muted' }}">
                            <td class="ps-4">{{ $tipo->orden }}</td>
                            <td>
                                <div class="fw-bold">{{ $tipo->nombre }}</div>
                                @if ($tipo->descripcion)<div class="small text-muted">{{ $tipo->descripcion }}</div>@endif
                            </td>
                            <td class="text-center">{!! $tipo->requiere_soporte ? '<i class="bi bi-check-lg text-success"></i>' : '—' !!}</td>
                            <td class="text-center">{{ $tipo->remunerado_sugerido ? 'Sí' : 'No' }}</td>
                            <td class="text-center">{{ $tipo->solicitudes_count }}</td>
                            <td class="text-center">
                                <span class="badge {{ $tipo->activo ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' }}">{{ $tipo->activo ? 'Activo' : 'Inactivo' }}</span>
                            </td>
                            <td class="text-end pe-4 text-nowrap">
                                <button type="button" class="btn btn-sm btn-outline-primary" data-tipo="{{ json_encode($tipo->only('id', 'nombre', 'descripcion', 'orden', 'requiere_soporte', 'remunerado_sugerido', 'activo')) }}" onclick="abrirTipo(JSON.parse(this.dataset.tipo))">
                                    <i class="bi bi-pencil"></i>
                                </button>
                                <form action="{{ route('sgrh.permiso.tipo.destroy', $tipo) }}" method="POST" class="d-inline"
                                      onsubmit="return confirm(@json($tipo->solicitudes_count ? '¿Desactivar este tipo? Tiene solicitudes, así que no se elimina.' : '¿Eliminar este tipo de permiso?'));">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="{{ $tipo->solicitudes_count ? 'Desactivar' : 'Eliminar' }}" @disabled(!$tipo->activo && $tipo->solicitudes_count)>
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="py-5 text-center text-muted">No hay tipos de permiso.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="modal fade" id="modalTipo" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST" id="formTipo" action="{{ route('sgrh.permiso.tipo.store') }}">
                    @csrf
                    <input type="hidden" name="_method" id="tipoMetodo" value="POST">
                    <div class="modal-header">
                        <h5 class="modal-title" id="tipoTitulo">Nuevo tipo de permiso</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label fw-bold small text-uppercase">Nombre</label>
                            <input type="text" name="nombre" id="tipoNombre" class="form-control" maxlength="120" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold small text-uppercase">Descripción (opcional)</label>
                            <textarea name="descripcion" id="tipoDescripcion" class="form-control" rows="2" maxlength="500"></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold small text-uppercase">Orden en la lista</label>
                            <input type="number" name="orden" id="tipoOrden" class="form-control" min="0" max="9999" value="0">
                        </div>
                        <div class="form-check mb-2">
                            <input type="checkbox" name="requiere_soporte" id="tipoSoporte" class="form-check-input" value="1" checked>
                            <label class="form-check-label" for="tipoSoporte">Exige soporte (Talento Humano no aprueba sin el archivo)</label>
                        </div>
                        <div class="form-check mb-2">
                            <input type="checkbox" name="remunerado_sugerido" id="tipoRemunerado" class="form-check-input" value="1" checked>
                            <label class="form-check-label" for="tipoRemunerado">Remunerado por defecto (Talento Humano puede cambiarlo al aprobar)</label>
                        </div>
                        <div class="form-check">
                            <input type="checkbox" name="activo" id="tipoActivo" class="form-check-input" value="1" checked>
                            <label class="form-check-label" for="tipoActivo">Activo (visible al solicitar)</label>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary">Guardar</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @push('scripts')
        <script>
            const urlTipoStore = @json(route('sgrh.permiso.tipo.store'));
            const urlTipoUpdate = @json(route('sgrh.permiso.tipo.update', ['tipo' => '__ID__']));
            function abrirTipo(t) {
                const f = document.getElementById('formTipo');
                f.action = t ? urlTipoUpdate.replace('__ID__', t.id) : urlTipoStore;
                document.getElementById('tipoMetodo').value = t ? 'PUT' : 'POST';
                document.getElementById('tipoTitulo').textContent = t ? 'Editar tipo de permiso' : 'Nuevo tipo de permiso';
                document.getElementById('tipoNombre').value = t ? t.nombre : '';
                document.getElementById('tipoDescripcion').value = t ? (t.descripcion || '') : '';
                document.getElementById('tipoOrden').value = t ? t.orden : 0;
                document.getElementById('tipoSoporte').checked = t ? !!t.requiere_soporte : true;
                document.getElementById('tipoRemunerado').checked = t ? !!t.remunerado_sugerido : true;
                document.getElementById('tipoActivo').checked = t ? !!t.activo : true;
                bootstrap.Modal.getOrCreateInstance(document.getElementById('modalTipo')).show();
            }
        </script>
    @endpush
    @include('sgrh.permiso._toast')
</x-base-layout>
