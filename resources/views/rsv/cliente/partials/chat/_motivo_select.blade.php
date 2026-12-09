{{--
    Selector del motivo de soporte (WhatsApp y tickets del Portal Asociado).
    Al elegir, la pista del motivo pasa al placeholder del campo con [data-motivo-detalle] del mismo formulario.
    Sin motivos (tabla aún no migrada) no pinta nada y el formulario funciona como antes.
--}}
@php $motivosSop = $motivosSop ?? \App\Models\Rsv\SoporteMotivo::paraPortal(); @endphp
@if($motivosSop->isNotEmpty())
    <label class="form-label mb-1" style="font-size:11px; font-weight:700;">Motivo <span class="text-danger">*</span></label>
    <select name="id_rsv_soporte_motivo" class="form-select form-select-sm mb-2" required style="font-size:11.5px;"
            onchange="var o=this.options[this.selectedIndex]; var t=this.form ? this.form.querySelector('[data-motivo-detalle]') : null; if (t && o) { t.placeholder = o.getAttribute('data-ayuda') || t.getAttribute('data-placeholder-base') || ''; }">
        <option value="">— Elige el motivo de tu solicitud —</option>
        @foreach($motivosSop as $mo)
            <option value="{{ $mo->id }}" data-ayuda="{{ $mo->ayuda }}">{{ $mo->nombre }}</option>
        @endforeach
    </select>
@endif
