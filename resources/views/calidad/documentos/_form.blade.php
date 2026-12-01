{{-- Formulario de registro documental (crear y editar). $documento es null al crear. --}}
@php
    $d = $documento;
    $creando = $d === null;
    $etiquetasSel = collect(old('etiquetas', $d?->etiquetas->pluck('nombre')->all() ?? []));
    $vigenteId = optional($estados->firstWhere('es_vigente', true))->id;
@endphp

@if ($errors->any())
    <div class="alert alert-danger">
        <strong>Revisa el formulario:</strong>
        <ul class="mb-0">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
    </div>
@endif

{{-- 1. ARCHIVO --}}
@if ($creando)
    <div class="card mb-3">
        <div class="card-body">
            <h6 class="fw-bold mb-3"><i class="bi bi-file-earmark-pdf text-danger"></i> Archivo PDF</h6>
            <input type="file" name="archivo" id="calArchivo" accept="application/pdf,.pdf" class="form-control @error('archivo') is-invalid @enderror" required>
            <div class="form-text">Solo PDF, máximo {{ $maxMb }} MB. Si el PDF trae título o autor, se proponen abajo (puedes cambiarlos).</div>
            <div id="calAnalisis" class="small mt-2"></div>
            <div id="calDuplicados" class="alert alert-warning mt-2 {{ session('duplicados') ? '' : 'd-none' }}">
                <strong>Este PDF ya está registrado:</strong>
                <ul class="mb-2" id="calDuplicadosLista">
                    @foreach (session('duplicados', []) as $dup)
                        <li><a href="{{ $dup['url'] }}" target="_blank">{{ $dup['radicado'] }}</a> · {{ $dup['titulo'] }} (carpeta {{ $dup['carpeta'] }})</li>
                    @endforeach
                </ul>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="confirmar_duplicado" value="1" id="calConfirmarDuplicado">
                    <label class="form-check-label" for="calConfirmarDuplicado">Registrarlo de todas formas</label>
                </div>
            </div>
        </div>
    </div>
@endif

