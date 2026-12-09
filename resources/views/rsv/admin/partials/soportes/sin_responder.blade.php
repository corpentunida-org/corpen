{{-- resources/views/rsv/admin/partials/soportes/sin_responder.blade.php · SOP-SR-v2.0-REAL · NIVEL 3 --}}
@php
    $sopSrInmId = null;
    if (isset($inmueble) && $inmueble) {
        $sopSrInmId = is_object($inmueble) ? ($inmueble->id ?? null) : $inmueble;
    } elseif (!empty($inmuebleId) && $inmuebleId !== 'todos' && is_numeric($inmuebleId)) {
        $sopSrInmId = (int) $inmuebleId;
    } elseif (request('inmueble_id') && request('inmueble_id') !== 'todos' && is_numeric(request('inmueble_id'))) {
        $sopSrInmId = (int) request('inmueble_id');
    }

    if (!isset($soportes)) {
        $qMsg = \App\Models\Rsv\Mensaje::with(['reserva.inmueble', 'reserva.user', 'reserva.status', 'remitente'])
            ->orderBy('created_at', 'asc');
        if ($sopSrInmId) {
            $qMsg->whereHas('reserva', fn($r) => $r->where('id_rsv_catalogo_inmueble', $sopSrInmId));
        }
        $soportes = $qMsg->get()->groupBy('id_rsv_reservas')->map(function ($grupo, $reservaId) {
            $ultimo    = $grupo->last();
            $primero   = $grupo->first();
            $reserva   = $ultimo->reserva;
            $clienteId = optional($reserva)->id_user ?? optional($primero)->id_user_remitente;
            $esUltimoCliente = ((int) $ultimo->id_user_remitente === (int) $clienteId);
            $clienteObj = optional($reserva)->user ?? $primero->remitente;

            return (object) [
                'id'              => (int) $reservaId,
                'reserva_id'      => (int) $reservaId,
                'codigo_reserva'  => optional($reserva)->codigo_reserva ?? ('RSV-' . $reservaId),
                'inmueble_nombre' => optional(optional($reserva)->inmueble)->name ?? 'Sin inmueble',
                'fechas'          => $reserva && $reserva->fecha_inicio ? optional($reserva->fecha_inicio)->format('d/m/Y') . ' – ' . optional($reserva->fecha_fin)->format('d/m/Y') : '',
                'estado_reserva'  => optional(optional($reserva)->status)->name ?? '',
                'url_reserva'     => route('rsv.admin.dashboard', ['reserva_id' => (int) $reservaId]),
                'usuario_nombre'  => optional($clienteObj)->name ?? ('Usuario #' . $clienteId),
                'usuario_doc'     => optional($clienteObj)->nid ? 'C.C. ' . $clienteObj->nid : (optional($clienteObj)->email ?? ''),
                'usuario_email'   => optional($clienteObj)->email ?? '',
                'ultimo_mensaje'  => (string) ($ultimo->contenido ?? ''),
                'respondido'      => !$esUltimoCliente,
                'created_at'      => $ultimo->created_at,
                'hace'            => optional($ultimo->created_at)->diffForHumans(),
                'mensajes'        => $grupo->map(function ($m) use ($clienteId) {
                    $esCliente = ((int) $m->id_user_remitente === (int) $clienteId);
                    return [
                        'autor'       => optional($m->remitente)->name ?? ($esCliente ? 'Asociado' : 'Administración RSV'),
                        'rol'         => $esCliente ? 'Cliente' : 'Soporte',
                        'hora'        => optional($m->created_at)->format('d/m H:i') ?? '',
                        'texto'       => (string) ($m->contenido ?? ''),
                        'url_archivo' => $m->url_archivo,
                    ];
                })->values()->all(),
            ];
        })->filter(fn($h) => !$h->respondido)->sortByDesc('created_at')->values();
    }

    $itemsSr = collect($soportes)->filter(fn($h) => empty($h->respondido))->values();
    $urlResponderTpl = \Illuminate\Support\Facades\Route::has('rsv.soportes.responder')
        ? route('rsv.soportes.responder', ['id' => '__ID__'])
        : url('/rsv/soportes/__ID__/responder');
@endphp

