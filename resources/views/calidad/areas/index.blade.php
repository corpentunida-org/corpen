<x-base-layout>

    <div class="row mb-4 align-items-end">
        <div class="col-md-8">
            <h2 class="fw-bold text-dark mb-1">Usuarios por área</h2>
            <p class="text-muted mb-0">
                Define quién pertenece a cada área y con qué rol. De esto depende qué documentos ve cada persona.
            </p>
        </div>
        <div class="col-md-4 text-md-end mt-3 mt-md-0">
            <a href="{{ route('calidad.inicio') }}" class="btn btn-light"><i class="bi bi-arrow-left"></i> Calidad</a>
        </div>
    </div>

    <div class="row g-3">
        {{-- Lista de áreas --}}
        <div class="col-lg-4">
            <div class="card">
                <div class="list-group list-group-flush">
                    @foreach ($areas as $a)
                        <a href="{{ route('calidad.areas.index', ['area' => $a->id]) }}"
                           class="list-group-item list-group-item-action d-flex justify-content-between align-items-center {{ $areaSel?->id === $a->id ? 'active' : '' }}">
                            <span><strong>{{ $a->codigo ?: '—' }}</strong> · {{ $a->nombre }}</span>
                            <span class="badge rounded-pill {{ $areaSel?->id === $a->id ? 'bg-light text-dark' : 'bg-secondary-subtle text-secondary' }}">{{ $a->miembros_count }}</span>
                        </a>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Detalle del área --}}
        <div class="col-lg-8">
            @if ($areaSel)
                <div class="card mb-3">
                    <div class="card-body">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                            <h5 class="mb-0">{{ $areaSel->nombre }}</h5>
                            <form method="POST" action="{{ route('calidad.areas.codigo', $areaSel) }}" class="d-flex gap-2 align-items-center">
                                @csrf @method('PATCH')
                                <label class="small text-muted mb-0" for="codigo">Código para el radicado</label>
                                <input id="codigo" name="codigo" value="{{ old('codigo', $areaSel->codigo) }}" maxlength="10"
                                       class="form-control form-control-sm text-uppercase" style="width: 7rem" required>
                                <button class="btn btn-sm btn-outline-primary">Guardar</button>
                            </form>
                        </div>
                    </div>
                </div>

                {{-- Asignar usuario --}}
                <div class="card mb-3">
                    <div class="card-body">
                        <h6 class="fw-bold mb-3">Asignar usuario</h6>
                        <form method="POST" action="{{ route('calidad.areas.miembros.store') }}" class="row g-2 align-items-end" id="calFormAsignar">
                            @csrf
                            <input type="hidden" name="area_id" value="{{ $areaSel->id }}">
                            <input type="hidden" name="user_id" id="calUserId" value="{{ old('user_id') }}">
                            <div class="col-md-7 position-relative">
                                <label class="form-label small" for="calBuscarUsuario">Usuario (nombre, correo o cédula)</label>
                                <input type="text" id="calBuscarUsuario" class="form-control" autocomplete="off" placeholder="Escribe al menos 2 letras…">
                                <div id="calSugerencias" class="list-group position-absolute w-100 shadow-sm" style="z-index: 20"></div>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small" for="calRol">Rol</label>
                                <select name="rol" id="calRol" class="form-select">
                                    @foreach ($roles as $r)
                                        <option value="{{ $r }}" @selected(old('rol', 'consulta') === $r) class="text-capitalize">{{ ucfirst($r) }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-2">
                                <button class="btn btn-primary w-100" id="calBtnAsignar" disabled>Asignar</button>
                            </div>
                        </form>
                        <p class="small text-muted mt-2 mb-0">
                            <strong>Consulta:</strong> ve los documentos del área ·
                            <strong>Editor:</strong> además sube y edita documentos del área ·
                            <strong>Responsable:</strong> como editor, y ve también los documentos restringidos del área.
                        </p>
                    </div>
                </div>

                {{-- Miembros --}}
                <div class="card">
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-4">Usuario</th>
                                    <th style="width: 14rem">Rol</th>
                                    <th class="text-end pe-4">Quitar</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($miembros as $m)
                                    <tr>
                                        <td class="ps-4">
                                            <div class="fw-semibold">{{ $m->usuario?->name ?? 'Usuario eliminado' }}</div>
                                            <div class="small text-muted">{{ $m->usuario?->email }}</div>
                                        </td>
                                        <td>
                                            <form method="POST" action="{{ route('calidad.areas.miembros.update', $m) }}">
                                                @csrf @method('PATCH')
                                                <select name="rol" class="form-select form-select-sm" onchange="this.form.submit()">
                                                    @foreach ($roles as $r)
                                                        <option value="{{ $r }}" @selected($m->rol === $r)>{{ ucfirst($r) }}</option>
                                                    @endforeach
                                                </select>
                                            </form>
                                            @if ($m->usuario && in_array($m->rol, \App\Models\Calidad\AreaUsuario::ROLES_EDICION, true)
                                                && !\App\Services\Calidad\CalidadAcceso::puede($m->usuario, \App\Services\Calidad\CalidadAcceso::ESCRIBIR))
                                                <div class="small text-warning-emphasis mt-1" title="Asígnale en la Matriz de Permisos un perfil con calidad.documentos.escribir">
                                                    <i class="bi bi-exclamation-triangle"></i> Solo lectura: su perfil no tiene permiso de escritura
                                                </div>
                                            @endif
                                        </td>
                                        <td class="text-end pe-4">
                                            <form method="POST" action="{{ route('calidad.areas.miembros.destroy', $m) }}"
                                                  onsubmit="return confirm('¿Quitar a esta persona del área? Dejará de ver y editar los documentos del área, también los que subió.')">
                                                @csrf @method('DELETE')
                                                <button class="btn btn-sm btn-outline-danger"><i class="bi bi-x-lg"></i></button>
                                            </form>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="3" class="text-center text-muted py-4">Esta área aún no tiene usuarios asignados.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            @else
                <div class="alert alert-light border">No hay áreas activas en SGRH.</div>
            @endif
        </div>
    </div>

    @include('calidad.partials.mensajes')

    @push('scripts')
        <script>
            (function () {
                const input = document.getElementById('calBuscarUsuario');
                if (!input) return;
                const lista = document.getElementById('calSugerencias');
                const hidden = document.getElementById('calUserId');
                const boton = document.getElementById('calBtnAsignar');
                const url = @json(route('calidad.areas.buscar-usuarios'));
                let temporizador = null;

                input.addEventListener('input', function () {
                    hidden.value = '';
                    boton.disabled = true;
                    clearTimeout(temporizador);
                    const q = input.value.trim();
                    if (q.length < 2) { lista.innerHTML = ''; return; }
                    temporizador = setTimeout(async function () {
                        const r = await fetch(url + '?q=' + encodeURIComponent(q), { headers: { 'Accept': 'application/json' } });
                        const usuarios = r.ok ? await r.json() : [];
                        lista.innerHTML = '';
                        usuarios.forEach(function (u) {
                            const item = document.createElement('button');
                            item.type = 'button';
                            item.className = 'list-group-item list-group-item-action small';
                            item.textContent = u.name + ' · ' + (u.email || '');
                            item.addEventListener('click', function () {
                                hidden.value = u.id;
                                input.value = u.name;
                                lista.innerHTML = '';
                                boton.disabled = false;
                            });
                            lista.appendChild(item);
                        });
                        if (!usuarios.length) {
                            lista.innerHTML = '<div class="list-group-item small text-muted">Sin resultados</div>';
                        }
                    }, 250);
                });
            })();
        </script>
    @endpush
</x-base-layout>