{{-- 2. IDENTIFICACIÓN --}}
<div class="card mb-3">
    <div class="card-body">
        <h6 class="fw-bold mb-3">Datos de identificación</h6>
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label">Código / radicado</label>
                <input class="form-control bg-light" id="calRadicado" readonly
                       value="{{ $d?->radicado ?? 'Se asigna al guardar' }}">
            </div>
            <div class="col-md-8">
                <label class="form-label" for="titulo">Título del documento <span class="text-danger">*</span></label>
                <input name="titulo" id="titulo" maxlength="255" class="form-control @error('titulo') is-invalid @enderror" value="{{ old('titulo', $d?->titulo) }}" required>
            </div>

            @if ($creando)
                <div class="col-md-4">
                    <label class="form-label" for="area_id">Área propietaria <span class="text-danger">*</span></label>
                    <select name="area_id" id="area_id" class="form-select @error('area_id') is-invalid @enderror" required>
                        <option value="">Selecciona…</option>
                        @foreach ($areasPropias as $a)
                            <option value="{{ $a->id }}" data-codigo="{{ $a->codigo }}" @selected((int) old('area_id', $areasPropias->count() === 1 ? $a->id : 0) === $a->id)>{{ $a->codigo }} · {{ $a->nombre }}</option>
                        @endforeach
                    </select>
                    @if ($areasPropias->isEmpty())
                        <div class="form-text text-danger">No eres editor de ningún área.</div>
                    @endif
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="tipo_documental_id">Tipo documental <span class="text-danger">*</span></label>
                    <select name="tipo_documental_id" id="tipo_documental_id" class="form-select @error('tipo_documental_id') is-invalid @enderror" required>
                        <option value="">Selecciona…</option>
                        @foreach ($tipos as $t)
                            <option value="{{ $t->id }}" data-codigo="{{ $t->codigo }}" @selected((int) old('tipo_documental_id') === $t->id)>{{ $t->nombre }}</option>
                        @endforeach
                    </select>
                </div>
            @else
                <div class="col-md-4">
                    <label class="form-label">Área propietaria</label>
                    <input class="form-control bg-light" readonly value="{{ $d->area?->codigo }} · {{ $d->area?->nombre }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Tipo documental</label>
                    <input class="form-control bg-light" readonly value="{{ $d->tipoDocumental?->nombre }}">
                </div>
            @endif
            <div class="col-md-4">
                <label class="form-label" for="serie_id">Serie / subserie documental</label>
                <select name="serie_id" id="serie_id" class="form-select">
                    <option value="">Sin serie</option>
                    @foreach ($series as $s)
                        <option value="{{ $s->id }}" @selected((int) old('serie_id', $d?->serie_id) === $s->id)>{{ $s->codigo }} · {{ $s->nombre_completo }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-8">
                <label class="form-label" for="carpeta_id">Carpeta <span class="text-danger">*</span></label>
                <select name="carpeta_id" id="carpeta_id" class="form-select @error('carpeta_id') is-invalid @enderror" required>
                    <option value="">Selecciona…</option>
                    @foreach ($carpetas as $c)
                        <option value="{{ $c->id }}" data-permisos="{{ $resumenes[$c->id] ?? '' }}" @selected((int) old('carpeta_id', $carpetaSel) === $c->id)>{{ str_repeat('— ', $c->nivel) }}{{ $c->nombre }}</option>
                    @endforeach
                </select>
                @error('carpeta_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                <div class="form-text" id="calPermisosCarpeta"></div>
                @if (!$creando)
                    <div class="form-check mt-1 d-none" id="calConfirmarPermisosCaja">
                        <input class="form-check-input" type="checkbox" name="confirmar_permisos" value="1" id="calConfirmarPermisos" @checked(old('confirmar_permisos'))>
                        <label class="form-check-label small" for="calConfirmarPermisos">Confirmo el cambio de permisos al moverlo de carpeta</label>
                    </div>
                @endif
                @if ($carpetas->isEmpty())
                    <div class="form-text text-danger">No tienes permiso de edición en ninguna carpeta. Pide acceso al administrador de la carpeta.</div>
                @endif
            </div>
        </div>
    </div>
</div>

{{-- 3. DESCRIPTIVOS --}}
<div class="card mb-3">
    <div class="card-body">
        <h6 class="fw-bold mb-3">Datos descriptivos</h6>
        <div class="row g-3">
            <div class="col-md-8">
                <label class="form-label" for="asunto">Asunto <span class="text-danger">*</span></label>
                <input name="asunto" id="asunto" maxlength="255" class="form-control @error('asunto') is-invalid @enderror" value="{{ old('asunto', $d?->asunto) }}" required>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="fecha_documento">Fecha del documento <span class="text-danger">*</span></label>
                <input type="date" name="fecha_documento" id="fecha_documento" max="{{ now()->toDateString() }}" class="form-control @error('fecha_documento') is-invalid @enderror"
                       value="{{ old('fecha_documento', $d?->fecha_documento?->toDateString()) }}" required>
                <div class="form-text">Fecha de emisión (no la de carga).</div>
            </div>
            <div class="col-12">
                <label class="form-label" for="descripcion">Descripción / resumen</label>
                <textarea name="descripcion" id="descripcion" rows="2" class="form-control">{{ old('descripcion', $d?->descripcion) }}</textarea>
            </div>
            <div class="col-12">
                <label class="form-label" for="calEtiquetaInput">Palabras clave <span class="text-danger">*</span> <small class="text-muted">(mínimo {{ $minEtiquetas }}; Enter o coma para agregar)</small></label>
                <div class="form-control d-flex flex-wrap gap-1 align-items-center position-relative @error('etiquetas') is-invalid @enderror" id="calEtiquetas" style="min-height: 2.6rem">
                    @foreach ($etiquetasSel as $e)
                        <span class="badge bg-primary-subtle text-primary cal-chip">{{ $e }}<input type="hidden" name="etiquetas[]" value="{{ $e }}"> <a href="javascript:void(0)" class="text-reset ms-1 js-quitar" aria-label="Quitar">×</a></span>
                    @endforeach
                    <input id="calEtiquetaInput" class="border-0 flex-grow-1" style="outline:none; min-width: 10rem" autocomplete="off">
                    <div id="calEtiquetaSug" class="list-group position-absolute shadow-sm" style="top: 100%; left: 0; z-index: 20"></div>
                </div>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="emisor">Emisor / autor</label>
                <input name="emisor" id="emisor" maxlength="200" class="form-control" value="{{ old('emisor', $d?->emisor) }}">
            </div>
            <div class="col-md-4">
                <label class="form-label" for="destinatario">Destinatario</label>
                <input name="destinatario" id="destinatario" maxlength="200" class="form-control" value="{{ old('destinatario', $d?->destinatario) }}">
            </div>
            <div class="col-md-4">
                <label class="form-label" for="tercero">Tercero relacionado</label>
                <input name="tercero" id="tercero" maxlength="200" class="form-control" placeholder="Proveedor, cliente, entidad…" value="{{ old('tercero', $d?->tercero) }}">
            </div>
            <div class="col-md-4">
                <label class="form-label" for="referencia_externa">N.º de referencia externo</label>
                <input name="referencia_externa" id="referencia_externa" maxlength="100" class="form-control" placeholder="Contrato, factura, oficio…" value="{{ old('referencia_externa', $d?->referencia_externa) }}">
            </div>
        </div>
    </div>
</div>

{{-- 4. CONTROL --}}
<div class="card mb-3">
    <div class="card-body">
        <h6 class="fw-bold mb-3">Datos de control</h6>
        <div class="row g-3">
            <div class="col-md-3">
                <label class="form-label" for="estado_id">Estado <span class="text-danger">*</span></label>
                <select name="estado_id" id="estado_id" class="form-select" required>
                    @foreach ($estados as $e)
                        <option value="{{ $e->id }}" @selected((int) old('estado_id', $d?->estado_id ?? $vigenteId) === $e->id)>{{ $e->nombre }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label" for="fecha_vencimiento">Vigencia / vencimiento</label>
                <input type="date" name="fecha_vencimiento" id="fecha_vencimiento" class="form-control" value="{{ old('fecha_vencimiento', $d?->fecha_vencimiento?->toDateString()) }}">
            </div>
            <div class="col-md-3">
                <label class="form-label" for="retencion_anios">Retención (años)</label>
                <input type="number" min="0" max="100" name="retencion_anios" id="retencion_anios" class="form-control" value="{{ old('retencion_anios', $d?->retencion_anios) }}">
            </div>
            <div class="col-12">
                <label class="form-label" for="observaciones">Observaciones</label>
                <textarea name="observaciones" id="observaciones" rows="2" maxlength="2000" class="form-control">{{ old('observaciones', $d?->observaciones) }}</textarea>
            </div>
        </div>
    </div>
</div>

@push('scripts')
    <script>
        (function () {
            const urlEtiquetas = @json(route('calidad.documentos.etiquetas'));

            const urlAnalizar = @json(route('calidad.documentos.analizar'));
            const csrf = @json(csrf_token());
            const anio = @json((string) now()->year);
            const esc = (t) => String(t ?? '').replace(/[&<>"']/g, c => ({'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[c]));
            const debounce = (fn, ms = 250) => { let t; return (...a) => { clearTimeout(t); t = setTimeout(() => fn(...a), ms); }; };

            // Quitar chips de palabras clave
            document.addEventListener('click', e => { const x = e.target.closest('.js-quitar'); if (x) x.closest('.cal-chip').remove(); });

            // ── Carpeta: permisos que heredará el documento (y aviso al moverlo de carpeta) ──
            const carpeta = document.getElementById('carpeta_id');
            const carpetaInicial = @json($creando ? null : (string) $d->carpeta_id);
            function permisosCarpeta() {
                const op = carpeta.selectedOptions[0];
                const txt = op && op.value ? op.dataset.permisos : '';
                document.getElementById('calPermisosCarpeta').innerHTML = txt
                    ? '<i class="bi bi-shield-check"></i> ' + (carpetaInicial === null ? 'Heredará' : 'Permisos de esa carpeta') + ': ' + esc(txt) : '';
                const caja = document.getElementById('calConfirmarPermisosCaja');
                if (caja) caja.classList.toggle('d-none', carpetaInicial === null || carpeta.value === carpetaInicial);
            }
            carpeta.addEventListener('change', permisosCarpeta); permisosCarpeta();
            // ── Palabras clave ──
            const etqBox = document.getElementById('calEtiquetas');
            const etqIn = document.getElementById('calEtiquetaInput');
            const etqSug = document.getElementById('calEtiquetaSug');
            function agregarEtiqueta(texto) {
                texto = texto.trim().replace(/\s+/g, ' ').toLowerCase();
                if (!texto) return;
                const ya = [...etqBox.querySelectorAll('input[name="etiquetas[]"]')].some(i => i.value.toLowerCase() === texto);
                if (!ya) {
                    const chip = document.createElement('span');
                    chip.className = 'badge bg-primary-subtle text-primary cal-chip';
                    chip.innerHTML = esc(texto) + '<input type="hidden" name="etiquetas[]" value="' + esc(texto) + '"> <a href="javascript:void(0)" class="text-reset ms-1 js-quitar" aria-label="Quitar">×</a>';
                    etqBox.insertBefore(chip, etqIn);
                }
                etqIn.value = ''; etqSug.innerHTML = '';
            }
            etqIn.addEventListener('keydown', e => {
                if (e.key === 'Enter' || e.key === ',') { e.preventDefault(); agregarEtiqueta(etqIn.value); }
            });
            etqIn.addEventListener('blur', () => setTimeout(() => { if (etqIn.value.trim()) agregarEtiqueta(etqIn.value); etqSug.innerHTML = ''; }, 200));
            etqIn.addEventListener('input', debounce(async () => {
                const q = etqIn.value.trim();
                if (q.length < 2) { etqSug.innerHTML = ''; return; }
                const r = await fetch(urlEtiquetas + '?q=' + encodeURIComponent(q), { headers: { Accept: 'application/json' } });
                const lista = r.ok ? await r.json() : [];
                etqSug.innerHTML = lista.map(n => '<button type="button" class="list-group-item list-group-item-action small" data-v="' + esc(n) + '">' + esc(n) + '</button>').join('');
            }));
            etqSug.addEventListener('mousedown', e => { const b = e.target.closest('[data-v]'); if (b) { e.preventDefault(); agregarEtiqueta(b.dataset.v); } });

            // ── Radicado sugerido (área + tipo + año) ──
            const area = document.getElementById('area_id');
            const tipo = document.getElementById('tipo_documental_id');
            function radicado() {
                if (!area || !tipo) return;
                const a = area.selectedOptions[0]?.dataset.codigo, t = tipo.selectedOptions[0]?.dataset.codigo;
                document.getElementById('calRadicado').value = (a && t) ? a + '-' + t + '-' + anio + '-#### (se asigna al guardar)' : 'Se asigna al guardar';
            }
            area?.addEventListener('change', radicado); tipo?.addEventListener('change', radicado); radicado();

            // ── Análisis del PDF: metadatos sugeridos y duplicados ──
            const archivo = document.getElementById('calArchivo');
            archivo?.addEventListener('change', async () => {
                const info = document.getElementById('calAnalisis');
                const dup = document.getElementById('calDuplicados');
                dup.classList.add('d-none');
                document.getElementById('calConfirmarDuplicado').checked = false;
                if (!archivo.files[0]) { info.textContent = ''; return; }
                info.innerHTML = '<span class="text-muted">Analizando el PDF…</span>';
                const fd = new FormData(); fd.append('archivo', archivo.files[0]); fd.append('_token', csrf);
                const r = await fetch(urlAnalizar, { method: 'POST', body: fd, headers: { Accept: 'application/json' } });
                const j = await r.json().catch(() => ({}));
                if (!r.ok) {
                    info.innerHTML = '<span class="text-danger">' + esc((j.errors && j.errors.archivo && j.errors.archivo[0]) || j.message || 'No se pudo analizar el archivo.') + '</span>';
                    return;
                }
                const partes = [];
                if (j.paginas) partes.push(j.paginas + ' página(s)');
                const titulo = document.getElementById('titulo'), emisor = document.getElementById('emisor');
                if (j.titulo && !titulo.value) { titulo.value = j.titulo; partes.push('título sugerido desde el PDF'); }
                if (j.autor && !emisor.value) { emisor.value = j.autor; partes.push('autor sugerido desde el PDF'); }
                info.innerHTML = '<span class="text-success"><i class="bi bi-check-circle"></i> PDF válido' + (partes.length ? ' · ' + esc(partes.join(' · ')) : '') + '</span>';
                if (j.duplicados && j.duplicados.length) {
                    document.getElementById('calDuplicadosLista').innerHTML = j.duplicados.map(x =>
                        '<li><a href="' + esc(x.url) + '" target="_blank">' + esc(x.radicado) + '</a> · ' + esc(x.titulo) + ' (carpeta ' + esc(x.carpeta) + ')</li>').join('');
                    dup.classList.remove('d-none');
                }
            });
        })();
    </script>
@endpush