<div id="sopSrRoot" data-responder-tpl="{{ $urlResponderTpl }}">
    <div class="border rounded-3 bg-white overflow-hidden">
        <div class="p-3 bg-light border-bottom d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <span class="badge bg-danger-subtle text-danger border border-danger-subtle me-1" style="font-size:10px;">SIN RESPONDER</span>
                <strong style="font-size:13px; color:#334155;">Conversaciones Pendientes de Respuesta ({{ $itemsSr->count() }})</strong>
            </div>
            <input type="search" class="form-control form-control-sm js-sr-search" placeholder="Filtrar por usuario, código RSV o inmueble…" style="max-width:260px;">
        </div>

        @if($itemsSr->isEmpty())
            <div class="p-5 text-center text-muted" style="font-size:12px;">
                <i class="bi bi-check2-circle text-success fs-3 d-block mb-2"></i>
                No hay mensajes sin responder en <code>rsv_mensajes</code>.
            </div>
        @else
            <div class="row g-0">
                <div class="col-12 col-md-5 border-end" style="max-height:440px; overflow-y:auto;">
                    @foreach($itemsSr as $idx => $hilo)
                        <div class="p-3 border-bottom js-sr-item {{ $idx === 0 ? 'bg-success-subtle' : '' }}"
                             style="cursor:pointer;"
                             data-reserva-id="{{ $hilo->reserva_id }}"
                             data-search="{{ mb_strtolower($hilo->usuario_nombre . ' ' . $hilo->codigo_reserva . ' ' . $hilo->inmueble_nombre . ' ' . $hilo->ultimo_mensaje) }}">
                            <div class="d-flex justify-content-between align-items-center">
                                <strong style="font-size:12px; color:#0f172a;"><i class="bi bi-person me-1 text-muted"></i>{{ $hilo->usuario_nombre }}</strong>
                                <span class="text-danger fw-bold" style="font-size:10px;">{{ $hilo->hace }}</span>
                            </div>
                            <div class="mt-1" style="font-size:10.5px;">
                                <span class="badge bg-light text-dark border" style="font-size:10px;">{{ $hilo->codigo_reserva }}</span>
                                <span class="text-muted">· {{ $hilo->inmueble_nombre }}{{ $hilo->fechas ? ' · ' . $hilo->fechas : '' }}</span>
                            </div>
                            <div class="text-muted mt-1 text-truncate" style="font-size:11.5px;"><i class="bi bi-chat-left-quote me-1"></i>{{ $hilo->ultimo_mensaje }}</div>
                        </div>
                    @endforeach
                </div>

                {{-- Conversación seleccionada: la pinta el JS (misma plantilla al cargar y al cambiar de hilo) --}}
                <div class="col-12 col-md-7 p-3 d-flex flex-column" id="sopSrThreadBox"></div>
            </div>
        @endif
    </div>

    <script type="application/json" id="sopSrDataJson">@json($itemsSr)</script>
    <script>
        (function () {
            var dataEl = document.getElementById('sopSrDataJson');
            var hilos = [];
            try { hilos = JSON.parse((dataEl && dataEl.textContent) || '[]') || []; } catch (e) {}

            document.addEventListener('input', function (e) {
                if (!e.target || !e.target.classList.contains('js-sr-search')) return;
                var q = e.target.value.toLowerCase().trim();
                document.querySelectorAll('#sopSrRoot .js-sr-item').forEach(function (el) {
                    var blob = el.getAttribute('data-search') || '';
                    el.style.display = (!q || blob.indexOf(q) !== -1) ? '' : 'none';
                });
            });

            function esc(s) {
                return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; });
            }
            // Pinta la conversación con una cabecera clara: a QUIÉN y sobre QUÉ reserva se responde
            function pintarHilo(h) {
                var box = document.getElementById('sopSrThreadBox');
                if (!h || !box) return;
                var primerNombre = String(h.usuario_nombre || 'Asociado').split(/\s+/)[0];
                var msgsHtml = (h.mensajes || []).map(function (m) {
                    var soporte = m.rol === 'Soporte';
                    var cls = soporte ? 'bg-success-subtle border-success-subtle ms-4' : 'bg-light me-4';
                    var quien = soporte
                        ? '<i class="bi bi-headset me-1"></i>Soporte · ' + esc(m.autor)
                        : '<i class="bi bi-person me-1"></i>Asociado · ' + esc(m.autor);
                    var adj = m.url_archivo ? '<a href="' + esc(m.url_archivo) + '" target="_blank" rel="noopener" class="d-inline-block mt-1 small"><i class="bi bi-paperclip"></i> Ver adjunto</a>' : '';
                    return '<div class="p-2 rounded-3 border ' + cls + '" style="font-size:12px;">' +
                        '<div class="d-flex justify-content-between mb-1" style="font-size:10.5px;"><strong>' + quien + '</strong><span class="text-muted">' + esc(m.hora) + '</span></div>' +
                        '<div style="white-space:pre-line;">' + esc(m.texto) + '</div>' + adj +
                    '</div>';
                }).join('');

                box.innerHTML =
                    '<div class="rounded-3 p-2 px-3 mb-2" style="background:#eff6ff; border:1px solid #bfdbfe;">' +
                        '<div style="font-size:9px; font-weight:800; letter-spacing:.06em; text-transform:uppercase; color:#1d4ed8;"><i class="bi bi-reply-fill me-1"></i>Estás respondiendo a</div>' +
                        '<div class="d-flex justify-content-between align-items-start flex-wrap gap-2">' +
                            '<div>' +
                                '<div class="fw-bold" style="font-size:14px; color:#0f172a;"><i class="bi bi-person-circle me-1"></i>' + esc(h.usuario_nombre) +
                                    (h.usuario_doc ? ' <span class="fw-normal text-muted" style="font-size:11px;">· ' + esc(h.usuario_doc) + '</span>' : '') + '</div>' +
                                '<div style="font-size:11.5px; color:#334155;"><span class="badge bg-primary" style="font-size:10.5px;">' + esc(h.codigo_reserva) + '</span> ' +
                                    esc(h.inmueble_nombre) + (h.fechas ? ' · ' + esc(h.fechas) : '') +
                                    (h.estado_reserva ? ' · <span class="badge bg-light text-dark border" style="font-size:9.5px;">' + esc(h.estado_reserva) + '</span>' : '') + '</div>' +
                            '</div>' +
                            '<a href="' + esc(h.url_reserva) + '" class="btn btn-sm btn-outline-primary" style="font-size:10px;"><i class="bi bi-folder2-open me-1"></i>Ver reserva</a>' +
                        '</div>' +
                    '</div>' +
                    '<div class="d-flex flex-column gap-2 mb-3" style="max-height:260px; overflow-y:auto;" id="sopSrMsgsList">' + msgsHtml + '</div>' +
                    '<form id="sopSrReplyForm" data-reserva-id="' + esc(h.reserva_id) + '" class="mt-auto">' +
                        '<label class="form-label mb-1" style="font-size:11px; font-weight:700;">Respuesta para ' + esc(primerNombre) + ' · reserva ' + esc(h.codigo_reserva) + '</label>' +
                        '<textarea class="form-control form-control-sm mb-2" rows="2" placeholder="Escribe la respuesta para ' + esc(h.usuario_nombre) + '…" required></textarea>' +
                        '<div class="d-flex justify-content-between align-items-center flex-wrap gap-2">' +
                            '<span class="text-muted" style="font-size:10px;"><i class="bi bi-envelope me-1"></i>Le llega en el chat de su reserva y por correo' + (h.usuario_email ? ' (' + esc(h.usuario_email) + ')' : '') + '.</span>' +
                            '<button type="submit" class="btn btn-sm btn-success fw-bold px-3"><i class="bi bi-send me-1"></i> Responder a ' + esc(primerNombre) + '</button>' +
                        '</div>' +
                    '</form>';
                var lst = document.getElementById('sopSrMsgsList'); if (lst) { lst.scrollTop = lst.scrollHeight; }
            }
            if (hilos.length) { pintarHilo(hilos[0]); }

            document.addEventListener('click', function (e) {
                var item = e.target && e.target.closest ? e.target.closest('#sopSrRoot .js-sr-item') : null;
                if (!item) return;
                var rid = item.getAttribute('data-reserva-id');
                document.querySelectorAll('#sopSrRoot .js-sr-item').forEach(function (el) { el.classList.remove('bg-success-subtle'); });
                item.classList.add('bg-success-subtle');
                pintarHilo(hilos.find(function (x) { return String(x.reserva_id) === String(rid); }));
            });

            document.addEventListener('submit', function (e) {
                var form = e.target;
                if (!form || form.id !== 'sopSrReplyForm') return;
                e.preventDefault();
                var rid = form.getAttribute('data-reserva-id');
                var ta = form.querySelector('textarea');
                var btn = form.querySelector('button[type="submit"]');
                var txt = ta ? ta.value.trim() : '';
                if (!txt) return;

                var root = document.getElementById('sopSrRoot');
                var url = (root ? root.getAttribute('data-responder-tpl') : '').replace('__ID__', encodeURIComponent(rid));
                var token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

                if (btn) btn.disabled = true;
                fetch(url, {
                    method: 'POST',
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token },
                    body: JSON.stringify({ respuesta: txt })
                })
                .then(function (r) { return r.json(); })
                .then(function (res) {
                    if (res && res.success) {
                        var row = document.querySelector('#sopSrRoot .js-sr-item[data-reserva-id="' + rid + '"]');
                        if (row) row.remove();
                        var hOk = hilos.find(function (x) { return String(x.reserva_id) === String(rid); }) || {};
                        form.innerHTML = '<div class="alert alert-success py-2 px-3 mb-0 small"><i class="bi bi-check-circle me-1"></i>Respuesta enviada a <strong>' + esc(hOk.usuario_nombre || 'el asociado') + '</strong> (reserva ' + esc(hOk.codigo_reserva || rid) + '). Le llega en el chat de su reserva y por correo.</div>';
                    } else {
                        alert((res && res.message) || 'No se pudo enviar la respuesta.');
                    }
                })
                .finally(function () { if (btn) btn.disabled = false; });
            });
        })();
    </script>
</div>
