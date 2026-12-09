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

    {{-- Mapa de procesos: tipo de proceso → proceso → subproceso --}}
    @php
        // Filas que ocupa cada tipo / proceso en la tabla (un subproceso por fila).
        $filasProceso = fn ($p) => max(1, $p->hijos->count());
        $filasTipo = fn ($t) => max(1, $t->hijos->sum(fn ($p) => $filasProceso($p)));
    @endphp
    <div class="card mb-4" id="mapa-procesos">
        <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <h5 class="mb-0">Mapa de procesos</h5>
                <small class="text-muted">Tipos de proceso, procesos y subprocesos de la entidad.</small>
            </div>
            <div class="d-flex gap-2">
                <button type="button" class="btn btn-sm btn-light" data-bs-toggle="collapse" data-bs-target="#calMapaCuerpo" aria-expanded="true">
                    <i class="bi bi-arrows-collapse"></i> Mostrar / ocultar
                </button>
                <button type="button" class="btn btn-sm btn-primary js-proc-nuevo" data-padre="" data-nivel="tipo de proceso" data-padre-nombre="">
                    <i class="bi bi-plus-lg"></i> Tipo de proceso
                </button>
            </div>
        </div>
        <div class="collapse show" id="calMapaCuerpo">
            <div class="table-responsive">
                <table class="table table-bordered align-middle mb-0 cal-mapa">
                    <thead>
                        <tr>
                            <th style="width: 30%">Tipo de proceso</th>
                            <th style="width: 32%">Proceso</th>
                            <th>Subproceso</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($procesos as $tipo)
                            @php $primeraDelTipo = true; $grupo = $loop->index % 5; @endphp
                            @foreach ($tipo->hijos->isEmpty() ? [null] : $tipo->hijos as $proc)
                                @foreach ($proc && $proc->hijos->isNotEmpty() ? $proc->hijos : [null] as $sub)
                                    <tr class="cal-grupo-{{ $grupo }} {{ $primeraDelTipo ? 'cal-grupo-inicio' : '' }}">
                                        @if ($primeraDelTipo)
                                            <td rowspan="{{ $filasTipo($tipo) }}" class="cal-tipo text-center">
                                                @include('calidad.areas._proceso_celda', ['p' => $tipo, 'hijo' => 'proceso'])
                                            </td>
                                            @php $primeraDelTipo = false; @endphp
                                        @endif
                                        @if ($loop->first)
                                            <td rowspan="{{ $proc ? $filasProceso($proc) : 1 }}">
                                                @if ($proc)
                                                    @include('calidad.areas._proceso_celda', ['p' => $proc, 'hijo' => 'subproceso'])
                                                @else
                                                    <span class="text-muted small">Sin procesos</span>
                                                @endif
                                            </td>
                                        @endif
                                        <td>
                                            @if ($sub)
                                                @include('calidad.areas._proceso_celda', ['p' => $sub, 'hijo' => null])
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            @endforeach
                        @empty
                            <tr><td colspan="3" class="text-center text-muted py-4">Aún no hay tipos de proceso. Agrega el primero.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Modal: agregar / editar un elemento del mapa --}}
    <div class="modal fade" id="calModalProceso" tabindex="-1" aria-labelledby="calModalProcesoTitulo" aria-hidden="true">
        <div class="modal-dialog">
            <form class="modal-content" method="POST" id="calFormProceso" action="{{ route('calidad.areas.procesos.store') }}">
                @csrf
                <input type="hidden" name="_method" id="calProcMetodo" value="POST">
                <input type="hidden" name="padre_id" id="calProcPadre">
                <input type="hidden" name="area" value="{{ $areaSel?->id }}">
                <div class="modal-header">
                    <h5 class="modal-title" id="calModalProcesoTitulo">Agregar</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <p class="small text-muted mb-2" id="calProcContexto"></p>
                    <label class="form-label" for="calProcNombre">Nombre</label>
                    <input type="text" name="nombre" id="calProcNombre" class="form-control text-uppercase" maxlength="150" required>
                    <div class="form-check form-switch mt-3 d-none" id="calProcActivoBox">
                        <input class="form-check-input" type="checkbox" name="activo" value="1" id="calProcActivo">
                        <label class="form-check-label" for="calProcActivo">Activo</label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" form="calFormProcesoEliminar" class="btn btn-outline-danger me-auto d-none" id="calProcEliminar">
                        <i class="bi bi-trash"></i> Eliminar
                    </button>
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Guardar</button>
                </div>
            </form>
        </div>
    </div>
    <form method="POST" id="calFormProcesoEliminar" class="d-none"
          onsubmit="return confirm('¿Eliminar este elemento del mapa de procesos? Si solo quieres dejar de usarlo, desactívalo.')">
        @csrf @method('DELETE')
        <input type="hidden" name="area" value="{{ $areaSel?->id }}">
    </form>

    <div class="row g-3">
        {{-- Lista de áreas --}}
        <div class="col-lg-4">
            <div class="card">
                <div class="list-group list-group-flush">
                    @foreach ($areas as $a)
                        <a href="{{ route('calidad.areas.index', ['area' => $a->id]) }}"
                           class="list-group-item list-group-item-action d-flex justify-content-between align-items-center {{ $areaSel?->id === $a->id ? 'active' : '' }}">
                            <span>
                                <strong>{{ $a->codigo ?: '—' }}</strong> · {{ $a->nombre }}
                                <small class="d-block {{ $areaSel?->id === $a->id ? 'text-white-50' : 'text-muted' }}" style="font-size: .72rem">
                                    {{ $a->calidadProceso?->ruta ?? 'Sin proceso asignado' }}
                                </small>
                            </span>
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

                        {{-- Proceso del área: tipo → proceso (obligatorio) → subproceso (si aplica) --}}
                        @php
                            $cadenaArea = $areaSel->calidadProceso?->cadena() ?? [];
                            $selTipo = $cadenaArea[0]->id ?? null;
                            $selProc = $cadenaArea[1]->id ?? null;
                            $selSub  = $cadenaArea[2]->id ?? null;
                            // Para las listas: activos, más lo que el área ya tiene aunque esté inactivo.
                            $opcionesMapa = $procesos->filter(fn ($t) => $t->activo || $t->id === $selTipo)->map(fn ($t) => [
                                'id' => $t->id, 'nombre' => $t->nombre,
                                'procesos' => $t->hijos->filter(fn ($p) => $p->activo || $p->id === $selProc)->map(fn ($p) => [
                                    'id' => $p->id, 'nombre' => $p->nombre,
                                    'subprocesos' => $p->hijos->filter(fn ($s) => $s->activo || $s->id === $selSub)
                                        ->map(fn ($s) => ['id' => $s->id, 'nombre' => $s->nombre])->values(),
                                ])->values(),
                            ])->values();
                        @endphp
                        <form method="POST" action="{{ route('calidad.areas.proceso', $areaSel) }}" class="row g-2 align-items-end mt-2 pt-3 border-top" id="calFormProcesoArea">
                            @csrf @method('PATCH')
                            <div class="col-md-4">
                                <label class="form-label small mb-1" for="calAreaTipo">Tipo de proceso</label>
                                <select id="calAreaTipo" class="form-select form-select-sm"></select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small mb-1" for="calAreaProc">Proceso</label>
                                <select name="proceso_id" id="calAreaProc" class="form-select form-select-sm"></select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small mb-1" for="calAreaSub">Subproceso <span class="text-muted">(si aplica)</span></label>
                                <select name="subproceso_id" id="calAreaSub" class="form-select form-select-sm"></select>
                            </div>
                            <div class="col-md-1">
                                <button class="btn btn-sm btn-outline-primary w-100" title="Guardar proceso del área"><i class="bi bi-check-lg"></i></button>
                            </div>
                        </form>
                        <script type="application/json" id="calMapaOpciones">{!! json_encode(['mapa' => $opcionesMapa, 'tipo' => $selTipo, 'proceso' => $selProc, 'sub' => $selSub], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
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

    @push('style')
        <style>
            /* Mapa de procesos: cada tipo de proceso es un bloque con su color */
            .cal-mapa { border-collapse: separate; border-spacing: 0; }
            .cal-mapa thead th { background: #8fd0ec; color: #0f172a; text-transform: uppercase; font-size: .78rem; padding: .55rem .9rem !important; }
            .cal-mapa td { font-size: .85rem; padding: .4rem .9rem !important; vertical-align: middle; border-color: #e2e8f0; }
            .cal-mapa tbody tr.cal-grupo-inicio > td { border-top: 3px solid var(--g-borde); }
            .cal-mapa tbody tr > td:not(.cal-tipo) { background: var(--g-tinte); }
            .cal-mapa td.cal-tipo { background: var(--g-fondo); color: var(--g-texto); border-left: 6px solid var(--g-borde); font-size: .9rem; letter-spacing: .02em; }
            .cal-mapa td.cal-tipo .fw-semibold { font-weight: 700 !important; }
            .cal-mapa tr > td:last-child { border-right: 6px solid var(--g-borde); }
            .cal-grupo-0 { --g-borde: #2563eb; --g-fondo: #dbeafe; --g-tinte: #f5f9ff; --g-texto: #1e3a8a; } /* azul */
            .cal-grupo-1 { --g-borde: #16a34a; --g-fondo: #dcfce7; --g-tinte: #f6fdf8; --g-texto: #14532d; } /* verde */
            .cal-grupo-2 { --g-borde: #d97706; --g-fondo: #fef3c7; --g-tinte: #fffcf3; --g-texto: #78350f; } /* ámbar */
            .cal-grupo-3 { --g-borde: #7c3aed; --g-fondo: #ede9fe; --g-tinte: #faf8ff; --g-texto: #4c1d95; } /* violeta */
            .cal-grupo-4 { --g-borde: #db2777; --g-fondo: #fce7f3; --g-tinte: #fff7fb; --g-texto: #831843; } /* rosa */
            .cal-mapa .cal-proc-acciones { display: inline-flex; align-items: center; gap: .1rem; opacity: .35; transition: opacity .15s; }
            .cal-mapa td:hover .cal-proc-acciones { opacity: 1; }
        </style>
    @endpush

    @push('scripts')
        <script>
            // Mapa de procesos: un solo modal para agregar (en el nivel de abajo) y editar.
            (function () {
                const modalEl = document.getElementById('calModalProceso');
                if (!modalEl) return;
                const form = document.getElementById('calFormProceso');
                const metodo = document.getElementById('calProcMetodo');
                const padre = document.getElementById('calProcPadre');
                const titulo = document.getElementById('calModalProcesoTitulo');
                const contexto = document.getElementById('calProcContexto');
                const nombre = document.getElementById('calProcNombre');
                const activoBox = document.getElementById('calProcActivoBox');
                const activo = document.getElementById('calProcActivo');
                const btnEliminar = document.getElementById('calProcEliminar');
                const formEliminar = document.getElementById('calFormProcesoEliminar');
                const urlStore = @json(route('calidad.areas.procesos.store'));
                const urlItem = @json(route('calidad.areas.procesos.update', '__ID__'));
                const mostrar = () => bootstrap.Modal.getOrCreateInstance(modalEl).show();

                document.querySelectorAll('.js-proc-nuevo').forEach(function (b) {
                    b.addEventListener('click', function () {
                        form.action = urlStore;
                        metodo.value = 'POST';
                        padre.value = b.dataset.padre;
                        titulo.textContent = 'Agregar ' + b.dataset.nivel;
                        contexto.textContent = b.dataset.padreNombre ? 'Dentro de: ' + b.dataset.padreNombre : '';
                        nombre.value = '';
                        activoBox.classList.add('d-none');
                        btnEliminar.classList.add('d-none');
                        mostrar();
                    });
                });

                document.querySelectorAll('.js-proc-editar').forEach(function (b) {
                    b.addEventListener('click', function () {
                        const url = urlItem.replace('__ID__', b.dataset.id);
                        form.action = url;
                        formEliminar.action = url;
                        metodo.value = 'PATCH';
                        padre.value = '';
                        titulo.textContent = 'Editar ' + b.dataset.nivel;
                        contexto.textContent = '';
                        nombre.value = b.dataset.nombre;
                        activo.checked = b.dataset.activo === '1';
                        activoBox.classList.remove('d-none');
                        // Solo se elimina lo que no tiene elementos debajo; lo demás se desactiva.
                        btnEliminar.classList.toggle('d-none', b.dataset.hijos !== '0');
                        mostrar();
                    });
                });

                modalEl.addEventListener('shown.bs.modal', () => nombre.focus());
            })();

            // Proceso del área: listas en cascada tipo → proceso → subproceso.
            (function () {
                const datos = document.getElementById('calMapaOpciones');
                if (!datos) return;
                const { mapa, tipo, proceso, sub } = JSON.parse(datos.textContent);
                const selTipo = document.getElementById('calAreaTipo');
                const selProc = document.getElementById('calAreaProc');
                const selSub = document.getElementById('calAreaSub');

                const llenar = (sel, items, vacio, elegido) => {
                    sel.innerHTML = '';
                    sel.add(new Option(vacio, ''));
                    items.forEach(i => sel.add(new Option(i.nombre, i.id, false, i.id === elegido)));
                    sel.disabled = items.length === 0;
                };
                const tipoActual = () => mapa.find(t => t.id === Number(selTipo.value));
                const procActual = () => (tipoActual()?.procesos ?? []).find(p => p.id === Number(selProc.value));

                const alCambiarProc = (elegido) => {
                    const subs = procActual()?.subprocesos ?? [];
                    llenar(selSub, subs, subs.length ? '— Ninguno —' : 'No tiene subprocesos', elegido);
                };
                const alCambiarTipo = (elegidoProc, elegidoSub) => {
                    llenar(selProc, tipoActual()?.procesos ?? [], selTipo.value ? '— Elige el proceso —' : '— Elige primero el tipo —', elegidoProc);
                    alCambiarProc(elegidoSub);
                };

                llenar(selTipo, mapa, '— Sin proceso —', tipo);
                alCambiarTipo(proceso, sub);
                selTipo.addEventListener('change', () => alCambiarTipo(null, null));
                selProc.addEventListener('change', () => alCambiarProc(null));

                document.getElementById('calFormProcesoArea').addEventListener('submit', function (e) {
                    if (selTipo.value && !selProc.value) {
                        e.preventDefault();
                        toastr.error('Elige el proceso del área (o deja el tipo en «Sin proceso» para quitarlo).');
                    }
                });
            })();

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
