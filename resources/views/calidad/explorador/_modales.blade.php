{{-- Ventanas de gestión de carpetas: crear, renombrar, mover y eliminar. --}}

<div class="modal fade" id="calModalCrear" tabindex="-1" aria-labelledby="calModalCrearTitulo" aria-hidden="true">
    <div class="modal-dialog"><form class="modal-content" method="POST" action="{{ route('calidad.carpetas.store') }}">
        @csrf
        <input type="hidden" name="parent_id" value="{{ $carpeta?->id }}">
        <div class="modal-header"><h5 class="modal-title" id="calModalCrearTitulo">Nueva carpeta</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button></div>
        <div class="modal-body">
            <label class="form-label" for="calNombreNueva">Nombre</label>
            <input id="calNombreNueva" name="nombre" class="form-control" maxlength="150" required autofocus>
            <div class="form-text">Se creará dentro de: <strong>{{ $carpeta?->nombre ?? 'Raíz' }}</strong></div>
            @if ($carpeta)
                <div class="form-text"><i class="bi bi-shield-check"></i> Heredará los permisos de esta carpeta; luego puedes cambiarlos en «Permisos».</div>
            @else
                <label class="form-label mt-3" for="calAreaRaiz">Área dueña</label>
                <select name="area_id" id="calAreaRaiz" class="form-select" required>
                    <option value="">Selecciona…</option>
                    @foreach ($areasRaiz as $a)
                        <option value="{{ $a->id }}" @selected((int) old('area_id') === $a->id)>{{ $a->codigo }} · {{ $a->nombre }}</option>
                    @endforeach
                </select>
                <div class="form-text">Una carpeta raíz tiene permisos propios: esta área recibe «Administrar». Luego puedes agregar más áreas o usuarios.</div>
            @endif
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
            <button class="btn btn-primary">Crear</button></div>
    </form></div>
</div>

<div class="modal fade" id="calModalRenombrar" tabindex="-1" aria-labelledby="calModalRenombrarTitulo" aria-hidden="true">
    <div class="modal-dialog"><form class="modal-content" method="POST" id="calFormRenombrar">
        @csrf @method('PATCH')
        <div class="modal-header"><h5 class="modal-title" id="calModalRenombrarTitulo">Renombrar carpeta</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button></div>
        <div class="modal-body">
            <label class="form-label" for="calNombreRenombrar">Nuevo nombre</label>
            <input id="calNombreRenombrar" name="nombre" class="form-control" maxlength="150" required>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
            <button class="btn btn-primary">Guardar</button></div>
    </form></div>
</div>

<div class="modal fade" id="calModalMover" tabindex="-1" aria-labelledby="calModalMoverTitulo" aria-hidden="true">
    <div class="modal-dialog"><form class="modal-content" method="POST" id="calFormMover">
        @csrf @method('PATCH')
        <div class="modal-header"><h5 class="modal-title" id="calModalMoverTitulo">Mover «<span id="calMoverNombre"></span>»</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button></div>
        <div class="modal-body">
            <label class="form-label" for="calDestino">Mover a</label>
            <select name="destino_id" id="calDestino" class="form-select">
                @if ($moverARaiz)<option value="">Raíz</option>@endif
                @foreach ($destinos as $d)
                    <option value="{{ $d->id }}" data-path="{{ $d->path }}">{{ str_repeat('— ', $d->nivel) }}{{ $d->nombre }}</option>
                @endforeach
            </select>
            <div class="form-text">Se mueve con todas sus subcarpetas y documentos. Solo aparecen las carpetas que administras.</div>
            <div id="calImpacto" class="alert alert-warning small mt-3 mb-0 d-none">
                <div id="calImpactoTexto"></div>
                <div class="form-check mt-2">
                    <input class="form-check-input" type="checkbox" name="confirmar_permisos" value="1" id="calConfirmarPermisos">
                    <label class="form-check-label" for="calConfirmarPermisos">Confirmo el cambio de permisos</label>
                </div>
            </div>
            @error('confirmar_permisos')<div class="alert alert-warning small mt-3 mb-0">{{ $message }}</div>@enderror
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
            <button class="btn btn-primary" id="calBtnMover">Mover</button></div>
    </form></div>
</div>

