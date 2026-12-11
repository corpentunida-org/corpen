{{-- resources/views/rsv/cliente/encuesta.blade.php · Encuesta de satisfacción del asociado (Rsv) --}}
<x-base-layout>
    @section('titlepage', 'Califica tu estadía - Sistema RSV')

    @php
        $res  = $encuesta->reserva;
        $fi   = $res?->fecha_inicio ? \Carbon\Carbon::parse($res->fecha_inicio) : null;
        $ff   = $res?->fecha_fin ? \Carbon\Carbon::parse($res->fecha_fin) : null;
        $inm  = $encuesta->inmueble->name ?? 'el apartamento';
        // Agrupación por tipo (valores de App\Models\Rsv\EncuestaPregunta::TIPO_* / ASPECTO_*)
        $porGrupo = [
            'general'  => $preguntas->filter(fn ($p) => $p->aspecto === 'general'),
            'aspectos' => $preguntas->filter(fn ($p) => $p->tipo === 'estrellas' && $p->aspecto !== 'general'),
            'escala'   => $preguntas->filter(fn ($p) => $p->tipo === 'escala_0_10'),
            'texto'    => $preguntas->filter(fn ($p) => $p->tipo === 'texto'),
            'si_no'    => $preguntas->filter(fn ($p) => $p->tipo === 'si_no'),
        ];
        $tipoDe = $preguntas->pluck('tipo', 'id'); // tipo de cada pregunta (para el resumen)
    @endphp

    <style>
        .enc-wrap { max-width: 760px; margin: 0 auto; padding: 16px 12px 40px; color:#334155; }
        .enc-card { background:#fff; border:1px solid #e5e7eb; border-radius:12px; padding:18px; margin-bottom:14px; }
        .enc-head { background:linear-gradient(135deg,#f0fdf4,#fff); border-color:#bbf7d0; }
        .enc-h1 { font-size:20px; font-weight:700; color:#14532d; margin:0 0 4px; }
        .enc-sub { font-size:13px; color:#64748b; }
        .enc-sec { font-size:12px; font-weight:700; text-transform:uppercase; letter-spacing:.05em; color:#3d7a5c; margin:0 0 12px; }
        .enc-q { margin-bottom:16px; }
        .enc-q:last-child { margin-bottom:0; }
        .enc-lbl { font-size:13px; font-weight:600; color:#334155; display:block; margin-bottom:6px; }
        .enc-escala { display:flex; flex-wrap:wrap; gap:6px; }
        .enc-escala input, .enc-sino input { position:absolute; opacity:0; width:1px; height:1px; }
        .enc-escala label { min-width:40px; height:40px; display:inline-flex; align-items:center; justify-content:center; border:1px solid #d1d5db; border-radius:8px; font-weight:700; font-size:14px; cursor:pointer; background:#fff; }
        .enc-escala input:checked + label { background:#3d7a5c; border-color:#3d7a5c; color:#fff; }
        .enc-escala input:focus-visible + label, .enc-sino input:focus-visible + label { outline:2px solid #3d7a5c; outline-offset:1px; }
        .enc-escala-leyenda { display:flex; justify-content:space-between; font-size:11px; color:#94a3b8; margin-top:4px; max-width:510px; }
        .enc-sino { display:flex; gap:8px; }
        .enc-sino label { min-width:80px; height:40px; display:inline-flex; align-items:center; justify-content:center; border:1px solid #d1d5db; border-radius:8px; font-weight:600; cursor:pointer; background:#fff; }
        .enc-sino input:checked + label { background:#3d7a5c; border-color:#3d7a5c; color:#fff; }
        .enc-err { color:#b91c1c; font-size:12px; font-weight:600; margin-top:4px; }
        .enc-danos { background:#fffbeb; border:1px solid #fde68a; border-radius:10px; padding:12px; margin-top:10px; }
        .enc-btn { background:#3d7a5c; color:#fff; border:0; border-radius:10px; padding:12px 22px; font-weight:700; font-size:15px; width:100%; }
        .enc-btn:hover { background:#2e5c43; }
        .enc-priv { font-size:12px; color:#64748b; }
        .enc-ok { background:#f0fdf4; border:1px solid #bbf7d0; color:#14532d; border-radius:10px; padding:12px 14px; font-weight:600; margin-bottom:14px; }
        .enc-bad { background:#fef2f2; border:1px solid #fecaca; color:#991b1b; border-radius:10px; padding:12px 14px; font-weight:600; margin-bottom:14px; }
        .enc-row { display:flex; justify-content:space-between; align-items:center; gap:10px; padding:6px 0; border-bottom:1px dashed #e5e7eb; font-size:13px; }
        .enc-row:last-child { border-bottom:0; }
    </style>

    <div class="enc-wrap">
        <a href="{{ route('rsv.cliente.portal', ['tab' => 'resenas']) }}" class="enc-sub d-inline-block mb-2 text-decoration-none">
            <i class="bi bi-arrow-left"></i> Volver a mis reseñas
        </a>

        <div class="enc-card enc-head">
            <h1 class="enc-h1"><i class="bi bi-star-fill text-warning me-1"></i> ¿Cómo te fue en {{ $inm }}?</h1>
            <div class="enc-sub">
                Reserva #{{ $res->codigo_reserva ?? $encuesta->id_rsv_reservas }}
                @if($fi && $ff) · del {{ $fi->format('d/m/Y') }} al {{ $ff->format('d/m/Y') }} @endif
                @if($encuesta->estaAbierta() && $encuesta->vence_at) · responde antes del <b>{{ $encuesta->vence_at->format('d/m/Y') }}</b> @endif
            </div>
        </div>

        @if(session('ok'))<div class="enc-ok" role="status"><i class="bi bi-check-circle-fill me-1"></i>{{ session('ok') }}</div>@endif
        @if(session('error'))<div class="enc-bad" role="alert"><i class="bi bi-exclamation-triangle-fill me-1"></i>{{ session('error') }}</div>@endif

        @if($encuesta->estado === \App\Models\Rsv\Encuesta::RESPONDIDA)
            {{-- ───────── YA RESPONDIDA: resumen ───────── --}}
            <div class="enc-card">
                <p class="enc-sec">Tu calificación · {{ optional($encuesta->respondida_at)->format('d/m/Y') }}</p>
                @foreach($encuesta->respuestas->whereNotNull('valor_numerico') as $r)
                    <div class="enc-row">
                        <span>{{ $r->pregunta_texto }}</span>
                        @php $tp = $tipoDe[$r->id_rsv_encuesta_pregunta] ?? 'estrellas'; @endphp
                        @if($tp === 'escala_0_10')
                            <b>{{ $r->valor_numerico }}/10</b>
                        @elseif($tp === 'si_no')
                            <b>{{ $r->valor_numerico ? 'Sí' : 'No' }}</b>
                        @else
                            <x-rsv.estrellas :valor="$r->valor_numerico" tam="sm" />
                        @endif
                    </div>
                @endforeach
            </div>
            @if($encuesta->resena)
                @php $rs = $encuesta->resena; @endphp
                <div class="enc-card">
                    <p class="enc-sec">Tu reseña pública</p>
                    <p class="mb-2">"{{ $rs->comentario }}"</p>
                    <div class="enc-priv">
                        Se publicará como <b>{{ $rs->autorPublico() }}</b> ·
                        @if($rs->estado === 'pendiente') En revisión: la publicamos cuando la apruebe un administrador.
                        @elseif($rs->estado === 'aprobada') <span class="text-success fw-bold">Publicada</span>
                        @else <span class="text-danger fw-bold">No publicada</span>{{ $rs->motivo_rechazo ? ': ' . $rs->motivo_rechazo : '' }}
                        @endif
                    </div>
                </div>
            @endif
            @if($encuesta->con_danos)
                <div class="enc-card"><p class="enc-sec mb-1">Novedad reportada</p>
                    <div class="enc-priv">Registramos lo que encontraste y el responsable del apartamento le hará seguimiento.</div></div>
            @endif

        @elseif(!$puede)
            {{-- ───────── VENCIDA o no disponible ───────── --}}
            <div class="enc-card text-center">
                <i class="bi bi-hourglass-bottom d-block mb-2" style="font-size:28px; color:#94a3b8;"></i>
                <b>Esta encuesta ya no está disponible.</b>
                <div class="enc-sub mt-1">
                    {{ $encuesta->estado === 'vencida' || ($encuesta->vence_at && $encuesta->vence_at->isPast()) ? 'El plazo para responderla terminó el ' . optional($encuesta->vence_at)->format('d/m/Y') . '.' : 'No se puede responder en este momento.' }}
                </div>
            </div>

        @else
            {{-- ───────── FORMULARIO ───────── --}}
            @if($errors->any())
                <div class="enc-bad" role="alert"><i class="bi bi-exclamation-triangle-fill me-1"></i> Revisa las preguntas marcadas en rojo.</div>
            @endif

            <form method="POST" action="{{ route('rsv.cliente.encuesta.responder', $encuesta) }}" enctype="multipart/form-data" id="encForm" novalidate>
                @csrf

                @if($porGrupo['general']->isNotEmpty())
                    <div class="enc-card">
                        <p class="enc-sec">Calificación general</p>
                        @foreach($porGrupo['general'] as $p)
                            <div class="enc-q">
                                <x-rsv.estrellas name="r[{{ $p->id }}]" :valor="old('r.' . $p->id)" :etiqueta="$p->texto" tam="lg" :required="$p->obligatoria" />
                                @error('r.' . $p->id)<div class="enc-err">{{ $message }}</div>@enderror
                            </div>
                        @endforeach
                    </div>
                @endif

                @if($porGrupo['aspectos']->isNotEmpty())
                    <div class="enc-card">
                        <p class="enc-sec">Califica cada aspecto</p>
                        @foreach($porGrupo['aspectos'] as $p)
                            <div class="enc-q">
                                <x-rsv.estrellas name="r[{{ $p->id }}]" :valor="old('r.' . $p->id)" :etiqueta="$p->texto" tam="md" :required="$p->obligatoria" />
                                @error('r.' . $p->id)<div class="enc-err">{{ $message }}</div>@enderror
                            </div>
                        @endforeach
                    </div>
                @endif

                @if($porGrupo['escala']->isNotEmpty())
                    <div class="enc-card">
                        <p class="enc-sec">Recomendación</p>
                        @foreach($porGrupo['escala'] as $p)
                            <fieldset class="enc-q border-0 p-0 m-0">
                                <legend class="enc-lbl" style="float:none;">{{ $p->texto }} @if($p->obligatoria)<span class="text-danger">*</span>@endif</legend>
                                <div class="enc-escala" role="radiogroup">
                                    @for($i = 0; $i <= 10; $i++)
                                        <input type="radio" id="esc{{ $p->id }}_{{ $i }}" name="r[{{ $p->id }}]" value="{{ $i }}" @checked(old('r.' . $p->id) !== null && (int) old('r.' . $p->id) === $i)>
                                        <label for="esc{{ $p->id }}_{{ $i }}">{{ $i }}</label>
                                    @endfor
                                </div>
                                <div class="enc-escala-leyenda"><span>0 · Nada probable</span><span>10 · Muy probable</span></div>
                                @error('r.' . $p->id)<div class="enc-err">{{ $message }}</div>@enderror
                            </fieldset>
                        @endforeach
                    </div>
                @endif

                @if($porGrupo['texto']->isNotEmpty() || $porGrupo['si_no']->isNotEmpty())
                    <div class="enc-card">
                        <p class="enc-sec">Cuéntanos más <span class="fw-normal text-muted text-lowercase">(solo lo ve la Asociación)</span></p>
                        @foreach($porGrupo['texto'] as $p)
                            <div class="enc-q">
                                <label class="enc-lbl" for="txt{{ $p->id }}">{{ $p->texto }} @if(!$p->obligatoria)<span class="fw-normal text-muted js-opcional">(opcional)</span>@else<span class="text-danger">*</span>@endif</label>
                                <textarea class="form-control" id="txt{{ $p->id }}" name="r[{{ $p->id }}]" rows="2" maxlength="2000"
                                          @if($p->aspecto === 'mejora') data-mejora="1" @endif>{{ old('r.' . $p->id) }}</textarea>
                                @if($p->aspecto === 'mejora')
                                    <div class="enc-err d-none js-mejora-aviso">Calificaste algún aspecto con menos de 4 estrellas: cuéntanos qué podemos mejorar.</div>
                                @endif
                                @error('r.' . $p->id)<div class="enc-err">{{ $message }}</div>@enderror
                            </div>
                        @endforeach

                        @foreach($porGrupo['si_no'] as $p)
                            @php $esDanos = $p->aspecto === 'danos'; @endphp
                            <fieldset class="enc-q border-0 p-0 m-0 js-sino" data-detalle="{{ $p->detalle_si ? 1 : 0 }}">
                                <legend class="enc-lbl" style="float:none;">{{ $p->texto }} @if($p->obligatoria)<span class="text-danger">*</span>@endif</legend>
                                <div class="enc-sino">
                                    <input type="radio" id="sn{{ $p->id }}_1" name="r[{{ $p->id }}]" value="1" @checked(old('r.' . $p->id) === '1')>
                                    <label for="sn{{ $p->id }}_1">Sí</label>
                                    <input type="radio" id="sn{{ $p->id }}_0" name="r[{{ $p->id }}]" value="0" @checked(old('r.' . $p->id) === '0')>
                                    <label for="sn{{ $p->id }}_0">No</label>
                                </div>
                                @error('r.' . $p->id)<div class="enc-err">{{ $message }}</div>@enderror
                                @if($p->detalle_si)
                                    <div class="enc-danos js-sino-detalle {{ old('r.' . $p->id) === '1' ? '' : 'd-none' }}">
                                        <label class="enc-lbl" for="det{{ $p->id }}">Describe lo que encontraste <span class="text-danger">*</span></label>
                                        <textarea class="form-control" id="det{{ $p->id }}" name="detalle[{{ $p->id }}]" rows="3" maxlength="2000"
                                                  placeholder="Ej.: la nevera no enfría, faltaban 2 toallas…">{{ old('detalle.' . $p->id) }}</textarea>
                                        @error('detalle.' . $p->id)<div class="enc-err">{{ $message }}</div>@enderror
                                        @if($esDanos)
                                            <label class="enc-lbl mt-2" for="fotosDanos">Fotos <span class="fw-normal text-muted">(opcional, máximo {{ config('rsv.encuestas.max_fotos', 3) }}, 5 MB cada una)</span></label>
                                            <input type="file" class="form-control" id="fotosDanos" name="fotos[]" accept="image/jpeg,image/png,image/webp" multiple>
                                            @error('fotos')<div class="enc-err">{{ $message }}</div>@enderror
                                            @error('fotos.*')<div class="enc-err">{{ $message }}</div>@enderror
                                        @endif
                                    </div>
                                @endif
                            </fieldset>
                        @endforeach
                    </div>
                @endif

                <div class="enc-card">
                    <p class="enc-sec">Reseña para otros asociados <span class="fw-normal text-muted text-lowercase">(opcional)</span></p>
                    <label class="enc-lbl" for="comPub">¿Quieres publicar un comentario para otros asociados?</label>
                    <textarea class="form-control" id="comPub" name="comentario_publico" rows="3" maxlength="500"
                              placeholder="Cuéntales cómo te fue en el apartamento…">{{ old('comentario_publico') }}</textarea>
                    <div class="d-flex justify-content-between enc-priv mt-1">
                        <span>Se publica junto con tu calificación general, después de que un administrador la revise.</span>
                        <span><span id="comPubCnt">{{ mb_strlen((string) old('comentario_publico')) }}</span>/500</span>
                    </div>
                    @error('comentario_publico')<div class="enc-err">{{ $message }}</div>@enderror
                    <div class="mt-2 enc-priv">
                        Publicar como:
                        @php $pc = old('publicar_como', 'nombre'); @endphp
                        <label class="ms-2"><input type="radio" name="publicar_como" value="nombre" @checked($pc === 'nombre')> mi nombre abreviado</label>
                        <label class="ms-2"><input type="radio" name="publicar_como" value="asociado" @checked($pc === 'asociado')> «Asociado»</label>
                    </div>
                </div>

                <button type="submit" class="enc-btn" id="encSubmit"><i class="bi bi-send-fill me-1"></i> Enviar mi calificación</button>
                <p class="enc-priv text-center mt-2 mb-0">Las respuestas sobre mejoras y daños solo las ve la Asociación; nunca se publican.</p>
            </form>

            <script>
            (function () {
                // Sí/No con detalle: mostrar el cuadro de texto (y fotos) solo con "Sí"
                document.querySelectorAll('.js-sino').forEach(function (fs) {
                    var det = fs.querySelector('.js-sino-detalle');
                    if (!det) return;
                    fs.querySelectorAll('input[type=radio]').forEach(function (rb) {
                        rb.addEventListener('change', function () { det.classList.toggle('d-none', rb.value !== '1' || !rb.checked); });
                    });
                });
                var com = document.getElementById('comPub'), cnt = document.getElementById('comPubCnt');
                if (com && cnt) com.addEventListener('input', function () { cnt.textContent = com.value.length; });
                var fotos = document.getElementById('fotosDanos'), max = {{ (int) config('rsv.encuestas.max_fotos', 3) }};
                if (fotos) fotos.addEventListener('change', function () {
                    if (fotos.files.length > max) { alert('Puedes adjuntar máximo ' + max + ' fotos.'); fotos.value = ''; }
                });
                // Menos de 4 estrellas en algún aspecto → «¿Qué deberíamos mejorar?» obligatoria (igual que el servidor)
                var idsEstrellas = @json($preguntas->where('tipo', \App\Models\Rsv\EncuestaPregunta::TIPO_ESTRELLAS)->pluck('id')->values());
                var mejora = document.querySelector('[data-mejora="1"]');
                var formE = document.getElementById('encForm');
                function revisarMejora() {
                    if (!mejora || !formE) return;
                    var baja = idsEstrellas.some(function (id) {
                        var sel = formE.querySelector('input[name="r[' + id + ']"]:checked');
                        return sel && parseInt(sel.value, 10) >= 1 && parseInt(sel.value, 10) < 4;
                    });
                    mejora.required = baja;
                    var aviso = mejora.parentNode.querySelector('.js-mejora-aviso');
                    if (aviso) aviso.classList.toggle('d-none', !baja || mejora.value.trim() !== '');
                    var opc = mejora.parentNode.querySelector('.js-opcional');
                    if (opc) opc.textContent = baja ? '(obligatoria)' : '(opcional)';
                }
                if (formE) { formE.addEventListener('change', revisarMejora); formE.addEventListener('input', revisarMejora); revisarMejora(); }

                // Evita doble envío
                var f = document.getElementById('encForm'), b = document.getElementById('encSubmit');
                if (f && b) f.addEventListener('submit', function () { b.disabled = true; b.innerHTML = 'Enviando…'; });
            })();
            </script>
        @endif
    </div>
</x-base-layout>
