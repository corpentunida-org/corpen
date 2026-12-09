{{-- resources/views/rsv/admin/partials/soportes/indicadores.blade.php
     Indicadores del soporte al asociado de reservas (WhatsApp, tickets y chat) + administración de
     los motivos que el asociado elige. Periodo por ?sop_dias= (7 / 30 / 90 / 365). --}}
@php
    $sopDias   = in_array((int) request('sop_dias'), [7, 30, 90, 365], true) ? (int) request('sop_dias') : 30;
    $sopDesde  = now()->subDays($sopDias)->startOfDay();
    $sopPuedeConfig = \App\Services\Rsv\RsvAcceso::puede(\App\Services\Rsv\RsvAcceso::CONFIG);
    $sopListo  = \Illuminate\Support\Facades\Schema::hasTable('rsv_soporte_solicitudes');

    $sopMotivos = collect(); $sopSol = collect(); $sopUltimas = collect(); $sopChat = 0; $sopChatAsoc = 0;
    if ($sopListo) {
        $sopMotivos = \App\Models\Rsv\SoporteMotivo::withCount(['solicitudes as usos_total'])
            ->orderByDesc('activo')->orderBy('orden')->orderBy('nombre')->get();
        $sopSol = \App\Models\Rsv\SoporteSolicitud::with(['motivo:id,nombre', 'reserva:id,codigo_reserva,id_rsv_catalogo_inmueble', 'reserva.inmueble:id,name'])
            ->where('created_at', '>=', $sopDesde)->get();
        $sopUltimas = $sopSol->sortByDesc('id')->take(15);
    }
    // Consultas por el chat de la página: mensajes escritos por el titular de la reserva
    try {
        $sopChatQ = \Illuminate\Support\Facades\DB::table('rsv_mensajes as m')
            ->join('rsv_reservas as r', 'r.id', '=', 'm.id_rsv_reservas')
            ->whereColumn('m.id_user_remitente', 'r.id_user')
            ->where('m.created_at', '>=', $sopDesde)
            ->where(fn ($q) => $q->whereNull('m.tipo_mensaje')->orWhere('m.tipo_mensaje', '!=', 'ticket'));
        $sopChat     = (clone $sopChatQ)->count();
        $sopChatAsoc = (clone $sopChatQ)->distinct()->count('m.id_rsv_reservas');
    } catch (\Throwable $e) { $sopChat = 0; $sopChatAsoc = 0; }

    $sopWa      = $sopSol->where('canal', 'whatsapp');
    $sopTk      = $sopSol->where('canal', 'ticket');
    $sopTotal   = $sopSol->count();
    $sopAsoc    = $sopSol->pluck('id_user')->filter()->unique()->count();
    $sopPorMotivo = $sopSol->groupBy(fn ($s) => optional($s->motivo)->nombre ?? 'Sin motivo')
        ->map(fn ($g) => ['wa' => $g->where('canal', 'whatsapp')->count(), 'tk' => $g->where('canal', 'ticket')->count(), 'total' => $g->count()])
        ->sortByDesc('total');
    $sopPorAgente = $sopWa->groupBy(fn ($s) => ($s->agente_nombre ?: 'Agente') . '|' . $s->agente_numero)
        ->map(fn ($g, $k) => ['nombre' => explode('|', $k)[0], 'numero' => explode('|', $k)[1] ?? '', 'total' => $g->count()])
        ->sortByDesc('total');
    $sopPorInm = $sopSol->groupBy(fn ($s) => optional(optional($s->reserva)->inmueble)->name ?? 'Consulta general')
        ->map(fn ($g) => $g->count())->sortDesc();
    $sopTop = $sopPorMotivo->keys()->first();
    // Atención (bandeja): pendientes hoy (todas, sin importar el periodo), cerradas del periodo y tiempo promedio
    $sopTieneEstado = $sopListo && \Illuminate\Support\Facades\Schema::hasColumn('rsv_soporte_solicitudes', 'estado');
    $sopPendHoy = $sopTieneEstado ? \App\Models\Rsv\SoporteSolicitud::where('estado', 'pendiente')->count() : 0;
    $sopCerr    = $sopTieneEstado ? $sopSol->where('estado', 'cerrada') : collect();
    $sopProm    = $sopCerr->filter(fn ($s) => $s->cerrada_at)->avg(fn ($s) => $s->created_at->diffInMinutes($s->cerrada_at));
    $sopPromTxt = $sopProm === null ? '—' : ($sopProm < 60 ? round($sopProm) . ' min' : ($sopProm < 1440 ? round($sopProm / 60, 1) . ' h' : round($sopProm / 1440, 1) . ' días'));
    $sopPct = fn ($n, $t) => $t > 0 ? round($n * 100 / $t) : 0;