<div class="modal fade" id="calModalEliminar" tabindex="-1" aria-labelledby="calModalEliminarTitulo" aria-hidden="true">
    <div class="modal-dialog"><form class="modal-content" method="POST" id="calFormEliminar">
        @csrf @method('DELETE')
        <div class="modal-header"><h5 class="modal-title" id="calModalEliminarTitulo">Eliminar «<span id="calEliminarNombre"></span>»</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button></div>
        <div class="modal-body">
            <p id="calEliminarCargando" class="text-muted mb-0">Revisando contenido…</p>
            <div id="calEliminarVacia" class="d-none">La carpeta está vacía. ¿Eliminarla?</div>
            <div id="calEliminarConContenido" class="d-none">
                <div class="alert alert-warning mb-2">
                    Contiene <strong id="calEliminarSub"></strong> subcarpeta(s) y <strong id="calEliminarDocs"></strong> documento(s).
                    Se eliminarán junto con la carpeta.
                </div>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="confirmar" value="1" id="calConfirmar">
                    <label class="form-check-label" for="calConfirmar">Entiendo, eliminar con todo su contenido</label>
                </div>
            </div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
            <button class="btn btn-danger" id="calBtnEliminar" disabled>Eliminar</button></div>
    </form></div>
</div>

@push('scripts')
    <script>
        (function () {
            const modal = (id) => bootstrap.Modal.getOrCreateInstance(document.getElementById(id));

            document.addEventListener('click', async function (e) {
                const ren = e.target.closest('.js-cal-renombrar');
                const mov = e.target.closest('.js-cal-mover');
                const eli = e.target.closest('.js-cal-eliminar');

                if (ren) {
                    document.getElementById('calFormRenombrar').action = ren.dataset.url;
                    document.getElementById('calNombreRenombrar').value = ren.dataset.nombre;
                    modal('calModalRenombrar').show();
                }

                if (mov) {
                    document.getElementById('calFormMover').action = mov.dataset.url;
                    document.getElementById('calMoverNombre').textContent = mov.dataset.nombre;
                    const sel = document.getElementById('calDestino');
                    // No se puede mover dentro de sí misma ni de sus subcarpetas.
                    sel.querySelectorAll('option[data-path]').forEach(o => {
                        o.disabled = o.dataset.path.startsWith(mov.dataset.path);
                        o.hidden = o.disabled;
                    });
                    sel.value = mov.dataset.padre || '';
                    // Impacto en permisos: se consulta al elegir el destino y, si cambian, se exige confirmar.
                    const caja = document.getElementById('calImpacto');
                    const chk = document.getElementById('calConfirmarPermisos');
                    const btn = document.getElementById('calBtnMover');
                    const revisar = async () => {
                        caja.classList.add('d-none'); chk.checked = false; btn.disabled = false;
                        const url = mov.dataset.impacto + '?destino_id=' + encodeURIComponent(sel.value);
                        const r = await fetch(url, { headers: { 'Accept': 'application/json' } });
                        if (!r.ok) { return; }
                        const i = await r.json();
                        if (i.cambia) {
                            document.getElementById('calImpactoTexto').textContent = i.texto;
                            caja.classList.remove('d-none');
                            btn.disabled = true;
                            chk.onchange = () => { btn.disabled = !chk.checked; };
                        }
                    };
                    sel.onchange = revisar;
                    revisar();
                    modal('calModalMover').show();
                }

                if (eli) {
                    document.getElementById('calFormEliminar').action = eli.dataset.url;
                    document.getElementById('calEliminarNombre').textContent = eli.dataset.nombre;
                    const btn = document.getElementById('calBtnEliminar');
                    const chk = document.getElementById('calConfirmar');
                    ['calEliminarVacia', 'calEliminarConContenido'].forEach(id => document.getElementById(id).classList.add('d-none'));
                    document.getElementById('calEliminarCargando').classList.remove('d-none');
                    btn.disabled = true; chk.checked = false;
                    modal('calModalEliminar').show();

                    const r = await fetch(eli.dataset.contenido, { headers: { 'Accept': 'application/json' } });
                    const c = r.ok ? await r.json() : { subcarpetas: 0, documentos: 0 };
                    document.getElementById('calEliminarCargando').classList.add('d-none');
                    if (c.subcarpetas || c.documentos) {
                        document.getElementById('calEliminarSub').textContent = c.subcarpetas;
                        document.getElementById('calEliminarDocs').textContent = c.documentos;
                        document.getElementById('calEliminarConContenido').classList.remove('d-none');
                        chk.onchange = () => { btn.disabled = !chk.checked; };
                    } else {
                        document.getElementById('calEliminarVacia').classList.remove('d-none');
                        btn.disabled = false;
                    }
                }
            });
        })();
    </script>
@endpush
