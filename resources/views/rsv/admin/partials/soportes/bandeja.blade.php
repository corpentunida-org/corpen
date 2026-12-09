{{-- resources/views/rsv/admin/partials/soportes/bandeja.blade.php
     Bandeja de solicitudes del Portal Asociado (WhatsApp y tickets) para los agentes.
     «Mías» = WhatsApp que llegaron a mí (agente vinculado en el inmueble) + tickets (los ven todos).
     Cierre con observación + soporte (archivo). Filtros: ?sop_bv=mias|todas · ?sop_be=pendiente|cerrada · ?sop_bc=whatsapp|ticket --}}
@php
    $bListo = \Illuminate\Support\Facades\Schema::hasColumn('rsv_soporte_solicitudes', 'estado');
    $bUid   = (int) auth()->id();
    $bPuede = \App\Services\Rsv\RsvAcceso::puede(\App\Services\Rsv\RsvAcceso::SOPORTES_RESPONDER);
    $bVista = request('sop_bv') === 'todas' ? 'todas' : 'mias';
    $bEstado = request('sop_be') === 'cerrada' ? 'cerrada' : 'pendiente';
    $bCanal = in_array(request('sop_bc'), ['whatsapp', 'ticket'], true) ? request('sop_bc') : null;

    $bItems = collect(); $bCnt = ['mias' => 0, 'todas' => 0, 'cerradas' => 0];
    if ($bListo) {
        $bMias = fn ($q) => $q->where(fn ($w) => $w->where('agente_user_id', $bUid)->orWhere('canal', 'ticket'));
        $bBase = \App\Models\Rsv\SoporteSolicitud::query();
        $bCnt['mias']     = $bMias((clone $bBase)->where('estado', 'pendiente'))->count();
        $bCnt['todas']    = (clone $bBase)->where('estado', 'pendiente')->count();
        $bCnt['cerradas'] = (clone $bBase)->where('estado', 'cerrada')->count();

        $bQ = \App\Models\Rsv\SoporteSolicitud::with([
                'motivo:id,nombre', 'user:id,name,nid,email,telefono', 'agenteUser:id,name', 'cerradaPor:id,name',
                'reserva:id,codigo_reserva,id_rsv_catalogo_inmueble,fecha_inicio,fecha_fin', 'reserva.inmueble:id,name',
            ])
            ->where('estado', $bEstado)
            ->when($bVista === 'mias', $bMias)
            ->when($bCanal, fn ($q) => $q->where('canal', $bCanal))
            ->orderBy($bEstado === 'pendiente' ? 'created_at' : 'cerrada_at', $bEstado === 'pendiente' ? 'asc' : 'desc');
        $bItems = $bEstado === 'pendiente' ? $bQ->limit(200)->get() : $bQ->limit(100)->get();

        // Estado del ticket en el módulo Soportes (solo referencia)
        $bTk = $bItems->pluck('id_scp_soporte')->filter()->unique();
        $bTkEstados = $bTk->isEmpty() ? collect() : \App\Models\Soportes\ScpSoporte::with('estadoSoporte')->whereIn('id', $bTk)->get()
            ->mapWithKeys(fn ($t) => [$t->id => optional($t->estadoSoporte)->nombre ?? 'Sin asignar']);

        // Historial de respuestas del equipo en el chat de la reserva desde que se pidió cada solicitud
        $bResIds = $bItems->pluck('id_rsv_reservas')->filter()->unique();
        $bRespuestas = $bResIds->isEmpty() ? collect() : \App\Models\Rsv\Mensaje::with('remitente:id,name')
            ->whereIn('id_rsv_reservas', $bResIds)
            ->where('created_at', '>=', $bItems->min('created_at'))
            ->where(fn ($q) => $q->whereNull('tipo_mensaje')->orWhere('tipo_mensaje', '!=', 'ticket'))
            ->orderBy('created_at')->get()->groupBy('id_rsv_reservas');
    }
    $bUrl = fn ($extra) => request()->fullUrlWithQuery(array_merge(['sop_bv' => $bVista, 'sop_be' => $bEstado, 'sop_bc' => $bCanal], $extra));
@endphp

