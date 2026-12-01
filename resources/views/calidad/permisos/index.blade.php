<x-base-layout>
    @php($esDoc = $tipo === 'documento')
    @php($colores = [1 => 'secondary', 2 => 'info', 3 => 'primary', 4 => 'warning', 5 => 'danger'])

    <div class="row mb-3 align-items-end">
        <div class="col-md-8">
            <h2 class="fw-bold text-dark mb-1"><i class="bi bi-shield-lock"></i> Permisos</h2>
            <p class="text-muted mb-0">
                <i class="bi {{ $esDoc ? 'bi-file-earmark-pdf' : 'bi-folder' }}"></i> <strong>{{ $nombre }}</strong>
            </p>
        </div>
        <div class="col-md-4 text-md-end mt-3 mt-md-0">
            <a href="{{ $volver }}" class="btn btn-light"><i class="bi bi-arrow-left"></i> Volver</a>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-xl-8">
            {{-- ORIGEN DE LOS PERMISOS --}}
            <div class="card mb-3">
                <div class="card-body d-flex flex-wrap gap-2 align-items-center justify-content-between">
                    <div>
                        @if ($heredados)
                            <span class="badge bg-info-subtle text-info me-1"><i class="bi bi-diagram-3"></i> Hereda</span>
                            Hereda de: <a href="{{ route('calidad.permisos.index', ['carpeta', $fuente->id]) }}"><strong>{{ $rutaFuente }}</strong></a>
                            <div class="small text-muted">Para cambiarlos aquí, primero deja de heredar (se copian los actuales como punto de partida).</div>
                        @else
                            <span class="badge bg-warning-subtle text-warning-emphasis me-1"><i class="bi bi-lock"></i> Permisos propios</span>
                            {{ $esRaiz ? 'Carpeta raíz: sus permisos siempre son propios.' : 'No hereda de su carpeta.' }}
                        @endif
                    </div>
                    <div>
                        @if ($heredados)
                            <form method="POST" action="{{ route('calidad.permisos.romper', [$tipo, $elemento->id]) }}"
                                  onsubmit="return confirm('¿Dejar de heredar? Se copiarán los permisos actuales y desde ahí se modificarán de forma independiente.')">
                                @csrf
                                <button class="btn btn-sm btn-outline-warning"><i class="bi bi-scissors"></i> Dejar de heredar</button>
                            </form>
                        @elseif (!$esRaiz)
                            <form method="POST" action="{{ route('calidad.permisos.restaurar', [$tipo, $elemento->id]) }}"
                                  onsubmit="return confirm('¿Restaurar la herencia? Se borrarán los permisos propios y volverá a tomar los de su carpeta{{ $esDoc ? '' : ' (también las subcarpetas que heredan de esta)' }}.')">
                                @csrf
                                <button class="btn btn-sm btn-outline-info"><i class="bi bi-arrow-counterclockwise"></i> Restaurar herencia</button>
                            </form>
                        @endif
                    </div>
                </div>
            </div>

            {{-- QUIÉN TIENE ACCESO --}}
            <div class="card mb-3">
                <div class="card-header py-2"><strong class="small">Quién tiene acceso</strong></div>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead class="table-light">
                            <tr><th class="ps-3">Área / usuario</th><th style="width: 13rem">Nivel</th><th>Origen</th>@unless ($heredados)<th class="text-end pe-3">Quitar</th>@endunless</tr>
                        </thead>
                        <tbody>
                            @forelse ($permisos as $p)
                                <tr>
                                    <td class="ps-3">
                                        <i class="bi {{ ['area' => 'bi-people', 'usuario' => 'bi-person', 'todos' => 'bi-globe'][$p->sujeto_type] }} text-muted me-1"></i>
                                        {{ $p->sujeto_nombre }}
                                        @if ($p->sujeto_type === 'usuario' && $p->usuario)<div class="small text-muted">{{ $p->usuario->email }}</div>@endif
                                    </td>
                                    <td>
                                        @if ($heredados)
                                            <span class="badge bg-{{ $colores[$p->nivel] }}-subtle text-{{ $colores[$p->nivel] }}">{{ $p->nivel_nombre }}</span>
                                        @else
                                            <form method="POST" action="{{ route('calidad.permisos.store', [$tipo, $elemento->id]) }}">
                                                @csrf
                                                <input type="hidden" name="sujeto_type" value="{{ $p->sujeto_type }}">
                                                <input type="hidden" name="sujeto_id" value="{{ $p->sujeto_id }}">
                                                <select name="nivel" class="form-select form-select-sm" onchange="this.form.submit()" aria-label="Nivel de {{ $p->sujeto_nombre }}">
                                                    @foreach ($niveles as $n => $nom)
                                                        <option value="{{ $n }}" @selected($p->nivel === $n)>{{ $nom }}</option>
                                                    @endforeach
                                                </select>
                                            </form>
                                        @endif
                                    </td>
                                    <td class="small text-muted">
                                        @if ($heredados)
                                            Heredado de {{ $rutaFuente }}
                                        @else
                                            Directo{{ $p->asignador ? ' · ' . $p->asignador->name : '' }} · {{ $p->updated_at?->format('d/m/Y') }}
                                        @endif
                                    </td>
                                    @unless ($heredados)
                                        <td class="text-end pe-3">
                                            <form method="POST" action="{{ route('calidad.permisos.destroy', [$tipo, $elemento->id, $p->id]) }}"
                                                  onsubmit="return confirm('¿Quitar el acceso de {{ addslashes($p->sujeto_nombre) }}?')">
                                                @csrf @method('DELETE')
                                                <button class="btn btn-sm btn-outline-danger" aria-label="Quitar"><i class="bi bi-x-lg"></i></button>
                                            </form>
                                        </td>
                                    @endunless
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-center text-muted py-4">Nadie tiene permisos asignados aquí.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="card-footer small text-muted">
                    @if ($esDoc)
                        <i class="bi bi-info-circle"></i> El área propietaria (<strong>{{ $elemento->area?->codigo }}</strong>) siempre conserva acceso:
                        sus editores y responsables al menos <em>Editar</em>, y sus miembros de consulta al menos <em>Descargar</em>.
                    @endif
                    El Administrador documental tiene acceso total (queda auditado). Lo que llega por un área se limita según el rol
                    de la persona en ella (consulta: hasta Descargar · editor: hasta Eliminar · responsable: sin límite), y sin el permiso
                    <code>calidad.documentos.escribir</code> nadie pasa de Descargar.
                </div>
            </div>

            {{-- AGREGAR --}}
            @unless ($heredados)
                <form class="card mb-3" method="POST" action="{{ route('calidad.permisos.store', [$tipo, $elemento->id]) }}" id="calFormAgregar">
                    @csrf
                    <div class="card-header py-2"><strong class="small">Agregar acceso</strong></div>
                    <div class="card-body row g-2 align-items-end">
                        <div class="col-md-3">
                            <label class="form-label small mb-1" for="calSujetoTipo">A</label>
                            <select name="sujeto_type" id="calSujetoTipo" class="form-select form-select-sm">
                                <option value="area" @selected(old('sujeto_type', 'area') === 'area')>Un área</option>
                                <option value="usuario" @selected(old('sujeto_type') === 'usuario')>Un usuario</option>
                                <option value="todos" @selected(old('sujeto_type') === 'todos')>Todos los usuarios</option>
                            </select>
                        </div>
                        <div class="col-md-5">
                            <div data-sujeto="area">
                                <label class="form-label small mb-1" for="calSujetoArea">Área</label>
                                <select id="calSujetoArea" class="form-select form-select-sm">
                                    @foreach ($areas as $a)
                                        <option value="{{ $a->id }}">{{ $a->codigo }} · {{ $a->nombre }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div data-sujeto="usuario" class="d-none position-relative">
                                <label class="form-label small mb-1" for="calSujetoUsuario">Usuario</label>
                                <input type="text" id="calSujetoUsuario" class="form-control form-control-sm js-buscar-usuario" data-destino="calSujetoUsuarioId" autocomplete="off" placeholder="Nombre o correo…">
                                <input type="hidden" id="calSujetoUsuarioId">
                            </div>
                            <div data-sujeto="todos" class="d-none small text-muted">Cualquier persona con acceso al módulo.</div>
                            <input type="hidden" name="sujeto_id" id="calSujetoId">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small mb-1" for="calNivel">Nivel</label>
                            <select name="nivel" id="calNivel" class="form-select form-select-sm">
                                @foreach ($niveles as $n => $nom)
                                    <option value="{{ $n }}" title="{{ $ayudas[$n] }}" @selected((int) old('nivel', 1) === $n)>{{ $nom }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2"><button class="btn btn-primary btn-sm w-100"><i class="bi bi-plus-lg"></i> Agregar</button></div>
                        <div class="col-12 small text-muted" id="calNivelAyuda"></div>
                    </div>
                </form>
            @endunless
        </div>

        {{-- ACCESO EFECTIVO --}}
        <div class="col-xl-4">
            <div class="card">
                <div class="card-header py-2"><strong class="small"><i class="bi bi-person-check"></i> Ver acceso efectivo</strong></div>
                <div class="card-body">
                    <form method="GET" action="{{ route('calidad.permisos.index', [$tipo, $elemento->id]) }}" class="position-relative mb-3">
                        <label class="form-label small mb-1" for="calEfectivoUsuario">Usuario</label>
                        <div class="input-group input-group-sm">
                            <input type="text" id="calEfectivoUsuario" class="form-control js-buscar-usuario" data-destino="calEfectivoId" data-enviar="1"
                                   value="{{ $efectivo['usuario']->name ?? '' }}" autocomplete="off" placeholder="Nombre o correo…">
                            <button class="btn btn-outline-secondary" aria-label="Consultar"><i class="bi bi-search"></i></button>
                        </div>
                        <input type="hidden" name="usuario_id" id="calEfectivoId" value="{{ $efectivo['usuario']->id ?? '' }}">
                    </form>

                    @if ($efectivo)
                        <div class="mb-2">
                            <strong>{{ $efectivo['usuario']->name }}</strong>
                            @if ($efectivo['nivel'])
                                <span class="badge bg-{{ $colores[$efectivo['nivel']] }} ms-1" id="calNivelEfectivo">{{ $niveles[$efectivo['nivel']] }}</span>
                            @else
                                <span class="badge bg-dark ms-1" id="calNivelEfectivo">Sin acceso</span>
                            @endif
                        </div>
                        <ol class="small ps-3 mb-0">
                            @foreach ($efectivo['pasos'] as $paso)
                                <li class="{{ ['techo' => 'text-warning-emphasis', 'bloqueo' => 'text-danger', 'admin' => 'text-danger-emphasis', 'piso' => 'text-primary'][$paso['tipo']] ?? '' }}">{{ $paso['texto'] }}</li>
                            @endforeach
                        </ol>
                    @else
                        <p class="small text-muted mb-0">Elige un usuario para ver qué nivel tiene sobre {{ $esDoc ? 'este documento' : 'esta carpeta' }} y de dónde viene.</p>
                    @endif
                </div>
            </div>
        </div>
    </div>

    @include('calidad.partials.mensajes')

    @push('scripts')
        <script>
            (function () {
                const esc = (s) => String(s).replace(/[&<>"']/g, c => ({'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[c]));

                // Tipo de sujeto: muestra el selector correspondiente y arma sujeto_id al enviar.
                const tipo = document.getElementById('calSujetoTipo');
                const form = document.getElementById('calFormAgregar');
                if (tipo && form) {
                    const mostrar = () => document.querySelectorAll('[data-sujeto]').forEach(el => el.classList.toggle('d-none', el.dataset.sujeto !== tipo.value));
                    tipo.addEventListener('change', mostrar); mostrar();
                    form.addEventListener('submit', () => {
                        document.getElementById('calSujetoId').value = tipo.value === 'area' ? document.getElementById('calSujetoArea').value
                            : tipo.value === 'usuario' ? document.getElementById('calSujetoUsuarioId').value : '';
                    });
                    const nivel = document.getElementById('calNivel');
                    const ayuda = () => document.getElementById('calNivelAyuda').textContent = nivel.selectedOptions[0]?.title || '';
                    nivel.addEventListener('change', ayuda); ayuda();
                }

                // Autocompletado de usuarios (para agregar y para «acceso efectivo»).
                document.querySelectorAll('.js-buscar-usuario').forEach(input => {
                    let lista = null, t = null;
                    input.addEventListener('input', () => {
                        clearTimeout(t);
                        document.getElementById(input.dataset.destino).value = '';
                        t = setTimeout(async () => {
                            lista?.remove(); lista = null;
                            if (input.value.trim().length < 2) { return; }
                            const r = await fetch(@json(route('calidad.documentos.buscar-usuarios')) + '?q=' + encodeURIComponent(input.value), { headers: { 'Accept': 'application/json' } });
                            const usuarios = r.ok ? await r.json() : [];
                            lista = document.createElement('div');
                            lista.className = 'list-group position-absolute w-100 shadow-sm';
                            lista.style.zIndex = 10;
                            lista.innerHTML = usuarios.map(u => '<button type="button" class="list-group-item list-group-item-action small" data-id="' + u.id + '" data-n="' + esc(u.name) + '">'
                                + esc(u.name) + ' <span class="text-muted">' + esc(u.email) + '</span></button>').join('') || '<div class="list-group-item small text-muted">Sin resultados</div>';
                            input.closest('.position-relative').appendChild(lista);
                            lista.addEventListener('click', e => {
                                const b = e.target.closest('[data-id]');
                                if (!b) { return; }
                                input.value = b.dataset.n;
                                document.getElementById(input.dataset.destino).value = b.dataset.id;
                                lista.remove(); lista = null;
                                if (input.dataset.enviar) { input.form.submit(); }
                            });
                        }, 250);
                    });
                });
            })();
        </script>
    @endpush
</x-base-layout>
