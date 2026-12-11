{{--
    Panel admin · Pestaña ENCUESTAS (encuestas de satisfacción, reseñas y novedades).
    Se incluye en modo Global y en modo Inmueble:
      @include('rsv.admin.partials.tab-encuestas', ['encPref' => 'enc', 'encInmueble' => null])
      @include('rsv.admin.partials.tab-encuestas', ['encPref' => 'single-enc', 'encInmueble' => $inmueble])
    Sub-pestañas: Moderación · Novedades · Preguntas (cuestionario versionado; editar exige rsv.encuestas.configurar).
--}}
@php
    $encPref = $encPref ?? 'enc';
    $idInm   = isset($encInmueble) && $encInmueble ? (int) $encInmueble->id : null;
    $puedeModerar  = \App\Services\Rsv\RsvAcceso::puede(\App\Services\Rsv\RsvAcceso::RESENAS_MODERAR);
    $puedeNovedad  = \App\Services\Rsv\RsvAcceso::puede(\App\Services\Rsv\RsvAcceso::NOVEDADES_GESTIONAR);
    $encDestacada  = (int) request('encuesta', 0);

    $resenasAdm = collect(); $novedadesAdm = collect();
    try {
        $resenasAdm = \App\Models\Rsv\Resena::with(['user:id,name', 'inmueble:id,name', 'reserva:id,codigo_reserva,fecha_inicio,fecha_fin',
                'encuesta.respuestas', 'moderador:id,name'])
            ->when($idInm, fn ($q) => $q->where('id_rsv_catalogo_inmueble', $idInm))
            ->orderByRaw("FIELD(estado, 'pendiente', 'aprobada', 'rechazada')")
            ->orderByDesc('created_at')->limit(150)->get();
        $novedadesAdm = \App\Models\Rsv\Novedad::with(['inmueble:id,name', 'reserva:id,codigo_reserva,fecha_inicio,fecha_fin,id_user',
                'reserva.user:id,name', 'atendidaPor:id,name', 'encuesta.respuestas'])
            ->when($idInm, fn ($q) => $q->where('id_rsv_catalogo_inmueble', $idInm))
            ->orderByRaw("FIELD(estado, 'abierta', 'en_revision', 'resuelta')")
            ->orderByDesc('created_at')->limit(150)->get();
    } catch (\Throwable $e) {
        \Illuminate\Support\Facades\Log::warning('admin.tab-encuestas: ' . $e->getMessage());
    }
    $cntRes = ['pendiente' => 0, 'aprobada' => 0, 'rechazada' => 0];
    foreach ($resenasAdm as $r) { $cntRes[$r->estado] = ($cntRes[$r->estado] ?? 0) + 1; }
    $cntNov = ['abierta' => 0, 'en_revision' => 0, 'resuelta' => 0];
    foreach ($novedadesAdm as $n) { $cntNov[$n->estado] = ($cntNov[$n->estado] ?? 0) + 1; }
    $fechas = fn ($res) => ($res && $res->fecha_inicio && $res->fecha_fin)
        ? \Carbon\Carbon::parse($res->fecha_inicio)->format('d/m/Y') . ' al ' . \Carbon\Carbon::parse($res->fecha_fin)->format('d/m/Y') : '—';
    $tipoPorPregunta = \App\Models\Rsv\EncuestaPregunta::pluck('tipo', 'id');

    // Preguntas del cuestionario vigente
    $puedeVerPreg  = \App\Services\Rsv\RsvAcceso::puede(\App\Services\Rsv\RsvAcceso::ENCUESTAS_VER, \App\Services\Rsv\RsvAcceso::ENCUESTAS_CONFIG);
    $puedeConfPreg = \App\Services\Rsv\RsvAcceso::puede(\App\Services\Rsv\RsvAcceso::ENCUESTAS_CONFIG);
    $preguntasVig  = collect(); $versionEnc = 1; $retiradasCnt = 0;
    if ($puedeVerPreg) {
        try {
            $preguntasVig = \App\Models\Rsv\EncuestaPregunta::vigentes()->withCount('respuestas')->get();
            $versionEnc   = \App\Models\Rsv\EncuestaPregunta::versionVigente();
            $retiradasCnt = \App\Models\Rsv\EncuestaPregunta::whereNotNull('version_hasta')->count();
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('admin.tab-encuestas preguntas: ' . $e->getMessage());
        }
    }
    $tiposPreg    = \App\Models\Rsv\EncuestaPregunta::TIPOS_NOMBRE;
    $aspectosPreg = \App\Models\Rsv\EncuestaPregunta::aspectosNombre();