@endphp

<style>
    .sopi-kpi { background:#fff; border:1px solid #e9eef4; border-radius:8px; padding:10px 12px; height:100%; }
    .sopi-kpi .lbl { font-size:8.5px; font-weight:700; letter-spacing:.05em; text-transform:uppercase; color:#94a3b8; }
    .sopi-kpi .val { font-size:20px; font-weight:800; color:#1e293b; line-height:1.2; }
    .sopi-kpi .sub { font-size:9.5px; color:#64748b; }
    .sopi-card { background:#fff; border:1px solid #e9eef4; border-radius:8px; padding:10px 12px; }
    .sopi-card h6 { font-size:11px; font-weight:800; color:#334155; margin-bottom:8px; }
    .sopi-tbl { width:100%; font-size:10.5px; }
    .sopi-tbl th { font-size:8.5px; text-transform:uppercase; letter-spacing:.04em; color:#94a3b8; font-weight:700; padding:4px 6px; border-bottom:1px solid #eef2f6; }
    .sopi-tbl td { padding:5px 6px; border-bottom:1px solid #f4f6f9; color:#334155; vertical-align:middle; }
    .sopi-bar { height:6px; background:#eef2f6; border-radius:3px; overflow:hidden; min-width:60px; }
    .sopi-bar > span { display:block; height:100%; background:#22c55e; }
    .sopi-chip { font-size:9px; font-weight:700; border-radius:10px; padding:2px 8px; }
</style>

<div id="sopIndRoot">
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
        <div>
            <div class="fw-bold" style="font-size:13px; color:#1e293b;"><i class="bi bi-graph-up-arrow text-success me-1"></i> Indicadores de soporte al asociado</div>
            <div class="text-muted" style="font-size:10px;">Solicitudes por WhatsApp y tickets del Portal Asociado (con motivo) y consultas por el chat de la reserva.</div>
        </div>
        <div class="d-flex align-items-center gap-1">
            <span class="text-muted" style="font-size:10px;">Periodo:</span>
            @foreach([7 => '7 días', 30 => '30 días', 90 => '90 días', 365 => '1 año'] as $d => $et)
                <a href="{{ request()->fullUrlWithQuery(['sop_dias' => $d]) }}" class="btn btn-sm {{ $sopDias === $d ? 'btn-success' : 'btn-outline-secondary' }}" style="font-size:10px; padding:2px 8px;">{{ $et }}</a>
            @endforeach
        </div>
    </div>

    @if(!$sopListo)
        <div class="alert alert-warning py-2" style="font-size:11px;">Falta correr la migración <code>2026_12_04_130000_create_rsv_soporte_motivos_y_solicitudes</code>.</div>
    @else
        <div class="row g-2 mb-3">
            <div class="col-6 col-md-4 col-xl-2"><div class="sopi-kpi"><div class="lbl">Solicitudes</div><div class="val">{{ $sopTotal }}</div><div class="sub">WhatsApp + tickets</div></div></div>
            <div class="col-6 col-md-4 col-xl-2"><div class="sopi-kpi"><div class="lbl"><i class="bi bi-whatsapp" style="color:#25D366;"></i> WhatsApp</div><div class="val">{{ $sopWa->count() }}</div><div class="sub">{{ $sopPct($sopWa->count(), $sopTotal) }}% de las solicitudes</div></div></div>
            <div class="col-6 col-md-4 col-xl-2"><div class="sopi-kpi"><div class="lbl"><i class="bi bi-ticket-perforated"></i> Tickets</div><div class="val">{{ $sopTk->count() }}</div><div class="sub">{{ $sopPct($sopTk->count(), $sopTotal) }}% de las solicitudes</div></div></div>
            <div class="col-6 col-md-4 col-xl-2"><div class="sopi-kpi"><div class="lbl"><i class="bi bi-chat-dots"></i> Chat de la página</div><div class="val">{{ $sopChat }}</div><div class="sub">mensajes en {{ $sopChatAsoc }} reserva(s)</div></div></div>
            <div class="col-6 col-md-4 col-xl-2"><div class="sopi-kpi"><div class="lbl">Asociados atendidos</div><div class="val">{{ $sopAsoc }}</div><div class="sub">distintos (WhatsApp + ticket)</div></div></div>
            <div class="col-6 col-md-4 col-xl-2"><div class="sopi-kpi" style="{{ $sopPendHoy ? 'border-color:#fed7aa;' : '' }}"><div class="lbl"><i class="bi bi-hourglass-split"></i> Pendientes hoy</div><div class="val" style="{{ $sopPendHoy ? 'color:#c2410c;' : '' }}">{{ $sopPendHoy }}</div><div class="sub">por cerrar en la Bandeja</div></div></div>
            <div class="col-6 col-md-4 col-xl-2"><div class="sopi-kpi"><div class="lbl"><i class="bi bi-check2-all"></i> Cerradas</div><div class="val">{{ $sopCerr->count() }}</div><div class="sub">{{ $sopPct($sopCerr->count(), $sopTotal) }}% de las del periodo</div></div></div>
            <div class="col-6 col-md-4 col-xl-2"><div class="sopi-kpi"><div class="lbl"><i class="bi bi-stopwatch"></i> Tiempo promedio de atención</div><div class="val" style="font-size:16px;">{{ $sopPromTxt }}</div><div class="sub">de la solicitud al cierre</div></div></div>
            <div class="col-6 col-md-4 col-xl-2"><div class="sopi-kpi"><div class="lbl">Motivo más frecuente</div><div class="val" style="font-size:12.5px; padding-top:4px;">{{ $sopTop ?? '—' }}</div><div class="sub">{{ $sopTop ? $sopPorMotivo->first()['total'] . ' solicitud(es)' : 'sin datos en el periodo' }}</div></div></div>
        </div>

        <div class="row g-2 mb-3">
            <div class="col-lg-6">
                <div class="sopi-card h-100">
                    <h6><i class="bi bi-list-ol me-1"></i> Por motivo</h6>
                    @if($sopPorMotivo->isEmpty())
                        <div class="text-muted" style="font-size:10.5px;">Sin solicitudes en el periodo.</div>
                    @else
                        <table class="sopi-tbl">
                            <thead><tr><th>Motivo</th><th class="text-center">WhatsApp</th><th class="text-center">Ticket</th><th class="text-center">Total</th><th>%</th></tr></thead>
                            <tbody>
                                @foreach($sopPorMotivo as $nom => $c)
                                    <tr>
                                        <td>{{ $nom }}</td>
                                        <td class="text-center">{{ $c['wa'] }}</td>
                                        <td class="text-center">{{ $c['tk'] }}</td>
                                        <td class="text-center fw-bold">{{ $c['total'] }}</td>
                                        <td style="width:110px;"><div class="d-flex align-items-center gap-1"><div class="sopi-bar flex-grow-1"><span style="width:{{ $sopPct($c['total'], $sopTotal) }}%;"></span></div><span style="font-size:9px; color:#64748b;">{{ $sopPct($c['total'], $sopTotal) }}%</span></div></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="sopi-card h-100">
                    <h6><i class="bi bi-person-badge me-1"></i> Por agente (WhatsApp)</h6>
                    @forelse($sopPorAgente as $a)
                        <div class="d-flex justify-content-between align-items-center py-1" style="font-size:10.5px; border-bottom:1px solid #f4f6f9;">
                            <span>{{ $a['nombre'] }} <span class="text-muted" style="font-size:9px;">+{{ $a['numero'] }}</span></span>
                            <span class="fw-bold">{{ $a['total'] }}</span>
                        </div>
                    @empty
                        <div class="text-muted" style="font-size:10.5px;">Sin solicitudes por WhatsApp en el periodo.</div>
                    @endforelse
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="sopi-card h-100">
                    <h6><i class="bi bi-building me-1"></i> Por inmueble</h6>
                    @forelse($sopPorInm as $nom => $n)
                        <div class="d-flex justify-content-between align-items-center py-1" style="font-size:10.5px; border-bottom:1px solid #f4f6f9;">
                            <span>{{ $nom }}</span><span class="fw-bold">{{ $n }}</span>
                        </div>
                    @empty
                        <div class="text-muted" style="font-size:10.5px;">Sin solicitudes en el periodo.</div>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="sopi-card mb-3">
            <h6><i class="bi bi-clock-history me-1"></i> Últimas solicitudes</h6>
            @if($sopUltimas->isEmpty())
                <div class="text-muted" style="font-size:10.5px;">Sin solicitudes en el periodo.</div>
            @else
                <div class="table-responsive">
                    <table class="sopi-tbl">
                        <thead><tr><th>Fecha</th><th>Canal</th><th>Reserva</th><th>Motivo</th><th>Detalle</th><th>Atiende</th></tr></thead>
                        <tbody>
                            @foreach($sopUltimas as $s)
                                <tr>
                                    <td class="text-nowrap">{{ $s->created_at->format('d/m/Y H:i') }}</td>
                                    <td>
                                        @if($s->canal === 'whatsapp')
                                            <span class="sopi-chip" style="background:#dcfce7; color:#166534;"><i class="bi bi-whatsapp"></i> WhatsApp</span>
                                        @else
                                            <span class="sopi-chip" style="background:#dbeafe; color:#1e40af;"><i class="bi bi-ticket-perforated"></i> Ticket{{ $s->id_scp_soporte ? ' #' . $s->id_scp_soporte : '' }}</span>
                                        @endif
                                    </td>
                                    <td class="text-nowrap">{{ optional($s->reserva)->codigo_reserva ? '#' . $s->reserva->codigo_reserva : 'General' }}</td>
                                    <td>{{ optional($s->motivo)->nombre ?? '—' }}</td>
                                    <td style="max-width:260px;"><span class="d-inline-block text-truncate" style="max-width:260px;" title="{{ $s->detalle }}">{{ $s->detalle ?: '—' }}</span></td>
                                    <td>{{ $s->agente_nombre ?: ($s->canal === 'ticket' ? 'Plataforma Soportes' : '—') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        {{-- Motivos que ve el asociado --}}
        <div class="sopi-card">
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-2">
                <h6 class="mb-0"><i class="bi bi-ui-checks me-1"></i> Motivos de soporte <span class="text-muted fw-normal" style="font-size:9.5px;">(lo que el asociado elige antes de WhatsApp o ticket)</span></h6>
            </div>
            <div class="js-sopmot-alert d-none mb-2" style="font-size:10.5px;"></div>
            <div class="table-responsive">
                <table class="sopi-tbl">
                    <thead><tr><th style="width:60px;">Orden</th><th>Motivo</th><th>Pista para el asociado</th><th class="text-center">Usos</th><th class="text-center">Estado</th>@if($sopPuedeConfig)<th></th>@endif</tr></thead>
                    <tbody>
                        @foreach($sopMotivos as $mt)
                            <tr style="{{ $mt->activo ? '' : 'opacity:.55;' }}">
                                @if($sopPuedeConfig)
                                    <td colspan="3" class="p-0">
                                        <form class="js-sopmot-form d-flex gap-1 p-1" data-method="PUT" action="{{ route('rsv.soporte-motivos.update', $mt->id) }}">
                                            <input type="number" name="orden" value="{{ $mt->orden }}" min="0" class="form-control form-control-sm" style="width:60px; font-size:10.5px;">
                                            <input type="text" name="nombre" value="{{ $mt->nombre }}" maxlength="120" required class="form-control form-control-sm" style="font-size:10.5px;">
                                            <input type="text" name="ayuda" value="{{ $mt->ayuda }}" maxlength="255" class="form-control form-control-sm" style="font-size:10.5px;" placeholder="Pista (opcional)">
                                            <button type="submit" class="btn btn-sm btn-outline-success" title="Guardar" style="font-size:10px;"><i class="bi bi-check-lg"></i></button>
                                        </form>
                                    </td>
                                @else
                                    <td>{{ $mt->orden }}</td><td>{{ $mt->nombre }}</td><td class="text-muted">{{ $mt->ayuda }}</td>
                                @endif
                                <td class="text-center">{{ $mt->usos_total }}</td>
                                <td class="text-center">
                                    <span class="sopi-chip" style="{{ $mt->activo ? 'background:#dcfce7; color:#166534;' : 'background:#f1f5f9; color:#64748b;' }}">{{ $mt->activo ? 'Activo' : 'Inactivo' }}</span>
                                </td>
                                @if($sopPuedeConfig)
                                    <td class="text-end">
                                        <button type="button" class="btn btn-sm {{ $mt->activo ? 'btn-outline-secondary' : 'btn-outline-success' }} js-sopmot-toggle" data-url="{{ route('rsv.soporte-motivos.toggle', $mt->id) }}" style="font-size:9.5px; padding:2px 8px;">
                                            {{ $mt->activo ? 'Desactivar' : 'Activar' }}
                                        </button>
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                        @if($sopPuedeConfig)
                            <tr>
                                <td colspan="6" class="p-0">
                                    <form class="js-sopmot-form d-flex gap-1 p-1" data-method="POST" action="{{ route('rsv.soporte-motivos.store') }}">
                                        <input type="number" name="orden" min="0" class="form-control form-control-sm" style="width:60px; font-size:10.5px;" placeholder="Orden">
                                        <input type="text" name="nombre" maxlength="120" required class="form-control form-control-sm" style="font-size:10.5px;" placeholder="Nuevo motivo (ej. Cambio de titular)">
                                        <input type="text" name="ayuda" maxlength="255" class="form-control form-control-sm" style="font-size:10.5px;" placeholder="Pista para el asociado (opcional)">
                                        <button type="submit" class="btn btn-sm btn-success text-nowrap" style="font-size:10px;"><i class="bi bi-plus-lg"></i> Agregar</button>
                                    </form>
                                </td>
                            </tr>
                        @endif
                    </tbody>
                </table>
            </div>
            @if(!$sopPuedeConfig)
                <div class="text-muted mt-1" style="font-size:9.5px;">Para editar los motivos se necesita el permiso de configuración del módulo.</div>
            @endif
        </div>
    @endif
</div>

<script>
(function () {
    if (window.__sopMotivosInit) { return; }
    window.__sopMotivosInit = true;
    var CSRF = (document.querySelector('meta[name="csrf-token"]') || {}).content || '';
    function aviso(root, ok, msg) {
        var al = root ? root.querySelector('.js-sopmot-alert') : null;
        if (!al) { alert(msg); return; }
        al.className = 'js-sopmot-alert mb-2 alert py-1 px-2 ' + (ok ? 'alert-success' : 'alert-danger');
        al.textContent = msg;
    }
    function enviar(url, method, body, root) {
        var fd = body || new FormData();
        if (method !== 'POST') { fd.append('_method', method); }
        return fetch(url, { method: 'POST', body: fd, credentials: 'same-origin',
            headers: { 'X-CSRF-TOKEN': CSRF, 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' } })
            .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); })
            .then(function (res) {
                var msg = (res.j && res.j.message) || (res.ok ? 'Guardado.' : 'No se pudo guardar.');
                if (!res.ok && res.j && res.j.errors) { var k = Object.keys(res.j.errors)[0]; if (k) { msg = res.j.errors[k][0]; } }
                aviso(root, res.ok, msg);
                if (res.ok) { setTimeout(function () { window.location.reload(); }, 700); }
            })
            .catch(function () { aviso(root, false, 'Error de conexión.'); });
    }
    document.addEventListener('submit', function (e) {
        var f = e.target;
        if (!f || !f.classList || !f.classList.contains('js-sopmot-form')) { return; }
        e.preventDefault();
        enviar(f.getAttribute('action'), f.getAttribute('data-method') || 'POST', new FormData(f), f.closest('#sopIndRoot'));
    });
    document.addEventListener('click', function (e) {
        var b = e.target && e.target.closest ? e.target.closest('.js-sopmot-toggle') : null;
        if (!b) { return; }
        b.disabled = true;
        enviar(b.getAttribute('data-url'), 'POST', null, b.closest('#sopIndRoot'));
    });
})();
</script>
