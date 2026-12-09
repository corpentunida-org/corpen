{{--
    Editor de agentes de WhatsApp del inmueble (crear / editar / edición rápida).
    Parámetros: $waAgentes (array [{nombre, numero, user_id}]) · $waEditorId (id del contenedor)
    Envía whatsapp_agentes[i][nombre|numero|user_id] + whatsapp_agentes_enviado=1 (sin la marca no se toca la lista).
    user_id = usuario de la plataforma que atiende ese WhatsApp: ve sus pendientes en Soportes → Bandeja.
    Agregar / quitar filas: delegado en el script del catálogo (.js-wa-add / .js-wa-del) usando la plantilla .js-wa-tpl.
--}}
@php
    $waAgentes = array_values((array) ($waAgentes ?? []));
    // Quienes pueden atender: usuarios con permiso de responder soportes RSV (memo por petición)
    try {
        $waUsuariosRsv ??= \App\Models\User::permission(\App\Services\Rsv\RsvAcceso::SOPORTES_RESPONDER)->orderBy('name')->get(['id', 'name']);
    } catch (\Throwable $e) { $waUsuariosRsv = collect(); }
    $waStIn = 'font-size: 9.5px; color: #334155; border-color: #e9eef4 !important; border-radius: 4px; padding: 4px 8px;';
@endphp
<div class="mb-2 cat-wa-editor" id="{{ $waEditorId }}">
    <input type="hidden" name="whatsapp_agentes_enviado" value="1">
    <div class="d-flex align-items-center justify-content-between" style="margin-bottom: 3px;">
        <label class="d-block mb-0" style="font-size: 7.5px; font-weight: 700; letter-spacing: .05em; text-transform: uppercase; color: #94a3b8;">
            <i class="bi bi-whatsapp" style="color:#25D366;"></i> Agentes de WhatsApp
        </label>
        <button type="button" class="btn btn-link p-0 text-decoration-none js-wa-add" style="font-size: 8.5px; font-weight: 700; color: #16a34a;">
            <i class="bi bi-plus-circle"></i> Agregar agente
        </button>
    </div>
    <div class="js-wa-filas d-flex flex-column" style="gap: 4px;">
        @foreach($waAgentes as $i => $a)
            <div class="d-flex flex-wrap js-wa-fila" style="gap: 4px;">
                <input type="text" class="form-control form-control-sm shadow-none border" name="whatsapp_agentes[{{ $i }}][nombre]" value="{{ $a['nombre'] ?? '' }}" maxlength="60" placeholder="Nombre (ej. Ana)" style="{{ $waStIn }} flex:1 1 90px;">
                <input type="text" inputmode="tel" class="form-control form-control-sm shadow-none border" name="whatsapp_agentes[{{ $i }}][numero]" value="{{ $a['numero'] ?? '' }}" maxlength="25" placeholder="57 300 123 4567" style="{{ $waStIn }} flex:1 1 100px;">
                <select class="form-select form-select-sm shadow-none border" name="whatsapp_agentes[{{ $i }}][user_id]" title="Usuario que atiende este WhatsApp (ve sus pendientes en la bandeja)" style="{{ $waStIn }} flex:1 1 120px;">
                    <option value="">Usuario que atiende…</option>
                    @foreach($waUsuariosRsv as $u)
                        <option value="{{ $u->id }}" @selected((int) ($a['user_id'] ?? 0) === (int) $u->id)>{{ $u->name }}</option>
                    @endforeach
                </select>
                <button type="button" class="btn btn-sm btn-outline-danger js-wa-del" title="Quitar agente" style="font-size: 9px; padding: 2px 7px; border-radius: 4px;"><i class="bi bi-x-lg"></i></button>
            </div>
        @endforeach
    </div>
    <template class="js-wa-tpl">
        <div class="d-flex flex-wrap js-wa-fila" style="gap: 4px;">
            <input type="text" class="form-control form-control-sm shadow-none border" name="whatsapp_agentes[__I__][nombre]" maxlength="60" placeholder="Nombre (ej. Ana)" style="{{ $waStIn }} flex:1 1 90px;">
            <input type="text" inputmode="tel" class="form-control form-control-sm shadow-none border" name="whatsapp_agentes[__I__][numero]" maxlength="25" placeholder="57 300 123 4567" style="{{ $waStIn }} flex:1 1 100px;">
            <select class="form-select form-select-sm shadow-none border" name="whatsapp_agentes[__I__][user_id]" title="Usuario que atiende este WhatsApp (ve sus pendientes en la bandeja)" style="{{ $waStIn }} flex:1 1 120px;">
                <option value="">Usuario que atiende…</option>
                @foreach($waUsuariosRsv as $u)
                    <option value="{{ $u->id }}">{{ $u->name }}</option>
                @endforeach
            </select>
            <button type="button" class="btn btn-sm btn-outline-danger js-wa-del" title="Quitar agente" style="font-size: 9px; padding: 2px 7px; border-radius: 4px;"><i class="bi bi-x-lg"></i></button>
        </div>
    </template>
    <div class="js-wa-vacio" style="font-size: 8px; color: #94a3b8; margin-top: 3px; {{ $waAgentes ? 'display:none;' : '' }}">
        Sin agentes propios: el asociado verá el número general (si está configurado).
    </div>
    <div style="font-size: 8px; color: #94a3b8; margin-top: 2px;">
        El asociado elige con quién hablar en el chat de su reserva, solo en horario de atención ({{ \App\Services\Rsv\HorarioSoporte::texto() }}); fuera de horario se le ofrece crear un ticket. Número con indicativo del país. El usuario que atiende ve y cierra esas solicitudes en Soportes → Bandeja.
    </div>
</div>