@endphp

@once
<style>
    .enca-card { border:1px solid #e9eef4; border-radius:8px; background:#fff; padding:10px 12px; margin-bottom:8px; font-size:12px; color:#475569; }
    .enca-card.is-pend { border-left:3px solid #f59e0b; }
    .enca-card.is-ok { border-left:3px solid #16a34a; }
    .enca-card.is-bad { border-left:3px solid #dc2626; }
    .enca-card.is-dest { box-shadow:0 0 0 2px #3d7a5c; }
    .enca-tit { font-weight:700; color:#334155; font-size:13px; }
    .enca-sub { color:#94a3b8; font-size:11px; }
    .enca-com { margin:6px 0; color:#334155; font-size:13px; }
    .enca-pill { font-size:10.5px; font-weight:700; border-radius:20px; padding:1px 8px; white-space:nowrap; }
    .enca-pill.p-pend { background:#fffbeb; color:#b45309; border:1px solid #fde68a; }
    .enca-pill.p-ok { background:#f0fdf4; color:#15803d; border:1px solid #bbf7d0; }
    .enca-pill.p-bad { background:#fef2f2; color:#b91c1c; border:1px solid #fecaca; }
    .enca-pill.p-rev { background:#eff6ff; color:#1d4ed8; border:1px solid #bfdbfe; }
    .enca-chip { font-size:11px; border:1px solid #e2e8f0; background:#fff; border-radius:20px; padding:2px 10px; color:#64748b; cursor:pointer; }
    .enca-chip.active { background:#3d7a5c; color:#fff; border-color:#3d7a5c; }
    .enca-btn { font-size:11.5px; font-weight:700; border-radius:6px; padding:3px 10px; border:1px solid; cursor:pointer; background:#fff; }
    .enca-btn-ok { color:#15803d; border-color:#bbf7d0; } .enca-btn-ok:hover { background:#f0fdf4; }
    .enca-btn-bad { color:#b91c1c; border-color:#fecaca; } .enca-btn-bad:hover { background:#fef2f2; }
    .enca-btn-sec { color:#3d7a5c; border-color:#cfe3d8; } .enca-btn-sec:hover { background:#f0f7f3; }
    .enca-det { background:#fafbfd; border:1px solid #eef2f6; border-radius:6px; padding:6px 9px; margin-top:6px; }
    .enca-det .fila { display:flex; justify-content:space-between; gap:10px; padding:2px 0; border-bottom:1px dashed #eef2f6; }
    .enca-det .fila:last-child { border-bottom:0; }
    .enca-fotos img { width:72px; height:72px; object-fit:cover; border-radius:6px; border:1px solid #e2e8f0; margin-right:6px; }
    .enca-msg { font-size:11.5px; font-weight:600; margin-top:4px; }
</style>
@endonce

<div class="enca-root" data-pref="{{ $encPref }}">
    <div class="subnav-fusion d-flex align-items-center justify-content-between flex-wrap gap-2">
        <div class="d-flex align-items-center gap-2 text-success-emphasis fw-bold small">
            <i class="bi bi-diagram-3-fill"></i> Satisfacción del asociado:
        </div>
        <ul class="nav nav-pills sub-pills gap-1 mb-0 tab-memory-child" data-parent-tab="#{{ $encPref === 'enc' ? 'global-encuestas' : 'encuestas' }}" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" data-bs-toggle="pill" data-bs-target="#{{ $encPref }}-sub-moderacion" type="button" role="tab">
                    <i class="bi bi-chat-square-quote me-1"></i> Moderación
                    @if($cntRes['pendiente'])<span class="badge bg-warning text-dark ms-1">{{ $cntRes['pendiente'] }}</span>@endif
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" data-bs-toggle="pill" data-bs-target="#{{ $encPref }}-sub-novedades" type="button" role="tab">
                    <i class="bi bi-tools me-1"></i> Novedades
                    @if($cntNov['abierta'] + $cntNov['en_revision'])<span class="badge bg-danger ms-1">{{ $cntNov['abierta'] + $cntNov['en_revision'] }}</span>@endif
                </button>
            </li>
            @if($puedeVerPreg)
                <li class="nav-item" role="presentation">
                    <button class="nav-link" data-bs-toggle="pill" data-bs-target="#{{ $encPref }}-sub-preguntas" type="button" role="tab">
                        <i class="bi bi-ui-checks me-1"></i> Preguntas
                        <span class="badge bg-secondary ms-1">{{ $preguntasVig->count() }}</span>
                    </button>
                </li>
            @endif
        </ul>
    </div>

    <div class="tab-content p-3">
        {{-- ═════════════ MODERACIÓN DE RESEÑAS ═════════════ --}}
        <div class="tab-pane fade show active" id="{{ $encPref }}-sub-moderacion" role="tabpanel">
            <div class="d-flex align-items-center gap-1 flex-wrap mb-2 js-enca-chips" data-lista="{{ $encPref }}-lista-res">
                <button type="button" class="enca-chip active" data-f="pendiente">Pendientes ({{ $cntRes['pendiente'] }})</button>
                <button type="button" class="enca-chip" data-f="aprobada">Publicadas ({{ $cntRes['aprobada'] }})</button>
                <button type="button" class="enca-chip" data-f="rechazada">Rechazadas ({{ $cntRes['rechazada'] }})</button>
                <button type="button" class="enca-chip" data-f="all">Todas ({{ $resenasAdm->count() }})</button>
                <span class="enca-sub ms-2">Solo se publican la calificación general y el comentario. Las respuestas de mejora y daños nunca se muestran a los asociados.</span>
            </div>

            <div id="{{ $encPref }}-lista-res">
                @forelse($resenasAdm as $rs)
                    @php
                        $cls = ['pendiente' => 'is-pend', 'aprobada' => 'is-ok', 'rechazada' => 'is-bad'][$rs->estado] ?? '';
                        $pill = ['pendiente' => ['En revisión', 'p-pend'], 'aprobada' => ['Publicada', 'p-ok'], 'rechazada' => ['Rechazada', 'p-bad']][$rs->estado] ?? ['—', ''];
                    @endphp
                    <div class="enca-card {{ $cls }} js-enca-item {{ $encDestacada && $rs->id_rsv_encuesta === $encDestacada ? 'is-dest' : '' }}"
                         data-estado="{{ $rs->estado }}" data-id="{{ $rs->id }}">
                        <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
                            <div>
                                <span class="enca-tit">{{ $rs->inmueble->name ?? '—' }}</span>
                                <span class="enca-sub">· Reserva #{{ $rs->reserva->codigo_reserva ?? $rs->id_rsv_reservas }} · {{ $fechas($rs->reserva) }}</span>
                                <div class="enca-sub">{{ $rs->user->name ?? '—' }} · se publica como <b>{{ $rs->autorPublico() }}</b> · {{ optional($rs->created_at)->format('d/m/Y H:i') }}</div>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <x-rsv.estrellas :valor="$rs->calificacion" tam="sm" />
                                <span class="enca-pill {{ $pill[1] }} js-enca-pill">{{ $pill[0] }}</span>
                            </div>
                        </div>
                        <div class="enca-com">"{{ $rs->comentario }}"</div>
                        <div class="enca-sub js-enca-motivo {{ $rs->motivo_rechazo ? '' : 'd-none' }}">Motivo del rechazo: <span>{{ $rs->motivo_rechazo }}</span></div>
                        @if($rs->moderador)<div class="enca-sub">Moderada por {{ $rs->moderador->name }} · {{ optional($rs->moderada_at)->format('d/m/Y H:i') }}</div>@endif
                        @if($rs->respuesta_admin)<div class="enca-sub mt-1"><b>Respuesta pública:</b> {{ $rs->respuesta_admin }}</div>@endif

                        <div class="d-flex gap-1 flex-wrap mt-2">
                            @if($puedeModerar)
                                <button type="button" class="enca-btn enca-btn-ok js-enca-accion {{ $rs->estado === 'aprobada' ? 'd-none' : '' }}"
                                        data-url="{{ route('rsv.resenas.aprobar', $rs) }}" data-accion="aprobar"><i class="bi bi-check2"></i> Aprobar</button>
                                <button type="button" class="enca-btn enca-btn-bad js-enca-toggle {{ $rs->estado === 'rechazada' ? 'd-none' : '' }}"
                                        data-target="#rech{{ $encPref }}{{ $rs->id }}"><i class="bi bi-x"></i> Rechazar</button>
                                <button type="button" class="enca-btn enca-btn-sec js-enca-toggle" data-target="#resp{{ $encPref }}{{ $rs->id }}"><i class="bi bi-reply"></i> Responder</button>
                            @endif
                            @if($rs->encuesta)
                                <button type="button" class="enca-btn enca-btn-sec js-enca-toggle" data-target="#det{{ $encPref }}{{ $rs->id }}"><i class="bi bi-list-check"></i> Ver encuesta</button>
                            @endif
                        </div>

                        @if($puedeModerar)
                            <div class="mt-2 d-none" id="rech{{ $encPref }}{{ $rs->id }}">
                                <textarea class="form-control form-control-sm" rows="2" maxlength="500" placeholder="Motivo del rechazo (lo verá el asociado)…"></textarea>
                                <button type="button" class="enca-btn enca-btn-bad mt-1 js-enca-accion" data-url="{{ route('rsv.resenas.rechazar', $rs) }}" data-accion="rechazar" data-campo="motivo">Confirmar rechazo</button>
                            </div>
                            <div class="mt-2 d-none" id="resp{{ $encPref }}{{ $rs->id }}">
                                <textarea class="form-control form-control-sm" rows="2" maxlength="1000" placeholder="Respuesta pública de la Asociación (vacía para quitarla)…">{{ $rs->respuesta_admin }}</textarea>
                                <button type="button" class="enca-btn enca-btn-sec mt-1 js-enca-accion" data-url="{{ route('rsv.resenas.responder', $rs) }}" data-accion="responder" data-campo="respuesta">Guardar respuesta</button>
                            </div>
                        @endif
                        @if($rs->encuesta)
                            <div class="enca-det d-none" id="det{{ $encPref }}{{ $rs->id }}">
                                @foreach($rs->encuesta->respuestas as $rp)
                                    @php $tp = $tipoPorPregunta[$rp->id_rsv_encuesta_pregunta] ?? 'estrellas'; @endphp
                                    <div class="fila"><span>{{ $rp->pregunta_texto }}</span>
                                        <b>@if($tp === 'estrellas'){{ $rp->valor_numerico }} ★@elseif($tp === 'escala_0_10'){{ $rp->valor_numerico }}/10@elseif($tp === 'si_no'){{ $rp->valor_numerico ? 'Sí' : 'No' }}@endif
                                            {{ $rp->valor_texto }}</b></div>
                                @endforeach
                            </div>
                        @endif
                        <div class="enca-msg js-enca-msg"></div>
                    </div>
                @empty
                    <div class="text-center py-4 enca-sub">Todavía no hay reseñas.</div>
                @endforelse
                <div class="text-center py-3 enca-sub d-none js-enca-vacio">No hay reseñas en este filtro.</div>
            </div>
        </div>

        {{-- ═════════════ NOVEDADES (DAÑOS REPORTADOS) ═════════════ --}}
        <div class="tab-pane fade" id="{{ $encPref }}-sub-novedades" role="tabpanel">
            <div class="d-flex align-items-center gap-1 flex-wrap mb-2 js-enca-chips" data-lista="{{ $encPref }}-lista-nov">
                <button type="button" class="enca-chip active" data-f="abierta,en_revision">Por atender ({{ $cntNov['abierta'] + $cntNov['en_revision'] }})</button>
                <button type="button" class="enca-chip" data-f="resuelta">Resueltas ({{ $cntNov['resuelta'] }})</button>
                <button type="button" class="enca-chip" data-f="all">Todas ({{ $novedadesAdm->count() }})</button>
            </div>
            <div id="{{ $encPref }}-lista-nov">
                @forelse($novedadesAdm as $nv)
                    @php
                        $cls = ['abierta' => 'is-bad', 'en_revision' => 'is-pend', 'resuelta' => 'is-ok'][$nv->estado] ?? '';
                        $pcl = ['abierta' => 'p-bad', 'en_revision' => 'p-rev', 'resuelta' => 'p-ok'][$nv->estado] ?? '';
                        $fotosNv = $nv->urlsFotos();
                    @endphp
                    <div class="enca-card {{ $cls }} js-enca-item {{ $encDestacada && $nv->id_rsv_encuesta === $encDestacada ? 'is-dest' : '' }}" data-estado="{{ $nv->estado }}">
                        <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
                            <div>
                                <span class="enca-tit">{{ $nv->inmueble->name ?? '—' }}</span>
                                <span class="enca-sub">· Reserva #{{ $nv->reserva->codigo_reserva ?? $nv->id_rsv_reservas }} · {{ $fechas($nv->reserva) }}</span>
                                <div class="enca-sub">Reportó: {{ optional($nv->reserva?->user)->name ?? '—' }} · {{ optional($nv->created_at)->format('d/m/Y H:i') }}</div>
                            </div>
                            <span class="enca-pill {{ $pcl }} js-enca-pill">{{ \App\Models\Rsv\Novedad::ESTADOS[$nv->estado] ?? $nv->estado }}</span>
                        </div>
                        <div class="enca-com">{{ $nv->descripcion }}</div>
                        @if($fotosNv)
                            <div class="enca-fotos my-1">
                                @foreach($fotosNv as $u)<a href="{{ $u }}" target="_blank" rel="noopener"><img src="{{ $u }}" alt="Foto de la novedad"></a>@endforeach
                            </div>
                        @endif
                        @if($nv->atendidaPor)<div class="enca-sub">Atendida por {{ $nv->atendidaPor->name }}@if($nv->resuelta_at) · resuelta el {{ $nv->resuelta_at->format('d/m/Y') }}@endif</div>@endif
                        @if($nv->nota_cierre)<div class="enca-sub"><b>Nota:</b> {{ $nv->nota_cierre }}</div>@endif

                        @if($puedeNovedad)
                            <div class="d-flex gap-2 align-items-start flex-wrap mt-2 js-enca-nov-form">
                                <select class="form-select form-select-sm" style="width:auto;" name="estado">
                                    @foreach(\App\Models\Rsv\Novedad::ESTADOS as $k => $txt)
                                        <option value="{{ $k }}" @selected($nv->estado === $k)>{{ $txt }}</option>
                                    @endforeach
                                </select>
                                <textarea class="form-control form-control-sm" name="nota_cierre" rows="1" maxlength="2000" style="flex:1; min-width:200px;"
                                          placeholder="Seguimiento / cómo se resolvió (obligatorio para Resuelta)">{{ $nv->nota_cierre }}</textarea>
                                <button type="button" class="enca-btn enca-btn-sec js-enca-nov" data-url="{{ route('rsv.novedades.estado', $nv) }}">Guardar</button>
                            </div>
                        @endif
                        <div class="enca-msg js-enca-msg"></div>
                    </div>
                @empty
                    <div class="text-center py-4 enca-sub">No hay novedades reportadas.</div>
                @endforelse
                <div class="text-center py-3 enca-sub d-none js-enca-vacio">No hay novedades en este filtro.</div>
            </div>
        </div>

        {{-- ═════════════ PREGUNTAS DEL CUESTIONARIO ═════════════ --}}
        @if($puedeVerPreg)
            <div class="tab-pane fade" id="{{ $encPref }}-sub-preguntas" role="tabpanel">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                    <span class="enca-sub">
                        Cuestionario vigente: <b>versión {{ $versionEnc }}</b> · {{ $preguntasVig->count() }} preguntas
                        @if($retiradasCnt) · {{ $retiradasCnt }} retiradas (se conservan en las encuestas ya respondidas)@endif.
                        Los cambios aplican a las encuestas nuevas y a las pendientes; las respondidas no cambian.
                    </span>
                    @if($puedeConfPreg)
                        <button type="button" class="enca-btn enca-btn-ok js-enca-toggle" data-target="#{{ $encPref }}-preg-nueva"><i class="bi bi-plus-lg"></i> Nueva pregunta</button>
                    @endif
                </div>

                @if($puedeConfPreg)
                    <div class="enca-card d-none js-enca-item" id="{{ $encPref }}-preg-nueva">
                        <div class="enca-tit mb-1">Nueva pregunta</div>
                        @include('rsv.admin.partials.encuesta-pregunta-form', ['pq' => null, 'urlPreg' => route('rsv.encuestas.preguntas.store'), 'botonPreg' => 'Agregar pregunta'])
                        <div class="enca-msg js-enca-msg"></div>
                    </div>
                @endif

                @forelse($preguntasVig as $pq)
                    <div class="enca-card js-enca-item">
                        <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
                            <div>
                                <span class="enca-sub">#{{ $pq->orden }}</span>
                                <span class="enca-tit">{{ $pq->texto }}</span>
                                <div class="enca-sub">
                                    {{ $tiposPreg[$pq->tipo] ?? $pq->tipo }}
                                    · {{ $pq->aspecto ? ($aspectosPreg[$pq->aspecto] ?? $pq->aspecto) : 'Sin aspecto (informativa)' }}
                                    · {{ $pq->obligatoria ? 'Obligatoria' : 'Opcional' }}
                                    @if($pq->detalle_si) · con "Sí" pide detalle @endif
                                    · {{ $pq->respuestas_count }} respuestas
                                </div>
                            </div>
                            @if($puedeConfPreg)
                                <div class="d-flex gap-1">
                                    <button type="button" class="enca-btn enca-btn-sec js-enca-toggle" data-target="#{{ $encPref }}-preg-ed{{ $pq->id }}"><i class="bi bi-pencil"></i> Editar</button>
                                    @if($pq->aspecto !== \App\Models\Rsv\EncuestaPregunta::ASPECTO_GENERAL)
                                        <button type="button" class="enca-btn enca-btn-bad js-enca-preg-retirar" data-url="{{ route('rsv.encuestas.preguntas.retirar', $pq) }}"
                                                data-texto="{{ $pq->texto }}"><i class="bi bi-archive"></i> Retirar</button>
                                    @endif
                                </div>
                            @endif
                        </div>
                        @if($puedeConfPreg)
                            <div class="d-none mt-2" id="{{ $encPref }}-preg-ed{{ $pq->id }}">
                                @if($pq->respuestas_count)
                                    <div class="enca-sub mb-1"><i class="bi bi-info-circle"></i> Ya tiene respuestas: si cambias algo distinto del orden se crea una versión nueva y las respuestas anteriores conservan el texto original.</div>
                                @endif
                                @include('rsv.admin.partials.encuesta-pregunta-form', ['pq' => $pq, 'urlPreg' => route('rsv.encuestas.preguntas.update', $pq), 'botonPreg' => 'Guardar cambios'])
                            </div>
                        @endif
                        <div class="enca-msg js-enca-msg"></div>
                    </div>
                @empty
                    <div class="text-center py-4 enca-sub">No hay preguntas vigentes.</div>
                @endforelse
            </div>
        @endif
    </div>
</div>

@once
<script>
(function () {
    'use strict';
    var CSRF = (document.querySelector('meta[name="csrf-token"]') || {}).content || '';

    function filtrar(chips) {
        var activo = chips.querySelector('.enca-chip.active');
        var f = activo ? activo.getAttribute('data-f') : 'all';
        var lista = document.getElementById(chips.getAttribute('data-lista'));
        if (!lista) return;
        var vis = 0, permitidos = f === 'all' ? null : f.split(',');
        lista.querySelectorAll('.js-enca-item').forEach(function (it) {
            var ok = !permitidos || permitidos.indexOf(it.getAttribute('data-estado')) !== -1;
            it.style.display = ok ? '' : 'none';
            if (ok) vis++;
        });
        var vacio = lista.querySelector('.js-enca-vacio');
        if (vacio) vacio.classList.toggle('d-none', vis > 0 || !lista.querySelector('.js-enca-item'));
    }
    document.querySelectorAll('.js-enca-chips').forEach(function (chips) {
        filtrar(chips);
        chips.addEventListener('click', function (e) {
            var c = e.target.closest('.enca-chip');
            if (!c) return;
            chips.querySelectorAll('.enca-chip').forEach(function (x) { x.classList.remove('active'); });
            c.classList.add('active');
            filtrar(chips);
        });
    });

    function post(url, datos) {
        var fd = new FormData();
        Object.keys(datos || {}).forEach(function (k) { fd.append(k, datos[k]); });
        return fetch(url, { method: 'POST', body: fd, headers: { 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); });
    }
    function mensaje(card, txt, ok) {
        var m = card.querySelector('.js-enca-msg');
        if (m) { m.textContent = txt; m.style.color = ok ? '#15803d' : '#b91c1c'; }
    }
    function errores(j) {
        if (j && j.errors) return Object.values(j.errors).flat().join(' ');
        return (j && j.message) || 'No se pudo guardar.';
    }

    document.addEventListener('click', function (e) {
        var t = e.target.closest('.js-enca-toggle');
        if (t) { var box = document.querySelector(t.getAttribute('data-target')); if (box) box.classList.toggle('d-none'); return; }

        var b = e.target.closest('.js-enca-accion');
        if (b) {
            var card = b.closest('.js-enca-item'), datos = {};
            var campo = b.getAttribute('data-campo');
            if (campo) { var ta = b.parentElement.querySelector('textarea'); datos[campo] = ta ? ta.value : ''; }
            b.disabled = true;
            post(b.getAttribute('data-url'), datos).then(function (res) {
                b.disabled = false;
                if (!res.ok || !res.j.ok) { mensaje(card, errores(res.j), false); return; }
                mensaje(card, res.j.message, true);
                if (b.getAttribute('data-accion') !== 'responder') {
                    var est = res.j.estado;
                    card.setAttribute('data-estado', est);
                    card.classList.remove('is-pend', 'is-ok', 'is-bad');
                    card.classList.add(est === 'aprobada' ? 'is-ok' : 'is-bad');
                    var p = card.querySelector('.js-enca-pill');
                    if (p) { p.textContent = est === 'aprobada' ? 'Publicada' : 'Rechazada'; p.className = 'enca-pill js-enca-pill ' + (est === 'aprobada' ? 'p-ok' : 'p-bad'); }
                    var mot = card.querySelector('.js-enca-motivo');
                    if (mot) { mot.classList.toggle('d-none', !res.j.motivo); var s = mot.querySelector('span'); if (s) s.textContent = res.j.motivo || ''; }
                    card.querySelectorAll('[data-accion="aprobar"]').forEach(function (x) { x.classList.toggle('d-none', est === 'aprobada'); });
                    card.querySelectorAll('.js-enca-toggle[data-target^="#rech"]').forEach(function (x) { x.classList.toggle('d-none', est === 'rechazada'); });
                    var rech = card.querySelector('[id^="rech"]'); if (rech) rech.classList.add('d-none');
                }
            }).catch(function () { b.disabled = false; mensaje(card, 'Error de conexión.', false); });
            return;
        }

        var pg = e.target.closest('.js-enca-preg-guardar');
        if (pg) {
            var cardP = pg.closest('.js-enca-item'), fp = pg.closest('.js-enca-preg-form'), dp = {};
            fp.querySelectorAll('[name]').forEach(function (el) {
                dp[el.name] = el.type === 'checkbox' ? (el.checked ? '1' : '0') : el.value;
            });
            pg.disabled = true;
            post(pg.getAttribute('data-url'), dp).then(function (res) {
                pg.disabled = false;
                if (!res.ok || !res.j.ok) { mensaje(cardP, errores(res.j), false); return; }
                mensaje(cardP, res.j.message + ' Actualizando…', true);
                setTimeout(function () { location.reload(); }, 900);
            }).catch(function () { pg.disabled = false; mensaje(cardP, 'Error de conexión.', false); });
            return;
        }

        var pr = e.target.closest('.js-enca-preg-retirar');
        if (pr) {
            if (!confirm('¿Retirar del cuestionario la pregunta "' + pr.getAttribute('data-texto') + '"?\nLas respuestas ya dadas se conservan.')) return;
            var cardR = pr.closest('.js-enca-item');
            pr.disabled = true;
            post(pr.getAttribute('data-url'), {}).then(function (res) {
                pr.disabled = false;
                if (!res.ok || !res.j.ok) { mensaje(cardR, errores(res.j), false); return; }
                mensaje(cardR, res.j.message + ' Actualizando…', true);
                setTimeout(function () { location.reload(); }, 900);
            }).catch(function () { pr.disabled = false; mensaje(cardR, 'Error de conexión.', false); });
            return;
        }

        var n = e.target.closest('.js-enca-nov');
        if (n) {
            var cardN = n.closest('.js-enca-item'), form = n.closest('.js-enca-nov-form');
            var datosN = { estado: form.querySelector('[name=estado]').value, nota_cierre: form.querySelector('[name=nota_cierre]').value };
            n.disabled = true;
            post(n.getAttribute('data-url'), datosN).then(function (res) {
                n.disabled = false;
                if (!res.ok || !res.j.ok) { mensaje(cardN, errores(res.j), false); return; }
                mensaje(cardN, res.j.message, true);
                cardN.setAttribute('data-estado', res.j.estado);
                var p = cardN.querySelector('.js-enca-pill');
                if (p) { p.textContent = res.j.estado_txt; p.className = 'enca-pill js-enca-pill ' + ({ abierta: 'p-bad', en_revision: 'p-rev', resuelta: 'p-ok' }[res.j.estado] || ''); }
                cardN.classList.remove('is-pend', 'is-ok', 'is-bad');
                cardN.classList.add({ abierta: 'is-bad', en_revision: 'is-pend', resuelta: 'is-ok' }[res.j.estado] || '');
            }).catch(function () { n.disabled = false; mensaje(cardN, 'Error de conexión.', false); });
        }
    });
})();
</script>
@endonce
