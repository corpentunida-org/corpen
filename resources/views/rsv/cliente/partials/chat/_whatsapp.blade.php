{{--
    WhatsApp de la reserva (Portal Asociado). Lo usan Mis Reservas → Gestionar → Soporte y Soporte → Mensajes.
    Parámetros:
      $waReserva       Reserva (con inmueble y user)
      $waTicketInline  true  → fuera de horario trae su propio formulario de ticket (Soporte → Mensajes)
                       false → el botón .js-sop-wa-ticket abre el formulario de ticket del expediente (Mis Reservas)
    En horario: un botón por agente del inmueble (o el número general). Fuera de horario: ticket.
--}}
@php
    $waReserva = $waReserva ?? null;
    $waTicketInline = $waTicketInline ?? false;
    $waAgentes = !$waReserva ? [] : ($waReserva->inmueble
        ? $waReserva->inmueble->agentesWhatsapp()
        : (config('rsv.soporte.whatsapp') ? [['nombre' => 'Atención Corpentunida', 'numero' => config('rsv.soporte.whatsapp')]] : []));
@endphp
@if($waAgentes)
    @php
        $waEnHorario = \App\Services\Rsv\HorarioSoporte::enHorario();
        // Respaldo sin JS: enlace directo con el mensaje base (sin motivo). Con JS se pide el motivo,
        // se registra la solicitud y el servidor devuelve el enlace con motivo y detalle.
        $waTexto = \App\Services\Rsv\RsvSoporteAsociado::textoWhatsapp($waReserva);
        $motivosSop = \App\Models\Rsv\SoporteMotivo::paraPortal();
    @endphp
    <style>
        .ap-sop-wa { margin-top:10px; padding:8px 10px; border:1px solid #bbf7d0; background:#f0fdf4; border-radius:8px; font-size:11.5px; color:#166534; font-weight:600; }
        .ap-btn-wa { background:#25D366; border-color:#25D366; color:#fff; font-size:11px; font-weight:700; }
        .ap-btn-wa:hover { background:#1ebe5a; border-color:#1ebe5a; color:#fff; }
    </style>
    <div class="ap-sop-wa js-sop-wa" data-reserva-id="{{ $waReserva->id }}">
        <div class="js-sop-wa-on {{ $waEnHorario ? '' : 'd-none' }}">
            <div class="mb-2"><i class="bi bi-whatsapp me-1"></i>¿Prefieres atención por WhatsApp? {{ count($waAgentes) > 1 ? 'Elige con quién hablar:' : '' }}</div>
            <div class="d-flex flex-wrap" style="gap:6px;">
                @foreach($waAgentes as $iWa => $wa)
                    <a href="https://wa.me/{{ $wa['numero'] }}?text={{ rawurlencode($waTexto) }}" target="_blank" rel="noopener noreferrer"
                       class="btn btn-sm ap-btn-wa {{ $motivosSop->isNotEmpty() ? 'js-wa-agente' : '' }}" data-agente="{{ $iWa }}" data-agente-nombre="{{ $wa['nombre'] }}"
                       onclick="event.stopPropagation();">
                        <i class="bi bi-whatsapp me-1"></i> {{ count($waAgentes) > 1 ? $wa['nombre'] : 'Continuar por WhatsApp' }}
                    </a>
                @endforeach
            </div>

            {{-- Motivo antes de abrir WhatsApp: queda registrado (indicadores) y viaja en el mensaje --}}
            @if($motivosSop->isNotEmpty())
                <form class="js-wa-motivo-form d-none mt-2" action="{{ route('rsv.cliente.soporte.whatsapp') }}" style="font-weight:500; color:#334155;">
                    @csrf
                    <input type="hidden" name="id_rsv_reservas" value="{{ $waReserva->id }}">
                    <input type="hidden" name="agente" value="">
                    <div class="mb-1" style="font-size:11px;">Hablarás con <strong class="js-wa-agente-nombre"></strong>. Cuéntanos en qué te ayudamos:</div>
                    @include('rsv.cliente.partials.chat._motivo_select', ['motivosSop' => $motivosSop])
                    <label class="form-label mb-1" style="font-size:11px;">Detalle (opcional)</label>
                    <textarea name="detalle" rows="2" maxlength="500" class="form-control form-control-sm mb-2" style="font-size:11.5px;"
                              data-motivo-detalle data-placeholder-base="Escribe un detalle corto (opcional)." placeholder="Escribe un detalle corto (opcional)."></textarea>
                    <div class="js-wa-motivo-alert d-none mb-2" style="font-size:11px;"></div>
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-sm ap-btn-wa"><i class="bi bi-whatsapp me-1"></i> Abrir WhatsApp</button>
                        <button type="button" class="btn btn-sm btn-light js-wa-motivo-cancelar" style="font-size:11px;">Cancelar</button>
                    </div>
                </form>
            @endif
        </div>
        <div class="js-sop-wa-off {{ $waEnHorario ? 'd-none' : '' }}" style="color:#475569; font-weight:500;">
            <div class="mb-2"><i class="bi bi-whatsapp me-1" style="color:#94a3b8;"></i>
                La atención por WhatsApp es <strong>{{ \App\Services\Rsv\HorarioSoporte::texto() }}</strong>.
                Fuera de ese horario puedes crear un ticket y te contactaremos.
            </div>
            <button type="button" class="btn btn-sm btn-primary {{ $waTicketInline ? 'js-wa-tk-abrir' : 'js-sop-wa-ticket' }}" style="font-size:11px;">
                <i class="bi bi-ticket-perforated me-1"></i> Crear ticket de soporte
            </button>

            @if($waTicketInline)
                <form class="js-wa-tk-form d-none mt-2" action="{{ route('rsv.cliente.soporte.ticket') }}" enctype="multipart/form-data">
                    @csrf
                    <input type="hidden" name="id_rsv_reservas" value="{{ $waReserva->id }}">
                    @include('rsv.cliente.partials.chat._motivo_select', ['motivosSop' => $motivosSop])
                    <label class="form-label mb-1" style="font-size:11px; font-weight:700;">¿Qué necesitas? (reserva #{{ $waReserva->codigo_reserva }})</label>
                    <textarea name="descripcion" class="form-control form-control-sm mb-2" rows="3" minlength="10" maxlength="2000" required data-motivo-detalle
                              data-placeholder-base="Describe el problema o la solicitud con el mayor detalle posible."
                              style="font-size:11.5px;" placeholder="Describe el problema o la solicitud con el mayor detalle posible."></textarea>
                    <label class="form-label mb-1" style="font-size:11px;">Adjunto (opcional · PDF, JPG o PNG, máx. 10 MB)</label>
                    <input type="file" name="adjunto" class="form-control form-control-sm mb-2" accept=".pdf,.jpg,.jpeg,.png" style="font-size:11px;">
                    <div class="js-wa-tk-alert d-none mb-2" style="font-size:11px;"></div>
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-sm btn-primary" style="font-size:11px;"><i class="bi bi-send me-1"></i> Enviar ticket</button>
                        <button type="button" class="btn btn-sm btn-light js-wa-tk-cancelar" style="font-size:11px;">Cancelar</button>
                    </div>
                </form>
            @endif
        </div>
    </div>

    <script>
    (function () {
        // Agente elegido → formulario de motivo → el servidor registra la solicitud y devuelve el enlace wa.me
        if (window.__rsvWaMotivo) { return; }
        window.__rsvWaMotivo = true;
        // Captura: los botones tienen stopPropagation (la fila de Mis Reservas abre el modal al hacer clic)
        document.addEventListener('click', function (e) {
            var t = e.target; if (!t || !t.closest) { return; }
            var ag = t.closest('.js-wa-agente');
            var ca = t.closest('.js-wa-motivo-cancelar');
            if (!ag && !ca) { return; }
            var box = t.closest('.js-sop-wa');
            var form = box ? box.querySelector('.js-wa-motivo-form') : null;
            if (!form) { return; }
            e.preventDefault();
            if (ca) { form.classList.add('d-none'); return; }
            form.querySelector('[name="agente"]').value = ag.getAttribute('data-agente') || '0';
            form.querySelector('.js-wa-agente-nombre').textContent = ag.getAttribute('data-agente-nombre') || 'nuestro equipo';
            var al = form.querySelector('.js-wa-motivo-alert'); al.className = 'js-wa-motivo-alert d-none mb-2';
            form.classList.remove('d-none');
            var sel = form.querySelector('select'); if (sel) { sel.focus(); }
        }, true);
        document.addEventListener('submit', function (e) {
            var form = e.target;
            if (!form || !form.classList || !form.classList.contains('js-wa-motivo-form')) { return; }
            e.preventDefault();
            var al = form.querySelector('.js-wa-motivo-alert');
            var btn = form.querySelector('button[type="submit"]');
            // Se abre la pestaña ya (en el clic) para que el navegador no la bloquee; luego se le pone la URL
            var win = window.open('', '_blank');
            if (btn) { btn.disabled = true; }
            fetch(form.getAttribute('action'), {
                method: 'POST', body: new FormData(form), credentials: 'same-origin',
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
            }).then(function (r) { return r.json().then(function (j) { return { ok: r.ok, status: r.status, j: j }; }); })
            .then(function (res) {
                if (res.ok && res.j && res.j.url) {
                    if (win) { try { win.opener = null; } catch (eO) {} win.location.href = res.j.url; } else { window.location.href = res.j.url; }
                    form.classList.add('d-none');
                    form.reset();
                    return;
                }
                if (win) { win.close(); }
                var msg = (res.j && res.j.message) || 'No se pudo abrir WhatsApp.';
                if (res.j && res.j.errors) { var k = Object.keys(res.j.errors)[0]; if (k) { msg = res.j.errors[k][0]; } }
                al.className = 'js-wa-motivo-alert mb-2 alert alert-danger py-1 px-2';
                al.textContent = msg;
                if (res.j && res.j.fuera_horario) {
                    var box = form.closest('.js-sop-wa');
                    box.querySelector('.js-sop-wa-on').classList.add('d-none');
                    box.querySelector('.js-sop-wa-off').classList.remove('d-none');
                }
            }).catch(function () {
                if (win) { win.close(); }
                al.className = 'js-wa-motivo-alert mb-2 alert alert-danger py-1 px-2';
                al.textContent = 'Error de conexión. Intenta de nuevo.';
            }).finally(function () { if (btn) { btn.disabled = false; } });
        });
    })();
    </script>

    @if($waTicketInline)
        <script>
        (function () {
            if (window.__rsvWaTicketInline) { return; }
            window.__rsvWaTicketInline = true;
            document.addEventListener('click', function (e) {
                var t = e.target; if (!t || !t.closest) { return; }
                var ab = t.closest('.js-wa-tk-abrir'), ca = t.closest('.js-wa-tk-cancelar');
                if (!ab && !ca) { return; }
                var off = t.closest('.js-sop-wa-off');
                var form = off ? off.querySelector('.js-wa-tk-form') : null;
                if (!form) { return; }
                form.classList.toggle('d-none', !!ca);
                off.querySelector('.js-wa-tk-abrir').classList.toggle('d-none', !ca);
                if (ab) { form.querySelector('textarea').focus(); }
            });
            document.addEventListener('submit', function (e) {
                var form = e.target;
                if (!form || !form.classList || !form.classList.contains('js-wa-tk-form')) { return; }
                e.preventDefault();
                var al = form.querySelector('.js-wa-tk-alert');
                var btn = form.querySelector('button[type="submit"]');
                if (btn) { btn.disabled = true; }
                fetch(form.getAttribute('action'), {
                    method: 'POST', body: new FormData(form), credentials: 'same-origin',
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
                }).then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); })
                .then(function (res) {
                    var msg = (res.j && res.j.message) ? res.j.message : (res.ok ? 'Ticket creado.' : 'No se pudo crear el ticket.');
                    if (!res.ok && res.j && res.j.errors) {
                        var k = Object.keys(res.j.errors)[0]; if (k) { msg = res.j.errors[k][0]; }
                    }
                    al.className = 'js-wa-tk-alert mb-2 alert py-1 px-2 ' + (res.ok ? 'alert-success' : 'alert-danger');
                    al.textContent = msg;
                    if (res.ok) {
                        form.querySelector('textarea').value = '';
                        var f = form.querySelector('input[type="file"]'); if (f) { f.value = ''; }
                        form.querySelectorAll('textarea, input[type="file"], button').forEach(function (el) { el.disabled = true; });
                    }
                }).catch(function () {
                    al.className = 'js-wa-tk-alert mb-2 alert alert-danger py-1 px-2';
                    al.textContent = 'No se pudo crear el ticket. Intenta de nuevo.';
                }).finally(function () { if (btn && !form.querySelector('textarea').disabled) { btn.disabled = false; } });
            });
        })();
        </script>
    @endif
@endif
