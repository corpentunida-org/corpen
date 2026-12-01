<x-base-layout>
    @php
        $def = $catalogos[$catalogo];
        $items = ${$catalogo};
        $usosCat = $usos[$catalogo] ?? [];
        $reabrir = $errors->any() && old('_action');
    @endphp

    <div class="row mb-3 align-items-end">
        <div class="col-md-8">
            <h2 class="fw-bold text-dark mb-1">Catálogos documentales</h2>
            <p class="text-muted mb-0">Lo que ya usa algún documento no se elimina: se desactiva y deja de ofrecerse en los formularios.</p>
        </div>
        <div class="col-md-4 text-md-end mt-3 mt-md-0">
            <button class="btn btn-primary btn-sm js-cal-nuevo" data-bs-toggle="modal" data-bs-target="#calModalCatalogo">
                <i class="bi bi-plus-lg"></i> Nuevo {{ $def['singular'] }}
            </button>
        </div>
    </div>

    <ul class="nav nav-tabs mb-3">
        @foreach ($catalogos as $clave => $c)
            <li class="nav-item">
                <a class="nav-link @if ($clave === $catalogo) active @endif" href="{{ route('calidad.catalogos.index', $clave) }}">
                    {{ $c['titulo'] }} <span class="badge bg-light text-dark border">{{ ${$clave}->count() }}</span>
                </a>
            </li>
        @endforeach
    </ul>

    @error('eliminar')<div class="alert alert-warning">{{ $message }}</div>@enderror
    @if ($errors->has('activo') && !$reabrir)<div class="alert alert-warning">{{ $errors->first('activo') }}</div>@endif

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Código</th>
                        <th>Nombre</th>
                        @if ($catalogo === 'series')<th>Serie padre</th><th>Retención</th><th>TRD Correspondencia</th>@endif
                        @if ($catalogo === 'estados')<th>Color</th><th>Cuenta como vigente</th><th>Orden</th>@endif
                        <th>Documentos</th>
                        <th>Estado</th>
                        <th class="text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($items as $item)
                        @php($n = $usosCat[$item->id] ?? 0)
                        <tr class="@if (!$item->activo) text-muted @endif">
                            <td><code>{{ $item->codigo }}</code></td>
                            <td>
                                @if ($catalogo === 'series' && $item->parent_id)<span class="text-muted">↳</span>@endif
                                {{ $item->nombre }}
                            </td>
                            @if ($catalogo === 'series')
                                <td>{{ $item->padre?->nombre ?? '—' }}</td>
                                <td>{{ $item->retencion_anios !== null ? $item->retencion_anios . ' años' : '—' }}</td>
                                <td>{{ $item->trd?->serie_documental ?? '—' }}</td>
                            @endif
                            @if ($catalogo === 'estados')
                                <td><span class="badge bg-{{ $item->color }}-subtle text-{{ $item->color }}">{{ $colores[$item->color] ?? $item->color }}</span></td>
                                <td>{{ $item->es_vigente ? 'Sí' : 'No' }}</td>
                                <td>{{ $item->orden }}</td>
                            @endif
                            <td>{{ $n }}</td>
                            <td>
                                <span class="badge {{ $item->activo ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' }}">{{ $item->activo ? 'Activo' : 'Inactivo' }}</span>
                            </td>
                            <td class="text-end text-nowrap">
                                <button class="btn btn-sm btn-outline-primary js-cal-editar" data-bs-toggle="modal" data-bs-target="#calModalCatalogo"
                                        data-action="{{ route('calidad.catalogos.update', [$catalogo, $item->id]) }}"
                                        data-usos="{{ $n }}" data-item='@json($item->only($item->getFillable()))'>
                                    <i class="bi bi-pencil"></i> Editar
                                </button>
                                @if ($n === 0)
                                    <form method="POST" action="{{ route('calidad.catalogos.destroy', [$catalogo, $item->id]) }}" class="d-inline"
                                          onsubmit="return confirm(@json('¿Eliminar «' . $item->nombre . '»? Esta acción no se puede deshacer.'))">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger" aria-label="Eliminar"><i class="bi bi-trash"></i></button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="text-center text-muted py-4">Aún no hay elementos en este catálogo.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- MODAL CREAR / EDITAR --}}
    <div class="modal fade" id="calModalCatalogo" tabindex="-1" aria-labelledby="calModalCatalogoTitulo" aria-hidden="true">
        <div class="modal-dialog">
            <form class="modal-content" method="POST" id="calFormCatalogo" action="{{ old('_action', route('calidad.catalogos.store', $catalogo)) }}">
                @csrf
                <input type="hidden" name="_method" id="calMetodo" value="{{ old('_method', 'POST') }}">
                <input type="hidden" name="_action" id="calAction" value="{{ old('_action', route('calidad.catalogos.store', $catalogo)) }}">
                <div class="modal-header">
                    <h5 class="modal-title" id="calModalCatalogoTitulo">{{ old('_method') === 'PUT' ? 'Editar' : 'Nuevo' }} {{ $def['singular'] }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label" for="cat_nombre">Nombre <span class="text-danger">*</span></label>
                        <input type="text" name="nombre" id="cat_nombre" class="form-control @error('nombre') is-invalid @enderror" value="{{ old('nombre') }}" required maxlength="150">
                        @error('nombre')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="cat_codigo">Código <span class="text-danger">*</span></label>
                        <input type="text" name="codigo" id="cat_codigo" class="form-control @error('codigo') is-invalid @enderror" value="{{ old('codigo') }}" maxlength="20">
                        @error('codigo')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <div class="form-text js-ayuda-codigo">
                            @if ($catalogo === 'tipos') Entra en el radicado (ej. <code>MAN</code> → SIS-<strong>MAN</strong>-2026-0001). No se puede cambiar una vez usado.
                            @elseif ($catalogo === 'estados') Código interno en minúsculas (ej. <code>en_revision</code>). No se puede cambiar después de crearlo.
                            @else Código de la serie según la TRD (ej. <code>100.2</code>). @endif
                        </div>
                    </div>

                    @if ($catalogo === 'series')
                        <div class="mb-3">
                            <label class="form-label" for="cat_parent">Serie padre <span class="text-muted">(si es subserie)</span></label>
                            <select name="parent_id" id="cat_parent" class="form-select @error('parent_id') is-invalid @enderror">
                                <option value="">— Es una serie principal —</option>
                                @foreach ($principales as $p)
                                    <option value="{{ $p->id }}" @selected((int) old('parent_id') === $p->id)>{{ $p->codigo }} · {{ $p->nombre }}</option>
                                @endforeach
                            </select>
                            @error('parent_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-5">
                                <label class="form-label" for="cat_ret">Retención (años)</label>
                                <input type="number" name="retencion_anios" id="cat_ret" min="0" max="100" class="form-control @error('retencion_anios') is-invalid @enderror" value="{{ old('retencion_anios') }}">
                                @error('retencion_anios')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-7">
                                <label class="form-label" for="cat_trd">TRD de Correspondencia</label>
                                <select name="corr_trd_id" id="cat_trd" class="form-select @error('corr_trd_id') is-invalid @enderror">
                                    <option value="">— Sin enlace —</option>
                                    @foreach ($trds as $t)
                                        <option value="{{ $t->id_trd }}" @selected((int) old('corr_trd_id') === $t->id_trd)>{{ $t->serie_documental }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    @endif

                    @if ($catalogo === 'estados')
                        <div class="row g-2 mb-3">
                            <div class="col-7">
                                <label class="form-label" for="cat_color">Color</label>
                                <select name="color" id="cat_color" class="form-select">
                                    @foreach ($colores as $k => $n)
                                        <option value="{{ $k }}" @selected(old('color', 'secondary') === $k)>{{ $n }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-5">
                                <label class="form-label" for="cat_orden">Orden</label>
                                <input type="number" name="orden" id="cat_orden" min="0" max="999" class="form-control" value="{{ old('orden', 0) }}">
                            </div>
                        </div>
                        <div class="form-check mb-2">
                            <input type="hidden" name="es_vigente" value="0">
                            <input class="form-check-input" type="checkbox" name="es_vigente" value="1" id="cat_vigente" @checked(old('es_vigente'))>
                            <label class="form-check-label" for="cat_vigente">Cuenta como vigente <span class="text-muted small">(se propone por defecto y suma en la búsqueda)</span></label>
                        </div>
                    @endif

                    <div class="form-check">
                        <input type="hidden" name="activo" value="0">
                        <input class="form-check-input @error('activo') is-invalid @enderror" type="checkbox" name="activo" value="1" id="cat_activo" @checked(old('activo', '1'))>
                        <label class="form-check-label" for="cat_activo">Activo <span class="text-muted small">(se ofrece en los formularios)</span></label>
                        @error('activo')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="alert alert-light border small mt-3 mb-0 d-none js-cal-usos"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Guardar</button>
                </div>
            </form>
        </div>
    </div>

    @push('scripts')
        <script>
            (() => {
                const catalogo = @json($catalogo);
                const singular = @json($def['singular']);
                const urlCrear = @json(route('calidad.catalogos.store', $catalogo));
                const form = document.getElementById('calFormCatalogo');
                const titulo = document.getElementById('calModalCatalogoTitulo');
                const metodo = document.getElementById('calMetodo');
                const action = document.getElementById('calAction');
                const usos = form.querySelector('.js-cal-usos');
                const codigo = document.getElementById('cat_codigo');
                const campo = n => form.querySelector('[name="' + n + '"]:not([type=hidden])');

                function preparar(url, verbo, datos, nUsos) {
                    form.action = url; action.value = url; metodo.value = verbo;
                    titulo.textContent = (verbo === 'PUT' ? 'Editar ' : 'Nuevo ') + singular;
                    form.querySelectorAll('.is-invalid').forEach(e => e.classList.remove('is-invalid'));
                    ['nombre', 'codigo', 'parent_id', 'retencion_anios', 'corr_trd_id', 'color', 'orden'].forEach(n => {
                        const el = campo(n);
                        if (el) el.value = datos[n] ?? (n === 'color' ? 'secondary' : (n === 'orden' ? 0 : ''));
                    });
                    ['activo', 'es_vigente'].forEach(n => { const el = campo(n); if (el) el.checked = !!datos[n]; });

                    // Código bloqueado: tipos ya usados en radicados y estados ya creados.
                    const bloqueado = verbo === 'PUT' && ((catalogo === 'tipos' && nUsos > 0) || catalogo === 'estados');
                    codigo.readOnly = bloqueado;
                    codigo.required = !bloqueado;
                    // Una serie no puede ser su propia padre.
                    const padre = campo('parent_id');
                    if (padre) [...padre.options].forEach(o => o.disabled = verbo === 'PUT' && o.value !== '' && Number(o.value) === Number(datos.id));

                    usos.classList.toggle('d-none', !(nUsos > 0));
                    usos.textContent = nUsos > 0 ? `Lo usan ${nUsos} documento(s): no se puede eliminar, pero sí desactivar.` : '';
                }

                document.querySelectorAll('.js-cal-nuevo').forEach(b => b.addEventListener('click', () => preparar(urlCrear, 'POST', { activo: true }, 0)));
                document.querySelectorAll('.js-cal-editar').forEach(b => b.addEventListener('click', () => {
                    const datos = JSON.parse(b.dataset.item);
                    datos.id = Number(b.dataset.action.split('/').pop());
                    preparar(b.dataset.action, 'PUT', datos, Number(b.dataset.usos));
                }));

                @if ($reabrir)
                    form.action = action.value;
                    bootstrap.Modal.getOrCreateInstance(document.getElementById('calModalCatalogo')).show();
                @endif
            })();
        </script>
    @endpush

    @include('calidad.partials.mensajes')
</x-base-layout>