<style>
    .bnd-item { background:#fff; border:1px solid #e9eef4; border-radius:8px; padding:10px 12px; margin-bottom:8px; }
    .bnd-item.cerrada { background:#fafbfd; }
    .bnd-meta { font-size:10px; color:#64748b; }
    .bnd-chip { font-size:9px; font-weight:700; border-radius:10px; padding:2px 8px; white-space:nowrap; }
    .bnd-det { font-size:11px; color:#334155; white-space:pre-line; }
    .bnd-filtro .btn { font-size:10px; padding:2px 9px; }
</style>

<div id="bndRoot">
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
        <div>
            <div class="fw-bold" style="font-size:13px; color:#1e293b;"><i class="bi bi-inbox me-1 text-primary"></i> Bandeja de solicitudes del asociado</div>
            <div class="text-muted" style="font-size:10px;">Solicitudes por WhatsApp y tickets del Portal Asociado. Ciérralas con una observación y el soporte de la atención.</div>
        </div>
        <div class="d-flex flex-wrap gap-2 bnd-filtro">
            <div class="btn-group">
                <a href="{{ $bUrl(['sop_bv' => 'mias', 'sop_be' => 'pendiente']) }}" class="btn {{ $bVista === 'mias' && $bEstado === 'pendiente' ? 'btn-primary' : 'btn-outline-secondary' }}">Mis pendientes <span class="badge bg-light text-dark ms-1">{{ $bCnt['mias'] }}</span></a>
                <a href="{{ $bUrl(['sop_bv' => 'todas', 'sop_be' => 'pendiente']) }}" class="btn {{ $bVista === 'todas' && $bEstado === 'pendiente' ? 'btn-primary' : 'btn-outline-secondary' }}">Todas pendientes <span class="badge bg-light text-dark ms-1">{{ $bCnt['todas'] }}</span></a>
                <a href="{{ $bUrl(['sop_bv' => 'todas', 'sop_be' => 'cerrada']) }}" class="btn {{ $bEstado === 'cerrada' ? 'btn-primary' : 'btn-outline-secondary' }}">Cerradas <span class="badge bg-light text-dark ms-1">{{ $bCnt['cerradas'] }}</span></a>
            </div>
            <div class="btn-group">
                <a href="{{ $bUrl(['sop_bc' => null]) }}" class="btn {{ !$bCanal ? 'btn-dark' : 'btn-outline-secondary' }}">Todos</a>
                <a href="{{ $bUrl(['sop_bc' => 'whatsapp']) }}" class="btn {{ $bCanal === 'whatsapp' ? 'btn-success' : 'btn-outline-secondary' }}"><i class="bi bi-whatsapp"></i> WhatsApp</a>
                <a href="{{ $bUrl(['sop_bc' => 'ticket']) }}" class="btn {{ $bCanal === 'ticket' ? 'btn-info' : 'btn-outline-secondary' }}"><i class="bi bi-ticket-perforated"></i> Ticket</a>
            </div>
        </div>
    </div>

    @if(!$bListo)
        <div class="alert alert-warning py-2" style="font-size:11px;">Falta correr la migración <code>2026_12_04_140000_cierre_rsv_soporte_solicitudes</code>.</div>
    @elseif($bItems->isEmpty())
        <div class="text-center text-muted py-4 border rounded-3 bg-white" style="font-size:11.5px; border-style:dashed !important;">
            <i class="bi bi-check2-circle d-block mb-1" style="font-size:22px; color:#22c55e;"></i>
            {{ $bEstado === 'pendiente' ? ($bVista === 'mias' ? 'No tienes solicitudes pendientes.' : 'No hay solicitudes pendientes.') : 'Aún no hay solicitudes cerradas.' }}
        </div>
    @else
        @foreach($bItems as $s)
            @php
                $bAsoc = $s->user;
                $bRes  = $s->reserva;
                $bEdad = $s->created_at->diffForHumans(null, true);
                $bVieja = $s->estado === 'pendiente' && $s->created_at->lt(now()->subDay());
                $bTel  = preg_replace('/\D+/', '', (string) optional($bAsoc)->telefono);
                if ($bTel !== '' && strlen($bTel) === 10) { $bTel = '57' . $bTel; }
                // Respuestas del equipo (no del titular) en el chat de la reserva desde la solicitud
                $bHist = $bRes ? collect($bRespuestas[$bRes->id] ?? [])
                    ->filter(fn ($m) => $m->created_at >= $s->created_at && (int) $m->id_user_remitente !== (int) $s->id_user)
                    ->when($s->cerrada_at, fn ($c) => $c->filter(fn ($m) => $m->created_at <= $s->cerrada_at)) : collect();
            @endphp
            <div class="bnd-item {{ $s->estado === 'cerrada' ? 'cerrada' : '' }}" style="{{ $bVieja ? 'border-left:3px solid #f59e0b;' : '' }}">
                <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
                    <div style="min-width:0;">
                        <div class="d-flex align-items-center flex-wrap gap-1 mb-1">
                            <span class="text-muted" style="font-size:10px;">#{{ $s->id }}</span>
                            @if($s->canal === 'whatsapp')
                                <span class="bnd-chip" style="background:#dcfce7; color:#166534;"><i class="bi bi-whatsapp"></i> WhatsApp · {{ $s->agente_nombre ?: 'Agente' }}</span>
                            @else
                                <span class="bnd-chip" style="background:#dbeafe; color:#1e40af;"><i class="bi bi-ticket-perforated"></i> Ticket #{{ $s->id_scp_soporte }} · {{ $bTkEstados[$s->id_scp_soporte] ?? '—' }}</span>
                            @endif
                            <span class="bnd-chip" style="background:#f1f5f9; color:#334155;">{{ optional($s->motivo)->nombre ?? 'Sin motivo' }}</span>
                            @if($s->estado === 'pendiente')
                                <span class="bnd-chip" style="{{ $bVieja ? 'background:#fef3c7; color:#92400e;' : 'background:#fff7ed; color:#c2410c;' }}"><i class="bi bi-hourglass-split"></i> Pendiente hace {{ $bEdad }}</span>
                            @else
                                <span class="bnd-chip" style="background:#dcfce7; color:#166534;"><i class="bi bi-check2-all"></i> Cerrada</span>
                            @endif
                        </div>
                        <div style="font-size:11.5px; font-weight:700; color:#1e293b;">
                            {{ \Illuminate\Support\Str::title(mb_strtolower((string) optional($bAsoc)->name)) ?: 'Asociado' }}
                            @if(optional($bAsoc)->nid)<span class="text-muted fw-normal" style="font-size:10px;"> · C.C. {{ $bAsoc->nid }}</span>@endif
                        </div>
                        <div class="bnd-meta">
                            @if($bRes)
                                Reserva #{{ $bRes->codigo_reserva }} · {{ optional($bRes->inmueble)->name }}
                                · {{ optional($bRes->fecha_inicio)->format('d/m/Y') }} – {{ optional($bRes->fecha_fin)->format('d/m/Y') }}
                            @else
                                Consulta general (sin reserva)
                            @endif
                            · Solicitada {{ $s->created_at->format('d/m/Y H:i') }}
                            @if($s->canal === 'whatsapp' && $s->agenteUser) · Atiende: {{ $s->agenteUser->name }} @endif
                        </div>
                        @if($s->detalle)
                            <div class="bnd-det mt-1">{{ $s->detalle }}</div>
                        @endif
                        @if($bHist->isNotEmpty())
                            <div class="mt-2 ps-2" style="border-left:2px solid #93c5fd;">
                                <div style="font-size:9px; font-weight:800; letter-spacing:.05em; text-transform:uppercase; color:#1d4ed8;"><i class="bi bi-reply-all"></i> Respuestas enviadas al asociado ({{ $bHist->count() }})</div>
                                @foreach($bHist as $mh)
                                    <div class="mt-1" style="font-size:10.5px; color:#334155;">
                                        <span class="fw-bold">{{ optional($mh->remitente)->name ?? 'Soporte' }}</span>
                                        <span class="text-muted">· {{ $mh->created_at->format('d/m/Y H:i') }}</span>
                                        <div class="bnd-det" style="font-size:10.5px;">{{ $mh->contenido }}</div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                        @if($s->estado === 'cerrada')
                            <div class="mt-2 p-2 rounded" style="background:#f0fdf4; border:1px solid #bbf7d0; font-size:11px;">
                                <div class="fw-bold" style="color:#166534; font-size:10px;">
                                    <i class="bi bi-check2-circle"></i> Cerrada por {{ optional($s->cerradaPor)->name ?? '—' }} · {{ optional($s->cerrada_at)->format('d/m/Y H:i') }}
                                    · tiempo de atención {{ $s->created_at->diffForHumans($s->cerrada_at, true) }}
                                </div>
                                <div class="bnd-det">{{ $s->observacion_cierre }}</div>
                                @if($s->adjunto_cierre)
                                    <a href="{{ route('rsv.soporte-solicitudes.adjunto', $s->id) }}" target="_blank" rel="noopener" style="font-size:10.5px; font-weight:700;"><i class="bi bi-paperclip"></i> Ver soporte del cierre</a>
                                @endif
                            </div>
                        @endif
                    </div>
                    <div class="d-flex flex-column align-items-end gap-1">
                        @if($s->estado === 'pendiente' && $bPuede && $bRes)
                            <button type="button" class="btn btn-sm btn-primary js-bnd-responder" style="font-size:10.5px;"
                                    data-url="{{ route('rsv.soporte-solicitudes.responder', $s->id) }}"
                                    data-nombre="{{ \Illuminate\Support\Str::title(mb_strtolower((string) optional($bAsoc)->name)) }}"
                                    data-titulo="{{ optional($s->motivo)->nombre ?? 'Solicitud' }} · reserva {{ $bRes->codigo_reserva }}">
                                <i class="bi bi-reply-fill me-1"></i> Responder
                            </button>
                        @endif
                        @if($s->estado === 'pendiente' && $bPuede)
                            <button type="button" class="btn btn-sm btn-success js-bnd-cerrar" style="font-size:10.5px;"
                                    data-url="{{ route('rsv.soporte-solicitudes.cerrar', $s->id) }}"
                                    data-titulo="#{{ $s->id }} · {{ optional($s->motivo)->nombre ?? 'Solicitud' }} · {{ optional($bAsoc)->name }}">
                                <i class="bi bi-check2-circle me-1"></i> Cerrar
                            </button>
                        @endif
                        @if($bTel !== '' && $s->estado === 'pendiente')
                            <a href="https://wa.me/{{ $bTel }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-success" style="font-size:10px;" title="Escribirle al asociado ({{ optional($bAsoc)->telefono }})"><i class="bi bi-whatsapp"></i> Escribir al asociado</a>
                        @endif
                        @if($bRes)
                            <a href="{{ route('rsv.admin.dashboard', ['reserva_id' => $bRes->id]) }}" class="btn btn-sm btn-outline-secondary" style="font-size:10px;"><i class="bi bi-folder2-open"></i> Ver reserva</a>
                        @endif
                    </div>
                </div>
            </div>
        @endforeach
    @endif
</div>

{{-- Modal de respuesta al asociado (chat de su reserva + correo) --}}
<div class="modal fade" id="bndModalResponder" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content js-bnd-form" data-tipo="responder">
            <div class="modal-header py-2">
                <div>
                    <div style="font-size:9px; font-weight:700; letter-spacing:.06em; text-transform:uppercase; color:#1d4ed8;"><i class="bi bi-reply-fill"></i> Responder a <span class="js-bnd-nombre"></span></div>
                    <h6 class="modal-title mb-0 js-bnd-titulo" style="font-size:12px;"></h6>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <textarea name="respuesta" rows="4" maxlength="1000" required class="form-control form-control-sm mb-2" style="font-size:11.5px;"
                          placeholder="Escribe la respuesta para el asociado…"></textarea>
                <div class="text-muted" style="font-size:10px;"><i class="bi bi-info-circle"></i> Le llega en el chat de su reserva y por correo. La solicitud sigue pendiente hasta que la cierres.</div>
                <div class="js-bnd-alert d-none mt-2" style="font-size:11px;"></div>
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-sm btn-light" data-bs-dismiss="modal" style="font-size:11px;">Cancelar</button>
                <button type="submit" class="btn btn-sm btn-primary" style="font-size:11px;"><i class="bi bi-send me-1"></i> Enviar respuesta</button>
            </div>
        </form>
    </div>
</div>

{{-- Modal de cierre (uno para toda la bandeja) --}}
<div class="modal fade" id="bndModalCerrar" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content js-bnd-form" enctype="multipart/form-data">
            <div class="modal-header py-2">
                <div>
                    <div style="font-size:9px; font-weight:700; letter-spacing:.06em; text-transform:uppercase; color:#16a34a;">Cerrar solicitud</div>
                    <h6 class="modal-title mb-0 js-bnd-titulo" style="font-size:12px;"></h6>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <label class="form-label mb-1" style="font-size:11px; font-weight:700;">Observación del cierre <span class="text-danger">*</span></label>
                <textarea name="observacion_cierre" rows="4" maxlength="2000" required class="form-control form-control-sm mb-2" style="font-size:11.5px;"
                          placeholder="¿Cómo se resolvió? Ej.: Se reprogramó la reserva para el 8 de febrero; el asociado confirmó por WhatsApp."></textarea>
                <label class="form-label mb-1" style="font-size:11px; font-weight:700;">Soporte <span class="text-danger">*</span> <span class="fw-normal text-muted">(captura de la conversación, PDF… · máx. 10 MB)</span></label>
                <input type="file" name="adjunto_cierre" required accept=".pdf,.jpg,.jpeg,.png,.webp" class="form-control form-control-sm mb-2" style="font-size:11px;">
                <div class="js-bnd-alert d-none" style="font-size:11px;"></div>
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-sm btn-light" data-bs-dismiss="modal" style="font-size:11px;">Cancelar</button>
                <button type="submit" class="btn btn-sm btn-success" style="font-size:11px;"><i class="bi bi-check2-circle me-1"></i> Cerrar solicitud</button>
            </div>
        </form>
    </div>
</div>

<script>
(function () {
    if (window.__bndInit) { return; }
    window.__bndInit = true;
    var CSRF = (document.querySelector('meta[name="csrf-token"]') || {}).content || '';
    document.addEventListener('click', function (e) {
        var b = e.target && e.target.closest ? e.target.closest('.js-bnd-cerrar, .js-bnd-responder') : null;
        if (!b) { return; }
        var modal = document.getElementById(b.classList.contains('js-bnd-responder') ? 'bndModalResponder' : 'bndModalCerrar');
        var form = modal.querySelector('.js-bnd-form');
        form.reset();
        form.setAttribute('data-url', b.getAttribute('data-url'));
        modal.querySelector('.js-bnd-titulo').textContent = b.getAttribute('data-titulo') || '';
        var nom = modal.querySelector('.js-bnd-nombre'); if (nom) { nom.textContent = b.getAttribute('data-nombre') || 'el asociado'; }
        var al = form.querySelector('.js-bnd-alert'); al.className = 'js-bnd-alert d-none'; al.textContent = '';
        if (window.bootstrap && bootstrap.Modal) { bootstrap.Modal.getOrCreateInstance(modal).show(); }
    });
    document.addEventListener('submit', function (e) {
        var form = e.target;
        if (!form || !form.classList || !form.classList.contains('js-bnd-form')) { return; }
        e.preventDefault();
        var al = form.querySelector('.js-bnd-alert');
        var btn = form.querySelector('button[type="submit"]');
        if (btn) { btn.disabled = true; }
        fetch(form.getAttribute('data-url'), {
            method: 'POST', body: new FormData(form), credentials: 'same-origin',
            headers: { 'X-CSRF-TOKEN': CSRF, 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
        }).then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); })
        .then(function (res) {
            var msg = (res.j && res.j.message) || (res.ok ? 'Cerrada.' : 'No se pudo cerrar.');
            if (!res.ok && res.j && res.j.errors) { var k = Object.keys(res.j.errors)[0]; if (k) { msg = res.j.errors[k][0]; } }
            al.className = 'js-bnd-alert alert py-1 px-2 mb-0 ' + (res.ok ? 'alert-success' : 'alert-danger');
            al.textContent = msg;
            if (res.ok) { setTimeout(function () { window.location.reload(); }, 800); }
        }).catch(function () {
            al.className = 'js-bnd-alert alert alert-danger py-1 px-2 mb-0';
            al.textContent = 'Error de conexión. Intenta de nuevo.';
        }).finally(function () { if (btn) { btn.disabled = false; } });
    });
})();
</script>
